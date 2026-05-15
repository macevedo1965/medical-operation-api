<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($pdo);
        break;
    case 'POST':
        handlePost($pdo);
        break;
    case 'PUT':
        handlePut($pdo);
        break;
    case 'DELETE':
        handleDelete($pdo);
        break;
    case 'OPTIONS':
        exit;
    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Método no permitido"]);
        break;
}

function handleGet($pdo) {
    $id = $_GET['id'] ?? null;
    try {
        if ($id) {
            // Obtener consulta individual con todos sus detalles para mapeo IntakeData
            $stmt = $pdo->prepare("SELECT c.*, p.rut as patientRut, p.dv as patientDv, p.firstName, p.lastName, p.birthDate, 
                                        IF(g.isActive=1, p.genderId, NULL) as genderId, 
                                        IF(ms.isActive=1, p.maritalStatusId, NULL) as maritalStatusId, 
                                        p.email, p.phone, u.rut as professionalRut 
                                 FROM consultation c 
                                 JOIN patient p ON c.patientId = p.id 
                                 JOIN user u ON c.createdBy = u.id 
                                 LEFT JOIN gender g ON p.genderId = g.id
                                 LEFT JOIN maritalstatus ms ON p.maritalStatusId = ms.id
                                 WHERE c.id = ?");
            $stmt->execute([$id]);
            $c = $stmt->fetch();

            if (!$c) {
                echo json_encode(["success" => false, "message" => "Consulta no encontrada"]);
                return;
            }

            // Cargar Relaciones
            $personalHistory = $pdo->prepare("SELECT morbidityId FROM consultationpersonalhistory WHERE consultationId = ?");
            $personalHistory->execute([$id]);
            $familyHistory = $pdo->prepare("SELECT morbidityId FROM consultationfamilyhistory WHERE consultationId = ?");
            $familyHistory->execute([$id]);
            $stds = $pdo->prepare("SELECT stdId FROM consultationstd WHERE consultationId = ?");
            $stds->execute([$id]);
            $missingVaccines = $pdo->prepare("SELECT missingVaccineId FROM consultationmissingvaccine WHERE consultationId = ?");
            $missingVaccines->execute([$id]);
            $eduInterventions = $pdo->prepare("SELECT educationalInterventionId FROM consultationeducationalintervention WHERE consultationId = ?");
            $eduInterventions->execute([$id]);
            $examResults = $pdo->prepare("SELECT er.*, e.code FROM examresult er JOIN exam e ON er.examId = e.id WHERE er.consultationId = ?");
            $examResults->execute([$id]);

            $data = [
                "patient" => [
                    "rut" => $c['patientRut'],
                    "dv" => $c['patientDv'],
                    "firstName" => $c['firstName'],
                    "lastName" => $c['lastName'],
                    "birthDate" => substr($c['birthDate'], 0, 10),
                    "genderId" => $c['genderId'] !== null ? (int)$c['genderId'] : null,
                    "maritalStatusId" => $c['maritalStatusId'] !== null ? (int)$c['maritalStatusId'] : null,
                    "email" => $c['email'],
                    "phone" => $c['phone']
                ],
                "consultation" => [
                    "recordTypeId" => (int)$c['recordTypeId'],
                    "reason" => $c['reason'],
                    "anamnesis" => $c['anamnesis'],
                    "physicalExam" => $c['physicalExam'],
                    "indications" => $c['indications'],
                    "observations" => $c['observations'],
                    "smokingHabitId" => $c['smokingHabitId'] ? (int)$c['smokingHabitId'] : null,
                    "alcoholConsumptionId" => $c['alcoholConsumptionId'] ? (int)$c['alcoholConsumptionId'] : null,
                    "nutritionalStatusId" => $c['nutritionalStatusId'] ? (int)$c['nutritionalStatusId'] : null,
                    "psychomotorLenguajeId" => $c['psychomotorLenguajeId'] ? (int)$c['psychomotorLenguajeId'] : null,
                    "psychomotorMotorGruesoId" => $c['psychomotorMotorGruesoId'] ? (int)$c['psychomotorMotorGruesoId'] : null,
                    "psychomotorMotorFinoId" => $c['psychomotorMotorFinoId'] ? (int)$c['psychomotorMotorFinoId'] : null,
                    "psychomotorSocialId" => $c['psychomotorSocialId'] ? (int)$c['psychomotorSocialId'] : null,
                    "psychomotorCognitivoId" => $c['psychomotorCognitivoId'] ? (int)$c['psychomotorCognitivoId'] : null,
                    "psychomotorObservation" => $c['psychomotorObservation'],
                    "vaccinationStatusId" => $c['vaccinationStatusId'] ? (int)$c['vaccinationStatusId'] : null,
                    "missingVaccines" => $missingVaccines->fetchAll(PDO::FETCH_COLUMN),
                    "educationalInterventions" => $eduInterventions->fetchAll(PDO::FETCH_COLUMN),
                    "professionalRut" => $c['professionalRut']
                ],
                "history" => [
                    "personalMorbidities" => $personalHistory->fetchAll(PDO::FETCH_COLUMN),
                    "familyMorbidities" => $familyHistory->fetchAll(PDO::FETCH_COLUMN),
                    "stds" => $stds->fetchAll(PDO::FETCH_COLUMN)
                ],
                "exams" => []
            ];

            foreach ($examResults->fetchAll() as $er) {
                $value = null;
                if ($er['numericValue'] !== null) $value = (float)$er['numericValue'];
                elseif ($er['booleanValue'] !== null) $value = (bool)$er['booleanValue'];
                else $value = $er['textValue'];

                $data['exams'][] = [
                    "examId" => (int)$er['examId'],
                    "code" => $er['code'],
                    "value" => $value
                ];
            }

            echo json_encode(["success" => true, "data" => $data]);
        } else {
            // Listar todas las consultas
            $stmt = $pdo->query("SELECT c.*, p.rut as patientRut, p.dv as patientDv, p.firstName, p.lastName, p.birthDate, 
                                       IF(g.isActive=1, p.genderId, NULL) as genderId, 
                                       g.name as genderName, s.name as stationName 
                                FROM consultation c 
                                JOIN patient p ON c.patientId = p.id 
                                LEFT JOIN gender g ON p.genderId = g.id AND g.isActive = 1
                                LEFT JOIN station s ON c.stationId = s.id
                                ORDER BY c.createdAt DESC");
            
            $results = [];
            foreach ($stmt->fetchAll() as $row) {
                $results[] = [
                    "id" => $row['id'],
                    "recordTypeId" => $row['recordTypeId'],
                    "createdAt" => $row['createdAt'],
                    "patient" => [
                        "firstName" => $row['firstName'],
                        "lastName" => $row['lastName'],
                        "rut" => $row['patientRut'],
                        "dv" => $row['patientDv'],
                        "birthDate" => $row['birthDate'],
                        "genderId" => $row['genderId'],
                    ],
                    "station" => [
                        "name" => $row['stationName']
                    ]
                ];
            }
            echo json_encode(["success" => true, "data" => $results]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handlePost($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        echo json_encode(["success" => false, "message" => "Datos inválidos"]);
        return;
    }

    $data = $input['data'];
    $updatePatient = $input['updatePatient'] ?? true;

    try {
        $pdo->beginTransaction();

        // 1. Validar Profesional
        $stmtProf = $pdo->prepare("SELECT id FROM user WHERE rut = ?");
        $stmtProf->execute([$data['consultation']['professionalRut'] ?? null]);
        $professional = $stmtProf->fetch();
        if (!$professional) throw new Exception("Profesional no encontrado.");

        // 2. Operativo y Estación (simplificado, tomamos el último o creamos uno)
        $stmtOp = $pdo->query("SELECT id FROM medicaloperation ORDER BY date DESC LIMIT 1");
        $op = $stmtOp->fetch();
        $opId = $op ? $op['id'] : null;
        if (!$opId) {
            $pdo->prepare("INSERT INTO medicaloperation (name, date, location) VALUES (?, ?, ?)")->execute(["Operativo General", date('Y-m-d'), "Santiago"]);
            $opId = $pdo->lastInsertId();
        }

        $stmtSt = $pdo->query("SELECT id FROM station LIMIT 1");
        $st = $stmtSt->fetch();
        $stId = $st ? $st['id'] : null;
        if (!$stId) {
            $pdo->prepare("INSERT INTO station (name) VALUES (?)")->execute(["Estación 1"]);
            $stId = $pdo->lastInsertId();
        }

        // 3. Buscar o Crear Paciente
        $stmtPat = $pdo->prepare("SELECT id FROM patient WHERE rut = ?");
        $stmtPat->execute([$data['patient']['rut'] ?? null]);
        $patient = $stmtPat->fetch();

        if ($patient) {
            $patId = $patient['id'];
            if ($updatePatient) {
                $pdo->prepare("UPDATE patient SET firstName=?, lastName=?, email=?, phone=?, genderId=?, maritalStatusId=?, birthDate=?, updatedAt=NOW(3) WHERE id=?")
                    ->execute([$data['patient']['firstName'] ?? null, $data['patient']['lastName'] ?? null, $data['patient']['email'] ?? null, $data['patient']['phone'] ?? null, $data['patient']['genderId'] ?? null, $data['patient']['maritalStatusId'] ?? null, $data['patient']['birthDate'] ?? null, $patId]);
            }
        } else {
            $pdo->prepare("INSERT INTO patient (rut, dv, firstName, lastName, email, phone, genderId, maritalStatusId, birthDate, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?,?,?,?,?,?,?, NOW(3))")
                ->execute([$data['patient']['rut'] ?? null, $data['patient']['dv'] ?? null, $data['patient']['firstName'] ?? null, $data['patient']['lastName'] ?? null, $data['patient']['email'] ?? null, $data['patient']['phone'] ?? null, $data['patient']['genderId'] ?? null, $data['patient']['maritalStatusId'] ?? null, $data['patient']['birthDate'] ?? null, $stId, $professional['id'] ?? null]);
            $patId = $pdo->lastInsertId();
        }

        // 4. Crear Consulta
        $sqlC = "INSERT INTO consultation (patientId, medicalOperationId, recordTypeId, reason, anamnesis, physicalExam, indications, observations, smokingHabitId, alcoholConsumptionId, nutritionalStatusId, psychomotorLenguajeId, psychomotorMotorGruesoId, psychomotorMotorFinoId, psychomotorSocialId, psychomotorCognitivoId, psychomotorObservation, vaccinationStatusId, stationId, createdBy, updatedAt) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW(3))";
        $pdo->prepare($sqlC)->execute([
            $patId, $opId, $data['consultation']['recordTypeId'] ?? null, $data['consultation']['reason'] ?? null, $data['consultation']['anamnesis'] ?? null, $data['consultation']['physicalExam'] ?? null, $data['consultation']['indications'] ?? null, $data['consultation']['observations'] ?? null,
            $data['consultation']['smokingHabitId'] ?? null, $data['consultation']['alcoholConsumptionId'] ?? null, $data['consultation']['nutritionalStatusId'] ?? null, $data['consultation']['psychomotorLenguajeId'] ?? null, $data['consultation']['psychomotorMotorGruesoId'] ?? null, $data['consultation']['psychomotorMotorFinoId'] ?? null, $data['consultation']['psychomotorSocialId'] ?? null, $data['consultation']['psychomotorCognitivoId'] ?? null, $data['consultation']['psychomotorObservation'] ?? null, $data['consultation']['vaccinationStatusId'] ?? null,
            $stId, $professional['id'] ?? null
        ]);
        $consId = $pdo->lastInsertId();

        // 5. Relaciones
        if (!empty($data['consultation']['missingVaccines'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationmissingvaccine (consultationId, missingVaccineId, updatedAt) VALUES (?,?, NOW(3))");
            foreach ($data['consultation']['missingVaccines'] as $vId) $stmt->execute([$consId, $vId]);
        }
        if (!empty($data['consultation']['educationalInterventions'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationeducationalintervention (consultationId, educationalInterventionId, updatedAt) VALUES (?,?, NOW(3))");
            foreach ($data['consultation']['educationalInterventions'] as $eiId) $stmt->execute([$consId, $eiId]);
        }
        if (!empty($data['history']['personalMorbidities'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationpersonalhistory (consultationId, morbidityId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['personalMorbidities'] as $mId) $stmt->execute([$consId, $mId, $opId, $stId, $professional['id']]);
        }
        if (!empty($data['history']['familyMorbidities'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationfamilyhistory (consultationId, morbidityId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['familyMorbidities'] as $mId) $stmt->execute([$consId, $mId, $opId, $stId, $professional['id']]);
        }
        if (!empty($data['history']['stds'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationstd (consultationId, stdId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['stds'] as $sId) $stmt->execute([$consId, $sId, $opId, $stId, $professional['id']]);
        }

        // 6. Exámenes
        if (!empty($data['exams'])) {
            $stmt = $pdo->prepare("INSERT INTO examresult (consultationId, examId, medicalOperationId, stationId, createdBy, numericValue, booleanValue, textValue, updatedAt) VALUES (?,?,?,?,?,?,?,?, NOW(3))");
            foreach ($data['exams'] as $exam) {
                if ($exam['value'] === "" || $exam['value'] === null) continue;
                $num = is_numeric($exam['value']) ? $exam['value'] : null;
                $bool = is_bool($exam['value']) ? ($exam['value'] ? 1 : 0) : null;
                $text = !is_numeric($exam['value']) && !is_bool($exam['value']) ? $exam['value'] : null;
                $stmt->execute([$consId, $exam['examId'], $opId, $stId, $professional['id'], $num, $bool, $text]);
            }
        }

        $pdo->commit();
        echo json_encode(["success" => true, "id" => $consId]);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handlePut($pdo) {
    $id = $_GET['id'] ?? null;
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$id || !$input) {
        echo json_encode(["success" => false, "message" => "ID o datos faltantes"]);
        return;
    }

    $data = $input['data'];

    try {
        $pdo->beginTransaction();

        // Obtener consulta existente
        $stmtEx = $pdo->prepare("SELECT patientId, medicalOperationId, stationId, createdBy FROM consultation WHERE id = ?");
        $stmtEx->execute([$id]);
        $existing = $stmtEx->fetch();
        if (!$existing) throw new Exception("Consulta no encontrada");

        // 1. Actualizar Paciente
        $pdo->prepare("UPDATE patient SET firstName=?, lastName=?, email=?, phone=?, genderId=?, maritalStatusId=?, birthDate=?, updatedAt=NOW(3) WHERE id=?")
            ->execute([$data['patient']['firstName'] ?? null, $data['patient']['lastName'] ?? null, $data['patient']['email'] ?? null, $data['patient']['phone'] ?? null, $data['patient']['genderId'] ?? null, $data['patient']['maritalStatusId'] ?? null, $data['patient']['birthDate'] ?? null, $existing['patientId']]);

        // 2. Limpiar relaciones anteriores
        $pdo->prepare("DELETE FROM consultationpersonalhistory WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationfamilyhistory WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationstd WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationmissingvaccine WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationeducationalintervention WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM examresult WHERE consultationId = ?")->execute([$id]);

        // 3. Actualizar Consulta
        $sqlU = "UPDATE consultation SET recordTypeId=?, reason=?, anamnesis=?, physicalExam=?, indications=?, observations=?, smokingHabitId=?, alcoholConsumptionId=?, nutritionalStatusId=?, psychomotorLenguajeId=?, psychomotorMotorGruesoId=?, psychomotorMotorFinoId=?, psychomotorSocialId=?, psychomotorCognitivoId=?, psychomotorObservation=?, vaccinationStatusId=?, updatedAt=NOW(3) WHERE id=?";
        $pdo->prepare($sqlU)->execute([
            $data['consultation']['recordTypeId'] ?? null, $data['consultation']['reason'] ?? null, $data['consultation']['anamnesis'] ?? null, $data['consultation']['physicalExam'] ?? null, $data['consultation']['indications'] ?? null, $data['consultation']['observations'] ?? null,
            $data['consultation']['smokingHabitId'] ?? null, $data['consultation']['alcoholConsumptionId'] ?? null, $data['consultation']['nutritionalStatusId'] ?? null, $data['consultation']['psychomotorLenguajeId'] ?? null, $data['consultation']['psychomotorMotorGruesoId'] ?? null, $data['consultation']['psychomotorMotorFinoId'] ?? null, $data['consultation']['psychomotorSocialId'] ?? null, $data['consultation']['psychomotorCognitivoId'] ?? null, $data['consultation']['psychomotorObservation'] ?? null, $data['consultation']['vaccinationStatusId'] ?? null,
            $id
        ]);

        // 4. Re-insertar Relaciones
        if (!empty($data['consultation']['missingVaccines'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationmissingvaccine (consultationId, missingVaccineId, updatedAt) VALUES (?,?, NOW(3))");
            foreach ($data['consultation']['missingVaccines'] as $vId) $stmt->execute([$id, $vId]);
        }
        if (!empty($data['consultation']['educationalInterventions'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationeducationalintervention (consultationId, educationalInterventionId, updatedAt) VALUES (?,?, NOW(3))");
            foreach ($data['consultation']['educationalInterventions'] as $eiId) $stmt->execute([$id, $eiId]);
        }
        if (!empty($data['history']['personalMorbidities'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationpersonalhistory (consultationId, morbidityId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['personalMorbidities'] as $mId) $stmt->execute([$id, $mId, $existing['medicalOperationId'], $existing['stationId'], $existing['createdBy']]);
        }
        if (!empty($data['history']['familyMorbidities'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationfamilyhistory (consultationId, morbidityId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['familyMorbidities'] as $mId) $stmt->execute([$id, $mId, $existing['medicalOperationId'], $existing['stationId'], $existing['createdBy']]);
        }
        if (!empty($data['history']['stds'])) {
            $stmt = $pdo->prepare("INSERT INTO consultationstd (consultationId, stdId, medicalOperationId, stationId, createdBy, updatedAt) VALUES (?,?,?,?,?, NOW(3))");
            foreach ($data['history']['stds'] as $sId) $stmt->execute([$id, $sId, $existing['medicalOperationId'], $existing['stationId'], $existing['createdBy']]);
        }
        if (!empty($data['exams'])) {
            $stmt = $pdo->prepare("INSERT INTO examresult (consultationId, examId, medicalOperationId, stationId, createdBy, numericValue, booleanValue, textValue, updatedAt) VALUES (?,?,?,?,?,?,?,?, NOW(3))");
            foreach ($data['exams'] as $exam) {
                if ($exam['value'] === "" || $exam['value'] === null) continue;
                $num = is_numeric($exam['value']) ? $exam['value'] : null;
                $bool = is_bool($exam['value']) ? ($exam['value'] ? 1 : 0) : null;
                $text = !is_numeric($exam['value']) && !is_bool($exam['value']) ? $exam['value'] : null;
                $stmt->execute([$id, $exam['examId'], $existing['medicalOperationId'], $existing['stationId'], $existing['createdBy'], $num, $bool, $text]);
            }
        }

        $pdo->commit();
        echo json_encode(["success" => true]);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handleDelete($pdo) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        echo json_encode(["success" => false, "message" => "ID faltante"]);
        return;
    }

    try {
        $pdo->beginTransaction();
        
        $pdo->prepare("DELETE FROM consultationpersonalhistory WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationfamilyhistory WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationstd WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationmissingvaccine WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultationeducationalintervention WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM examresult WHERE consultationId = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM consultation WHERE id = ?")->execute([$id]);

        $pdo->commit();
        echo json_encode(["success" => true, "message" => "Consulta eliminada"]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}
?>

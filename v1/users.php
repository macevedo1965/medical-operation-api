<?php
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($pdo);
        break;
    case 'POST':
        handlePost($pdo);
        break;
    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Método no permitido"]);
        break;
}

function handleGet($pdo) {
    $rut = $_GET['rut'] ?? null;
    try {
        if ($rut) {
            $stmt = $pdo->prepare("SELECT u.id, u.rut, u.firstName, u.lastName, u.email, u.userTypeId, ut.name as userTypeName 
                                 FROM User u
                                 LEFT JOIN usertype ut ON u.userTypeId = ut.id
                                 WHERE u.rut = ? LIMIT 1");
            $stmt->execute([$rut]);
            $user = $stmt->fetch();
            if (!$user) {
                echo json_encode(["success" => false, "error" => "Usuario no encontrado"]);
            } else {
                echo json_encode(["success" => true, "data" => $user]);
            }
        } else {
            $stmt = $pdo->query("SELECT u.*, ut.name as userTypeName, c.name as careerName 
                               FROM User u 
                               LEFT JOIN usertype ut ON u.userTypeId = ut.id 
                               LEFT JOIN career c ON u.careerId = c.id 
                               ORDER BY u.createdAt DESC");
            echo json_encode(["success" => true, "data" => $stmt->fetchAll()]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}

function handlePost($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $_GET['action'] ?? null;

    if ($action === 'bulk') {
        handleBulkUpload($pdo, $input);
    } else {
        echo json_encode(["success" => false, "message" => "Acción no especificada"]);
    }
}

function handleBulkUpload($pdo, $usersData) {
    try {
        $results = ["success" => 0, "errors" => []];
        
        $stmtTypes = $pdo->query("SELECT id, name FROM usertype");
        $userTypes = $stmtTypes->fetchAll();
        
        $stmtCareers = $pdo->query("SELECT id, name FROM career");
        $careers = $stmtCareers->fetchAll();

        foreach ($usersData as $row) {
            try {
                $firstName = $row['Nombres'] ?? null;
                $lastName = $row['Apellidos'] ?? null;
                $rut = (string)($row['RUT'] ?? '');
                $dv = (string)($row['DV'] ?? '');
                $typeName = $row['Tipo de Usuario'] ?? null;
                $careerName = $row['Carrera'] ?? null;

                if (!$firstName || !$lastName || !$rut || !$dv || !$typeName || !$careerName) {
                    $results['errors'][] = "Fila con RUT $rut: Faltan campos obligatorios.";
                    continue;
                }

                $typeId = null;
                foreach ($userTypes as $t) {
                    if (strtolower($t['name']) === strtolower($typeName)) {
                        $typeId = $t['id'];
                        break;
                    }
                }

                $careerId = null;
                foreach ($careers as $c) {
                    if (strtolower($c['name']) === strtolower($careerName)) {
                        $careerId = $c['id'];
                        break;
                    }
                }

                if (!$typeId || !$careerId) {
                    $results['errors'][] = "Fila con RUT $rut: Tipo o Carrera no encontrada.";
                    continue;
                }

                // Upsert logic
                $stmtCheck = $pdo->prepare("SELECT id FROM User WHERE rut = ?");
                $stmtCheck->execute([$rut]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    $sql = "UPDATE User SET firstName=?, lastName=?, email=?, dv=?, userTypeId=?, careerId=? WHERE rut=?";
                    $pdo->prepare($sql)->execute([$firstName, $lastName, $row['Email'] ?? null, $dv, $typeId, $careerId, $rut]);
                } else {
                    $sql = "INSERT INTO User (firstName, lastName, email, rut, dv, password, userTypeId, careerId) VALUES (?,?,?,?,?,?,?,?)";
                    $pdo->prepare($sql)->execute([$firstName, $lastName, $row['Email'] ?? null, $rut, $dv, $row['Password'] ?? 'udalba123', $typeId, $careerId]);
                }
                $results['success']++;
            } catch (Exception $e) {
                $results['errors'][] = "Error en RUT $rut: " . $e->getMessage();
            }
        }
        echo json_encode(["success" => true, "data" => $results]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
}
?>

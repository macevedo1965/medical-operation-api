<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $userId = $_GET['userId'] ?? null;
        if (!$userId) {
            throw new Exception("User ID is required");
        }

        $stmt = $pdo->prepare("
            SELECT s.*, op.name as operationName, op.date as operationDate, st.name as stationName,
                   u.firstName, u.lastName
            FROM medicaloperationsession s
            JOIN medicaloperation op ON s.currentMedicalOperationId = op.id
            JOIN station st ON s.stationId = st.id
            JOIN User u ON s.userId = u.id
            WHERE s.userId = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $session = $stmt->fetch();

        if ($session) {
            echo json_encode([
                "success" => true,
                "data" => [
                    "medicalOperationId" => $session['currentMedicalOperationId'],
                    "stationId" => $session['stationId'],
                    "user" => [
                        "id" => $session['userId'],
                        "name" => $session['firstName'] . " " . $session['lastName']
                    ],
                    "operation" => [
                        "id" => $session['currentMedicalOperationId'],
                        "name" => $session['operationName'],
                        "date" => $session['operationDate']
                    ],
                    "station" => [
                        "id" => $session['stationId'],
                        "name" => $session['stationName']
                    ]
                ]
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "No active session found"
            ]);
        }

    } elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $data['userId'] ?? null;
        $opId = $data['medicalOperationId'] ?? null;
        $stId = $data['stationId'] ?? null;

        if (!$userId || !$opId || !$stId) {
            throw new Exception("User ID, Medical Operation ID and Station ID are required");
        }

        // Eliminar sesiones previas del usuario (limpieza)
        $stmtDelete = $pdo->prepare("DELETE FROM medicaloperationsession WHERE userId = ?");
        $stmtDelete->execute([$userId]);

        // Insertar nueva sesión
        $stmtInsert = $pdo->prepare("
            INSERT INTO medicaloperationsession (currentMedicalOperationId, stationId, userId, selectionDateTime)
            VALUES (?, ?, ?, NOW())
        ");
        $stmtInsert->execute([$opId, $stId, $userId]);

        echo json_encode([
            "success" => true,
            "message" => "Session saved successfully"
        ]);

    } elseif ($method === 'DELETE') {
        $userId = $_GET['userId'] ?? null;
        if (!$userId) {
            throw new Exception("User ID is required");
        }

        $stmt = $pdo->prepare("DELETE FROM medicaloperationsession WHERE userId = ?");
        $stmt->execute([$userId]);

        echo json_encode([
            "success" => true,
            "message" => "Session cleared successfully"
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>

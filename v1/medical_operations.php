<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, name, date, location FROM medicaloperation ORDER BY date DESC");
    $operations = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "data" => $operations
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener operativos: " . $e->getMessage()
    ]);
}
?>

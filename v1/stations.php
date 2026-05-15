<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, name, isDefault FROM station WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $stations = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "data" => $stations
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener estaciones: " . $e->getMessage()
    ]);
}
?>

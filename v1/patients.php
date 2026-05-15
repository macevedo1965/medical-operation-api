<?php
require_once __DIR__ . '/../config/database.php';

$rut = $_GET['rut'] ?? null;

if (!$rut) {
    echo json_encode(["success" => false, "message" => "RUT no proporcionado"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.*, 
               IF(g.isActive=1, p.genderId, NULL) as genderId,
               IF(ms.isActive=1, p.maritalStatusId, NULL) as maritalStatusId,
               g.name as genderName, ms.name as maritalStatusName 
        FROM patient p
        LEFT JOIN gender g ON p.genderId = g.id AND g.isActive = 1
        LEFT JOIN maritalstatus ms ON p.maritalStatusId = ms.id AND ms.isActive = 1
        WHERE p.rut = :rut
    ");
    $stmt->execute(['rut' => $rut]);
    $patient = $stmt->fetch();

    if ($patient) {
        echo json_encode(["success" => true, "data" => $patient]);
    } else {
        echo json_encode(["success" => false, "message" => "Paciente no encontrado"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>

<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(["success" => false, "error" => "No se recibieron datos"]);
    exit;
}

$base64Data = $input['base64Data'] ?? null;
$filename = $input['filename'] ?? null;
$targetFolder = $input['targetFolder'] ?? null;

if (!$base64Data || !$filename || !$targetFolder) {
    echo json_encode(["success" => false, "error" => "Faltan datos requeridos (base64Data, filename, targetFolder)"]);
    exit;
}

try {
    // Ensure the folder exists
    if (!is_dir($targetFolder)) {
        if (!mkdir($targetFolder, 0777, true)) {
            echo json_encode(["success" => false, "error" => "No se pudo crear la carpeta: $targetFolder"]);
            exit;
        }
    }

    $filePath = rtrim($targetFolder, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    $data = base64_decode($base64Data);

    if (file_put_contents($filePath, $data)) {
        echo json_encode(["success" => true, "path" => $filePath]);
    } else {
        echo json_encode(["success" => false, "error" => "No se pudo escribir el archivo en: $filePath"]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>

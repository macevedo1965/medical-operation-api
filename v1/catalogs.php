<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Obtener Géneros
    $stmtGenders = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM gender WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $genders = $stmtGenders->fetchAll();

    // Obtener Estados Civiles
    $stmtMarital = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM maritalstatus WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $maritalStatuses = $stmtMarital->fetchAll();

    // Obtener Morbilidades
    $stmtMorbidities = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM morbidity WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $morbidities = $stmtMorbidities->fetchAll();

    // Obtener ETS
    $stmtStds = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM std WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $stds = $stmtStds->fetchAll();

    // Obtener Hábito Tabáquico
    $stmtSmoking = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM smokinghabit WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $smokingHabits = $stmtSmoking->fetchAll();

    // Obtener Consumo de Alcohol
    $stmtAlcohol = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM alcoholconsumption WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $alcoholConsumptions = $stmtAlcohol->fetchAll();

    // Obtener Calificación Nutricional
    $stmtNutrition = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM nutritionalstatus WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $nutritionalStatuses = $stmtNutrition->fetchAll();

    // Obtener Estado Psicomotor
    $stmtPsychomotor = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM psychomotorstatus WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $psychomotorStatuses = $stmtPsychomotor->fetchAll();

    // Obtener Estado Vacunas
    $stmtVaccination = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM vaccinationstatus WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $vaccinationStatuses = $stmtVaccination->fetchAll();

    // Obtener Vacunas Faltantes
    $stmtMissingVaccines = $pdo->query("SELECT id as value, name as label, isDefault, isActive FROM missingvaccine WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $missingVaccines = $stmtMissingVaccines->fetchAll();

    // Obtener Exámenes (con unidades y rangos para alertas)
    $stmtExams = $pdo->query("SELECT id, code, name as label, unit, placeholder, minNormal, maxNormal, isDefault, isActive FROM exam WHERE isActive = 1 ORDER BY sortOrder ASC");
    $exams = $stmtExams->fetchAll();

    // Obtener Intervenciones Educativas
    $stmtEducation = $pdo->query("SELECT id as value, name as label, category, isDefault, isActive FROM educationalintervention WHERE isActive = 1 ORDER BY sortOrder ASC, name ASC");
    $educationalInterventions = $stmtEducation->fetchAll();

    echo json_encode([
        "success" => true,
        "genders" => $genders,
        "maritalStatuses" => $maritalStatuses,
        "morbidities" => $morbidities,
        "stds" => $stds,
        "exams" => $exams,
        "smokingHabits" => $smokingHabits,
        "alcoholConsumptions" => $alcoholConsumptions,
        "nutritionalStatuses" => $nutritionalStatuses,
        "psychomotorStatuses" => $psychomotorStatuses,
        "vaccinationStatuses" => $vaccinationStatuses,
        "missingVaccines" => $missingVaccines,
        "educationalInterventions" => $educationalInterventions
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener catálogos: " . $e->getMessage()
    ]);
}
?>

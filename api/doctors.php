<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && !isset($_GET['specialty'])) {
    $stmt = $pdo->query("SELECT DISTINCT TRIM(specialty) AS specialty FROM doctors WHERE department = 'Стоматология' ORDER BY specialty");
    $specialties = $stmt->fetchAll(PDO::FETCH_COLUMN);
    respond(['specialties' => $specialties]);
}

if ($method === 'GET' && isset($_GET['specialty'])) {
    $spec = trim($_GET['specialty']);
    
    if ($spec === 'all' || $spec === '') {
        $stmt = $pdo->prepare(
            "SELECT id, full_name_short, full_name_long, TRIM(specialty) AS specialty, department, category, office, registry_phone, rating
             FROM doctors 
             WHERE department = 'Стоматология'
             ORDER BY full_name_short"
        );
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, full_name_short, full_name_long, TRIM(specialty) AS specialty, department, category, office, registry_phone, rating
             FROM doctors 
             WHERE department = 'Стоматология' AND TRIM(specialty) = ?
             ORDER BY full_name_short"
        );
        $stmt->execute([$spec]);
    }
    
    $doctors = $stmt->fetchAll();
    respond(['doctors' => $doctors]);
}

respond(['error' => 'Неверный запрос'], 400);
?>
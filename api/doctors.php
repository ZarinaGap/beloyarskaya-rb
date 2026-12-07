<?php
// ============================================================
// Список врачей и специальностей
// ============================================================

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Список подразделений 
if ($method === 'GET' && !isset($_GET['department'])) {
    $stmt = $pdo->query("SELECT DISTINCT department FROM doctors ORDER BY department");
    $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);
    respond(['departments' => $departments]);
}

// Список специальностей подразделения 
if ($method === 'GET' && isset($_GET['department']) && !isset($_GET['specialty'])) {
    $dept = $_GET['department'];
    $stmt = $pdo->prepare("SELECT DISTINCT specialty FROM doctors WHERE department = ? ORDER BY specialty");
    $stmt->execute([$dept]);
    $specialties = $stmt->fetchAll(PDO::FETCH_COLUMN);
    respond(['specialties' => $specialties]);
}

// Список врачей
if ($method === 'GET' && isset($_GET['department']) && isset($_GET['specialty'])) {
    $dept     = $_GET['department'];
    $spec     = $_GET['specialty'];

    $stmt = $pdo->prepare(
        "SELECT id, full_name_short, full_name_long, category, office, registry_phone, rating
         FROM doctors 
         WHERE department = ? AND specialty = ?
         ORDER BY full_name_short"
    );
    $stmt->execute([$dept, $spec]);
    $doctors = $stmt->fetchAll();

    respond(['doctors' => $doctors]);
}

respond(['error' => 'Неверный запрос'], 400);
?>
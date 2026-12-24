<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Получение списка специальностей (для фильтра)
if ($method === 'GET' && !isset($_GET['specialty'])) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT TRIM(specialty) AS specialty FROM doctors ORDER BY specialty");
        $specialties = $stmt->fetchAll(PDO::FETCH_COLUMN);
        respond(['specialties' => $specialties]);
    } catch (PDOException $e) {
        respond(['error' => 'Ошибка БД: ' . $e->getMessage()], 500);
    }
}

// Получение списка врачей по специальности
if ($method === 'GET' && isset($_GET['specialty'])) {
    $spec = trim($_GET['specialty']);
    
    try {
        if ($spec === 'all' || $spec === '') {
            $stmt = $pdo->prepare(
                "SELECT id, full_name_short, full_name_long, 
                        TRIM(specialty) AS specialty, 
                        department, category, office, registry_phone
                 FROM doctors 
                 ORDER BY full_name_short"
            );
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare(
                "SELECT id, full_name_short, full_name_long, 
                        TRIM(specialty) AS specialty, 
                        department, category, office, registry_phone
                 FROM doctors 
                 WHERE TRIM(specialty) = ?
                 ORDER BY full_name_short"
            );
            $stmt->execute([$spec]);
        }
        
        $doctors = $stmt->fetchAll();
        respond(['doctors' => $doctors]);
    } catch (PDOException $e) {
        respond(['error' => 'Ошибка БД: ' . $e->getMessage()], 500);
    }
}

respond(['error' => 'Неверный запрос'], 400);
?>
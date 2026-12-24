<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];

// Проверка: только врач
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    respond(['error' => 'Доступ запрещён'], 403);
}

if (!isset($_SESSION['doctor_id'])) {
    respond(['error' => 'ID врача не определён. Войдите заново.'], 403);
}

$doctor_id = (int)$_SESSION['doctor_id'];

// === Получение записей на дату ===
if ($method === 'GET' && ($_GET['action'] ?? '') === 'get_appointments') {
    $date = $_GET['date'] ?? date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT a.id, a.status, a.child_name, a.child_oms,
               u.full_name, u.oms_number, u.phone,
               s.slot_date, s.time_start, s.time_end
        FROM appointments a
        JOIN users u    ON a.user_id = u.id
        JOIN schedule s ON a.schedule_id = s.id
        WHERE s.doctor_id = ? AND s.slot_date = ?
        ORDER BY s.time_start
    ");
    $stmt->execute([$doctor_id, $date]);
    respond(['appointments' => $stmt->fetchAll()]);
}

// === Отметка "Принят" ===
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';
    $appointment_id = (int)($data['appointment_id'] ?? 0);

    if (!$appointment_id) {
        respond(['error' => 'Не указана запись'], 400);
    }

    // Проверяем, что запись принадлежит этому врачу
    $stmt = $pdo->prepare("
        SELECT a.status, a.schedule_id, s.slot_date
        FROM appointments a
        JOIN schedule s ON a.schedule_id = s.id
        WHERE a.id = ? AND s.doctor_id = ?
    ");
    $stmt->execute([$appointment_id, $doctor_id]);
    $appt = $stmt->fetch();

    if (!$appt) {
        respond(['error' => 'Запись не найдена'], 404);
    }

    if ($action === 'mark_as_visited') {
        if ($appt['status'] !== 'booked') {
            respond(['error' => 'Запись уже не активна'], 400);
        }
        if ($appt['slot_date'] > date('Y-m-d')) {
            respond(['error' => 'Нельзя отметить приём заранее'], 400);
        }
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'visited' WHERE id = ?");
        $stmt->execute([$appointment_id]);
        respond(['success' => true]);
    }

    if ($action === 'cancel') {
        if ($appt['status'] !== 'booked') {
            respond(['error' => 'Запись уже не активна'], 400);
        }
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$appointment_id]);
        $stmt = $pdo->prepare("UPDATE schedule SET booked = GREATEST(booked - 1, 0) WHERE id = ?");
        $stmt->execute([$appt['schedule_id']]);
        respond(['success' => true]);
    }
}

respond(['error' => 'Неверный запрос'], 400);
?>
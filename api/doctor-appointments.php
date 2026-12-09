<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    $user_id = requireAuth();

    if (($_SESSION['user_role'] ?? '') !== 'doctor') {
        respond(['error' => 'Доступ запрещён. Войдите как врач'], 403);
    }

    $doctor_id = $_SESSION['user_doctor_id'] ?? null;

    if (!$doctor_id) {
        respond(['error' => 'Врач не привязан к расписанию'], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT a.id, a.status, a.created_at,
                s.slot_date, s.time_start, s.time_end,
                u.full_name AS patient_name, u.oms_number, u.phone
         FROM appointments a
         JOIN schedule s ON a.schedule_id = s.id
         JOIN users u ON a.user_id = u.id
         WHERE s.doctor_id = ?
         ORDER BY s.slot_date DESC, s.time_start DESC"
    );
    $stmt->execute([$doctor_id]);
    $appointments = $stmt->fetchAll();

    respond(['appointments' => $appointments, 'doctor_id' => $doctor_id]);
}

if ($method === 'POST' && $action === 'accept') {
    $user_id = requireAuth();

    if (($_SESSION['user_role'] ?? '') !== 'doctor') {
        respond(['error' => 'Доступ запрещён'], 403);
    }

    $doctor_id = $_SESSION['user_doctor_id'] ?? null;

    if (!$doctor_id) {
        respond(['error' => 'Врач не привязан к расписанию'], 400);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $appointment_id = (int)($input['appointment_id'] ?? 0);

    if (!$appointment_id) {
        respond(['error' => 'Не указана запись'], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT a.id, a.status, s.slot_date, s.doctor_id 
         FROM appointments a 
         JOIN schedule s ON a.schedule_id = s.id 
         WHERE a.id = ? AND s.doctor_id = ?"
    );
    $stmt->execute([$appointment_id, $doctor_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        respond(['error' => 'Запись не найдена или не принадлежит врачу'], 404);
    }

    if ($appointment['status'] !== 'записан') {
        respond(['error' => 'Запись уже обработана (статус: ' . $appointment['status'] . ')'], 400);
    }

    $today = date('Y-m-d');
    if ($appointment['slot_date'] > $today) {
        respond(['error' => 'Нельзя отметить приём в будущем'], 400);
    }

    $stmt = $pdo->prepare("UPDATE appointments SET status = 'принят' WHERE id = ?");
    $stmt->execute([$appointment_id]);

    respond(['success' => true]);
}

respond(['error' => 'Неизвестное действие'], 400);
?>
<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'my') {
    $user_id = requireAuth();

    $stmt = $pdo->prepare(
        "SELECT a.id, a.status, a.created_at, a.parent_id,
                s.slot_date, s.time_start, s.time_end,
                d.full_name_short, d.specialty, d.department, d.office,
                u.full_name AS booked_for_name
         FROM appointments a
         JOIN schedule s ON a.schedule_id = s.id
         JOIN doctors d ON s.doctor_id = d.id
         JOIN users u ON a.user_id = u.id
         WHERE a.user_id = ? OR a.parent_id = ?
         ORDER BY s.slot_date DESC, s.time_start DESC"
    );
    $stmt->execute([$user_id, $user_id]);
    $appointments = $stmt->fetchAll();

    respond(['appointments' => $appointments]);
}

if ($method === 'POST' && $action === 'create') {
    $user_id = requireAuth();

    $input = json_decode(file_get_contents('php://input'), true);
    $schedule_id = (int)($input['schedule_id'] ?? 0);
    $child_full_name = trim($input['child_full_name'] ?? '');
    $child_oms = trim($input['child_oms'] ?? '');

    if (!$schedule_id) {
        respond(['error' => 'Не указан слот расписания'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, total_places, slot_date FROM schedule WHERE id = ?");
    $stmt->execute([$schedule_id]);
    $slot = $stmt->fetch();

    if (!$slot) {
        respond(['error' => 'Слот не найден'], 404);
    }

    $today = date('Y-m-d', strtotime('-1 day'));
    if ($slot['slot_date'] < $today) {
        respond(['error' => 'Нельзя записаться на прошедшую дату'], 400);
    }

    $stmt2 = $pdo->prepare("SELECT COUNT(*) as booked FROM appointments WHERE schedule_id = ? AND status = 'записан'");
    $stmt2->execute([$schedule_id]);
    $booked = $stmt2->fetchColumn();

    if ($booked >= $slot['total_places']) {
        respond(['error' => 'Мест нет'], 409);
    }

    $actual_user_id = $user_id;
    $parent_id = null;
    
    if ($child_full_name && $child_oms) {
        if (!preg_match('/^\d{16}$/', $child_oms)) {
            respond(['error' => 'Полис ребёнка должен содержать 16 цифр'], 400);
        }

        $stmt3 = $pdo->prepare("SELECT id FROM users WHERE oms_number = ?");
        $stmt3->execute([$child_oms]);
        $existing = $stmt3->fetch();

        if ($existing) {
            $actual_user_id = $existing['id'];
        } else {
            $hash = password_hash($child_oms, PASSWORD_DEFAULT);
            $stmt3 = $pdo->prepare("INSERT INTO users (full_name, birth_date, oms_number, phone, email, password_hash, role) VALUES (?, '2020-01-01', ?, '', '', ?, 'patient')");
            $stmt3->execute([$child_full_name, $child_oms, $hash]);
            $actual_user_id = $pdo->lastInsertId();
        }
        $parent_id = $user_id;
    }

    $stmt4 = $pdo->prepare("SELECT id FROM appointments WHERE user_id = ? AND schedule_id = ? AND status = 'записан'");
    $stmt4->execute([$actual_user_id, $schedule_id]);
    if ($stmt4->fetch()) {
        respond(['error' => 'Этот пациент уже записан на этот слот'], 409);
    }

    $stmt5 = $pdo->prepare("INSERT INTO appointments (user_id, schedule_id, parent_id, status) VALUES (?, ?, ?, 'записан')");
    $stmt5->execute([$actual_user_id, $schedule_id, $parent_id]);

    respond(['success' => true, 'appointment_id' => $pdo->lastInsertId()], 201);
}

if ($method === 'POST' && $action === 'cancel') {
    $user_id = requireAuth();

    $input = json_decode(file_get_contents('php://input'), true);
    $appointment_id = (int)($input['appointment_id'] ?? 0);

    if (!$appointment_id) {
        respond(['error' => 'Не указана запись'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, status FROM appointments WHERE id = ? AND (user_id = ? OR parent_id = ?)");
    $stmt->execute([$appointment_id, $user_id, $user_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        respond(['error' => 'Запись не найдена'], 404);
    }

    if ($appointment['status'] === 'отменён') {
        respond(['error' => 'Запись уже отменена'], 400);
    }

    $stmt = $pdo->prepare("UPDATE appointments SET status = 'отменён' WHERE id = ?");
    $stmt->execute([$appointment_id]);

    respond(['success' => true]);
}

respond(['error' => 'Неизвестное действие'], 400);
?>
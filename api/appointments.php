<?php
// ============================================================
// Записи на приём
// ============================================================

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Мои записи
if ($method === 'GET' && $action === 'my') {
    $user_id = requireAuth();

    $stmt = $pdo->prepare(
        "SELECT a.id, a.status, a.created_at,
                s.slot_date, s.time_start, s.time_end,
                d.full_name_short, d.specialty, d.department, d.office
         FROM appointments a
         JOIN schedule s ON a.schedule_id = s.id
         JOIN doctors d ON s.doctor_id = d.id
         WHERE a.user_id = ?
         ORDER BY s.slot_date DESC, s.time_start DESC"
    );
    $stmt->execute([$user_id]);
    $appointments = $stmt->fetchAll();

    respond(['appointments' => $appointments]);
}

// Создание записи 
if ($method === 'POST' && $action === 'create') {
    $user_id = requireAuth();

    $input = json_decode(file_get_contents('php://input'), true);
    $schedule_id = (int)($input['schedule_id'] ?? 0);

    if (!$schedule_id) {
        respond(['error' => 'Не указан слот расписания'], 400);
    }

    // Проверка: слот существует и есть места
    $stmt = $pdo->prepare(
        "SELECT id, total_places, slot_date FROM schedule WHERE id = ?"
    );
    $stmt->execute([$schedule_id]);
    $slot = $stmt->fetch();

    if (!$slot) {
        respond(['error' => 'Слот не найден'], 404);
    }

    // Нельзя записаться на прошедшую дату
    if ($slot['slot_date'] < date('Y-m-d')) {
        respond(['error' => 'Нельзя записаться на прошедшую дату'], 400);
    }

    // Подсчёт занятых мест
    $stmt2 = $pdo->prepare(
        "SELECT COUNT(*) as booked FROM appointments 
         WHERE schedule_id = ? AND status = 'записан'"
    );
    $stmt2->execute([$schedule_id]);
    $booked = $stmt2->fetchColumn();

    if ($booked >= $slot['total_places']) {
        respond(['error' => 'Мест нет'], 409);
    }

    // Нельзя записаться дважды на один слот
    $stmt3 = $pdo->prepare(
        "SELECT id FROM appointments 
         WHERE user_id = ? AND schedule_id = ? AND status = 'записан'"
    );
    $stmt3->execute([$user_id, $schedule_id]);
    if ($stmt3->fetch()) {
        respond(['error' => 'Вы уже записаны на этот слот'], 409);
    }

    // Создание записи
    $stmt = $pdo->prepare(
        "INSERT INTO appointments (user_id, schedule_id, status) VALUES (?, ?, 'записан')"
    );
    $stmt->execute([$user_id, $schedule_id]);

    respond([
        'success' => true,
        'appointment_id' => $pdo->lastInsertId()
    ], 201);
}

// Отмена записи 
if ($method === 'POST' && $action === 'cancel') {
    $user_id = requireAuth();

    $input = json_decode(file_get_contents('php://input'), true);
    $appointment_id = (int)($input['appointment_id'] ?? 0);

    if (!$appointment_id) {
        respond(['error' => 'Не указана запись'], 400);
    }

    // Проверка: запись принадлежит пользователю
    $stmt = $pdo->prepare(
        "SELECT id, status FROM appointments 
         WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$appointment_id, $user_id]);
    $appointment = $stmt->fetch();

    if (!$appointment) {
        respond(['error' => 'Запись не найдена'], 404);
    }

    if ($appointment['status'] === 'отменён') {
        respond(['error' => 'Запись уже отменена'], 400);
    }

    // Отмена
    $stmt = $pdo->prepare(
        "UPDATE appointments SET status = 'отменён' WHERE id = ?"
    );
    $stmt->execute([$appointment_id]);

    respond(['success' => true]);
}

respond(['error' => 'Неизвестное действие'], 400);
?>
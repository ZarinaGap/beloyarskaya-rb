<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'my') {
    if (!isset($_SESSION['user_id'])) {
        respond(['error' => 'Необходимо войти в систему'], 401);
    }

    $stmt = $pdo->prepare("
        SELECT a.id, a.status, a.child_name, a.child_oms,
               s.slot_date, s.time_start, s.time_end,
               d.full_name_short AS doctor_name,
               d.specialty, d.office
        FROM appointments a
        JOIN schedule s ON a.schedule_id = s.id
        JOIN doctors d  ON s.doctor_id = d.id
        WHERE a.user_id = ?
        ORDER BY s.slot_date DESC, s.time_start DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    respond(['appointments' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'cancel') {
    if (!isset($_SESSION['user_id'])) {
        respond(['error' => 'Необходимо войти в систему'], 401);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $appointment_id = (int)($data['appointment_id'] ?? 0);

    if (!$appointment_id) {
        respond(['error' => 'Не указан номер записи'], 400);
    }

    $stmt = $pdo->prepare("SELECT user_id, schedule_id, status FROM appointments WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $appt = $stmt->fetch();

    if (!$appt) {
        respond(['error' => 'Запись не найдена'], 404);
    }
    if ($appt['user_id'] != $_SESSION['user_id']) {
        respond(['error' => 'Нет доступа к этой записи'], 403);
    }
    if ($appt['status'] !== 'booked') {
        respond(['error' => 'Запись уже не активна'], 400);
    }

    $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
    $stmt->execute([$appointment_id]);

    $stmt = $pdo->prepare("UPDATE schedule SET booked = GREATEST(booked - 1, 0) WHERE id = ?");
    $stmt->execute([$appt['schedule_id']]);

    respond(['success' => true, 'message' => 'Запись отменена']);
}

if ($method === 'POST' && $action === 'create') {
    if (!isset($_SESSION['user_id'])) {
        respond(['error' => 'Необходимо войти в систему'], 401);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $schedule_id = (int)($data['schedule_id'] ?? 0);
    $child_name  = isset($data['child_full_name']) ? trim($data['child_full_name']) : null;
    $child_oms   = isset($data['child_oms']) ? trim($data['child_oms']) : null;
    $child_year  = isset($data['child_birth_year']) ? (int)$data['child_birth_year'] : null;

    if (!$schedule_id) {
        respond(['error' => 'Не выбран слот'], 400);
    }

    $stmt = $pdo->prepare("SELECT total_places, booked, doctor_id, slot_date FROM schedule WHERE id = ?");
    $stmt->execute([$schedule_id]);
    $slot = $stmt->fetch();
    if (!$slot) {
        respond(['error' => 'Слот не найден'], 404);
    }

    // === ГЛАВНОЕ: 1 слот = 1 пациент (занято кем угодно) ===
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE schedule_id = ? AND status = 'booked'");
    $stmt->execute([$schedule_id]);
    if ($stmt->fetchColumn() > 0) {
        respond(['error' => 'Это время уже занято другим пациентом. Выберите другое.'], 400);
    }

    // Нельзя записаться к одному врачу дважды в один день (на себя)
    if (!$child_name) {
        $stmt = $pdo->prepare("
            SELECT a.id FROM appointments a
            JOIN schedule s ON a.schedule_id = s.id
            WHERE a.user_id = ? AND s.doctor_id = ? AND s.slot_date = ? AND a.status = 'booked'
        ");
        $stmt->execute([$_SESSION['user_id'], $slot['doctor_id'], $slot['slot_date']]);
        if ($stmt->fetch()) {
            respond(['error' => 'Вы уже записаны к этому врачу на этот день.'], 400);
        }
    }

    // Валидация ребёнка + возраст ≥ 6
    if ($child_name) {
        if (!preg_match('/^[А-Яа-яЁё\s\-]+$/u', $child_name)) {
            respond(['error' => 'ФИО ребёнка — только кириллица'], 400);
        }
        if ($child_oms && !preg_match('/^\d{16}$/', $child_oms)) {
            respond(['error' => 'Полис ОМС ребёнка — ровно 16 цифр'], 400);
        }
        $current_year = (int)date('Y');
        if (!$child_year || $child_year > $current_year - 6 || $child_year < 2000) {
            respond(['error' => 'Ребёнку должно быть не менее 6 лет'], 400);
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO appointments (user_id, schedule_id, child_name, child_oms, child_birth_year, status)
        VALUES (?, ?, ?, ?, ?, 'booked')
    ");
    $stmt->execute([$_SESSION['user_id'], $schedule_id, $child_name, $child_oms, $child_year]);

    $stmt = $pdo->prepare("UPDATE schedule SET booked = booked + 1 WHERE id = ?");
    $stmt->execute([$schedule_id]);

    respond(['success' => true, 'message' => 'Запись создана']);
}

respond(['error' => 'Неверный запрос'], 400);
?>
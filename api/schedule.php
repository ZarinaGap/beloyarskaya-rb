<?php
// ============================================================
// Расписание врачей
// ============================================================

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Недельное раписание врача
if ($method === 'GET' && isset($_GET['doctor_id']) && !isset($_GET['date'])) {
    $doctor_id = (int)$_GET['doctor_id'];

    // Период: с понедельника текущей недели + 2 недели вперёд
    $monday = new DateTime();
    $dayOfWeek = $monday->format('N'); // 1=пн, 7=вс
    $monday->modify('-' . ($dayOfWeek - 1) . ' days');
    $sunday = (clone $monday)->modify('+20 days');

    $stmt = $pdo->prepare(
        "SELECT id, slot_date, time_start, time_end, total_places
         FROM schedule 
         WHERE doctor_id = ? AND slot_date BETWEEN ? AND ?
         ORDER BY slot_date"
    );
    $stmt->execute([$doctor_id, $monday->format('Y-m-d'), $sunday->format('Y-m-d')]);
    $slots = $stmt->fetchAll();

    // Подсчёт занятых мест для каждого слота
    foreach ($slots as &$slot) {
        $stmt2 = $pdo->prepare(
            "SELECT COUNT(*) as booked FROM appointments 
             WHERE schedule_id = ? AND status = 'записан'"
        );
        $stmt2->execute([$slot['id']]);
        $booked = $stmt2->fetchColumn();
        $slot['available_places'] = max(0, $slot['total_places'] - $booked);
    }

    respond([
        'slots' => $slots,
        'period' => [
            'from' => $monday->format('Y-m-d'),
            'to'   => $sunday->format('Y-m-d')
        ]
    ]);
}

// Слоты времени на конкретную дату
if ($method === 'GET' && isset($_GET['doctor_id']) && isset($_GET['date'])) {
    $doctor_id = (int)$_GET['doctor_id'];
    $date      = $_GET['date'];

    $stmt = $pdo->prepare(
        "SELECT id, time_start, time_end, total_places
         FROM schedule 
         WHERE doctor_id = ? AND slot_date = ?"
    );
    $stmt->execute([$doctor_id, $date]);
    $slot = $stmt->fetch();

    if (!$slot) {
        respond(['error' => 'Расписание не найдено'], 404);
    }

    // Подсчёт занятых мест
    $stmt2 = $pdo->prepare(
        "SELECT COUNT(*) as booked FROM appointments 
         WHERE schedule_id = ? AND status = 'записан'"
    );
    $stmt2->execute([$slot['id']]);
    $booked = $stmt2->fetchColumn();
    $available = max(0, $slot['total_places'] - $booked);

    // Генерация временных слотов с шагом 20 минут
    $times = [];
    $start = new DateTime($slot['time_start']);
    $end   = new DateTime($slot['time_end']);

    while ($start < $end) {
        $times[] = $start->format('H:i');
        $start->modify('+20 minutes');
    }

    respond([
        'slot' => $slot,
        'available_places' => $available,
        'times' => $times
    ]);
}

respond(['error' => 'Неверный запрос'], 400);
?>
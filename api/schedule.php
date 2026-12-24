<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Расписание на 14 дней (для карточек врачей)
if ($method === 'GET' && isset($_GET['doctor_id']) && !isset($_GET['date'])) {
    $doctor_id = (int)$_GET['doctor_id'];

    $monday = new DateTime();
    $dayOfWeek = $monday->format('N');
    $monday->modify('-' . ($dayOfWeek - 1) . ' days');
    $sunday = (clone $monday)->modify('+20 days');

    $stmt = $pdo->prepare(
    "SELECT slot_date,
            COUNT(*) AS slots_count,
            SUM(total_places) AS total_places,
            SUM(booked) AS booked
     FROM schedule 
     WHERE doctor_id = ? AND slot_date BETWEEN ? AND ?
     GROUP BY slot_date
     ORDER BY slot_date"
);
    $stmt->execute([$doctor_id, $monday->format('Y-m-d'), $sunday->format('Y-m-d')]);
    $slots = $stmt->fetchAll();

    foreach ($slots as &$slot) {
        $slot['available_places'] = max(0, $slot['total_places'] - $slot['booked']);
    }

    respond([
        'slots' => $slots,
        'period' => [
            'from' => $monday->format('Y-m-d'),
            'to'   => $sunday->format('Y-m-d')
        ]
    ]);
}

// Слоты на конкретную дату (для выбора времени)
if ($method === 'GET' && isset($_GET['doctor_id']) && isset($_GET['date'])) {
    $doctor_id = (int)$_GET['doctor_id'];
    $date      = $_GET['date'];

    $stmt = $pdo->prepare(
        "SELECT id, time_start, time_end, total_places, booked
         FROM schedule 
         WHERE doctor_id = ? AND slot_date = ?
         ORDER BY time_start"
    );
    $stmt->execute([$doctor_id, $date]);
    $daySlots = $stmt->fetchAll();

    if (!$daySlots) {
        respond(['error' => 'Расписание не найдено'], 404);
    }

    $times = [];
    foreach ($daySlots as $slot) {
        $free = max(0, $slot['total_places'] - $slot['booked']);
        $times[] = [
            'schedule_id' => $slot['id'],
            'time' => (new DateTime($slot['time_start']))->format('H:i'),
            'free' => $free
        ];
    }

    respond([
        'times' => $times,
        'available_places' => array_sum(array_column($times, 'free'))
    ]);
}

respond(['error' => 'Неверный запрос'], 400);
?>
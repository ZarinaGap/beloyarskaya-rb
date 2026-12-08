<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? 'patient') !== 'doctor') {
    respond(['error' => 'Доступ запрещён'], 403);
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

respond(['appointments' => $appointments]);
?>
<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'register') {
    $input = json_decode(file_get_contents('php://input'), true);

    $full_name  = trim($input['full_name']  ?? '');
    $birth_date = trim($input['birth_date'] ?? '');
    $oms        = trim($input['oms_number'] ?? '');
    $phone      = trim($input['phone']      ?? '');
    $email      = trim($input['email']      ?? '');
    $password   = $input['password']        ?? '';

    if (!$full_name || !$birth_date || !$oms || !$phone || !$email || !$password) {
        respond(['error' => 'Все поля обязательны'], 400);
    }

    if (!preg_match('/^[А-Яа-яЁё\s\-]+$/u', $full_name)) {
        respond(['error' => 'ФИО должно содержать только буквы кириллицы'], 400);
    }

    if (!preg_match('/^\d{16}$/', $oms)) {
        respond(['error' => 'Полис ОМС должен содержать ровно 16 цифр'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(['error' => 'Некорректный email'], 400);
    }

    if (strlen($password) < 6) {
        respond(['error' => 'Пароль должен содержать минимум 6 символов'], 400);
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE oms_number = ? OR email = ?");
    $stmt->execute([$oms, $email]);
    if ($stmt->fetch()) {
        respond(['error' => 'Пользователь с таким полисом или email уже существует'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO users (full_name, birth_date, oms_number, phone, email, password_hash, role) 
         VALUES (?, ?, ?, ?, ?, ?, 'patient')"
    );
    $stmt->execute([$full_name, $birth_date, $oms, $phone, $email, $hash]);

    $_SESSION['user_id']   = $pdo->lastInsertId();
    $_SESSION['user_name'] = $full_name;
    $_SESSION['user_role'] = 'patient';
    $_SESSION['user_doctor_id'] = null;

    respond([
        'success' => true,
        'user' => [
            'id'        => $_SESSION['user_id'],
            'full_name' => $full_name,
            'role'      => 'patient',
            'doctor_id' => null
        ]
    ], 201);
}

if ($method === 'POST' && $action === 'login') {
    $input = json_decode(file_get_contents('php://input'), true);

    $login    = trim($input['login']    ?? '');
    $password = $input['password']      ?? '';

    if (!$login || !$password) {
        respond(['error' => 'Заполните все поля'], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT id, full_name, password_hash, role, doctor_id FROM users 
         WHERE oms_number = ? OR email = ?"
    );
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['error' => 'Неверный логин или пароль'], 401);
    }

    $_SESSION['user_id']        = $user['id'];
    $_SESSION['user_name']      = $user['full_name'];
    $_SESSION['user_role']      = $user['role'] ?? 'patient';
    $_SESSION['user_doctor_id'] = $user['doctor_id'] ?? null;

    respond([
        'success' => true,
        'user' => [
            'id'        => $user['id'],
            'full_name' => $user['full_name'],
            'role'      => $user['role'] ?? 'patient',
            'doctor_id' => $user['doctor_id'] ?? null
        ]
    ]);
}

if ($method === 'POST' && $action === 'logout') {
    session_destroy();
    respond(['success' => true]);
}

if ($method === 'GET' && $action === 'check') {
    if (isset($_SESSION['user_id'])) {
        respond([
            'logged_in' => true,
            'user' => [
                'id'        => $_SESSION['user_id'],
                'full_name' => $_SESSION['user_name'],
                'role'      => $_SESSION['user_role'] ?? 'patient',
                'doctor_id' => $_SESSION['user_doctor_id'] ?? null
            ]
        ]);
    } else {
        respond(['logged_in' => false]);
    }
}

respond(['error' => 'Неизвестное действие'], 400);
?>
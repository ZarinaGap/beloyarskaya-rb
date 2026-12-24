<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $full_name = trim($data['full_name'] ?? '');
    $birth_date = $data['birth_date'] ?? null;
    $oms = trim($data['oms_number'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if (!$full_name || !$oms || !$password) {
        respond(['error' => 'Заполните обязательные поля'], 400);
        return;
    }
    if (!preg_match('/^[А-Яа-яЁё\s\-]+$/u', $full_name)) {
        respond(['error' => 'ФИО — только кириллица'], 400);
        return;
    }
    if (!preg_match('/^\d{16}$/', $oms)) {
        respond(['error' => 'Полис ОМС — ровно 16 цифр'], 400);
        return;
    }
    if (strlen($password) < 6) {
        respond(['error' => 'Пароль минимум 6 символов'], 400);
        return;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE oms_number = ?");
    $stmt->execute([$oms]);
    if ($stmt->fetch()) {
        respond(['error' => 'Этот полис уже зарегистрирован'], 400);
        return;  
    }
    
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, birth_date, oms_number, phone, email, password_hash, role)
        VALUES (?, ?, ?, ?, ?, ?, 'patient')
    ");
    $stmt->execute([$full_name, $birth_date ?: null, $oms, $phone, $email ?: null, $hash]);
    
    respond(['success' => true, 'message' => 'Регистрация успешна']);
    return;  
}

// 
if ($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $login = trim($data['login'] ?? ''); 
    $password = $data['password'] ?? '';
    
    if (!$login || !$password) {
        respond(['error' => 'Заполните все поля'], 400);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE oms_number = ? AND role = 'patient'");
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'doctor'");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
    }
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['error' => 'Неверный логин или пароль'], 401);
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    
    if ($user['role'] === 'doctor') {
        $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $doctor = $stmt->fetch();
        if ($doctor) {
            $_SESSION['doctor_id'] = (int)$doctor['id'];
        } else {
            respond(['error' => 'Врач не найден в базе'], 500);
        }
    }
    
    respond([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'doctor_id' => $_SESSION['doctor_id'] ?? null
        ]
    ]);
}

if ($action === 'check') {
    if (isset($_SESSION['user_id'])) {
        respond([
            'logged_in' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'full_name' => $_SESSION['full_name'] ?? '',
                'role' => $_SESSION['role'] ?? '',
                'doctor_id' => $_SESSION['doctor_id'] ?? null
            ]
        ]);
    } else {
        respond(['logged_in' => false]);
    }
}

if ($action === 'logout') {
    session_destroy();
    respond(['success' => true]);
}

respond(['error' => 'Неверный запрос'], 400);
?>
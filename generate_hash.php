<?php
// Сгенерируем хеш для пароля test12345
$password = 'test12345';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "Пароль: $password\n";
echo "Хеш: $hash\n";
?>
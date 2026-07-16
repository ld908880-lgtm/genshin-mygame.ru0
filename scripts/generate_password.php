<?php
/* Скрипт для генерации хеша пароля * Использование: php generate_password.php ваш_пароль */

// if ($argc < 2) {
// echo "Использование: php generate_password.php <пароль>\n";
// exit(1);
// }
// $password = $argv[1];
// $hash = password_hash($password, PASSWORD_DEFAULT);
// echo "Пароль: {$password}\n";
// echo "Хеш: {$hash}\n";
// echo "\nSQL для обновления пароля:\n";
// echo "UPDATE users SET password = '{$hash}' WHERE username = 'admin';\n";


$password = 'admin123'; // ← ЗАМЕНИТЕ НА СВОЙ ПАРОЛЬ!
echo password_hash($password, PASSWORD_DEFAULT);
// Скопируйте вывод в INSERT users (поле password_hash)
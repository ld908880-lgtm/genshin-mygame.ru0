<?php
// Настройки подключения к MySQL
define('DB_HOST', 'localhost');
define('DB_NAME', 'genshin_mygame');
define('DB_USER', 'root');           // замените на вашего пользователя
define('DB_PASS', '');               // замените на ваш пароль
define('DB_CHARSET', 'utf8mb4');

/**
 * Возвращает объект PDO для работы с БД
 */
function getDB(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'DB connection failed']));
        }
    }
    
    return $pdo;
}
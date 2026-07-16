<?php
// Подключаем ваш существующий конфиг БД
require_once __DIR__ . '/../api/config.php';

/*================================================================================*/
/*  АВТООПРЕДЕЛЕНИЕ БАЗОВОГО ПУТИ                                                  */
/*================================================================================*/
// Определяем путь к корню проекта автоматически
// Работает и для localhost/genshin-mygame.ru, и для корневого домена
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath  = preg_replace('#/admin(/.*)?$#', '', $scriptDir);

define('BASE_PATH',  $basePath);                    // например, '/genshin-mygame.ru'
define('ADMIN_PATH', BASE_PATH . '/admin');          // например, '/genshin-mygame.ru/admin'
define('SITE_URL',   BASE_PATH);                     // URL сайта (для ссылок "Открыть сайт")

/*================================================================================*/
/*  НАСТРОЙКИ ЗАГРУЗКИ ФАЙЛОВ                                                      */
/*================================================================================*/
define('UPLOAD_PATH', __DIR__ . '/../uploads');
define('UPLOAD_URL',  BASE_PATH . '/uploads');

/*================================================================================*/
/*  СЕССИЯ И АВТОРИЗАЦИЯ                                                           */
/*================================================================================*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireAuth(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . adminUrl('login.php'));
        exit;
    }
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'login' => $_SESSION['user_login'],
        'name'  => $_SESSION['user_name'],
        'role'  => $_SESSION['user_role'],
    ];
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function adminUrl(string $path = ''): string {
    return ADMIN_PATH . '/' . ltrim($path, '/');
}

function siteUrl(string $path = ''): string {
    return SITE_URL . '/' . ltrim($path, '/');
}

/*================================================================================*/
/*  FLASH-СООБЩЕНИЯ                                                                */
/*================================================================================*/
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
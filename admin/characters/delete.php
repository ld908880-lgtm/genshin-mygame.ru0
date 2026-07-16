<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlash('danger', 'Некорректный ID персонажа');
    header('Location: ' . adminUrl('characters/'));
    exit;
}

try {
    $pdo = getDB();
    
    // Сначала получаем путь к картинке, чтобы удалить файл с диска
    $stmt = $pdo->prepare("SELECT icon_path FROM characters WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $char = $stmt->fetch();

    // Удаляем запись из БД
    $stmt = $pdo->prepare("DELETE FROM characters WHERE id = ?");
    $stmt->execute([$_GET['id']]);

    // Удаляем файл с диска (если он есть и не является стандартной заглушкой)
    if ($char && $char['icon_path'] && strpos($char['icon_path'], 'default.png') === false) {
        $filePath = UPLOAD_PATH . '/' . ltrim($char['icon_path'], '/');
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    setFlash('success', 'Персонаж успешно удалён.');
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка при удалении: ' . $e->getMessage());
}

header('Location: ' . adminUrl('characters/'));
exit;
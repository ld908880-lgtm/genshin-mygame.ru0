<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlash('danger', 'Некорректный ID страницы');
    header('Location: ' . adminUrl('pages/'));
    exit;
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM pages WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    setFlash('success', 'Страница успешно удалена.');
} catch (Throwable $e) {
    // Если страница связана с чем-то еще (FOREIGN KEY), будет ошибка
    setFlash('danger', 'Ошибка при удалении: ' . $e->getMessage());
}

header('Location: ' . adminUrl('pages/'));
exit;
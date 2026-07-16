<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

try {
    $pdo = getDB();
    $pdo->prepare("DELETE FROM menu_items WHERE id = ?")->execute([$id]);
    setFlash('success', 'Пункт меню удалён.');
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('menu/'));
exit;
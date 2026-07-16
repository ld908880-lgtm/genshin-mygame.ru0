<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

try {
    $pdo = getDB();
    
    // Отвязываем все пункты меню от этой группы
    $pdo->prepare("UPDATE menu_items SET group_id = NULL WHERE group_id = ?")->execute([$id]);
    
    // Удаляем группу
    $pdo->prepare("DELETE FROM menu_groups WHERE id = ?")->execute([$id]);
    
    setFlash('success', 'Группа удалена.');
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('menu/groups.php'));
exit;
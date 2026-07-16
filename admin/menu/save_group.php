<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDB();
        
        $title = trim($_POST['title']);
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $pdo->prepare("INSERT INTO menu_groups (title, sort_order) VALUES (?, ?)")
            ->execute([$title, $sort_order]);
        
        setFlash('success', 'Группа добавлена!');
        
    } catch (Throwable $e) {
        setFlash('danger', 'Ошибка: ' . $e->getMessage());
    }
}

header('Location: ' . adminUrl('menu/groups.php'));
exit;
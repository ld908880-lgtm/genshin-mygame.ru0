<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('menu/'));
    exit;
}

try {
    $pdo = getDB();
    
    $id         = $_POST['id'] ?? null;
    $title      = trim($_POST['title']);
    $url        = trim($_POST['url']);
    $location   = $_POST['location'];
    $group_id   = (int)($_POST['group_id'] ?? 0);  // ← Добавляем получение group_id
    $parent_id  = (int)($_POST['parent_id'] ?? 0);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_visible = isset($_POST['is_visible']) ? 1 : 0;

    // Если group_id = 0, сохраняем NULL
    if ($group_id === 0) $group_id = null;
    if ($parent_id === 0) $parent_id = null;

    if ($id) {
        // UPDATE
        $sql = "UPDATE menu_items SET title=?, url=?, location=?, group_id=?, parent_id=?, sort_order=?, is_visible=? WHERE id=?";
        $pdo->prepare($sql)->execute([$title, $url, $location, $group_id, $parent_id, $sort_order, $is_visible, $id]);
        setFlash('success', 'Пункт меню обновлён!');
    } else {
        // INSERT
        $sql = "INSERT INTO menu_items (title, url, location, group_id, parent_id, sort_order, is_visible) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$title, $url, $location, $group_id, $parent_id, $sort_order, $is_visible]);
        setFlash('success', 'Пункт меню добавлен!');
    }

} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('menu/'));
exit;
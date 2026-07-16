<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('media/categories.php'));
    exit;
}

try {
    $pdo = getDB();
    
    $action = $_POST['action'] ?? 'add';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name']);
    $code = trim(strtolower($_POST['code']));
    $folder_name = trim($_POST['folder_name']);
    $description = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fas fa-folder');
    $parent_id = (int)($_POST['parent_id'] ?? 0);
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if ($parent_id === 0) $parent_id = null;
    
    // Формируем полный путь к папке
    $full_path = $folder_name;
    if ($parent_id) {
        $stmt = $pdo->prepare("SELECT full_path FROM media_categories WHERE id = ?");
        $stmt->execute([$parent_id]);
        $parent_path = $stmt->fetchColumn();
        if ($parent_path) {
            $full_path = $parent_path . '/' . $folder_name;
        }
    }
    
    // Создаём физическую папку
    $folderPath = __DIR__ . '/../../images/' . $full_path;
    if (!is_dir($folderPath)) {
        if (!mkdir($folderPath, 0755, true)) {
            throw new Exception('Не удалось создать папку: ' . $full_path);
        }
    }
    
    if ($action === 'add') {
        // Проверка уникальности кода
        $stmt = $pdo->prepare("SELECT id FROM media_categories WHERE code = ?");
        $stmt->execute([$code]);
        if ($stmt->fetch()) {
            throw new Exception('Категория с таким кодом уже существует');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO media_categories (name, code, folder_name, full_path, description, icon, parent_id, sort_order, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $code, $folder_name, $full_path, $description, $icon, $parent_id, $sort_order, $is_active]);
        
        setFlash('success', "Категория «{$name}» создана! Папка: images/{$full_path}");
        
    } else {
        // Обновление
        $stmt = $pdo->prepare("
            UPDATE media_categories 
            SET name = ?, code = ?, folder_name = ?, full_path = ?, description = ?, icon = ?, 
                parent_id = ?, sort_order = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $code, $folder_name, $full_path, $description, $icon, $parent_id, $sort_order, $is_active, $id]);
        
        setFlash('success', "Категория «{$name}» обновлена!");
    }
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('media/categories.php'));
exit;
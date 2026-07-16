<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlash('danger', 'Неверный ID категории');
    header('Location: ' . adminUrl('media/categories.php'));
    exit;
}

try {
    $pdo = getDB();
    
    // Получаем данные категории
    $stmt = $pdo->prepare("SELECT * FROM media_categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlash('danger', 'Категория не найдена');
        header('Location: ' . adminUrl('media/categories.php'));
        exit;
    }
    
    // Проверяем, есть ли подкатегории
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM media_categories WHERE parent_id = ?");
    $stmt->execute([$id]);
    $subcatCount = $stmt->fetchColumn();
    
    if ($subcatCount > 0) {
        setFlash('danger', 'Нельзя удалить категорию, у которой есть подкатегории. Сначала удалите подкатегории.');
        header('Location: ' . adminUrl('media/categories.php'));
        exit;
    }
    
    // Проверяем, есть ли файлы в этой категории
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM media WHERE category_id = ?");
    $stmt->execute([$id]);
    $fileCount = $stmt->fetchColumn();
    
    // Сбрасываем category_id у файлов (они останутся без категории)
    if ($fileCount > 0) {
        $stmt = $pdo->prepare("UPDATE media SET category_id = NULL WHERE category_id = ?");
        $stmt->execute([$id]);
    }
    
    // Удаляем физическую папку
    $folderPath = __DIR__ . '/../../images/' . $category['full_path'];
    if (is_dir($folderPath)) {
        deleteDirectory($folderPath);
    }
    
    // Удаляем запись из БД
    $stmt = $pdo->prepare("DELETE FROM media_categories WHERE id = ?");
    $stmt->execute([$id]);
    
    setFlash('success', "Категория «{$category['name']}» удалена." . 
        ($fileCount > 0 ? " {$fileCount} файлов потеряли привязку к категории." : '') .
        (is_dir($folderPath) ? " Папка не найдена на диске." : ''));
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('media/categories.php'));
exit;

/**
 * Рекурсивное удаление папки со всем содержимым
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $path = $dir . '/' . $item;
        
        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}
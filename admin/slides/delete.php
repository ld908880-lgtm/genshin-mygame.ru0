<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlash('danger', 'Некорректный ID слайда');
    header('Location: ' . adminUrl('slides/'));
    exit;
}

try {
    $pdo = getDB();
    
    // Получаем путь к изображению
    $stmt = $pdo->prepare("SELECT image_path FROM slides WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $slide = $stmt->fetch();

    // Удаляем запись из БД
    $stmt = $pdo->prepare("DELETE FROM slides WHERE id = ?");
    $stmt->execute([$_GET['id']]);

    // Удаляем файл изображения
    if ($slide && $slide['image_path']) {
        $filePath = UPLOAD_PATH . '/' . ltrim($slide['image_path'], '/');
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    setFlash('success', 'Слайд успешно удалён.');
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка при удалении: ' . $e->getMessage());
}

header('Location: ' . adminUrl('slides/'));
exit;
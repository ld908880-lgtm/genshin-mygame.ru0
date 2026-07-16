<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int) ($_GET['id'] ?? 0);

try {
    $pdo = getDB();

    // Получаем информацию о файле
    $stmt = $pdo->prepare("SELECT * FROM media WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch();

    if (!$file) {
        throw new Exception('Файл не найден');
    }

    // Удаляем файл с диска
    $filePath = __DIR__ . '/../../' . $file['path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    // Удаляем связи с тегами (явно, на случай если нет CASCADE)
    $stmt = $pdo->prepare("DELETE FROM media_tag_relations WHERE media_id = ?");
    $stmt->execute([$id]);

    // Удаляем запись из БД
    $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$id]);

    setFlash('success', 'Файл удалён');
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}
header('Location: ' . adminUrl('media/'));
exit;
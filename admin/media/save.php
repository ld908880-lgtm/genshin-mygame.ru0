<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('media/'));
    exit;
}
try {
    $pdo = getDB();
    $id = (int) $_POST['id'];
    $alt_text = trim($_POST['alt_text']);
    $category = $_POST['category'];
    $subcategory = trim($_POST['subcategory']);
    $tags = $_POST['tags'] ?? [];
    // Определяем category_id
    $category_id = null;

    if ($category) {
        if ($subcategory) {
            // Ищем подкатегорию
            $stmt = $pdo->prepare("
            SELECT child.id 
            FROM media_categories child
            INNER JOIN media_categories parent ON child.parent_id = parent.id
            WHERE LOWER(parent.code) = LOWER(?) 
                AND LOWER(child.code) = LOWER(?)
                AND parent.parent_id IS NULL
            LIMIT 1
        ");
            $stmt->execute([$category, $subcategory]);
            $category_id = $stmt->fetchColumn();
        }

        // Если подкатегория не найдена или не указана — берём корневую категорию
        if (!$category_id) {
            $stmt = $pdo->prepare("
            SELECT id 
            FROM media_categories 
            WHERE LOWER(code) = LOWER(?) 
                AND parent_id IS NULL
            LIMIT 1
        ");
            $stmt->execute([$category]);
            $category_id = $stmt->fetchColumn();
        }
    }

    // Обновляем метаданные файла (только alt_text и category_id)
    $stmt = $pdo->prepare("
    UPDATE media
    SET alt_text = ?, category_id = ?
    WHERE id = ?
");
    $stmt->execute([$alt_text, $category_id, $id]);

    // Обновляем теги
// Удаляем старые связи
    $stmt = $pdo->prepare("DELETE FROM media_tag_relations WHERE media_id = ?");
    $stmt->execute([$id]);

    // Добавляем новые связи
    if (!empty($tags)) {
        $stmt = $pdo->prepare("INSERT INTO media_tag_relations (media_id, tag_id) VALUES (?, ?)");
        foreach ($tags as $tagId) {
            $stmt->execute([$id, (int) $tagId]);
        }
    }

    setFlash('success', 'Метаданные обновлены!');
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}
header('Location: ' . adminUrl('media/'));
exit;
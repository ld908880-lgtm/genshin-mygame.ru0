<?php
require_once __DIR__ . '/../../config.php';
requireAuth();
header('Content-Type: application/json');

try {
$pdo = getDB();
// Получаем параметры из запроса (с дефолтными значениями для обратной совместимости)
$categoryCode = $_GET['category'] ?? 'characters';
$subcategoryCode = $_GET['subcategory'] ?? 'icon';

// Валидация: коды должны быть непустыми строками
if (empty($categoryCode) || empty($subcategoryCode)) {
    http_response_code(400);
    echo json_encode(['error' => 'Параметры category и subcategory обязательны']);
    exit;
}

// Ищем подкатегорию по коду, с привязкой к родительской категории
$stmt = $pdo->prepare("
    SELECT m.id, m.filename, m.path, m.alt_text
    FROM media m
    INNER JOIN media_categories mc ON m.category_id = mc.id
    INNER JOIN media_categories parent ON mc.parent_id = parent.id
    WHERE LOWER(mc.code) = LOWER(?)
      AND LOWER(parent.code) = LOWER(?)
      AND parent.parent_id IS NULL
    ORDER BY m.filename ASC
");
$stmt->execute([$subcategoryCode, $categoryCode]);
$icons = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Возвращаем результат (даже если массив пустой)
echo json_encode($icons);
} catch (Throwable $e) {
http_response_code(500);
echo json_encode(['error' => $e->getMessage()]);
}
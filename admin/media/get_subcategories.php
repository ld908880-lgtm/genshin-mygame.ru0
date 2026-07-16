<?php
require_once __DIR__ . '/../config.php';
requireAuth();
header('Content-Type: application/json');

$category = $_GET['category'] ?? '';

try {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT id FROM media_categories
        WHERE LOWER(code) = LOWER(?) AND parent_id IS NULL AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$category]);
    $catId = $stmt->fetchColumn();
    
    $subcategories = [];
    if ($catId) {
        $stmt = $pdo->prepare("
            SELECT code, name
            FROM media_categories
            WHERE parent_id = ? AND is_active = 1
            ORDER BY sort_order ASC
        ");
        $stmt->execute([$catId]);
        $subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode($subcategories);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
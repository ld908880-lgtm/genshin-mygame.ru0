<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();
    
    $sql = "SELECT id, title, subtitle, image_path, image_mobile_path, link_url, sort_order 
            FROM slides 
            WHERE is_active = 1 
            ORDER BY sort_order ASC, id DESC";
    
    $stmt = $pdo->query($sql);
    $slides = $stmt->fetchAll();
    
    echo json_encode($slides, JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
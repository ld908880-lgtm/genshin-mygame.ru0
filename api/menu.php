<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');

require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();
    
    // Получаем группы меню для footer
    $groupsStmt = $pdo->query("
        SELECT id, title, sort_order 
        FROM menu_groups 
        WHERE is_visible = 1 AND location = 'footer'
        ORDER BY sort_order ASC
    ");
    $groups = $groupsStmt->fetchAll();
    
    // Получаем header-меню (без групп)
    $headerStmt = $pdo->query("
        SELECT id, title, url, parent_id, icon 
        FROM menu_items 
        WHERE is_visible = 1 AND location = 'header'
        ORDER BY sort_order ASC
    ");
    $header = $headerStmt->fetchAll();
    
    // Формируем footer с группами
    $footer = [];
    foreach ($groups as $group) {
        $itemsStmt = $pdo->prepare("
            SELECT id, title, url, icon 
            FROM menu_items 
            WHERE is_visible = 1 AND group_id = ?
            ORDER BY sort_order ASC
        ");
        $itemsStmt->execute([$group['id']]);
        $items = $itemsStmt->fetchAll();
        
        if (!empty($items)) {
            $footer[] = [
                'title' => $group['title'],
                'items' => $items
            ];
        }
    }
    
    echo json_encode([
        'header' => $header,
        'footer' => $footer
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
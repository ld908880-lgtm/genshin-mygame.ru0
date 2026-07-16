<?php
// Разрешаем запросы с любого домена (нужно, пока JS на чистом HTML)
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300'); // кэш на 5 минут

require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();
    
    $sql = "
        SELECT 
            c.name_ru        AS Name,
            c.name_en        AS Name_En,
            c.icon_path      AS Icon_Path, 
            r.stars          AS Star,
            c.sex            AS Sex,
            e.code           AS Element_Icon,
            reg.name_ru      AS Region,
            w.code           AS Weapon,
            m.name_ru        AS Model
        FROM characters c
        JOIN elements  e   ON c.element_id = e.id
        JOIN regions   reg ON c.region_id  = reg.id
        JOIN weapons   w   ON c.weapon_id  = w.id
        JOIN models    m   ON c.model_id   = m.id
        JOIN rarities  r   ON c.rarity_id  = r.id
        WHERE c.is_visible = 1
        ORDER BY c.name_ru ASC
    ";
    
    $stmt = $pdo->query($sql);
    $units = $stmt->fetchAll();
    
    // Приводим типы данных (Star должен быть числом, как в Google Sheets)
    foreach ($units as &$unit) {
        $unit['Star'] = (int)$unit['Star'];
    }
    unset($unit);
    
    // Отдаём JSON в том же формате, что и Google Sheets
    echo json_encode(['Units' => $units], JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
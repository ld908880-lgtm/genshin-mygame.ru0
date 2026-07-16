<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

$slug = $_GET['slug'] ?? '';

if ($slug === '' || !preg_match('/^[a-z0-9\-]+$/i', $slug)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid slug'], JSON_UNESCAPED_UNICODE));
}

try {
    $pdo = getDB();
    
    $sql = "
        SELECT 
            c.id, c.slug, c.name_ru AS Name, c.name_en AS Name_En,
            c.sex AS Sex, c.bio, c.description,
            c.icon_path AS Icon, c.full_image AS Image,
            e.code AS Element_Icon, e.name_ru AS Element_Name,
            reg.name_ru AS Region,
            w.code AS Weapon, w.name_ru AS Weapon_Name,
            m.name_ru AS Model,
            r.stars AS Star, r.name_ru AS Rarity_Name
        FROM characters c
        JOIN elements  e   ON c.element_id = e.id
        JOIN regions   reg ON c.region_id  = reg.id
        JOIN weapons   w   ON c.weapon_id  = w.id
        JOIN models    m   ON c.model_id   = m.id
        JOIN rarities  r   ON c.rarity_id  = r.id
        WHERE c.slug = :slug AND c.is_visible = 1
        LIMIT 1
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['slug' => $slug]);
    $character = $stmt->fetch();
    
    if (!$character) {
        http_response_code(404);
        die(json_encode(['error' => 'Character not found'], JSON_UNESCAPED_UNICODE));
    }
    
    $character['Star'] = (int)$character['Star'];
    
    echo json_encode($character, JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
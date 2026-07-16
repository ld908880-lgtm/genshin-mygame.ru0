<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('characters/'));
    exit;
}

try {
    $pdo = getDB();
    
    $id          = $_POST['id'] ?? null;
    $name_ru     = trim($_POST['name_ru'] ?? '');
    $name_en     = trim($_POST['name_en'] ?? '');
    $slug        = trim(strtolower($_POST['slug'] ?? ''));
    $element_id  = (int)($_POST['element_id'] ?? 0);
    $region_id   = (int)($_POST['region_id'] ?? 0);
    $weapon_id   = (int)($_POST['weapon_id'] ?? 0);
    $model_id    = (int)($_POST['model_id'] ?? 0);
    $rarity_id   = (int)($_POST['rarity_id'] ?? 0);
    $sex         = $_POST['sex'] ?? 'Муж';
    $bio         = trim($_POST['bio'] ?? '');
    $is_visible  = isset($_POST['is_visible']) ? 1 : 0;
    
    // === НОВОЕ: Получаем иконку из медиа-библиотеки ИЛИ из загруженного файла ===
    $icon_path = $_POST['icon_path'] ?? null; // Путь из медиа-библиотеки
    
    // Валидация slug
    if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
        throw new Exception('URL-адрес (slug) может содержать только латинские буквы, цифры и дефисы.');
    }
    
    // Проверка уникальности slug
    $stmt = $pdo->prepare("SELECT id FROM characters WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $id ?? 0]);
    if ($stmt->fetch()) {
        throw new Exception('Персонаж с таким URL-адресом (slug) уже существует.');
    }
    
    // === Обработка загрузки файла (имеет приоритет над выбором из библиотеки) ===
    if (isset($_FILES['icon']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = UPLOAD_PATH . '/characters/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileTmp  = $_FILES['icon']['tmp_name'];
        $fileName = $_FILES['icon']['name'];
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (!in_array($fileExt, ['jpg', 'jpeg', 'png'])) {
            throw new Exception('Разрешены только файлы JPG и PNG.');
        }
        
        $newFileName = $slug . '_icon.' . $fileExt;
        $destination = $uploadDir . $newFileName;
        
        if (move_uploaded_file($fileTmp, $destination)) {
            $icon_path = 'uploads/characters/' . $newFileName;
        } else {
            throw new Exception('Не удалось сохранить загруженный файл.');
        }
    }
    
    // Если иконка не выбрана ни из библиотеки, ни загружена — используем старую (при редактировании)
    if (empty($icon_path) && $id) {
        $oldStmt = $pdo->prepare("SELECT icon_path FROM characters WHERE id = ?");
        $oldStmt->execute([$id]);
        $oldRow = $oldStmt->fetch();
        if ($oldRow) {
            $icon_path = $oldRow['icon_path'];
        }
    }
    
    if ($id) {
        // UPDATE
        $sql = "UPDATE characters SET 
                    name_ru=?, name_en=?, slug=?, element_id=?, region_id=?, 
                    weapon_id=?, model_id=?, rarity_id=?, sex=?, bio=?, 
                    is_visible=?, icon_path=? 
                WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $name_ru, $name_en, $slug, $element_id, $region_id, 
            $weapon_id, $model_id, $rarity_id, $sex, $bio, 
            $is_visible, $icon_path, $id
        ]);
        setFlash('success', 'Персонаж успешно обновлён!');
    } else {
        // INSERT
        if (!$icon_path) {
            $icon_path = 'uploads/characters/default.png';
        }
        $sql = "INSERT INTO characters 
                    (name_ru, name_en, slug, element_id, region_id, weapon_id, 
                     model_id, rarity_id, sex, bio, is_visible, icon_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $name_ru, $name_en, $slug, $element_id, $region_id, 
            $weapon_id, $model_id, $rarity_id, $sex, $bio, 
            $is_visible, $icon_path
        ]);
        setFlash('success', 'Персонаж успешно добавлен!');
    }
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('characters/'));
exit;
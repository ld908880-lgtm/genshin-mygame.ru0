<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('dictionaries/'));
    exit;
}

try {
    $pdo = getDB();
    
    $dict_id = (int)$_POST['dict_id'];
    $item_id = (int)($_POST['item_id'] ?? 0);
    
    // Получаем информацию о справочнике
    $stmt = $pdo->prepare("SELECT * FROM dictionaries WHERE id = ?");
    $stmt->execute([$dict_id]);
    $dict = $stmt->fetch();
    
    if (!$dict) {
        throw new Exception('Справочник не найден');
    }
    
    // Получаем колонки таблицы
    $columns = $pdo->query("SHOW COLUMNS FROM `{$dict['table_name']}`")->fetchAll();
    $columns = array_filter($columns, fn($c) => $c['Field'] !== 'id');
    
    // Если редактируем — загружаем текущие данные (для fallback в generateFilename)
    $currentItem = [];
    if ($item_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM `{$dict['table_name']}` WHERE id = ?");
        $stmt->execute([$item_id]);
        $currentItem = $stmt->fetch() ?: [];
    }
    
    // Собираем данные из POST
    $data = [];
    foreach ($columns as $col) {
        $fieldName = $col['Field'];
        $isIconField = (stripos($fieldName, 'icon') !== false);
        
        // Проверяем, было ли загружено изображение для этого поля
        $uploadedIconPath = null;
        $fileInputName = 'icon_upload_' . $fieldName;
        
        if ($isIconField && isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
            // Передаем объединенные данные: приоритет у новых из POST, fallback на текущие
            $mergedData = array_merge($currentItem, $data);
            $uploadedIconPath = handleIconUpload($_FILES[$fileInputName], $dict['code'], $mergedData);
        }
        
        if ($uploadedIconPath !== null) {
            // Используем загруженный файл (путь сгенерирован по правилам)
            $data[$fieldName] = $uploadedIconPath;
        } elseif (isset($_POST[$fieldName])) {
            // Используем значение из POST (включая пустую строку — если админ очистил поле)
            $data[$fieldName] = $_POST[$fieldName];
        } elseif (stripos($col['Type'], 'tinyint(1)') !== false) {
            // Чекбокс не отмечен — сохраняем 0
            $data[$fieldName] = 0;
        } elseif (array_key_exists($fieldName, $currentItem)) {
            // При UPDATE сохраняем старое значение, если новое не пришло
            $data[$fieldName] = $currentItem[$fieldName];
        }
    }
    
    if ($item_id > 0) {
        // UPDATE
        $sets = [];
        $params = [];
        foreach ($data as $field => $value) {
            $sets[] = "`$field` = ?";
            $params[] = $value;
        }
        $params[] = $item_id;
        
        $sql = "UPDATE `{$dict['table_name']}` SET " . implode(', ', $sets) . " WHERE id = ?";
        $pdo->prepare($sql)->execute($params);
        
        setFlash('success', 'Запись обновлена!');
    } else {
        // INSERT
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO `{$dict['table_name']}` (`" . implode('`, `', $fields) . "`) 
                VALUES (" . implode(', ', $placeholders) . ")";
        $pdo->prepare($sql)->execute(array_values($data));
        
        setFlash('success', 'Запись добавлена!');
    }
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('dictionaries/view.php?id=' . $dict_id));
exit;

/*================================================================================*/
/*  ФУНКЦИИ ЗАГРУЗКИ И ИМЕНОВАНИЯ ФАЙЛОВ                                          */
/*================================================================================*/

/**
 * Загрузка иконки с правильным именованием согласно правилам проекта
 * Для справочников файлы перезаписываются при совпадении имени
 * 
 * @param array  $file     Данные из $_FILES
 * @param string $dictCode Код справочника (elements, characters, slides и т.д.)
 * @param array  $itemData Данные элемента (code, name_en, name_ru, id, color и т.д.)
 * @return string Относительный путь к файлу
 */
function handleIconUpload($file, $dictCode, $itemData = []) {
    // Определяем базовую директорию в зависимости от справочника
    $uploadDir = __DIR__ . '/../../images/';
    
    switch ($dictCode) {
        case 'elements':
            $uploadDir .= 'dictionaries/elements/';
            break;
        case 'regions':
            $uploadDir .= 'dictionaries/regions/';
            break;
        case 'weapons':
            $uploadDir .= 'dictionaries/weapons/';
            break;
        case 'models':
            $uploadDir .= 'dictionaries/models/';
            break;
        case 'rarities':
            $uploadDir .= 'dictionaries/rarities/';
            break;
        case 'characters':
            $uploadDir .= 'characters/icon/';
            break;
        case 'party_setup':
            $uploadDir .= 'characters/party_setup/';
            break;
        case 'slides':
            $uploadDir .= 'slides/';
            break;
        case 'emblems':
            $uploadDir .= 'dictionaries/regions/';
            break;
        default:
            // Для пользовательских справочников
            $uploadDir .= 'dictionaries/' . $dictCode . '/';
    }
    
    // Создаем директорию, если не существует
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Проверяем тип файла
    $allowedExts = ['png', 'jpg', 'jpeg', 'svg', 'gif'];
    if (!in_array($fileExt, $allowedExts, true)) {
        throw new Exception('Недопустимый формат файла. Разрешены: PNG, JPG, SVG, GIF');
    }
    
    // Проверяем размер файла (макс. 5 МБ)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('Размер файла не должен превышать 5 МБ.');
    }
    
    // Генерируем правильное имя файла по правилам проекта
    $newFileName = generateFilename($dictCode, $itemData, $fileExt);
    
    $destination = $uploadDir . $newFileName;
    
    // ПЕРЕЗАПИСЫВАЕМ файл, если он уже существует (без добавления суффикса)
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Возвращаем относительный путь согласно структуре
        switch ($dictCode) {
            case 'elements':
                return 'images/dictionaries/elements/' . $newFileName;
            case 'regions':
                return 'images/dictionaries/regions/' . $newFileName;
            case 'weapons':
                return 'images/dictionaries/weapons/' . $newFileName;
            case 'models':
                return 'images/dictionaries/models/' . $newFileName;
            case 'rarities':
                return 'images/dictionaries/rarities/' . $newFileName;
            case 'characters':
                return 'images/characters/icon/' . $newFileName;
            case 'party_setup':
                return 'images/characters/party_setup/' . $newFileName;
            case 'slides':
                return 'images/slides/' . $newFileName;
            case 'emblems':
                return 'images/dictionaries/regions/' . $newFileName;
            default:
                return 'images/dictionaries/' . $dictCode . '/' . $newFileName;
        }
    } else {
        throw new Exception('Не удалось сохранить загруженный файл.');
    }
}

/**
 * Генерация имени файла согласно правилам проекта:
 * 1. Element_{Code}.png
 * 2. {Name_En}_Icon.png
 * 3. Party_Setup_{Name_En}.gif
 * 4. Emblem_{Code}_{color}.png
 * 5. slide_{id}_desktop.{ext} / slide_{id}_mobile.{ext}
 * 
 * Дополнительные правила для других справочников:
 * - Region_{Code}.png
 * - Weapon_{Code}.png
 * - Model_{Code}.png
 * - Rarity_{Code}.png
 */
function generateFilename($dictCode, $itemData, $extension) {
    $code     = cleanString($itemData['code']     ?? '');
    $nameEn   = cleanString($itemData['name_en']  ?? '');
    $nameRu   = $itemData['name_ru']              ?? '';
    $id       = $itemData['id']                   ?? '';
    $color    = cleanString($itemData['color']    ?? 'default');
    $device   = cleanString($itemData['device_type'] ?? 'desktop');
    
    switch ($dictCode) {
        // Правило 1: Element_{Code}.png
        case 'elements':
            if (!empty($code)) {
                return 'Element_' . ucfirst($code) . '.' . $extension;
            }
            if (!empty($nameEn)) {
                return 'Element_' . ucfirst($nameEn) . '.' . $extension;
            }
            return 'Element_' . transliterate($nameRu) . '.' . $extension;
        
        // Правило 2: {Name_En}_Icon.png
        case 'characters':
            if (!empty($nameEn)) {
                return $nameEn . '_Icon.' . $extension;
            }
            return transliterate($nameRu) . '_Icon.' . $extension;
        
        // Правило 3: Party_Setup_{Name_En}.gif
        case 'party_setup':
            if (!empty($nameEn)) {
                return 'Party_Setup_' . $nameEn . '.' . $extension;
            }
            return 'Party_Setup_' . transliterate($nameRu) . '.' . $extension;
        
        // Правило 4: Emblem_{Code}_{color}.png
        case 'emblems':
            if (!empty($code)) {
                return 'Emblem_' . ucfirst($code) . '_' . $color . '.' . $extension;
            }
            return 'Emblem_' . transliterate($nameRu) . '_' . $color . '.' . $extension;
        
        // Правило 5: slide_{id}_desktop.{ext} / slide_{id}_mobile.{ext}
        case 'slides':
            $deviceType = in_array($device, ['desktop', 'mobile'], true) ? $device : 'desktop';
            if (!empty($id)) {
                return 'slide_' . $id . '_' . $deviceType . '.' . $extension;
            }
            return 'slide_' . uniqid() . '_' . $deviceType . '.' . $extension;
        
        // Дополнительные правила для стандартных справочников
        case 'regions':
            if (!empty($code)) {
                return 'Emblem_' . ucfirst($code) . '.' . $extension;
            }
            return 'Emblem_' . transliterate($nameRu) . '.' . $extension;
        
        case 'weapons':
            if (!empty($code)) {
                return ucfirst($code) . '_icon.' . $extension;
            }
            return transliterate($nameRu) . '_icon.' . $extension;
        
        case 'models':
            if (!empty($code)) {
                return 'size_' . ucfirst($code) . '.' . $extension;
            }
            return 'size_' . transliterate($nameRu) . '.' . $extension;
        
        case 'rarities':
            if (!empty($code)) {
                return 'Rarity_' . $code . '.' . $extension;
            }
            return 'Rarity_' . transliterate($nameRu) . '.' . $extension;
        
        // Для пользовательских справочников
        default:
            if (!empty($code)) {
                return ucfirst($dictCode) . '_' . ucfirst($code) . '.' . $extension;
            }
            if (!empty($nameEn)) {
                return ucfirst($dictCode) . '_' . $nameEn . '.' . $extension;
            }
            return ucfirst($dictCode) . '_' . transliterate($nameRu) . '.' . $extension;
    }
}

/**
 * Очистка строки от недопустимых символов (только латиница, цифры, дефис, подчеркивание)
 */
function cleanString($str) {
    $str = trim($str);
    $str = preg_replace('/[^a-zA-Z0-9_-]/', '', $str);
    return $str;
}

/**
 * Транслитерация русского текста в латиницу (fallback)
 */
function transliterate($text) {
    $text = mb_strtolower(trim($text), 'UTF-8');
    
    $converter = [
        'а' => 'a',   'б' => 'b',   'в' => 'v',    'г' => 'g',   'д' => 'd',   'е' => 'e',
        'ё' => 'yo',  'ж' => 'zh',  'з' => 'z',    'и' => 'i',   'й' => 'y',   'к' => 'k',
        'л' => 'l',   'м' => 'm',   'н' => 'n',    'о' => 'o',   'п' => 'p',   'р' => 'r',
        'с' => 's',   'т' => 't',   'у' => 'u',    'ф' => 'f',   'х' => 'h',   'ц' => 'ts',
        'ч' => 'ch',  'ш' => 'sh',  'щ' => 'sch',  'ъ' => '',    'ы' => 'y',   'ь' => '',
        'э' => 'e',   'ю' => 'yu',  'я' => 'ya',   ' ' => '_',
    ];
    
    $text = strtr($text, $converter);
    $text = preg_replace('/[^a-z0-9_-]/', '', $text);
    $text = preg_replace('/_+/', '_', $text);
    $text = trim($text, '_');
    
    return ucfirst($text) ?: 'Unknown';
}
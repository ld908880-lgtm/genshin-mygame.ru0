<?php
require_once __DIR__ . '/../config.php';
requireAuth();

try {
    $pdo = getDB();
    $imagesPath = __DIR__ . '/../../images';
    
    $added = [];
    $reactivated = [];
    $errors = [];
    $filesUpdated = 0;
    
    // === ШАГ 1: Сканируем все папки ===
    $allFolders = [];
    
    function scanFolders($basePath, $relativePath = '') {
        global $allFolders;
        $fullPath = $basePath . ($relativePath ? '/' . $relativePath : '');
        
        if (!is_dir($fullPath)) return;
        
        $items = scandir($fullPath);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            
            $itemPath = $fullPath . '/' . $item;
            $itemRelative = $relativePath ? $relativePath . '/' . $item : $item;
            
            if (is_dir($itemPath)) {
                $normalizedPath = strtolower($itemRelative);
                $allFolders[$normalizedPath] = [
                    'name' => $item,
                    'path' => $itemRelative,
                    'parent' => $relativePath ? strtolower($relativePath) : null
                ];
                scanFolders($basePath, $itemRelative);
            }
        }
    }
    
    scanFolders($imagesPath);
    
    // === ШАГ 2: Сортируем по глубине (сначала корневые) ===
    uksort($allFolders, function($a, $b) {
        return substr_count($a, '/') <=> substr_count($b, '/');
    });
    
    // === ШАГ 3: Загружаем существующие категории ===
    $dbCategories = $pdo->query("SELECT id, full_path, code, name, is_active FROM media_categories")->fetchAll();
    $dbByNormalizedPath = [];
    foreach ($dbCategories as $cat) {
        if ($cat['full_path']) {
            $dbByNormalizedPath[strtolower($cat['full_path'])] = $cat;
        }
    }
    
    // Кэш ID: normalized_path => id
    $idCache = [];
    foreach ($dbByNormalizedPath as $normPath => $cat) {
        $idCache[$normPath] = $cat['id'];
    }
    
    // === ШАГ 4: Создаём/реактивируем категории ===
    foreach ($allFolders as $normalizedPath => $folder) {
        if (isset($idCache[$normalizedPath])) {
            $existing = $dbByNormalizedPath[$normalizedPath];
            if (!$existing['is_active']) {
                $stmt = $pdo->prepare("UPDATE media_categories SET is_active = 1 WHERE id = ?");
                $stmt->execute([$existing['id']]);
                $reactivated[] = $existing['name'] . ' (' . $existing['full_path'] . ')';
            }
            continue;
        }
        
        try {
            $parentId = null;
            if ($folder['parent'] && isset($idCache[$folder['parent']])) {
                $parentId = $idCache[$folder['parent']];
            }
            
            $code = strtolower(preg_replace('/[^a-z0-9_]/i', '_', $folder['name']));
            $code = preg_replace('/_+/', '_', $code);
            $code = trim($code, '_');
            
            $stmt = $pdo->prepare("SELECT id FROM media_categories WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                $code .= '_' . substr(md5($normalizedPath), 0, 4);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO media_categories (name, code, folder_name, full_path, parent_id, icon, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, 'fas fa-folder', 0, 1)
            ");
            $stmt->execute([
                ucfirst(str_replace('_', ' ', $folder['name'])),
                $code,
                $folder['name'],
                $folder['path'],
                $parentId
            ]);
            
            $newId = $pdo->lastInsertId();
            $idCache[$normalizedPath] = $newId;
            $added[] = $folder['path'];
            
        } catch (Throwable $e) {
            $errors[] = "Ошибка добавления {$folder['path']}: " . $e->getMessage();
        }
    }
    
    // === ШАГ 5: ОБНОВЛЯЕМ category_id у файлов на основе их пути ===
    foreach ($idCache as $normalizedPath => $catId) {
        // Находим оригинальный путь категории
        $originalPath = null;
        foreach ($allFolders as $norm => $folder) {
            if ($norm === $normalizedPath) {
                $originalPath = $folder['path'];
                break;
            }
        }
        if (!$originalPath) {
            // Берём из БД
            foreach ($dbByNormalizedPath as $norm => $cat) {
                if ($norm === $normalizedPath) {
                    $originalPath = $cat['full_path'];
                    break;
                }
            }
        }
        
        if ($originalPath) {
            // Обновляем файлы, чей path начинается с images/{originalPath}/
            $stmt = $pdo->prepare("
                UPDATE media 
                SET category_id = ? 
                WHERE path LIKE ? AND (category_id IS NULL OR category_id = 0)
            ");
            $stmt->execute([$catId, 'images/' . $originalPath . '/%']);
            $filesUpdated += $stmt->rowCount();
        }
    }
    
    // === Отчёт ===
    $messages = [];
    $messages[] = "✅ Синхронизация завершена!";
    $messages[] = "📁 Добавлено категорий: <strong>" . count($added) . "</strong>";
    $messages[] = "️ Реактивировано: <strong>" . count($reactivated) . "</strong>";
    $messages[] = "🔗 Обновлено category_id у файлов: <strong>{$filesUpdated}</strong>";
    
    setFlash('success', implode('<br>', $messages));
    
    if (!empty($added)) {
        setFlash('info', 'Новые: ' . implode(', ', $added));
    }
    if (!empty($reactivated)) {
        setFlash('warning', 'Реактивированы: ' . implode(', ', $reactivated));
    }
    if (!empty($errors)) {
        setFlash('danger', 'Ошибки: ' . implode('<br>', $errors));
    }
    
} catch (Throwable $e) {
    setFlash('danger', 'Критическая ошибка: ' . $e->getMessage());
}

header('Location: ' . adminUrl('media/categories.php'));
exit;
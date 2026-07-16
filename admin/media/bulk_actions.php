<?php
require_once __DIR__ . '/../config.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . adminUrl('media/'));
    exit;
}
try {
    $pdo = getDB();
    $action = $_POST['bulk_action'] ?? '';
    $fileIds = $_POST['file_ids'] ?? [];

    if (empty($fileIds)) {
        setFlash('warning', 'Не выбраны файлы');
        header('Location: ' . adminUrl('media/'));
        exit;
    }

    $fileIds = array_map('intval', $fileIds);
    $placeholders = implode(',', array_fill(0, count($fileIds), '?'));

    switch ($action) {
        case 'delete':
            // Массовое удаление
            $deletedCount = 0;
            $errors = [];

            $stmt = $pdo->prepare("SELECT id, path FROM media WHERE id IN ($placeholders)");
            $stmt->execute($fileIds);
            $files = $stmt->fetchAll();

            foreach ($files as $file) {
                // Удаляем файл с диска
                $filePath = __DIR__ . '/../../' . $file['path'];
                if (file_exists($filePath)) {
                    if (!unlink($filePath)) {
                        $errors[] = "Не удалось удалить файл: {$file['path']}";
                        continue;
                    }
                }

                // Удаляем из БД
                $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$file['id']]);
                $deletedCount++;
            }

            setFlash('success', "Удалено файлов: <strong>{$deletedCount}</strong>" .
                (!empty($errors) ? '<br>Ошибки: ' . implode('<br>', $errors) : ''));
            break;

        case 'move_category':
            // Перемещение в другую категорию
            $newCategory = $_POST['new_category'] ?? '';

            if (empty($newCategory)) {
                setFlash('warning', 'Не выбрана категория');
                header('Location: ' . adminUrl('media/'));
                exit;
            }

            // Находим category_id
            $stmt = $pdo->prepare("
            SELECT id FROM media_categories 
            WHERE LOWER(code) = LOWER(?) AND parent_id IS NULL 
            LIMIT 1
        ");
            $stmt->execute([$newCategory]);
            $categoryId = $stmt->fetchColumn();

            if (!$categoryId) {
                setFlash('danger', 'Категория не найдена');
                header('Location: ' . adminUrl('media/'));
                exit;
            }

            // Обновляем файлы
            $stmt = $pdo->prepare("
            UPDATE media 
            SET category_id = ? 
            WHERE id IN ($placeholders)
        ");
            $params = array_merge([$categoryId], $fileIds);
            $stmt->execute($params);

            $updatedCount = $stmt->rowCount();
            setFlash('success', "Перемещено файлов: <strong>{$updatedCount}</strong>");
            break;

        case 'set_alt':
            // Установка ALT текста
            $altText = trim($_POST['alt_text'] ?? '');

            if ($altText === '') {
                setFlash('warning', 'Введите текст описания');
                header('Location: ' . adminUrl('media/'));
                exit;
            }

            $stmt = $pdo->prepare("
            UPDATE media 
            SET alt_text = ? 
            WHERE id IN ($placeholders)
        ");
            $params = array_merge([$altText], $fileIds);
            $stmt->execute($params);

            $updatedCount = $stmt->rowCount();
            setFlash('success', "Обновлён ALT текст у <strong>{$updatedCount}</strong> файлов");
            break;

        case 'clear_alt':
            // Очистка ALT текста
            $stmt = $pdo->prepare("
            UPDATE media 
            SET alt_text = NULL 
            WHERE id IN ($placeholders)
        ");
            $stmt->execute($fileIds);

            $updatedCount = $stmt->rowCount();
            setFlash('success', "Очищен ALT текст у <strong>{$updatedCount}</strong> файлов");
            break;

        default:
            setFlash('warning', 'Неизвестное действие');
    }
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
}
// Возвращаемся назад с сохранением фильтров
$referer = $_SERVER['HTTP_REFERER'] ?? adminUrl('media/');
header('Location: ' . $referer);
exit;
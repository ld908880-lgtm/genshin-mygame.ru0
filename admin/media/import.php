<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Импорт файлов';

try {
    $pdo = getDB();
    $pdo->query("SELECT COUNT(*) FROM media");
    $tableExists = true;
} catch (Throwable $e) {
    $sql = "CREATE TABLE IF NOT EXISTS media (
id INT AUTO_INCREMENT PRIMARY KEY,
filename VARCHAR(255) NOT NULL,
path VARCHAR(500) NOT NULL,
mime_type VARCHAR(100) NOT NULL,
size INT NOT NULL,
alt_text VARCHAR(255) DEFAULT NULL,
category_id INT DEFAULT NULL,
uploaded_by INT DEFAULT NULL,
uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
INDEX idx_category_id (category_id),
INDEX idx_uploaded_at (uploaded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    $tableExists = true;
}
// Обработка импорта
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $baseDir = __DIR__ . '/../../images/';
        $importedCount = 0;
        $skippedCount = 0;
        $categoriesCreated = 0;
        // Кэш созданных категорий: normalized_path => id
        $categoryCache = [];

        // Предзагружаем существующие категории
        $existingCats = $pdo->query("SELECT id, full_path, code FROM media_categories")->fetchAll();
        foreach ($existingCats as $cat) {
            if ($cat['full_path']) {
                $categoryCache[strtolower($cat['full_path'])] = $cat['id'];
            }
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if (!$file->isFile())
                continue;

            $filePath = $file->getPathname();
            $relativePath = str_replace(__DIR__ . '/../../', '', $filePath);
            $relativePath = str_replace('\\', '/', $relativePath);

            // Проверяем, есть ли уже файл в БД
            $stmt = $pdo->prepare("SELECT id FROM media WHERE path = ?");
            $stmt->execute([$relativePath]);
            if ($stmt->fetch()) {
                $skippedCount++;
                continue;
            }

            // Определяем путь папки файла
            $dirPath = dirname($relativePath); // например: images/Characters/Icon
            $pathParts = explode('/', str_replace('images/', '', $dirPath));

            // === СОЗДАЁМ КАТЕГОРИИ В media_categories ===
            $catId = null;

            // Проходим по всем уровням вложенности папок
            $currentPath = '';
            $parentId = null;
            foreach ($pathParts as $part) {
                $currentPath = $currentPath ? $currentPath . '/' . $part : $part;
                $normalizedPath = strtolower($currentPath);

                if (isset($categoryCache[$normalizedPath])) {
                    // Категория уже есть в БД
                    $parentId = $categoryCache[$normalizedPath];
                    if ($part === end($pathParts)) {
                        $catId = $parentId;
                    }
                    continue;
                }

                // Создаём новую категорию
                $code = strtolower(preg_replace('/[^a-z0-9_]/i', '_', $part));
                $code = preg_replace('/_+/', '_', $code);
                $code = trim($code, '_');

                // Проверяем уникальность кода
                $stmt = $pdo->prepare("SELECT id FROM media_categories WHERE code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetch()) {
                    $code .= '_' . substr(md5($currentPath), 0, 4);
                }

                $stmt = $pdo->prepare("
                INSERT INTO media_categories (name, code, folder_name, full_path, parent_id, icon, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, 'fas fa-folder', 0, 1)
            ");
                $stmt->execute([
                    ucfirst(str_replace('_', ' ', $part)),
                    $code,
                    $part,
                    $currentPath,
                    $parentId
                ]);
                $newId = $pdo->lastInsertId();
                $categoryCache[$normalizedPath] = $newId;
                $parentId = $newId;

                if ($part === end($pathParts)) {
                    $catId = $newId;
                }

                $categoriesCreated++;
            }

            // Получаем информацию о файле
            $filename = $file->getFilename();
            $size = $file->getSize();
            $mime = mime_content_type($filePath);

            // Сохраняем в БД (только category_id)
            $stmt = $pdo->prepare("
            INSERT INTO media (filename, path, mime_type, size, category_id, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
            $stmt->execute([
                $filename,
                $relativePath,
                $mime,
                $size,
                $catId,
                currentUser()['id']
            ]);

            $importedCount++;
        }

        setFlash(
            'success',
            "Импортировано файлов: <strong>{$importedCount}</strong><br>" .
            "Пропущено (уже в БД): <strong>{$skippedCount}</strong><br>" .
            "Создано категорий: <strong>{$categoriesCreated}</strong>"
        );

    } catch (Throwable $e) {
        setFlash('danger', 'Ошибка импорта: ' . $e->getMessage());
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-file-import"></i> Импорт файлов в медиа-библиотеку
            </h1>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                Эта функция просканирует папку <code>images/</code> и добавит все найденные файлы в базу данных.
                <strong>Автоматически создаст категории</strong> в разделе "Категории медиа" на основе структуры папок.
            </div>

            <form method="POST" action="">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-play"></i> Начать импорт
                </button>
                <a href="<?= adminUrl('media/') ?>" class="btn btn-secondary btn-lg">
                    <i class="fas fa-arrow-left"></i> Назад
                </a>
            </form>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
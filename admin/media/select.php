<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$category = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$selectedTag = $_GET['tag'] ?? '';
try {
    $pdo = getDB();
    // Все корневые категории для фильтра
    $rootCategories = $pdo->query("
    SELECT code, name
    FROM media_categories
    WHERE parent_id IS NULL AND is_active = 1
    ORDER BY sort_order ASC
")->fetchAll(PDO::FETCH_ASSOC);

    // Все теги для фильтра
    $allTags = $pdo->query("
    SELECT id, name, code
    FROM media_tags
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

    $sql = "
    SELECT m.*, mc.name AS category_name, parent.name AS parent_name
    FROM media m
    LEFT JOIN media_categories mc ON m.category_id = mc.id
    LEFT JOIN media_categories parent ON mc.parent_id = parent.id
    WHERE 1=1
";
    $params = [];

    if ($category !== 'all') {
        $stmt = $pdo->prepare("
        SELECT id FROM media_categories
        WHERE LOWER(code) = LOWER(?) AND parent_id IS NULL
        LIMIT 1
    ");
        $stmt->execute([$category]);
        $rootCatId = $stmt->fetchColumn();
        if ($rootCatId) {
            $sql .= " AND (mc.id = ? OR mc.parent_id = ?)";
            $params[] = $rootCatId;
            $params[] = $rootCatId;
        }
    }

    // Фильтр по тегу
    if ($selectedTag !== '') {
        $sql .= " AND m.id IN (
        SELECT mtr.media_id
        FROM media_tag_relations mtr
        INNER JOIN media_tags t ON mtr.tag_id = t.id
        WHERE t.code = ?
    )";
        $params[] = $selectedTag;
    }

    if ($search !== '') {
        $sql .= " AND (m.filename LIKE ? OR m.alt_text LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $sql .= " ORDER BY m.uploaded_at DESC LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $files = $stmt->fetchAll();
} catch (Throwable $e) {
    $files = [];
    $rootCategories = [];
    $allTags = [];
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выбор файла из медиа-библиотеки</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #1a1d29;
            color: #ccc;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            padding: 20px;
        }

        .media-item {
            background: #242734;
            border: 2px solid #2a2d3a;
            border-radius: 8px;
            padding: 10px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }

        .media-item:hover {
            border-color: #38a6c2;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(56, 166, 194, 0.3);
        }

        .media-item img {
            width: 100%;
            height: 120px;
            object-fit: contain;
            background: #1e1e28;
            border-radius: 4px;
            margin-bottom: 8px;
        }

        .media-item .filename {
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #888;
        }

        .filter-bar {
            background: #242734;
            padding: 15px;
            border-bottom: 1px solid #2a2d3a;
        }

        .tag-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #2a2d3a;
        }

        .tag-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .tag-badge.active {
            background: #38a6c2;
            color: #fff;
        }

        .tag-badge:not(.active) {
            background: #2a2d3a;
            color: #ccc;
        }

        .tag-badge:not(.active):hover {
            background: #38a6c2;
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="filter-bar">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0"><i class="fas fa-photo-video"></i> Выберите файл</h5>
                </div>
                <div class="col-md-6">
                    <form method="GET" action="" class="form-inline justify-content-end">
                        <input type="hidden" name="tag" value="<?= e($selectedTag) ?>">
                        <select name="category" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                            <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>Все категории</option>
                            <?php foreach ($rootCategories as $cat): ?>
                                <option value="<?= e($cat['code']) ?>" <?= $category === $cat['code'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="search" class="form-control form-control-sm mr-2"
                            placeholder="Поиск..." value="<?= e($search) ?>">
                        <button type="submit" class="btn btn-sm btn-primary">Применить</button>
                    </form>
                    <?php if (!empty($allTags)): ?>
                        <div class="tag-filter">
                            <a href="?category=<?= urlencode($category) ?>&search=<?= urlencode($search) ?>"
                                class="tag-badge <?= empty($selectedTag) ? 'active' : '' ?>">
                                Все теги
                            </a>
                            <?php foreach ($allTags as $tag): ?>
                                <a href="?category=<?= urlencode($category) ?>&search=<?= urlencode($search) ?>&tag=<?= urlencode($tag['code']) ?>"
                                    class="tag-badge <?= $selectedTag === $tag['code'] ? 'active' : '' ?>">
                                    <?= e($tag['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="media-grid">
        <?php if (empty($files)): ?>
            <p class="text-center text-muted w-100">Файлы не найдены</p>
        <?php else: ?>
            <?php foreach ($files as $file): ?>
                <div class="media-item" onclick="selectFile('<?= e($file['path']) ?>', '<?= e($file['filename']) ?>')">
                    <?php if (strpos($file['mime_type'], 'image') === 0): ?>
                        <img src="<?= siteUrl($file['path']) ?>" alt="<?= e($file['alt_text'] ?? $file['filename']) ?>">
                    <?php else: ?>
                        <div style="height: 120px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-file fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    <div class="filename" title="<?= e($file['filename']) ?>">
                        <?= e(mb_strimwidth($file['filename'], 0, 20, '...')) ?>
                    </div>
                    <small class="text-muted"><?= number_format($file['size'] / 1024, 1) ?> KB</small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function selectFile(path, filename) {
            if (window.opener && !window.opener.closed) {
                if (typeof window.opener.onMediaFileSelected === 'function') {
                    window.opener.onMediaFileSelected(path, filename);
                }
            }
            window.close();
        }
    </script>
</body>

</html>
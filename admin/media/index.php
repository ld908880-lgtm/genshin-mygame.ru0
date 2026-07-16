<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Медиа-библиотека';

// === ПАГИНАЦИЯ ===
$perPage = 24;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
// === ФИЛЬТРЫ ===
$category = $_GET['category'] ?? 'all';
$subcategory = $_GET['subcategory'] ?? 'all';
$altTextFilter = $_GET['alt_text_filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$selectedTag = $_GET['tag'] ?? '';
try {
    $pdo = getDB();
    // === БАЗОВЫЙ WHERE ===
    $where = "1=1";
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
            $where .= " AND (m.category_id = ? OR mc.parent_id = ?)";
            $params[] = $rootCatId;
            $params[] = $rootCatId;
        } else {
            $where .= " AND m.category_id IS NULL";
        }
    }

    if ($subcategory !== 'all') {
        $where .= " AND LOWER(mc.code) = LOWER(?)";
        $params[] = $subcategory;
    }

    if ($altTextFilter === 'filled') {
        $where .= " AND (m.alt_text IS NOT NULL AND m.alt_text != '')";
    } elseif ($altTextFilter === 'empty') {
        $where .= " AND (m.alt_text IS NULL OR m.alt_text = '')";
    }

    // Фильтр по тегу
    if ($selectedTag !== '') {
        $where .= " AND m.id IN (
        SELECT mtr.media_id 
        FROM media_tag_relations mtr 
        INNER JOIN media_tags t ON mtr.tag_id = t.id 
        WHERE t.code = ?
    )";
        $params[] = $selectedTag;
    }

    if ($search !== '') {
        $where .= " AND (m.filename LIKE ? OR m.alt_text LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    // === ОБЩЕЕ КОЛИЧЕСТВО ===
    $countSql = "SELECT COUNT(*) FROM media m LEFT JOIN media_categories mc ON m.category_id = mc.id WHERE {$where}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalFiles = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalFiles / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // === ВЫБОРКА ФАЙЛОВ ===
    $sql = "
    SELECT m.*,
           mc.name AS category_name,
           mc.code AS category_code,
           mc.icon AS category_icon,
           mc.parent_id,
           parent.name AS parent_name,
           parent.code AS parent_code,
           parent.icon AS parent_icon
    FROM media m
    LEFT JOIN media_categories mc ON m.category_id = mc.id
    LEFT JOIN media_categories parent ON mc.parent_id = parent.id
    WHERE {$where}
    ORDER BY m.uploaded_at DESC
    LIMIT {$perPage} OFFSET {$offset}
";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $files = $stmt->fetchAll();

    // === ТЕГИ ДЛЯ КАЖДОГО ФАЙЛА ===
    $fileTags = [];
    if (!empty($files)) {
        $fileIds = array_column($files, 'id');
        $placeholders = implode(',', array_fill(0, count($fileIds), '?'));
        $stmt = $pdo->prepare("
        SELECT mtr.media_id, t.name, t.code
        FROM media_tag_relations mtr
        INNER JOIN media_tags t ON mtr.tag_id = t.id
        WHERE mtr.media_id IN ($placeholders)
    ");
        $stmt->execute($fileIds);
        $tagResults = $stmt->fetchAll();

        foreach ($tagResults as $tag) {
            $fileTags[$tag['media_id']][] = $tag;
        }
    }

    // === СТАТИСТИКА ===
    $stats = $pdo->query("
    SELECT
        mc.code,
        mc.name,
        mc.icon,
        (
            SELECT COUNT(*)
            FROM media m
            WHERE m.category_id = mc.id
            OR m.category_id IN (
                SELECT id FROM media_categories
                WHERE parent_id = mc.id
            )
        ) as count
    FROM media_categories mc
    WHERE mc.parent_id IS NULL AND mc.is_active = 1
    ORDER BY mc.sort_order ASC, mc.name ASC
")->fetchAll();

    // === ВСЕ КАТЕГОРИИ ДЛЯ MASS MOVE ===
    $allCategoriesForMove = $pdo->query("
    SELECT code, name
    FROM media_categories
    WHERE parent_id IS NULL AND is_active = 1
    ORDER BY sort_order ASC
")->fetchAll();

    // === ВСЕ ТЕГИ ДЛЯ ФИЛЬТРА ===
    $allTagsForFilter = $pdo->query("
    SELECT id, name, code
    FROM media_tags
    ORDER BY name ASC
")->fetchAll();

    // === ПОДКАТЕГОРИИ ===
    $currentSubcategories = [];
    if ($category !== 'all') {
        $stmt = $pdo->prepare("
        SELECT id FROM media_categories
        WHERE LOWER(code) = LOWER(?) AND parent_id IS NULL AND is_active = 1
        LIMIT 1
    ");
        $stmt->execute([$category]);
        $catId = $stmt->fetchColumn();

        if ($catId) {
            $stmt = $pdo->prepare("
            SELECT code, name
            FROM media_categories
            WHERE parent_id = ? AND is_active = 1
            ORDER BY sort_order ASC
        ");
            $stmt->execute([$catId]);
            $currentSubcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    $files = [];
    $stats = [];
    $currentSubcategories = [];
    $totalFiles = 0;
    $totalPages = 1;
    $allCategoriesForMove = [];
    $allTagsForFilter = [];
    $fileTags = [];
}
function paginationUrl($newPage, $basePath)
{
    $params = $_GET;
    $params['page'] = $newPage;
    if ($newPage === 1) {
        unset($params['page']);
    }
    return $basePath . (empty($params) ? '' : '?' . http_build_query($params));
}
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-photo-video"></i> Медиа-библиотека
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('media/import.php') ?>" class="btn btn-info">
                        <i class="fas fa-file-import"></i> Импорт файлов
                    </a>
                    <a href="<?= adminUrl('media/upload.php') ?>" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Загрузить файл
                    </a>
                    <a href="<?= adminUrl('media/categories.php') ?>" class="btn btn-secondary">
                        <i class="fas fa-folder-tree"></i> Категории
                    </a>
                </div>
            </div>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <!-- Статистика -->
            <div class="row mb-3">
                <?php if (empty($stats)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Медиа-библиотека пуста.
                            <a href="<?= adminUrl('media/import.php') ?>" class="alert-link">Импортировать файлы</a> или
                            <a href="<?= adminUrl('media/upload.php') ?>" class="alert-link">загрузить новые</a>.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($stats as $stat): ?>
                        <div class="col-lg-2 col-md-4 col-6">
                            <a href="<?= adminUrl('media/?category=' . urlencode($stat['code'])) ?>"
                                class="text-decoration-none">
                                <div class="small-box"
                                    style="background: rgba(56,166,194,0.15); border: 1px solid #2a2d3a; border-radius: 5px; padding: 15px; text-align: center;">
                                    <h3 style="color: #38a6c2; margin: 0;"><?= $stat['count'] ?></h3>
                                    <p style="color: #ccc; margin: 5px 0 0;">
                                        <i class="<?= e($stat['icon'] ?? 'fas fa-folder') ?>"></i>
                                        <?= e($stat['name']) ?>
                                    </p>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Фильтры -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="" class="form-inline" id="filter-form">
                        <div class="form-group mr-2 mb-2">
                            <label class="mr-2 font-weight-bold">Категория:</label>
                            <select name="category" id="category-select" class="form-control form-control-sm"
                                onchange="loadSubcategories()">
                                <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>Все</option>
                                <?php foreach ($stats as $stat): ?>
                                    <option value="<?= e($stat['code']) ?>" <?= strtolower($category ?? '') === strtolower($stat['code']) ? 'selected' : '' ?>>
                                        <?= e($stat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mr-2 mb-2" id="subcategory-wrapper"
                            style="<?= empty($currentSubcategories) ? 'display:none;' : '' ?>">
                            <label class="mr-2 font-weight-bold">Подкатегория:</label>
                            <select name="subcategory" id="subcategory-select" class="form-control form-control-sm"
                                onchange="this.form.submit()">
                                <option value="all" <?= $subcategory === 'all' ? 'selected' : '' ?>>Все подкатегории
                                </option>
                                <?php foreach ($currentSubcategories as $sub): ?>
                                    <option value="<?= e($sub['code']) ?>" <?= strtolower($subcategory ?? '') === strtolower($sub['code']) ? 'selected' : '' ?>>
                                        <?= e($sub['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mr-2 mb-2">
                            <label class="mr-2 font-weight-bold">ALT текст:</label>
                            <select name="alt_text_filter" class="form-control form-control-sm"
                                onchange="this.form.submit()">
                                <option value="all" <?= $altTextFilter === 'all' ? 'selected' : '' ?>>Все</option>
                                <option value="filled" <?= $altTextFilter === 'filled' ? 'selected' : '' ?>>С описанием
                                </option>
                                <option value="empty" <?= $altTextFilter === 'empty' ? 'selected' : '' ?>>Без описания
                                </option>
                            </select>
                        </div>
                        <div class="form-group mr-2 mb-2">
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Поиск..."
                                value="<?= e($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">Применить</button>
                        <a href="<?= adminUrl('media/') ?>" class="btn btn-sm btn-secondary mb-2">Сбросить</a>
                    </form>
                </div>
            </div>

            <!-- Фильтр по тегам -->
            <?php if (!empty($allTagsForFilter)): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Теги:</label>
                            <div class="d-flex flex-wrap">
                                <a href="<?= adminUrl('media/') ?>"
                                    class="badge badge-<?= empty($selectedTag) ? 'primary' : 'secondary' ?> mr-2 mb-2 p-2"
                                    style="text-decoration: none;">
                                    Все
                                </a>
                                <?php foreach ($allTagsForFilter as $tag): ?>
                                    <a href="<?= adminUrl('media/?tag=' . urlencode($tag['code'])) ?>"
                                        class="badge badge-<?= $selectedTag === $tag['code'] ? 'primary' : 'secondary' ?> mr-2 mb-2 p-2"
                                        style="text-decoration: none;">
                                        <?= e($tag['name']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Панель массовых действий -->
            <?php if (!empty($files)): ?>
                <div class="card mb-3 bulk-actions-panel" id="bulkActionsPanel" style="display: none;">
                    <div class="card-body bg-warning bg-opacity-10">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <strong>
                                    <i class="fas fa-check-circle text-warning"></i>
                                    Выбрано: <span id="selectedCount">0</span> файлов
                                </strong>
                            </div>
                            <div class="col-md-8 text-right">
                                <form action="<?= adminUrl('media/bulk_actions.php') ?>" method="POST" id="bulkForm">
                                    <input type="hidden" name="bulk_action" id="bulkAction" value="">
                                    <div id="bulkInputs"></div>

                                    <button type="button" class="btn btn-sm btn-warning"
                                        onclick="performBulkAction('set_alt')">
                                        <i class="fas fa-font"></i> Установить ALT
                                    </button>

                                    <button type="button" class="btn btn-sm btn-info"
                                        onclick="performBulkAction('move_category')">
                                        <i class="fas fa-folder-open"></i> Переместить
                                    </button>

                                    <button type="button" class="btn btn-sm btn-secondary"
                                        onclick="performBulkAction('clear_alt')">
                                        <i class="fas fa-eraser"></i> Очистить ALT
                                    </button>

                                    <button type="button" class="btn btn-sm btn-danger"
                                        onclick="performBulkAction('delete')">
                                        <i class="fas fa-trash"></i> Удалить
                                    </button>

                                    <button type="button" class="btn btn-sm btn-secondary" onclick="clearSelection()">
                                        <i class="fas fa-times"></i> Снять выделение
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Информация о пагинации -->
            <?php if ($totalFiles > 0): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        Показано файлов: <strong><?= count($files) ?></strong> из <strong><?= $totalFiles ?></strong>
                        (страница <strong><?= $page ?></strong> из <strong><?= $totalPages ?></strong>)
                    </div>
                    <div class="text-muted small">
                        <i class="fas fa-th"></i> По <?= $perPage ?> на странице
                    </div>
                </div>
            <?php endif; ?>

            <!-- Сетка файлов -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($files)): ?>
                        <p class="text-center text-muted py-4">
                            <i class="fas fa-folder-open fa-3x mb-3"></i><br>
                            Файлы не найдены
                        </p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($files as $index => $file): ?>
                                <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                                    <div class="card media-card h-100" id="file-card-<?= $file['id'] ?>">
                                        <div class="card-body text-center p-2">
                                            <!-- ЧЕКБОКС ВЫБОРА -->
                                            <div class="form-check mb-2" style="position: absolute; top: 10px; left: 10px;">
                                                <input class="form-check-input file-checkbox" type="checkbox"
                                                    value="<?= $file['id'] ?>" id="checkbox-<?= $file['id'] ?>"
                                                    onchange="updateBulkPanel()">
                                            </div>

                                            <?php if (strpos($file['mime_type'], 'image') === 0): ?>
                                                <img src="<?= siteUrl($file['path']) ?>"
                                                    alt="<?= e($file['alt_text'] ?? $file['filename']) ?>" class="img-fluid mb-2"
                                                    style="max-height: 150px; object-fit: contain; cursor: pointer;"
                                                    onclick="openLightbox(<?= $index ?>)">
                                            <?php else: ?>
                                                <div class="mb-2"
                                                    style="height: 150px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-file fa-4x text-muted"></i>
                                                </div>
                                            <?php endif; ?>

                                            <p class="small mb-1" title="<?= e($file['filename']) ?>">
                                                <?= e(mb_strimwidth($file['filename'], 0, 20, '...')) ?>
                                            </p>

                                            <div class="text-muted small mb-2">
                                                <?php if (!empty($file['parent_name'])): ?>
                                                    <span class="badge badge-info">
                                                        <i class="<?= e($file['parent_icon'] ?? 'fas fa-folder') ?>"></i>
                                                        <?= e($file['parent_name']) ?>
                                                    </span>
                                                    <span class="badge badge-secondary">
                                                        <i class="<?= e($file['category_icon'] ?? 'fas fa-folder') ?>"></i>
                                                        <?= e($file['category_name']) ?>
                                                    </span>
                                                <?php elseif (!empty($file['category_name'])): ?>
                                                    <span class="badge badge-info">
                                                        <i class="<?= e($file['category_icon'] ?? 'fas fa-folder') ?>"></i>
                                                        <?= e($file['category_name']) ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if (!empty($file['alt_text'])): ?>
                                                    <span class="badge badge-success" title="<?= e($file['alt_text']) ?>"
                                                        data-toggle="tooltip" data-placement="top">
                                                        <i class="fas fa-font"></i> ALT
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning" title="Добавьте описание изображения"
                                                        data-toggle="tooltip" data-placement="top">
                                                        <i class="fas fa-exclamation-triangle"></i> Нет ALT
                                                    </span>
                                                <?php endif; ?>

                                                <!-- ТЕГИ -->
                                                <?php if (isset($fileTags[$file['id']])): ?>
                                                    <br>
                                                    <?php foreach ($fileTags[$file['id']] as $tag): ?>
                                                        <span class="badge badge-secondary" title="<?= e($tag['name']) ?>">
                                                            <i class="fas fa-tag"></i> <?= e($tag['name']) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>

                                                <br>
                                                <small><?= number_format($file['size'] / 1024, 1) ?> KB</small>
                                            </div>
                                        </div>

                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-info"
                                                onclick="copyToClipboard('<?= siteUrl($file['path']) ?>')"
                                                title="Копировать URL">
                                                <i class="fas fa-link"></i>
                                            </button>
                                            <button type="button" class="btn btn-success" onclick="openLightbox(<?= $index ?>)"
                                                title="Просмотр">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-warning"
                                                onclick="saveFilterAndGo('<?= adminUrl('media/edit.php?id=' . $file['id']) ?>')"
                                                title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="<?= adminUrl('media/delete.php?id=' . $file['id']) ?>"
                                                class="btn btn-danger" onclick="return confirm('Удалить файл?');"
                                                title="Удалить">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Пагинация -->
                <?php if ($totalPages > 1): ?>
                    <div class="card-footer">
                        <nav aria-label="Навигация по страницам">
                            <ul class="pagination pagination-sm justify-content-center mb-0 flex-wrap">
                                <li class="page-item <?= $page === 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= paginationUrl(1, adminUrl('media/')) ?>" title="Первая">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                </li>
                                <li class="page-item <?= $page === 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= paginationUrl($page - 1, adminUrl('media/')) ?>"
                                        title="Предыдущая">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                </li>

                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);

                                if ($endPage - $startPage < 4) {
                                    if ($startPage === 1) {
                                        $endPage = min($totalPages, $startPage + 4);
                                    } elseif ($endPage === $totalPages) {
                                        $startPage = max(1, $endPage - 4);
                                    }
                                }

                                if ($startPage > 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }

                                for ($i = $startPage; $i <= $endPage; $i++):
                                    ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= paginationUrl($i, adminUrl('media/')) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($endPage < $totalPages): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>

                                <li class="page-item <?= $page === $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= paginationUrl($page + 1, adminUrl('media/')) ?>"
                                        title="Следующая">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                </li>
                                <li class="page-item <?= $page === $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= paginationUrl($totalPages, adminUrl('media/')) ?>"
                                        title="Последняя">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- === LIGHTBOX MODAL === -->
<div id="lightboxModal" class="lightbox-modal" style="display: none;" onclick="closeLightboxOnBackdrop(event)">
    <div class="lightbox-content">
        <button class="lightbox-close" onclick="closeLightbox()" title="Закрыть (Esc)">
            <i class="fas fa-times"></i>
        </button>
        <button class="lightbox-nav lightbox-prev" onclick="navigateLightbox(-1)" title="Предыдущий (←)">
            <i class="fas fa-chevron-left"></i>
        </button>

        <button class="lightbox-nav lightbox-next" onclick="navigateLightbox(1)" title="Следующий (→)">
            <i class="fas fa-chevron-right"></i>
        </button>

        <div class="lightbox-image-container">
            <img id="lightboxImage" src="" alt="">
        </div>

        <div class="lightbox-info">
            <h4 id="lightboxFilename"></h4>
            <p id="lightboxAlt" class="text-muted"></p>
            <div class="lightbox-meta">
                <span id="lightboxSize"></span>
                <span id="lightboxCategory"></span>
            </div>
            <div class="lightbox-actions">
                <button class="btn btn-sm btn-info" onclick="copyLightboxUrl()">
                    <i class="fas fa-link"></i> Копировать URL
                </button>
                <a id="lightboxDownload" href="" target="_blank" class="btn btn-sm btn-success">
                    <i class="fas fa-download"></i> Открыть оригинал
                </a>
                <button class="btn btn-sm btn-warning" onclick="editCurrentFile()">
                    <i class="fas fa-edit"></i> Редактировать
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Данные файлов для lightbox
    const lightboxFiles = <?= json_encode($files) ?>;
    let currentIndex = 0;

    function openLightbox(index) {
        currentIndex = index;
        updateLightbox();
        const modal = document.getElementById('lightboxModal');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', handleLightboxKey);
    }

    function closeLightbox() {
        const modal = document.getElementById('lightboxModal');
        modal.style.display = 'none';
        document.body.style.overflow = '';
        document.removeEventListener('keydown', handleLightboxKey);
    }

    function closeLightboxOnBackdrop(event) {
        if (event.target === event.currentTarget) {
            closeLightbox();
        }
    }

    function navigateLightbox(direction) {
        currentIndex += direction;
        if (currentIndex < 0) {
            currentIndex = lightboxFiles.length - 1;
        } else if (currentIndex >= lightboxFiles.length) {
            currentIndex = 0;
        }
        updateLightbox();
    }

    function updateLightbox() {
        const file = lightboxFiles[currentIndex];
        const isImage = file.mime_type && file.mime_type.startsWith('image/');
        const img = document.getElementById('lightboxImage');
        if (isImage) {
            img.src = '<?= siteUrl('') ?>' + file.path;
            img.style.display = 'block';
        } else {
            img.style.display = 'none';
        }

        document.getElementById('lightboxFilename').textContent = file.filename;
        document.getElementById('lightboxAlt').textContent = file.alt_text || 'Нет описания';
        document.getElementById('lightboxSize').textContent = (file.size / 1024).toFixed(1) + ' KB';

        let categoryText = '';
        if (file.parent_name) {
            categoryText = file.parent_name + ' / ' + file.category_name;
        } else if (file.category_name) {
            categoryText = file.category_name;
        } else {
            categoryText = 'Без категории';
        }
        document.getElementById('lightboxCategory').textContent = categoryText;

        const downloadLink = document.getElementById('lightboxDownload');
        downloadLink.href = '<?= siteUrl('') ?>' + file.path;
        updateNavButtons();
    }

    function updateNavButtons() {
        const prevBtn = document.querySelector('.lightbox-prev');
        const nextBtn = document.querySelector('.lightbox-next');
        prevBtn.style.opacity = lightboxFiles.length > 1 ? '1' : '0.3';
        nextBtn.style.opacity = lightboxFiles.length > 1 ? '1' : '0.3';
    }

    function handleLightboxKey(event) {
        if (event.key === 'Escape') {
            closeLightbox();
        } else if (event.key === 'ArrowLeft') {
            navigateLightbox(-1);
        } else if (event.key === 'ArrowRight') {
            navigateLightbox(1);
        }
    }

    function copyLightboxUrl() {
        const file = lightboxFiles[currentIndex];
        const url = '<?= siteUrl('') ?>' + file.path;
        navigator.clipboard.writeText(url).then(function () {
            const btn = document.querySelector('.lightbox-actions .btn-info');
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Скопировано!';
            setTimeout(() => {
                btn.innerHTML = originalHTML;
            }, 2000);
        }, function (err) {
            alert('Не удалось скопировать URL');
        });
    }

    function editCurrentFile() {
        const file = lightboxFiles[currentIndex];
        saveFilterAndGo('<?= adminUrl('media/edit.php?id=') ?>' + file.id);
    }

    // === MASS ACTIONS ===
    function updateBulkPanel() {
        const checkboxes = document.querySelectorAll('.file-checkbox:checked');
        const count = checkboxes.length;
        const panel = document.getElementById('bulkActionsPanel');
        const countSpan = document.getElementById('selectedCount');

        if (count > 0) {
            panel.style.display = 'block';
            countSpan.textContent = count;

            const fileIds = Array.from(checkboxes).map(cb => cb.value);
            document.getElementById('bulkInputs').innerHTML = '';

            fileIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'file_ids[]';
                input.value = id;
                document.getElementById('bulkInputs').appendChild(input);
            });

            document.querySelectorAll('.media-card').forEach(card => {
                card.classList.remove('selected');
            });
            checkboxes.forEach(cb => {
                const card = document.getElementById('file-card-' + cb.value);
                if (card) card.classList.add('selected');
            });
        } else {
            panel.style.display = 'none';
            document.querySelectorAll('.media-card').forEach(card => {
                card.classList.remove('selected');
            });
        }
    }

    function clearSelection() {
        document.querySelectorAll('.file-checkbox').forEach(cb => {
            cb.checked = false;
        });
        updateBulkPanel();
    }

    function performBulkAction(action) {
        const checkboxes = document.querySelectorAll('.file-checkbox:checked');
        if (checkboxes.length === 0) {
            alert('Выберите файлы');
            return;
        }

        if (action === 'delete') {
            if (!confirm(`Удалить ${checkboxes.length} файлов? Это действие необратимо!`)) {
                return;
            }
        }

        if (action === 'move_category') {
            const categories = <?= json_encode($allCategoriesForMove) ?>;
            let options = '<option value="">— Выберите категорию —</option>';
            categories.forEach(cat => {
                options += `<option value="${cat.code}">${cat.name}</option>`;
            });

            const category = prompt(`Выберите категорию для перемещения ${checkboxes.length} файлов:\n\n` + options);
            if (!category) return;

            const select = document.createElement('select');
            select.name = 'new_category';
            select.style.display = 'none';
            select.innerHTML = options;
            select.value = category;
            document.getElementById('bulkInputs').appendChild(select);
        }

        if (action === 'set_alt') {
            const altText = prompt('Введите ALT текст для всех выбранных файлов:');
            if (altText === null) return;
            if (altText.trim() === '') {
                alert('Введите текст');
                return;
            }

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'alt_text';
            input.value = altText;
            document.getElementById('bulkInputs').appendChild(input);
        }

        document.getElementById('bulkAction').value = action;
        document.getElementById('bulkForm').submit();
    }

    // === ОСТАЛЬНЫЕ ФУНКЦИИ ===
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(function () {
            const alert = document.createElement('div');
            alert.className = 'alert alert-success alert-dismissible fade show position-fixed';
            alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            alert.innerHTML = '<i class="fas fa-check-circle"></i> URL скопирован! <button type="button" class="close" data-dismiss="alert">&times;</button>';
            document.body.appendChild(alert);
            setTimeout(() => alert.remove(), 3000);
        }, function (err) {
            console.error('Не удалось скопировать:', err);
            alert('Не удалось скопировать URL');
        });
    }

    function saveFilterAndGo(editUrl) {
        const category = document.getElementById('category-select').value;
        const subcategory = document.getElementById('subcategory-select').value;
        const altTextFilter = document.querySelector('select[name="alt_text_filter"]').value;
        const search = document.querySelector('input[name="search"]').value;
        sessionStorage.setItem('mediaFilter', JSON.stringify({
            category: category,
            subcategory: subcategory,
            alt_text_filter: altTextFilter,
            search: search
        }));
        window.location.href = editUrl;
    }

    function loadSubcategories() {
        const category = document.getElementById('category-select').value;
        const subcategoryWrapper = document.getElementById('subcategory-wrapper');
        const subcategorySelect = document.getElementById('subcategory-select');

        if (category === 'all') {
            subcategoryWrapper.style.display = 'none';
            subcategorySelect.innerHTML = '<option value="all">Все подкатегории</option>';
            document.getElementById('filter-form').submit();
            return;
        }

        subcategoryWrapper.style.display = 'block';
        subcategorySelect.innerHTML = '<option value="all">Загрузка...</option>';
        subcategorySelect.disabled = true;
        subcategorySelect.value = 'all';

        fetch('<?= adminUrl('media/get_subcategories.php') ?>?category=' + encodeURIComponent(category))
            .then(response => response.json())
            .then(data => {
                let html = '<option value="all">Все подкатегории</option>';
                data.forEach(sub => {
                    html += '<option value="' + sub.code + '">' + sub.name + '</option>';
                });
                subcategorySelect.innerHTML = html;
                subcategorySelect.disabled = false;
                if (data.length === 0) {
                    subcategoryWrapper.style.display = 'none';
                }
                document.getElementById('filter-form').submit();
            })
            .catch(err => {
                console.error('Ошибка:', err);
                subcategorySelect.innerHTML = '<option value="all">Ошибка загрузки</option>';
                subcategorySelect.disabled = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof $ !== 'undefined' && $.fn.tooltip) {
            $('[data-toggle="tooltip"]').tooltip();
        }

        const savedFilter = sessionStorage.getItem('mediaFilter');
        if (!savedFilter) return;
        sessionStorage.removeItem('mediaFilter');
        const filter = JSON.parse(savedFilter);

        const categorySelect = document.getElementById('category-select');
        const subcategorySelect = document.getElementById('subcategory-select');
        const altTextFilterSelect = document.querySelector('select[name="alt_text_filter"]');
        const searchInput = document.querySelector('input[name="search"]');

        const currentUrl = new URL(window.location.href);
        const urlCategory = currentUrl.searchParams.get('category') || 'all';
        const urlSubcategory = currentUrl.searchParams.get('subcategory') || 'all';
        const urlAltTextFilter = currentUrl.searchParams.get('alt_text_filter') || 'all';
        const urlSearch = currentUrl.searchParams.get('search') || '';

        if (urlCategory === filter.category &&
            urlSubcategory === filter.subcategory &&
            urlAltTextFilter === (filter.alt_text_filter || 'all') &&
            urlSearch === filter.search) {
            return;
        }

        if (categorySelect && filter.category) categorySelect.value = filter.category;
        if (altTextFilterSelect && filter.alt_text_filter) altTextFilterSelect.value = filter.alt_text_filter;
        if (searchInput && filter.search) searchInput.value = filter.search;

        if (filter.subcategory && filter.subcategory !== 'all' && filter.category && filter.category !== 'all') {
            document.getElementById('subcategory-wrapper').style.display = 'block';
            subcategorySelect.innerHTML = '<option value="all">Загрузка...</option>';
            fetch('<?= adminUrl('media/get_subcategories.php') ?>?category=' + encodeURIComponent(filter.category))
                .then(response => response.json())
                .then(data => {
                    let html = '<option value="all">Все подкатегории</option>';
                    data.forEach(sub => {
                        const selected = sub.code === filter.subcategory ? ' selected' : '';
                        html += '<option value="' + sub.code + '"' + selected + '>' + sub.name + '</option>';
                    });
                    subcategorySelect.innerHTML = html;
                    if (data.length === 0) {
                        document.getElementById('subcategory-wrapper').style.display = 'none';
                    }
                    document.getElementById('filter-form').submit();
                })
                .catch(err => {
                    console.error('Ошибка:', err);
                    document.getElementById('filter-form').submit();
                });
        } else {
            document.getElementById('filter-form').submit();
        }
    });
</script>

<style>
    .media-card {
        transition: transform 0.2s, box-shadow 0.2s;
        background: #242734;
        border: 1px solid #2a2d3a;
        position: relative;
    }

    .media-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 15px rgba(56, 166, 194, 0.3);
    }

    .media-card.selected {
        border-color: #FFD780;
        box-shadow: 0 0 0 3px rgba(255, 215, 128, 0.3);
    }

    .pagination .page-link {
        background: #242734;
        border-color: #2a2d3a;
        color: #ccc;
    }

    .pagination .page-link:hover {
        background: #38a6c2;
        border-color: #38a6c2;
        color: #fff;
    }

    .pagination .page-item.active .page-link {
        background: #38a6c2;
        border-color: #38a6c2;
        color: #fff;
    }

    .pagination .page-item.disabled .page-link {
        background: #1a1d29;
        border-color: #2a2d3a;
        color: #555;
    }

    .bulk-actions-panel {
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* === LIGHTBOX STYLES === */
    .lightbox-modal {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.95);
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .lightbox-content {
        position: relative;
        max-width: 95vw;
        max-height: 95vh;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .lightbox-close {
        position: absolute;
        top: 20px;
        right: 20px;
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: #fff;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        font-size: 24px;
        cursor: pointer;
        transition: all 0.3s;
        z-index: 10;
    }

    .lightbox-close:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg);
    }

    .lightbox-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(56, 166, 194, 0.3);
        border: none;
        color: #fff;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        font-size: 24px;
        cursor: pointer;
        transition: all 0.3s;
        z-index: 10;
    }

    .lightbox-nav:hover {
        background: rgba(56, 166, 194, 0.6);
        transform: translateY(-50%) scale(1.1);
    }

    .lightbox-prev {
        left: 30px;
    }

    .lightbox-next {
        right: 30px;
    }

    .lightbox-image-container {
        max-width: 90vw;
        max-height: 60vh;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }

    .lightbox-image-container img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        border-radius: 8px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
    }

    .lightbox-info {
        background: #242734;
        border: 1px solid #2a2d3a;
        border-radius: 10px;
        padding: 20px;
        width: 100%;
        max-width: 600px;
        text-align: center;
    }

    .lightbox-info h4 {
        color: #FFD780;
        margin-bottom: 10px;
        word-break: break-all;
    }

    .lightbox-meta {
        margin: 10px 0;
        color: #888;
        font-size: 14px;
    }

    .lightbox-meta span {
        margin: 0 10px;
    }

    .lightbox-actions {
        margin-top: 15px;
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }

    @media (max-width: 768px) {
        .lightbox-nav {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }

        .lightbox-prev {
            left: 10px;
        }

        .lightbox-next {
            right: 10px;
        }

        .lightbox-close {
            width: 40px;
            height: 40px;
            top: 10px;
            right: 10px;
        }

        .lightbox-image-container {
            max-height: 50vh;
        }
    }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
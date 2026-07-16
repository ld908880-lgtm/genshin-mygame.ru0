<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$id = (int)($_GET['id'] ?? 0);
try {
$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM media WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file) {
setFlash('danger', 'Файл не найден');
header('Location: ' . adminUrl('media/'));
exit;
}
$pageTitle = 'Редактирование: ' . $file['filename'];
// Получаем размеры изображения
$imageWidth = null;
$imageHeight = null;
if (strpos($file['mime_type'], 'image') === 0) {
    $fullPath = __DIR__ . '/../../' . $file['path'];
    if (file_exists($fullPath)) {
        $imgSize = @getimagesize($fullPath);
        if ($imgSize) {
            $imageWidth = $imgSize[0];
            $imageHeight = $imgSize[1];
        }
    }
}

// === КАТЕГОРИИ ===
$allCategories = $pdo->query("
    SELECT code, name
    FROM media_categories
    WHERE parent_id IS NULL AND is_active = 1
    ORDER BY sort_order ASC
")->fetchAll(PDO::FETCH_ASSOC);

// === ТЕГИ ===
// Все доступные теги
$allTags = $pdo->query("SELECT id, name, code FROM media_tags ORDER BY name ASC")->fetchAll();

// Теги текущего файла
$stmt = $pdo->prepare("
    SELECT t.id, t.name, t.code
    FROM media_tags t
    INNER JOIN media_tag_relations mtr ON t.id = mtr.tag_id
    WHERE mtr.media_id = ?
");
$stmt->execute([$id]);
$fileTags = $stmt->fetchAll(PDO::FETCH_ASSOC);
$fileTagIds = array_column($fileTags, 'id');

// === ПОДКАТЕГОРИИ ===
$currentCategory = $file['category'] ?? '';
$subcategories = [];
if ($currentCategory) {
    $stmt = $pdo->prepare("
        SELECT id FROM media_categories
        WHERE LOWER(code) = LOWER(?) AND parent_id IS NULL AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$currentCategory]);
    $catId = $stmt->fetchColumn();
    if ($catId) {
        $stmt = $pdo->prepare("
            SELECT code, name
            FROM media_categories
            WHERE parent_id = ? AND is_active = 1
            ORDER BY sort_order ASC
        ");
        $stmt->execute([$catId]);
        $subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
} catch (Throwable $e) {
setFlash('danger', 'Ошибка: ' . $e->getMessage());
header('Location: ' . adminUrl('media/'));
exit;
}
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-edit"></i> Редактирование файла
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('media/') ?>" class="btn btn-secondary" onclick="restoreFilter()">
                        <i class="fas fa-arrow-left"></i> Назад к списку
                    </a>
                </div>
            </div>
        </div>
    </div>        
    <section class="content">
    <div class="container-fluid">
        <form action="<?= adminUrl('media/save.php') ?>" method="POST">
            <input type="hidden" name="id" value="<?= $file['id'] ?>">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Превью</h3>
                        </div>
                        <div class="card-body text-center">
                            <?php if (strpos($file['mime_type'], 'image') === 0): ?>
                                <img src="<?= siteUrl($file['path']) ?>"
                                     alt="<?= e($file['alt_text'] ?? $file['filename']) ?>"
                                     class="img-fluid" style="max-height: 400px;">
                            <?php else: ?>
                                <i class="fas fa-file fa-5x text-muted"></i>
                            <?php endif; ?>
                            <h5 class="mt-3"><?= e($file['filename']) ?></h5>
                            <p class="text-muted small">
                                <code><?= e($file['path']) ?></code>
                            </p>
                            <?php if ($imageWidth && $imageHeight): ?>
                                <p class="text-info">
                                    <i class="fas fa-ruler-combined"></i>
                                    Размер: <strong><?= $imageWidth ?> × <?= $imageHeight ?> px</strong>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Метаданные</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Альтернативный текст</label>
                                <input type="text" name="alt_text" class="form-control"
                                       value="<?= e($file['alt_text']) ?>"
                                       placeholder="Описание изображения">
                            </div>
                            <div class="form-group">
                                <label>Категория</label>
                                <select name="category" id="category-select" class="form-control" onchange="loadSubcategories()">
                                    <option value="">— Не выбрана —</option>
                                    <?php foreach ($allCategories as $cat): ?>
                                        <option value="<?= e($cat['code']) ?>"
                                            <?= strtolower($currentCategory ?? '') === strtolower($cat['code']) ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" id="subcategory-wrapper" style="<?= empty($subcategories) ? 'display:none;' : '' ?>">
                                <label>Подкатегория</label>
                                <select name="subcategory" id="subcategory-select" class="form-control">
                                    <option value="">— Без подкатегории —</option>
                                    <?php foreach ($subcategories as $sub): ?>
                                        <option value="<?= e($sub['code']) ?>"
                                            <?= strtolower($file['subcategory'] ?? '') === strtolower($sub['code']) ? 'selected' : '' ?>>
                                            <?= e($sub['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- ТЕГИ -->
                            <div class="form-group">
                                <label>Теги</label>
                                <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                                    <?php if (empty($allTags)): ?>
                                        <p class="text-muted mb-0">Теги не созданы</p>
                                    <?php else: ?>
                                        <?php foreach ($allTags as $tag): ?>
                                            <div class="custom-control custom-checkbox mb-1">
                                                <input type="checkbox" class="custom-control-input" 
                                                       id="tag-<?= $tag['id'] ?>" 
                                                       name="tags[]" 
                                                       value="<?= $tag['id'] ?>"
                                                       <?= in_array($tag['id'], $fileTagIds) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="tag-<?= $tag['id'] ?>">
                                                    <?= e($tag['name']) ?>
                                                    <small class="text-muted">(<?= e($tag['code']) ?>)</small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <a href="<?= adminUrl('media/tags.php') ?>" target="_blank">
                                        <i class="fas fa-external-link-alt"></i> Управление тегами
                                    </a>
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label>Размер файла</label>
                                <input type="text" class="form-control" disabled
                                       value="<?= number_format($file['size'] / 1024, 2) ?> KB">
                            </div>
                            <?php if ($imageWidth && $imageHeight): ?>
                                <div class="form-group">
                                    <label>Размеры изображения</label>
                                    <input type="text" class="form-control" disabled
                                           value="<?= $imageWidth ?> × <?= $imageHeight ?> px">
                                </div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label>Тип файла</label>
                                <input type="text" class="form-control" disabled value="<?= e($file['mime_type']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Загружен</label>
                                <input type="text" class="form-control" disabled
                                       value="<?= date('d.m.Y H:i', strtotime($file['uploaded_at'])) ?>">
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Сохранить
                            </button>
                            <a href="<?= adminUrl('media/') ?>" class="btn btn-secondary" onclick="restoreFilter()">
                                <i class="fas fa-times"></i> Отмена
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
</div>

<script>
function loadSubcategories() {
const category = document.getElementById('category-select').value;
const subcategoryWrapper = document.getElementById('subcategory-wrapper');
const subcategorySelect = document.getElementById('subcategory-select');

if (!category) {
subcategoryWrapper.style.display = 'none';
subcategorySelect.innerHTML = '<option value="">— Без подкатегории —</option>';
return;
}

subcategoryWrapper.style.display = 'block';
subcategorySelect.innerHTML = '<option value="">Загрузка...</option>';
subcategorySelect.disabled = true;

fetch('<?= adminUrl('media/get_subcategories.php') ?>?category=' + encodeURIComponent(category))
.then(response => response.json())
.then(data => {
let html = '<option value="">— Без подкатегории —</option>';
data.forEach(sub => {
html += '<option value="' + sub.code + '">' + sub.name + '</option>';
});
subcategorySelect.innerHTML = html;
subcategorySelect.disabled = false;
if (data.length === 0) {
subcategoryWrapper.style.display = 'none';
}
})
.catch(err => {
console.error('Ошибка загрузки подкатегорий:', err);
subcategorySelect.innerHTML = '<option value="">Ошибка загрузки</option>';
subcategorySelect.disabled = false;
});
}

function restoreFilter() {
const savedFilter = sessionStorage.getItem('mediaFilter');
if (savedFilter) {
const filter = JSON.parse(savedFilter);
const params = new URLSearchParams();
if (filter.category && filter.category !== 'all') params.append('category', filter.category);
if (filter.subcategory && filter.subcategory !== 'all') params.append('subcategory', filter.subcategory);
if (filter.search) params.append('search', filter.search);
window.location.href = '<?= adminUrl('media/') ?>' + (params.toString() ? '?' + params.toString() : '');
} else {
window.location.href = '<?= adminUrl('media/') ?>';
}
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
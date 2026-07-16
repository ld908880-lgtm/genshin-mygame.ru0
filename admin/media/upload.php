<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Загрузка файлов';

try {
    $pdo = getDB();
    $rootCategories = $pdo->query("
SELECT code, name, folder_name
FROM media_categories
WHERE parent_id IS NULL AND is_active = 1
ORDER BY sort_order ASC
")->fetchAll();
    // Получаем все теги для формы
    $allTags = $pdo->query("SELECT id, name, code FROM media_tags ORDER BY name ASC")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    $rootCategories = [];
    $allTags = [];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDB();
        if (!isset($_FILES['files']) || $_FILES['files']['error'][0] === UPLOAD_ERR_NO_FILE) {
            throw new Exception('Выберите файлы для загрузки');
        }

        $category = $_POST['category'] ?? 'general';
        $subcategory = $_POST['subcategory'] ?? null;
        $altText = trim($_POST['alt_text'] ?? '');
        $tags = $_POST['tags'] ?? [];

        $baseDir = __DIR__ . '/../../images/';
        $uploadPath = $baseDir . $category . '/';
        if ($subcategory) {
            $uploadPath .= $subcategory . '/';
        }

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $uploadedCount = 0;
        $errors = [];

        foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
            if ($_FILES['files']['error'][$key] !== UPLOAD_ERR_OK) {
                $errors[] = "Ошибка загрузки файла #" . ($key + 1);
                continue;
            }

            $fileName = $_FILES['files']['name'][$key];
            $fileSize = $_FILES['files']['size'][$key];
            $fileType = $_FILES['files']['type'][$key];

            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = "Недопустимый тип файла: {$fileName}";
                continue;
            }

            if ($fileSize > 10 * 1024 * 1024) {
                $errors[] = "Файл слишком большой: {$fileName}";
                continue;
            }

            $extension = pathinfo($fileName, PATHINFO_EXTENSION);
            $newFileName = uniqid() . '_' . time() . '.' . $extension;
            $destination = $uploadPath . $newFileName;

            if (!move_uploaded_file($tmpName, $destination)) {
                $errors[] = "Не удалось сохранить файл: {$fileName}";
                continue;
            }

            $catId = null;
            if ($subcategory) {
                $stmt = $pdo->prepare("
                SELECT id FROM media_categories
                WHERE code = ? AND parent_id = (
                    SELECT id FROM media_categories WHERE code = ? AND parent_id IS NULL
                )
            ");
                $stmt->execute([$subcategory, $category]);
                $catId = $stmt->fetchColumn();
            } else {
                $stmt = $pdo->prepare("SELECT id FROM media_categories WHERE code = ? AND parent_id IS NULL");
                $stmt->execute([$category]);
                $catId = $stmt->fetchColumn();
            }

            $relativePath = "images/{$category}/" . ($subcategory ? "{$subcategory}/" : "") . $newFileName;
            $stmt = $pdo->prepare("
            INSERT INTO media (filename, path, mime_type, size, alt_text, category_id, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
            $stmt->execute([
                $fileName,
                $relativePath,
                $fileType,
                $fileSize,
                $altText,
                $catId,
                currentUser()['id']
            ]);

            $newMediaId = $pdo->lastInsertId();

            // Привязываем теги к файлу
            if (!empty($tags)) {
                $stmt = $pdo->prepare("INSERT INTO media_tag_relations (media_id, tag_id) VALUES (?, ?)");
                foreach ($tags as $tagId) {
                    $stmt->execute([$newMediaId, (int) $tagId]);
                }
            }

            $uploadedCount++;
        }

        if ($uploadedCount > 0) {
            setFlash('success', "Загружено файлов: {$uploadedCount}");
        }
        if (!empty($errors)) {
            setFlash('warning', "Ошибки: " . implode(', ', $errors));
        }

        header('Location: ' . adminUrl('media/'));
        exit;

    } catch (Throwable $e) {
        setFlash('danger', 'Ошибка: ' . $e->getMessage());
    }
}
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-upload"></i> Загрузка файлов
            </h1>
        </div>
    </div>
    <section class="content">
        <div class="container-fluid">
            <form action="" method="POST" enctype="multipart/form-data" id="upload-form">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Параметры загрузки</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Категория *</label>
                                    <select name="category" id="category-select" class="form-control" required
                                        onchange="loadSubcategories()">
                                        <option value="">— Выберите категорию —</option>
                                        <?php foreach ($rootCategories as $cat): ?>
                                            <option value="<?= e($cat['code']) ?>" <?= ($cat['code'] === 'general') ? 'selected' : '' ?>>
                                                <?= e($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group" id="subcategory-wrapper" style="display: none;">
                                    <label>Подкатегория</label>
                                    <select name="subcategory" id="subcategory-select" class="form-control">
                                        <option value="">— Не указано —</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Альтернативный текст</label>
                                    <input type="text" name="alt_text" class="form-control"
                                        placeholder="Описание файлов">
                                    <small class="text-muted">Применится ко всем загружаемым файлам</small>
                                </div>

                                <!-- ТЕГИ -->
                                <?php if (!empty($allTags)): ?>
                                    <div class="form-group">
                                        <label>Теги</label>
                                        <div class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                                            <?php foreach ($allTags as $tag): ?>
                                                <div class="custom-control custom-checkbox mb-1">
                                                    <input type="checkbox" class="custom-control-input"
                                                        id="tag-<?= $tag['id'] ?>" name="tags[]" value="<?= $tag['id'] ?>">
                                                    <label class="custom-control-label" for="tag-<?= $tag['id'] ?>">
                                                        <?= e($tag['name']) ?>
                                                        <small class="text-muted">(<?= e($tag['code']) ?>)</small>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <small class="text-muted">
                                            <a href="<?= adminUrl('media/tags.php') ?>" target="_blank">
                                                <i class="fas fa-external-link-alt"></i> Управление тегами
                                            </a>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Выберите файлы</h3>
                            </div>
                            <div class="card-body">
                                <div id="drop-zone" class="drop-zone">
                                    <div class="drop-zone-content">
                                        <i class="fas fa-cloud-upload-alt fa-3x mb-3" style="color: #38a6c2;"></i>
                                        <h4>Перетащите файлы сюда</h4>
                                        <p class="text-muted mb-3">или нажмите для выбора</p>
                                        <button type="button" class="btn btn-primary"
                                            onclick="document.getElementById('files').click()">
                                            <i class="fas fa-folder-open"></i> Выбрать файлы
                                        </button>
                                        <input type="file" id="files" name="files[]" multiple accept="image/*"
                                            style="display: none;" required>
                                    </div>
                                </div>

                                <div id="file-preview-container" class="mt-3" style="display: none;">
                                    <h5>Выбранные файлы: <span id="file-count" class="badge badge-info">0</span></h5>
                                    <div id="file-preview-list" class="row mt-3"></div>
                                </div>

                                <small class="text-muted mt-3 d-block">
                                    <i class="fas fa-info-circle"></i>
                                    Разрешены: JPG, PNG, GIF, SVG, WebP. Макс. размер: 10 МБ
                                </small>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-success btn-lg" id="submit-btn" disabled>
                                    <i class="fas fa-upload"></i> Загрузить
                                </button>
                                <a href="<?= adminUrl('media/') ?>" class="btn btn-secondary btn-lg">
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

<style>
    .drop-zone {
        border: 3px dashed #38a6c2;
        border-radius: 10px;
        padding: 60px 20px;
        text-align: center;
        background: rgba(56, 166, 194, 0.05);
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .drop-zone:hover,
    .drop-zone.dragover {
        background: rgba(56, 166, 194, 0.15);
        border-color: #FFD780;
        transform: scale(1.02);
    }

    .drop-zone-content h4 {
        color: #FFD780;
        margin-bottom: 10px;
    }

    .file-preview-item {
        position: relative;
        background: #242734;
        border: 1px solid #2a2d3a;
        border-radius: 8px;
        padding: 10px;
        margin-bottom: 15px;
        transition: all 0.2s;
    }

    .file-preview-item:hover {
        border-color: #38a6c2;
    }

    .file-preview-item img {
        width: 100%;
        height: 120px;
        object-fit: cover;
        border-radius: 4px;
        margin-bottom: 8px;
    }

    .file-preview-item .file-icon {
        width: 100%;
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #1e1e28;
        border-radius: 4px;
        margin-bottom: 8px;
    }

    .file-preview-item .file-name {
        font-size: 12px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #ccc;
        margin-bottom: 5px;
    }

    .file-preview-item .file-size {
        font-size: 11px;
        color: #888;
    }

    .file-preview-item .remove-file {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #dc3545;
        color: white;
        border: none;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        cursor: pointer;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .file-preview-item .remove-file:hover {
        background: #c82333;
        transform: scale(1.1);
    }

    #submit-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>

<script>
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('files');
    const filePreviewContainer = document.getElementById('file-preview-container');
    const filePreviewList = document.getElementById('file-preview-list');
    const fileCount = document.getElementById('file-count');
    const submitBtn = document.getElementById('submit-btn');
    let selectedFiles = [];

    dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', (e) => { e.preventDefault(); dropZone.classList.remove('dragover'); });
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        handleFiles(Array.from(e.dataTransfer.files));
    });
    dropZone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', (e) => handleFiles(Array.from(e.target.files)));

    function handleFiles(files) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
        const maxSize = 10 * 1024 * 1024;
        files.forEach(file => {
            if (!allowedTypes.includes(file.type)) { alert(`Файл "${file.name}" имеет недопустимый тип`); return; }
            if (file.size > maxSize) { alert(`Файл "${file.name}" слишком большой (макс. 10 МБ)`); return; }
            if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) return;
            selectedFiles.push(file);
        });
        updatePreview();
    }

    function updatePreview() {
        filePreviewList.innerHTML = '';
        if (selectedFiles.length === 0) {
            filePreviewContainer.style.display = 'none';
            submitBtn.disabled = true;
            return;
        }
        filePreviewContainer.style.display = 'block';
        fileCount.textContent = selectedFiles.length;
        submitBtn.disabled = false;
        selectedFiles.forEach((file, index) => {
            const div = document.createElement('div');
            div.className = 'col-lg-3 col-md-4 col-sm-6';
            const isImage = file.type.startsWith('image/');
            const sizeKB = (file.size / 1024).toFixed(1);
            div.innerHTML = `
<div class="file-preview-item">
<button type="button" class="remove-file" onclick="removeFile(${index})"><i class="fas fa-times"></i></button>
${isImage ? `<img src="${URL.createObjectURL(file)}" alt="${file.name}">` : `<div class="file-icon"><i class="fas fa-file fa-3x text-muted"></i></div>`}
<div class="file-name" title="${file.name}">${file.name}</div>
<div class="file-size">${sizeKB} KB</div>
</div>`;
            filePreviewList.appendChild(div);
        });
        const dataTransfer = new DataTransfer();
        selectedFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }

    function removeFile(index) { selectedFiles.splice(index, 1); updatePreview(); }

    function loadSubcategories() {
        const category = document.getElementById('category-select').value;
        const wrapper = document.getElementById('subcategory-wrapper');
        const select = document.getElementById('subcategory-select');
        if (!category) { wrapper.style.display = 'none'; return; }
        wrapper.style.display = 'block';
        select.innerHTML = '<option value="">Загрузка...</option>';
        select.disabled = true;
        fetch('<?= adminUrl('media/get_subcategories.php') ?>?category=' + encodeURIComponent(category))
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">— Не указано —</option>';
                data.forEach(sub => html += `<option value="${sub.code}">${sub.name}</option>`);
                select.innerHTML = html;
                select.disabled = false;
                if (data.length === 0) wrapper.style.display = 'none';
            })
            .catch(err => {
                console.error(err);
                select.innerHTML = '<option value="">Ошибка загрузки</option>';
                select.disabled = false;
            });
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
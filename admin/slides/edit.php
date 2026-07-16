<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Редактирование слайда';
$slide = null;
$isEdit = false;

try {
    $pdo = getDB();

    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $isEdit = true;
        $stmt = $pdo->prepare("SELECT * FROM slides WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $slide = $stmt->fetch();

        if (!$slide) {
            setFlash('danger', 'Слайд не найден');
            header('Location: ' . adminUrl('slides/'));
            exit;
        }
    }
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i>
                <?= $isEdit ? 'Редактирование слайда' : 'Новый слайд' ?>
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('slides/save.php') ?>" method="POST" enctype="multipart/form-data">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $slide['id'] ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card card-primary">
                            <div class="card-header">
                                <h3 class="card-title">Изображения слайда</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <!-- Десктоп -->
                                    <div class="col-md-6 text-center">
                                        <h6 class="text-muted mb-2">Для десктопов (1920x1080)</h6>
                                        <?php if ($isEdit && !empty($slide['image_path'])): ?>
                                            <img src="<?= siteUrl($slide['image_path']) ?>" alt="Desktop"
                                                class="img-fluid mb-2"
                                                style="max-width: 100%; max-height: 200px; border-radius: 5px;">
                                            <p class="text-muted small mt-1">Текущий путь: <?= e($slide['image_path']) ?>
                                            </p>
                                        <?php endif; ?>
                                        <div class="form-group">
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="image" name="image"
                                                        accept="image/png, image/jpeg" <?= $isEdit ? '' : 'required' ?>>
                                                    <label class="custom-file-label" for="image">Изображение для
                                                        ПК...</label>
                                                </div>
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-info"
                                                        onclick="openMediaSelector('image')">
                                                        <i class="fas fa-folder-open"></i> Выбрать
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Мобильные -->
                                    <div class="col-md-6 text-center">
                                        <h6 class="text-muted mb-2">Для мобильных (1080x1920)</h6>
                                        <?php if ($isEdit && !empty($slide['image_mobile_path'])): ?>
                                            <img src="<?= siteUrl($slide['image_mobile_path']) ?>" alt="Mobile"
                                                class="img-fluid mb-2"
                                                style="max-width: 100%; max-height: 200px; border-radius: 5px;">
                                            <p class="text-muted small mt-1">Текущий путь:
                                                <?= e($slide['image_mobile_path']) ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="text-muted small mb-2">Будет использовано десктопное изображение</p>
                                        <?php endif; ?>
                                        <div class="form-group">
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="image_mobile"
                                                        name="image_mobile" accept="image/png, image/jpeg">
                                                    <label class="custom-file-label" for="image_mobile">Изображение для
                                                        мобильных...</label>
                                                </div>
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-info"
                                                        onclick="openMediaSelector('image_mobile')">
                                                        <i class="fas fa-folder-open"></i> Выбрать
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted">Если мобильное изображение не загружено, будет использоваться
                                    десктопное</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card card-primary">
                            <div class="card-header">
                                <h3 class="card-title">Настройки слайда</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Заголовок *</label>
                                    <input type="text" name="title" class="form-control"
                                        value="<?= e($slide['title'] ?? '') ?>" required>
                                </div>

                                <div class="form-group">
                                    <label>Подзаголовок</label>
                                    <textarea name="subtitle" class="form-control"
                                        rows="3"><?= e($slide['subtitle'] ?? '') ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label>Ссылка (URL)</label>
                                    <input type="text" name="link_url" class="form-control"
                                        value="<?= e($slide['link_url'] ?? '') ?>"
                                        placeholder="game.html или https://...">
                                    <small class="text-muted">Куда ведёт клик по слайду (опционально)</small>
                                </div>

                                <div class="form-group">
                                    <label>Порядок отображения</label>
                                    <input type="number" name="sort_order" class="form-control"
                                        value="<?= $slide['sort_order'] ?? 0 ?>">
                                    <small class="text-muted">Меньшее число = раньше в слайдере</small>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_active"
                                            name="is_active" value="1" <?= ($slide['is_active'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="is_active">Показывать на сайте</label>
                                    </div>
                                </div>

                                <hr>
                                <button type="submit" class="btn btn-success btn-block btn-lg">
                                    <i class="fas fa-save"></i> Сохранить слайд
                                </button>
                                <a href="<?= adminUrl('slides/') ?>" class="btn btn-secondary btn-block">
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
    $('.custom-file-input').on('change', function () {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
    });
</script>

<script>
    // Обновление имени файла в label
    $('.custom-file-input').on('change', function () {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
    });

    // Открытие медиа-библиотеки
    function openMediaSelector(fieldName) {
        const width = 900;
        const height = 700;
        const left = (screen.width - width) / 2;
        const top = (screen.height - height) / 2;

        window.open(
            '<?= adminUrl('media/select.php') ?>?category=sliders',
            'mediaSelector',
            `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
        );

        // Сохраняем имя поля для обработки выбора
        window.currentMediaField = fieldName;
    }

    // Обработка выбранного файла (вызывается из select.php)
    function onMediaFileSelected(path, filename) {
        if (window.currentMediaField) {
            const field = document.getElementById(window.currentMediaField);
            const label = field.nextElementSibling;

            // Устанавливаем путь в скрытое поле или создаем его
            let hiddenInput = document.getElementById(window.currentMediaField + '_path');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.id = window.currentMediaField + '_path';
                hiddenInput.name = window.currentMediaField + '_path';
                field.parentElement.parentElement.appendChild(hiddenInput);
            }
            hiddenInput.value = path;

            // Обновляем label
            label.textContent = filename;

            // Показываем превью (если есть блок для превью)
            const previewContainer = field.closest('.col-md-6');
            let preview = previewContainer.querySelector('.selected-preview');
            if (!preview) {
                preview = document.createElement('div');
                preview.className = 'selected-preview mt-2';
                previewContainer.appendChild(preview);
            }
            preview.innerHTML = `<img src="<?= siteUrl('') ?>${path}" style="max-width: 100%; max-height: 150px; border-radius: 5px;">
                            <p class="text-muted small mt-1">Выбрано: ${filename}</p>`;
        }
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>


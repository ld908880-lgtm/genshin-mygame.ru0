<?php
require_once __DIR__ . '/../config.php';
requireAuth();
$pageTitle = 'Редактирование персонажа';
$char = null;
$isEdit = false;

try {
    $pdo = getDB();
    
    // Загружаем справочники для выпадающих списков
    $elements = $pdo->query("SELECT id, name_ru FROM elements ORDER BY sort_order")->fetchAll();
    $regions  = $pdo->query("SELECT id, name_ru FROM regions ORDER BY sort_order")->fetchAll();
    $weapons  = $pdo->query("SELECT id, name_ru FROM weapons ORDER BY sort_order")->fetchAll();
    $models   = $pdo->query("SELECT id, name_ru FROM models ORDER BY sort_order")->fetchAll();
    $rarities = $pdo->query("SELECT id, stars, name_ru FROM rarities ORDER BY stars DESC")->fetchAll();
    
    // Если есть ID, загружаем данные персонажа
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $isEdit = true;
        $stmt = $pdo->prepare("SELECT * FROM characters WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $char = $stmt->fetch();
        
        if (!$char) {
            setFlash('danger', 'Персонаж не найден');
            header('Location: ' . adminUrl('characters/'));
            exit;
        }
    } else {
        // Инициализируем пустые значения для нового персонажа
        $char = [
            'name_ru' => '',
            'name_en' => '',
            'slug' => '',
            'bio' => '',
            'element_id' => '',
            'region_id' => '',
            'weapon_id' => '',
            'model_id' => '',
            'rarity_id' => '',
            'sex' => 'Муж',
            'is_visible' => 1,
            'icon_path' => ''
        ];
    }
    
    // Получаем иконки из медиа-библиотеки (категория characters, подкатегория icon)
    $stmt = $pdo->prepare("
        SELECT m.id, m.filename, m.path, m.alt_text
        FROM media m
        INNER JOIN media_categories mc ON m.category_id = mc.id
        WHERE mc.code = 'icon' AND mc.parent_id = (
            SELECT id FROM media_categories WHERE code = 'characters' AND parent_id IS NULL
        )
        ORDER BY m.filename ASC
    ");
    $stmt->execute();
    $icons = $stmt->fetchAll();
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $icons = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i>
                <?= $isEdit ? 'Редактирование: ' . e($char['name_ru']) : 'Новый персонаж' ?>
            </h1>
        </div>
    </div>
    
    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('characters/save.php') ?>" method="POST" enctype="multipart/form-data">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $char['id'] ?>">
                <?php endif; ?>
                
                <div class="row">
                    <!-- Левая колонка: Основные данные -->
                    <div class="col-md-8">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Основная информация</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Имя (на русском) *</label>
                                    <input type="text" name="name_ru" class="form-control" 
                                           value="<?= e($char['name_ru'] ?? '') ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Имя (на английском, для путей к файлам) *</label>
                                    <input type="text" name="name_en" id="name_en" class="form-control" 
                                           value="<?= e($char['name_en'] ?? '') ?>" required 
                                           placeholder="Например: Fischl">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle"></i> 
                                        URL-адрес (slug) будет сформирован автоматически из этого поля
                                    </small>
                                </div>
                                
                                <div class="form-group">
                                    <label>URL-адрес (slug) *</label>
                                    <div class="input-group">
                                        <input type="text" name="slug" id="slug" class="form-control" 
                                               value="<?= e($char['slug'] ?? '') ?>" required 
                                               placeholder="Например: fischl"
                                               pattern="[a-z0-9\-]+"
                                               title="Только латинские буквы, цифры и дефисы">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    onclick="generateSlug()" title="Сгенерировать из имени">
                                                <i class="fas fa-magic"></i> Сгенерировать
                                            </button>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        Только латиница, цифры и дефисы. Используется для ссылки на страницу.
                                        <span id="slug-status" class="ml-2"></span>
                                    </small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Краткое описание / Биография</label>
                                    <textarea name="bio" class="form-control" rows="4"><?= e($char['bio'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Правая колонка: Параметры и изображение -->
                    <div class="col-md-4">
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Параметры</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Стихия *</label>
                                    <select name="element_id" class="form-control" required>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($elements as $el): ?>
                                            <option value="<?= $el['id'] ?>" 
                                                <?= ($char['element_id'] ?? '') == $el['id'] ? 'selected' : '' ?>>
                                                <?= e($el['name_ru']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Регион *</label>
                                    <select name="region_id" class="form-control" required>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($regions as $reg): ?>
                                            <option value="<?= $reg['id'] ?>" 
                                                <?= ($char['region_id'] ?? '') == $reg['id'] ? 'selected' : '' ?>>
                                                <?= e($reg['name_ru']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Оружие *</label>
                                    <select name="weapon_id" class="form-control" required>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($weapons as $w): ?>
                                            <option value="<?= $w['id'] ?>" 
                                                <?= ($char['weapon_id'] ?? '') == $w['id'] ? 'selected' : '' ?>>
                                                <?= e($w['name_ru']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Рост (Модель) *</label>
                                    <select name="model_id" class="form-control" required>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($models as $m): ?>
                                            <option value="<?= $m['id'] ?>" 
                                                <?= ($char['model_id'] ?? '') == $m['id'] ? 'selected' : '' ?>>
                                                <?= e($m['name_ru']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Редкость *</label>
                                    <select name="rarity_id" class="form-control" required>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($rarities as $r): ?>
                                            <option value="<?= $r['id'] ?>" 
                                                <?= ($char['rarity_id'] ?? '') == $r['id'] ? 'selected' : '' ?>>
                                                <?= $r['stars'] ?> ★ (<?= e($r['name_ru']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Пол *</label>
                                    <select name="sex" class="form-control" required>
                                        <option value="Муж" <?= ($char['sex'] ?? '') == 'Муж' ? 'selected' : '' ?>>Мужской</option>
                                        <option value="Жен" <?= ($char['sex'] ?? '') == 'Жен' ? 'selected' : '' ?>>Женский</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_visible" 
                                               name="is_visible" value="1" 
                                               <?= ($char['is_visible'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="is_visible">Отображать на сайте</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Иконка персонажа -->
                        <div class="card card-primary">
                            <div class="card-header"><h3 class="card-title">Изображение</h3></div>
                            <div class="card-body text-center">
                                <?php if ($isEdit && !empty($char['icon_path'])): ?>
                                    <img src="<?= siteUrl($char['icon_path']) ?>" alt="Current Icon" 
                                         class="img-fluid mb-3" style="max-width: 150px; border-radius: 10px;" id="icon-preview">
                                    <p class="text-muted small">Текущая иконка</p>
                                <?php else: ?>
                                    <div id="icon-preview-container" style="display: none;">
                                        <img src="" alt="Icon preview" class="img-fluid mb-3" 
                                             style="max-width: 150px; border-radius: 10px;" id="icon-preview">
                                    </div>
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label>Выберите из медиа-библиотеки</label>
                                    <div class="input-group">
                                        <input type="hidden" name="icon_path" id="icon-path" 
                                               value="<?= e($char['icon_path'] ?? '') ?>">
                                        <input type="text" class="form-control" id="icon-filename" 
                                               value="<?= !empty($char['icon_path']) ? basename($char['icon_path']) : '' ?>" 
                                               readonly placeholder="Выберите иконку...">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-info" onclick="openMediaSelector()">
                                                <i class="fas fa-folder-open"></i> Выбрать
                                            </button>
                                            <?php if (!empty($char['icon_path'])): ?>
                                                <button type="button" class="btn btn-danger" onclick="clearIcon()">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <a href="<?= adminUrl('media/upload.php?category=characters&subcategory=icon') ?>" 
                                           target="_blank">Загрузить новую иконку</a>
                                    </small>
                                </div>
                                
                                <hr>
                                
                                <div class="form-group">
                                    <label>Или загрузить файл (PNG/JPG)</label>
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="icon" name="icon" 
                                               accept="image/png, image/jpeg">
                                        <label class="custom-file-label" for="icon">Выбрать файл...</label>
                                    </div>
                                    <small class="text-muted">Рекомендуемый размер: 256x256px</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-success btn-block btn-lg">
                                <i class="fas fa-save"></i> Сохранить персонажа
                            </button>
                            <a href="<?= adminUrl('characters/') ?>" class="btn btn-secondary btn-block">
                                <i class="fas fa-times"></i> Отмена
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<!-- Модальное окно выбора иконки -->
<div class="modal fade" id="iconSelectorModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Выбор иконки персонажа</h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Поле поиска -->
                <div class="form-group mb-3">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                        <input type="text" class="form-control" id="icon-search" 
                               placeholder="Поиск по имени файла..." onkeyup="filterIcons()">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" onclick="clearSearch()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="icon-loader" class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Загрузка иконок...</p>
                </div>
                <div id="icon-grid" class="row" style="display: none;"></div>
                <div id="icon-no-results" class="text-center py-4" style="display: none;">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Иконки не найдены</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// === АВТОГЕНЕРАЦИЯ SLUG ===
const nameEnInput = document.getElementById('name_en');
const slugInput = document.getElementById('slug');
const slugStatus = document.getElementById('slug-status');

// Флаг: пользователь вручную изменил slug
let slugManuallyEdited = false;

// Отслеживаем ручное редактирование slug
slugInput.addEventListener('input', function() {
    slugManuallyEdited = true;
    validateSlug();
});

// При вводе имени на английском — автоматически генерируем slug
nameEnInput.addEventListener('input', function() {
    // Автозаполнение работает только если slug не был изменён вручную
    // ИЛИ если slug пустой
    if (!slugManuallyEdited || slugInput.value === '') {
        slugInput.value = generateSlugFromText(this.value);
        validateSlug();
    }
});

// Функция генерации slug из текста
function generateSlugFromText(text) {
    return text
        .toLowerCase()                          // В нижний регистр
        .trim()                                 // Убираем пробелы по краям
        .replace(/[^a-z0-9\s-]/g, '')           // Удаляем всё кроме букв, цифр, пробелов и дефисов
        .replace(/\s+/g, '-')                   // Пробелы заменяем на дефисы
        .replace(/-+/g, '-')                    // Несколько дефисов подряд -> один
        .replace(/^-|-$/g, '');                 // Убираем дефисы в начале и конце
}

// Ручная генерация по кнопке
function generateSlug() {
    const nameEn = nameEnInput.value.trim();
    if (nameEn === '') {
        slugStatus.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Сначала введите имя на английском</span>';
        return;
    }
    
    slugInput.value = generateSlugFromText(nameEn);
    slugManuallyEdited = false; // Сбрасываем флаг, так как сгенерировали заново
    validateSlug();
    slugStatus.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Сгенерировано</span>';
    
    setTimeout(() => {
        slugStatus.innerHTML = '';
    }, 2000);
}

// Валидация slug в реальном времени
function validateSlug() {
    const slug = slugInput.value;
    
    if (slug === '') {
        slugStatus.innerHTML = '';
        return;
    }
    
    // Проверяем формат: только латиница, цифры, дефисы
    const isValid = /^[a-z0-9\-]+$/.test(slug);
    
    if (isValid) {
        slugStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Корректный формат</span>';
    } else {
        slugStatus.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Только латиница, цифры и дефисы</span>';
    }
}

// Первоначальная валидация при загрузке страницы
if (slugInput.value) {
    validateSlug();
}

// === ВЫБОР ИКОНКИ ИЗ МЕДИА-БИБЛИОТЕКИ ===
let allIcons = []; // Храним все иконки для фильтрации

function openMediaSelector() {
    const modal = $('#iconSelectorModal');
    modal.modal('show');
    loadIcons();
}

function loadIcons() {
    $('#icon-loader').show();
    $('#icon-grid').hide().empty();
    $('#icon-no-results').hide();
    $('#icon-search').val('');
    
    fetch('<?= adminUrl('media/api/get_icons.php') ?>')
        .then(response => response.json())
        .then(data => {
            $('#icon-loader').hide();
            allIcons = data; // Сохраняем все иконки
            
            if (data.length === 0) {
                $('#icon-no-results').html('<p class="text-muted">Нет загруженных иконок</p><a href="<?= adminUrl('media/upload.php?category=characters&subcategory=icon') ?>" class="btn btn-primary btn-sm" target="_blank">Загрузить иконки</a>').show();
                return;
            }
            
            displayIcons(data);
        })
        .catch(err => {
            console.error('Ошибка загрузки:', err);
            $('#icon-loader').html('<p class="text-danger">Ошибка загрузки иконок</p>');
        });
}

function displayIcons(icons) {
    $('#icon-grid').empty();
    
    if (icons.length === 0) {
        $('#icon-grid').hide();
        $('#icon-no-results').show();
        return;
    }
    
    const grid = $('#icon-grid');
    icons.forEach(item => {
        const col = $('<div class="col-md-4 col-sm-6 mb-3 icon-col"></div>');
        const isSelected = '<?= e($char['icon_path'] ?? '') ?>' === item.path;
        const card = $(`
            <div class="card icon-item ${isSelected ? 'border-success' : ''}" style="cursor: pointer;" 
                 data-path="${item.path}" data-filename="${item.filename}">
                <div class="card-body text-center p-2">
                    <img src="<?= siteUrl('') ?>${item.path}" 
                         alt="${item.alt_text || item.filename}" 
                         class="img-fluid mb-2" style="max-height: 80px;">
                    <p class="small mb-0 text-truncate" title="${item.filename}">${item.filename}</p>
                    ${isSelected ? '<span class="badge badge-success mt-1">Выбрано</span>' : ''}
                </div>
            </div>
        `);
        col.append(card);
        grid.append(col);
    });
    
    $('.icon-item').on('click', function() {
        selectIcon($(this).data('path'), $(this).data('filename'));
    });
    
    $('#icon-grid').show();
    $('#icon-no-results').hide();
}

function filterIcons() {
    const searchTerm = $('#icon-search').val().toLowerCase();
    
    if (searchTerm === '') {
        displayIcons(allIcons);
        return;
    }
    
    const filtered = allIcons.filter(icon => 
        icon.filename.toLowerCase().includes(searchTerm) ||
        (icon.alt_text && icon.alt_text.toLowerCase().includes(searchTerm))
    );
    
    displayIcons(filtered);
}

function clearSearch() {
    $('#icon-search').val('');
    filterIcons();
    $('#icon-search').focus();
}

function selectIcon(path, filename) {
    $('#icon-path').val(path);
    $('#icon-filename').val(filename);
    
    // Обновляем превью
    if ($('#icon-preview-container').length) {
        $('#icon-preview-container').show();
    }
    $('#icon-preview').attr('src', '<?= siteUrl('') ?>' + path);
    
    $('#iconSelectorModal').modal('hide');
}

function clearIcon() {
    $('#icon-path').val('');
    $('#icon-filename').val('');
    $('#icon-preview-container').hide();
    location.reload();
}

// === Обновление имени файла в input type="file" ===
$('.custom-file-input').on('change', function() {
    let fileName = $(this).val().split('\\').pop();
    $(this).next('.custom-file-label').addClass("selected").html(fileName);
});
</script>

<style>
.icon-item:hover {
    border-color: #38a6c2;
    box-shadow: 0 0 10px rgba(56,166,194,0.3);
}
.icon-item.border-success {
    border-width: 2px;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$dict_id  = (int)($_GET['dict_id'] ?? 0);
$item_id  = (int)($_GET['item_id'] ?? 0);
$isEdit   = $item_id > 0;

try {
    $pdo = getDB();
    
    // Получаем информацию о справочнике
    $stmt = $pdo->prepare("SELECT * FROM dictionaries WHERE id = ?");
    $stmt->execute([$dict_id]);
    $dict = $stmt->fetch();
    
    if (!$dict) {
        setFlash('danger', 'Справочник не найден');
        header('Location: ' . adminUrl('dictionaries/'));
        exit;
    }
    
    // Получаем колонки таблицы
    $columns = $pdo->query("SHOW COLUMNS FROM `{$dict['table_name']}`")->fetchAll();
    $columns = array_filter($columns, fn($c) => $c['Field'] !== 'id');
    
    // Если редактируем — загружаем данные
    $item = [];
    if ($isEdit) {
        $stmt = $pdo->prepare("SELECT * FROM `{$dict['table_name']}` WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            setFlash('danger', 'Запись не найдена');
            header('Location: ' . adminUrl('dictionaries/view.php?id=' . $dict_id));
            exit;
        }
    }
    
    $pageTitle = ($isEdit ? 'Редактирование: ' : 'Новая запись: ') . $dict['name'];
    
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    header('Location: ' . adminUrl('dictionaries/'));
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> 
                <?= $isEdit ? 'Редактирование записи' : 'Новая запись' ?>
                <small class="text-muted">(<?= e($dict['name']) ?>)</small>
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('dictionaries/save_item.php') ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="dict_id" value="<?= $dict_id ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="item_id" value="<?= $item_id ?>">
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <?php foreach ($columns as $col): 
                            $fieldName = $col['Field'];
                            $value = $item[$fieldName] ?? '';
                            $type = $col['Type'];
                            $isNullable = $col['Null'] === 'YES';
                            $isRequired = !$isNullable && $col['Default'] === null;
                            
                            // Проверяем, является ли поле полем для иконки
                            $isIconField = (stripos($fieldName, 'icon') !== false);
                        ?>
                            <div class="form-group">
                                <label>
                                    <?= e($fieldName) ?>
                                    <?php if ($isRequired): ?><span class="text-danger">*</span><?php endif; ?>
                                    <small class="text-muted">(<?= e($type) ?>)</small>
                                </label>
                                
                                <?php if ($isIconField && !empty($value)): ?>
                                    <!-- Превью текущей иконки -->
                                    <div class="mb-2">
                                        <img src="<?= siteUrl($value) ?>" alt="Current icon" 
                                             onerror="this.style.display='none'"
                                             style="width:60px; height:60px; object-fit:contain; border-radius:5px; border:1px solid #38a6c2; background:#1e1e28;">
                                        <p class="text-muted small mt-1">Текущий путь: <?= e($value) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php 
                                // Определяем тип поля по типу в БД
                                if (stripos($type, 'text') !== false): ?>
                                    <textarea name="<?= e($fieldName) ?>" class="form-control" rows="4" <?= $isRequired ? 'required' : '' ?>><?= e($value) ?></textarea>
                                <?php elseif (stripos($type, 'int') !== false || stripos($type, 'decimal') !== false): ?>
                                    <input type="number" name="<?= e($fieldName) ?>" class="form-control" 
                                           value="<?= e($value) ?>" <?= $isRequired ? 'required' : '' ?> step="any">
                                <?php elseif (stripos($type, 'enum') !== false): 
                                    // Извлекаем значения ENUM
                                    preg_match("/^enum\('(.*)'\)$/i", $type, $matches);
                                    $enumValues = explode("','", $matches[1] ?? '');
                                ?>
                                    <select name="<?= e($fieldName) ?>" class="form-control" <?= $isRequired ? 'required' : '' ?>>
                                        <option value="">Выберите...</option>
                                        <?php foreach ($enumValues as $ev): ?>
                                            <option value="<?= e($ev) ?>" <?= $value == $ev ? 'selected' : '' ?>><?= e($ev) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif (stripos($type, 'tinyint(1)') !== false): ?>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="<?= e($fieldName) ?>" 
                                               name="<?= e($fieldName) ?>" value="1" <?= $value ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="<?= e($fieldName) ?>">Активно</label>
                                    </div>
                                <?php elseif ($isIconField): ?>
                                    <!-- Поле для загрузки иконки -->
                                    <div class="input-group">
                                        <input type="text" name="<?= e($fieldName) ?>" class="form-control" 
                                               value="<?= e($value) ?>" <?= $isRequired ? 'required' : '' ?>
                                               placeholder="images/dictionaries/<?= e($dict['code']) ?>/icon.png">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('icon_upload_<?= $fieldName ?>').click()">
                                                <i class="fas fa-upload"></i> Загрузить
                                            </button>
                                            <button type="button" class="btn btn-outline-info" onclick="openMediaSelector('<?= e($fieldName) ?>', 'dictionaries')">
                                                <i class="fas fa-folder-open"></i> Выбрать
                                            </button>
                                        </div>
                                    </div>
                                    <input type="file" id="icon_upload_<?= $fieldName ?>" class="d-none" 
                                           name="icon_upload_<?= $fieldName ?>" accept="image/png, image/jpeg, image/svg+xml">
                                    <small class="text-muted">Можно ввести путь вручную или загрузить файл</small>
                                <?php else: ?>
                                    <input type="text" name="<?= e($fieldName) ?>" class="form-control" 
                                           value="<?= e($value) ?>" <?= $isRequired ? 'required' : '' ?>>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="<?= adminUrl('dictionaries/view.php?id=' . $dict_id) ?>" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Отмена
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
// Обновление имени файла при выборе (не затрагивает поле code)
document.querySelectorAll('input[type="file"]').forEach(function(input) {
    input.addEventListener('change', function() {
        const fileName = this.files[0] ? this.files[0].name : 'Файл не выбран';
        // Находим именно текстовое поле для иконки (не code!)
        const textInput = this; // это сам input type="file"
        // Обновляем label файла, а не текстовое поле
        const label = textInput.nextElementSibling;
        if (label && label.classList.contains('custom-file-label')) {
            label.textContent = fileName;
        }
    });
});
</script>

<script>
function openMediaSelector(fieldName, category = 'all') {
    const width = 900;
    const height = 700;
    const left = (screen.width - width) / 2;
    const top = (screen.height - height) / 2;
    
    window.open(
        '<?= adminUrl('media/select.php') ?>?category=' + category,
        'mediaSelector',
        `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
    );
    
    window.currentMediaField = fieldName;
}

function onMediaFileSelected(path, filename) {
    if (window.currentMediaField) {
        const field = document.getElementById('field_' + window.currentMediaField);
        if (field) {
            field.value = path;
        }
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
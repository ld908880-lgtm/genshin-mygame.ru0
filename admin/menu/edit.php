<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Редактирование пункта меню';
$item = null;
$isEdit = false;

try {
    $pdo = getDB();
    
    // Получаем список всех пунктов для выпадающего списка "Родитель"
    $allItems = $pdo->query("SELECT id, title, location FROM menu_items ORDER BY location ASC, sort_order ASC")->fetchAll();
    
    // Получаем список групп меню (для футера)
    $allGroups = $pdo->query("SELECT id, title FROM menu_groups WHERE is_visible = 1 ORDER BY sort_order ASC")->fetchAll();

    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $isEdit = true;
        $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $item = $stmt->fetch();
        
        if (!$item) {
            setFlash('danger', 'Пункт меню не найден');
            header('Location: ' . adminUrl('menu/'));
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
                <?= $isEdit ? 'Редактирование: ' . e($item['title']) : 'Новый пункт меню' ?>
            </h1>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="<?= adminUrl('menu/save.php') ?>" method="POST">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Основные настройки</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Название пункта *</label>
                                    <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" required placeholder="Например: Интерактивная карта">
                                </div>
                                
                                <div class="form-group">
                                    <label>Ссылка (URL) *</label>
                                    <input type="text" name="url" class="form-control" value="<?= e($item['url'] ?? '') ?>" required placeholder="game.html или https://...">
                                    <small class="text-muted">Для внутренних страниц используйте относительный путь (например, <code>game.html</code> или <code>about</code>).</small>
                                </div>

                                <div class="form-group">
                                    <label>Локация *</label>
                                    <select name="location" id="location-select" class="form-control" required>
                                        <option value="header" <?= ($item['location'] ?? '') === 'header' ? 'selected' : '' ?>>Header (Шапка сайта)</option>
                                        <option value="footer" <?= ($item['location'] ?? '') === 'footer' ? 'selected' : '' ?>>Footer (Подвал сайта)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" id="group-wrapper" style="<?= ($item['location'] ?? 'header') === 'header' ? 'display:none;' : '' ?>">
                                    <label>Группа меню (для Footer)</label>
                                    <select name="group_id" class="form-control">
                                        <option value="0">— Без группы —</option>
                                        <?php foreach ($allGroups as $grp): ?>
                                            <option value="<?= $grp['id'] ?>" <?= ($item['group_id'] ?? 0) == $grp['id'] ? 'selected' : '' ?>>
                                                <?= e($grp['title']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Выберите блок в футере, куда попадёт эта ссылка.</small>
                                </div>

                                <div class="form-group">
                                    <label>Родительский пункт</label>
                                    <select name="parent_id" class="form-control">
                                        <option value="0">— Нет (корневой пункт) —</option>
                                        <?php foreach ($allItems as $parent): ?>
                                            <?php if ($isEdit && $parent['id'] == $item['id']) continue; // Нельзя быть родителем самому себе ?>
                                            <option value="<?= $parent['id'] ?>" <?= ($item['parent_id'] ?? 0) == $parent['id'] ? 'selected' : '' ?>>
                                                [<?= ucfirst($parent['location']) ?>] <?= e($parent['title']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Для создания выпадающих подменю.</small>
                                </div>

                                <div class="form-group">
                                    <label>Порядок сортировки</label>
                                    <input type="number" name="sort_order" class="form-control" value="<?= $item['sort_order'] ?? 0 ?>">
                                    <small class="text-muted">Меньшее число = раньше в списке.</small>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_visible" name="is_visible" value="1" <?= ($item['is_visible'] ?? 1) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="is_visible">Отображать на сайте</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="<?= adminUrl('menu/') ?>" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Отмена
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
// Скрываем/показываем выбор группы в зависимости от локации
document.getElementById('location-select').addEventListener('change', function() {
    const groupWrapper = document.getElementById('group-wrapper');
    if (this.value === 'footer') {
        groupWrapper.style.display = 'block';
    } else {
        groupWrapper.style.display = 'none';
        // Сбрасываем выбор группы, если переключились на Header
        groupWrapper.querySelector('select').value = '0';
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Категории медиа';

try {
    $pdo = getDB();

    // Получаем все категории с количеством файлов
    $categories = $pdo->query("
    SELECT mc.*,
    (
        SELECT COUNT(*) 
        FROM media m 
        WHERE m.category_id = mc.id 
           OR m.category_id IN (
               SELECT id FROM media_categories 
               WHERE parent_id = mc.id
           )
    ) as file_count,
    (   SELECT COUNT(*) FROM media_categories WHERE parent_id = mc.id) as subcat_count
        FROM media_categories mc
        ORDER BY mc.sort_order ASC
    ")->fetchAll();

    // Строим дерево
    $tree = [];
    $children = [];

    foreach ($categories as $cat) {
        if ($cat['parent_id'] === null) {
            $tree[$cat['id']] = $cat;
        } else {
            $children[$cat['parent_id']][] = $cat;
        }
    }

} catch (Throwable $e) {
    setFlash('danger', 'Ошибка: ' . $e->getMessage());
    $tree = [];
    $children = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-folder-tree"></i> Категории медиа
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('media/sync.php') ?>" class="btn btn-warning"
                        onclick="return confirm('Запустить синхронизацию папок с БД?\n\nСкрипт просканирует папку images/ и добавит недостающие категории.');">
                        <i class="fas fa-sync-alt"></i> Синхронизировать
                    </a>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addCategoryModal">
                        <i class="fas fa-plus"></i> Добавить категорию
                    </button>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <?php if (empty($tree)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Категории не созданы.
                    <a href="#" data-toggle="modal" data-target="#addCategoryModal">Создать первую категорию</a>
                </div>
            <?php else: ?>
                <?php foreach ($tree as $root): ?>
                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h3 class="card-title mb-0">
                                        <i class="<?= e($root['icon']) ?>"></i>
                                        <?= e($root['name']) ?>
                                        <small class="text-muted">(<?= e($root['code']) ?>)</small>

                                        <!-- БЕЙДЖ АКТИВНОСТИ -->
                                        <?php if ($root['is_active']): ?>
                                            <span class="badge badge-success ml-2">
                                                <i class="fas fa-check-circle"></i> Активна
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary ml-2">
                                                <i class="fas fa-pause-circle"></i> Неактивна
                                            </span>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                                <div class="col-md-6 text-right">
                                    <span class="badge badge-info"><?= $root['file_count'] ?> файлов</span>
                                    <span class="badge badge-secondary"><?= $root['subcat_count'] ?> подкатегорий</span>

                                    <a href="<?= adminUrl('media/categories_edit.php?id=' . $root['id']) ?>"
                                        class="btn btn-sm btn-warning ml-2" title="Редактировать">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success ml-2"
                                        onclick="addSubcategory(<?= $root['id'] ?>)" title="Добавить подкатегорию">
                                        <i class="fas fa-folder-plus"></i>
                                    </button>
                                    <a href="<?= adminUrl('media/categories_delete.php?id=' . $root['id']) ?>"
                                        class="btn btn-sm btn-danger ml-2"
                                        onclick="return confirm('Удалить категорию «<?= e($root['name']) ?>»?\n\nВсе файлы в этой категории потеряют привязку к категории.\nПапка <?= e($root['full_path']) ?> будет удалена с диска.');"
                                        title="Удалить категорию">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (isset($children[$root['id']])): ?>
                                <div class="row">
                                    <?php foreach ($children[$root['id']] as $sub): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="border rounded p-3" style="background: rgba(56,166,194,0.1);">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <h5 class="mb-1">
                                                            <i class="<?= e($sub['icon']) ?>"></i>
                                                            <?= e($sub['name']) ?>
                                                            <small class="text-muted">(<?= e($sub['code']) ?>)</small>

                                                            <!-- БЕЙДЖ АКТИВНОСТИ ДЛЯ ПОДКАТЕГОРИИ -->
                                                            <?php if ($sub['is_active']): ?>
                                                                <span class="badge badge-success" style="font-size: 10px;">
                                                                    <i class="fas fa-check"></i>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge badge-secondary" style="font-size: 10px;">
                                                                    <i class="fas fa-pause"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </h5>
                                                        <small class="text-muted">
                                                            <code>images/<?= e($sub['full_path']) ?></code>
                                                        </small>
                                                    </div>
                                                    <div class="text-right">
                                                        <span class="badge badge-info"><?= $sub['file_count'] ?> файлов</span>
                                                    </div>
                                                </div>
                                                <div class="mt-2">
                                                    <a href="<?= adminUrl('media/?category=' . $sub['code']) ?>"
                                                        class="btn btn-sm btn-info" title="Просмотреть файлы">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="<?= adminUrl('media/categories_edit.php?id=' . $sub['id']) ?>"
                                                        class="btn btn-sm btn-warning" title="Редактировать">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-success"
                                                        onclick="addSubcategory(<?= $sub['id'] ?>)" title="Добавить подкатегорию">
                                                        <i class="fas fa-folder-plus"></i>
                                                    </button>
                                                    <a href="<?= adminUrl('media/categories_delete.php?id=' . $sub['id']) ?>"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Удалить подкатегорию «<?= e($sub['name']) ?>»?\n\nПапка <?= e($sub['full_path']) ?> будет удалена с диска.');"
                                                        title="Удалить">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-folder-open"></i> Нет подкатегорий
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal: Add Category -->
<div class="modal fade" id="addCategoryModal">
    <div class="modal-dialog">
        <form action="<?= adminUrl('media/categories_save.php') ?>" method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Добавить категорию</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Код (латиница) *</label>
                        <input type="text" name="code" class="form-control" required pattern="[a-z0-9_]+">
                        <small class="text-muted">Используется в URL и путях</small>
                    </div>
                    <div class="form-group">
                        <label>Имя папки *</label>
                        <input type="text" name="folder_name" class="form-control" required>
                        <small class="text-muted">Будет создана папка: images/[путь_родителя]/[эта_папка]</small>
                    </div>
                    <div class="form-group">
                        <label>Родительская категория</label>
                        <select name="parent_id" class="form-control">
                            <option value="0">— Корневая категория —</option>
                            <?php foreach ($tree as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                                <?php if (isset($children[$cat['id']])): ?>
                                    <?php foreach ($children[$cat['id']] as $sub): ?>
                                        <option value="<?= $sub['id'] ?>">&nbsp;&nbsp;— <?= e($sub['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Иконка (FontAwesome)</label>
                        <input type="text" name="icon" class="form-control" value="fas fa-folder">
                        <small class="text-muted">
                            <a href="https://fontawesome.com/icons" target="_blank">Выбрать иконку</a>
                        </small>
                    </div>
                    <div class="form-group">
                        <label>Порядок сортировки</label>
                        <input type="number" name="sort_order" class="form-control" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Создать</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function addSubcategory(parentId) {
        const modal = $('#addCategoryModal');
        modal.find('select[name="parent_id"]').val(parentId);
        modal.find('.modal-title').text('Добавить подкатегорию');
        modal.modal('show');
    }

    $('#addCategoryModal').on('hidden.bs.modal', function () {
        $(this).find('.modal-title').text('Добавить категорию');
        $(this).find('form')[0].reset();
        $(this).find('select[name="parent_id"]').val('0');
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
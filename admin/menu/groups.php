<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Группы меню (Footer)';

try {
    $pdo = getDB();
    $groups = $pdo->query("SELECT * FROM menu_groups ORDER BY sort_order ASC")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $groups = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780"><i class="fas fa-layer-group"></i> Группы меню (Footer)</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addGroupModal">
                        <i class="fas fa-plus"></i> Добавить группу
                    </button>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название группы</th>
                                <th>Количество ссылок</th>
                                <th>Порядок</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($groups)): ?>
                                <tr><td colspan="6" class="text-center">Группы не найдены</td></tr>
                            <?php else: ?>
                                <?php foreach ($groups as $group): ?>
                                    <?php
                                    // Считаем количество ссылок в группе
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE group_id = ?");
                                    $stmt->execute([$group['id']]);
                                    $itemsCount = $stmt->fetchColumn();
                                    ?>
                                    <tr>
                                        <td><?= $group['id'] ?></td>
                                        <td><strong><?= e($group['title']) ?></strong></td>
                                        <td><?= $itemsCount ?> ссыл.</td>
                                        <td><?= $group['sort_order'] ?></td>
                                        <td>
                                            <?php if ($group['is_visible']): ?>
                                                <span class="badge badge-success">Видна</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Скрыта</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= adminUrl('menu/?group=' . $group['id']) ?>" 
                                               class="btn btn-sm btn-info" title="Управление ссылками">
                                                <i class="fas fa-link"></i> Ссылки
                                            </a>
                                            <button type="button" class="btn btn-sm btn-warning" 
                                                    onclick="editGroup(<?= $group['id'] ?>, '<?= e($group['title']) ?>', <?= $group['sort_order'] ?>)" 
                                                    title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="<?= adminUrl('menu/delete_group.php?id=' . $group['id']) ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Удалить группу? Все ссылки внутри будут отвязаны.');" 
                                               title="Удалить">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal: Add Group -->
<div class="modal fade" id="addGroupModal">
    <div class="modal-dialog">
        <form action="<?= adminUrl('menu/save_group.php') ?>" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Добавить группу меню</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название группы *</label>
                        <input type="text" name="title" class="form-control" required placeholder="Например: Полезные ссылки">
                    </div>
                    <div class="form-group">
                        <label>Порядок сортировки</label>
                        <input type="number" name="sort_order" class="form-control" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Сохранить</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function editGroup(id, title, sortOrder) {
    // Здесь можно добавить модальное окно для редактирования
    // Пока просто перенаправляем на редактирование через GET-параметры
    window.location = '<?= adminUrl('menu/save_group.php') ?>?edit=' + id;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
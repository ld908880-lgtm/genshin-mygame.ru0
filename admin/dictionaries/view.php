<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);

try {
    $pdo = getDB();
    
    // Получаем информацию о справочнике
    $stmt = $pdo->prepare("SELECT * FROM dictionaries WHERE id = ?");
    $stmt->execute([$id]);
    $dict = $stmt->fetch();
    
    if (!$dict) {
        setFlash('danger', 'Справочник не найден');
        header('Location: ' . adminUrl('dictionaries/'));
        exit;
    }
    
    // Получаем все записи из таблицы справочника
    $items = $pdo->query("SELECT * FROM `{$dict['table_name']}` ORDER BY sort_order ASC, id ASC")->fetchAll();
    
    // Определяем колонки таблицы (кроме id)
    $columns = $pdo->query("SHOW COLUMNS FROM `{$dict['table_name']}`")->fetchAll();
    $columns = array_filter($columns, fn($c) => $c['Field'] !== 'id');
    
    $pageTitle = $dict['name'];
    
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
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="<?= e($dict['icon']) ?>"></i> <?= e($dict['name']) ?>
                    </h1>
                    <small class="text-muted">Таблица: <code><?= e($dict['table_name']) ?></code></small>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('dictionaries/') ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Назад
                    </a>
                    <a href="<?= adminUrl('dictionaries/edit_item.php?dict_id=' . $id) ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Добавить запись
                    </a>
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
                                <th style="width:60px">ID</th>
                                <?php foreach ($columns as $col): ?>
                                    <th><?= e($col['Field']) ?></th>
                                <?php endforeach; ?>
                                <th style="width:120px">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr><td colspan="<?= count($columns) + 2 ?>" class="text-center">Записей нет</td></tr>
                            <?php else: ?>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?= $item['id'] ?></td>
                                        <?php foreach ($columns as $col): 
                                            $fieldName = $col['Field'];
                                            $value = $item[$fieldName] ?? '—';
                                        ?>
                                            <td>
                                                <?php 
                                                // Если поле называется icon или содержит 'icon' и есть значение
                                                if (stripos($fieldName, 'icon') !== false && !empty($value) && $value !== '—'): 
                                                ?>
                                                    <img src="<?= siteUrl($value) ?>" alt="<?= e($fieldName) ?>" 
                                                         onerror="this.style.display='none'"
                                                         style="width:40px; height:40px; object-fit:contain; border-radius:5px; background:#1e1e28;">
                                                    <br><small class="text-muted"><?= e($value) ?></small>
                                                <?php else: ?>
                                                    <?= e($value) ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <a href="<?= adminUrl('dictionaries/edit_item.php?dict_id=' . $id . '&item_id=' . $item['id']) ?>" 
                                               class="btn btn-sm btn-info" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= adminUrl('dictionaries/delete_item.php?dict_id=' . $id . '&item_id=' . $item['id']) ?>" 
                                               class="btn btn-sm btn-danger" 
                                               title="Удалить"
                                               onclick="return confirm('Удалить эту запись?');">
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
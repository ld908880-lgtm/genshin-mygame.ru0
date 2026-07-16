<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Управление меню';

try {
    $pdo = getDB();
    $items = $pdo->query("
        SELECT m.*, g.title AS group_title 
        FROM menu_items m
        LEFT JOIN menu_groups g ON m.group_id = g.id
        ORDER BY m.location ASC, m.sort_order ASC, m.id ASC
    ")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $items = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780"><i class="fas fa-bars"></i> Меню сайта</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('menu/edit.php') ?>" class="btn btn-primary"><i class="fas fa-plus"></i>
                        Добавить пункт</a>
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
                                <th>Локация</th>
                                <th>Название</th>
                                <th>Ссылка (URL)</th>
                                <th>Группа меню</th>
                                <th>Родитель</th>
                                <th>Порядок</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($items)): ?>
                                <tr>
                                    <td colspan="9" class="text-center">Пункты меню не найдены</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td data-label="ID"><?= $item['id'] ?></td>
                                        <td data-label="Локация">
                                            <?php if ($item['location'] === 'header'): ?>
                                                <span class="badge badge-primary">Header</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Footer</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Название"><strong><?= e($item['title']) ?></strong></td>
                                        <td data-label="Ссылка (URL)" title="<?= e($item['url']) ?>">
                                            <?php
                                            $url = $item['url'];
                                            // Проверяем, является ли ссылка абсолютной
                                            $isAbsolute = (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0);

                                            if ($isAbsolute): ?>
                                                <!-- Внешняя ссылка -->
                                                <a href="<?= e($url) ?>" target="_blank" class="text-info">
                                                    <?php
                                                    // Сокращаем длинные URL
                                                    if (mb_strlen($url) > 40) {
                                                        if (preg_match('#^https?://([^/]+)#', $url, $matches)) {
                                                            echo htmlspecialchars($matches[1]);
                                                        } else {
                                                            echo htmlspecialchars(mb_substr($url, 0, 37)) . '...';
                                                        }
                                                    } else {
                                                        echo htmlspecialchars($url);
                                                    }
                                                    ?>
                                                </a>
                                            <?php else: ?>
                                                <!-- Внутренняя ссылка - добавляем базовый путь -->
                                                <a href="<?= adminUrl('../') . $url ?>" target="_blank" class="text-info">
                                                    <?= e($url) ?>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Группа меню">
                                            <?php if (!empty($item['group_title'])): ?>
                                                <span class="badge badge-secondary" title="ID группы: <?= $item['group_id'] ?>">
                                                    <i class="fas fa-layer-group"></i> <?= e($item['group_title']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Родитель"><?= $item['parent_id'] ? 'ID: ' . $item['parent_id'] : '—' ?>
                                        </td>
                                        <td data-label="Порядок"><?= $item['sort_order'] ?></td>
                                        <td data-label="Статус">
                                            <?php if ($item['is_visible']): ?>
                                                <span class="badge badge-success">Виден</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Скрыт</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Действия">
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= adminUrl('menu/edit.php?id=' . $item['id']) ?>"
                                                    class="btn btn-info" title="Редактировать">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?= adminUrl('menu/delete.php?id=' . $item['id']) ?>"
                                                    class="btn btn-danger" title="Удалить"
                                                    onclick="return confirm('Удалить пункт меню?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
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
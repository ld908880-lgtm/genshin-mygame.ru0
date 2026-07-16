<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Управление страницами';

try {
    $pdo = getDB();
    $sql = "
        SELECT p.id, p.title, p.slug, p.is_published, p.sort_order, t.name AS template_name
        FROM pages p
        LEFT JOIN page_templates t ON p.template_id = t.id
        ORDER BY p.sort_order ASC, p.id DESC
    ";
    $pages = $pdo->query($sql)->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $pages = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-file-alt"></i> Страницы сайта
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('pages/edit.php') ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Создать страницу
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Заголовок</th>
                                <th>URL (Slug)</th>
                                <th>Шаблон</th>
                                <th>Порядок</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pages)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Страницы не найдены</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pages as $page): ?>
                                    <tr>
                                        <td><?= $page['id'] ?></td>
                                        <td><strong><?= e($page['title']) ?></strong></td>
                                        <td>
                                            <a href="<?= siteUrl($page['slug']) ?>" target="_blank" class="page-link-preview"
                                                title="Открыть страницу">
                                                <i class="fas fa-external-link-alt"></i>
                                                <span class="slug-text">/<?= e($page['slug']) ?></span>
                                            </a>
                                        </td>
                                        <td><?= e($page['template_name']) ?></td>
                                        <td><?= $page['sort_order'] ?></td>
                                        <td>
                                            <?php if ($page['is_published']): ?>
                                                <span class="badge badge-success">Опубликована</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Черновик</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= adminUrl('pages/edit.php?id=' . $page['id']) ?>"
                                                class="btn btn-sm btn-info" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= adminUrl('pages/delete.php?id=' . $page['id']) ?>"
                                                class="btn btn-sm btn-danger" title="Удалить"
                                                onclick="return confirm('Удалить страницу «<?= e($page['title']) ?>»?');">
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
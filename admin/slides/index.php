<?php
require_once __DIR__ . '/../config.php';
requireAuth();

$pageTitle = 'Управление слайдером';

try {
    $pdo = getDB();
    $slides = $pdo->query("SELECT * FROM slides ORDER BY sort_order ASC, id DESC")->fetchAll();
} catch (Throwable $e) {
    setFlash('danger', 'Ошибка БД: ' . $e->getMessage());
    $slides = [];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0" style="color:#FFD780">
                        <i class="fas fa-images"></i> Слайдер главной страницы
                    </h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= adminUrl('slides/edit.php') ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Добавить слайд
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
                                <th style="width:50px">ID</th>
                                <th style="width:150px">Изображение</th>
                                <th>Заголовок</th>
                                <th>Подзаголовок</th>
                                <th>Ссылка</th>
                                <th style="width:80px">Порядок</th>
                                <th style="width:100px">Статус</th>
                                <th style="width:120px">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($slides)): ?>
                                <tr><td colspan="8" class="text-center">Слайды не найдены</td></tr>
                            <?php else: ?>
                                <?php foreach ($slides as $slide): ?>
                                    <tr>
                                        <td><?= $slide['id'] ?></td>
                                        <td>
                                            <?php if ($slide['image_path']): ?>
                                                <img src="<?= siteUrl($slide['image_path']) ?>" alt="slide" 
                                                     style="width:120px; height:70px; object-fit:cover; border-radius:5px;">
                                            <?php else: ?>
                                                <span class="text-muted">Нет</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= e($slide['title']) ?></strong></td>
                                        <td><?= e($slide['subtitle']) ?></td>
                                        <td>
                                            <?php if ($slide['link_url']): ?>
                                                <a href="<?= e($slide['link_url']) ?>" target="_blank" class="text-info">
                                                    <i class="fas fa-external-link-alt"></i> <?= e($slide['link_url']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $slide['sort_order'] ?></td>
                                        <td>
                                            <?php if ($slide['is_active']): ?>
                                                <span class="badge badge-success">Активен</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Скрыт</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= adminUrl('slides/edit.php?id=' . $slide['id']) ?>" 
                                               class="btn btn-sm btn-info" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= adminUrl('slides/delete.php?id=' . $slide['id']) ?>" 
                                               class="btn btn-sm btn-danger" 
                                               title="Удалить"
                                               onclick="return confirm('Удалить этот слайд?');">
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
<?php
require_once __DIR__ . '/config.php';
requireAuth();

$pageTitle = 'Дашборд';

// Статистика
$pdo = getDB();
$stats = [
    'characters' => $pdo->query("SELECT COUNT(*) FROM characters")->fetchColumn(),
    'pages'      => $pdo->query("SELECT COUNT(*) FROM pages")->fetchColumn(),
    'slides'     => $pdo->query("SELECT COUNT(*) FROM slides")->fetchColumn(),
    'media'      => $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn(),
];

include __DIR__ . '/includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <h1 class="m-0" style="color:#FFD780">
                <i class="fas fa-tachometer-alt"></i> Панель управления
            </h1>
        </div>
    </div>
    
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?= $stats['characters'] ?></h3>
                            <p>Персонажей</p>
                        </div>
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <a href="<?= adminUrl('characters/') ?>" class="small-box-footer">
                            Управление <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?= $stats['pages'] ?></h3>
                            <p>Страниц</p>
                        </div>
                        <div class="icon"><i class="fas fa-file-alt"></i></div>
                        <a href="<?= adminUrl('pages/') ?>" class="small-box-footer">
                            Управление <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?= $stats['slides'] ?></h3>
                            <p>Слайдов</p>
                        </div>
                        <div class="icon"><i class="fas fa-images"></i></div>
                        <a href="<?= adminUrl('slides/') ?>" class="small-box-footer">
                            Управление <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?= $stats['media'] ?></h3>
                            <p>Медиа-файлов</p>
                        </div>
                        <div class="icon"><i class="fas fa-photo-video"></i></div>
                        <a href="<?= adminUrl('media/') ?>" class="small-box-footer">
                            Открыть <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle"></i> Быстрые действия</h3>
                </div>
                <div class="card-body">
                    <a href="<?= adminUrl('characters/edit.php') ?>" class="btn btn-primary mr-2">
                        <i class="fas fa-plus"></i> Добавить персонажа
                    </a>
                    <a href="<?= adminUrl('pages/edit.php') ?>" class="btn btn-success mr-2">
                        <i class="fas fa-plus"></i> Создать страницу
                    </a>
                    <a href="<?= adminUrl('slides/edit.php') ?>" class="btn btn-warning mr-2">
                        <i class="fas fa-plus"></i> Добавить слайд
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
$current = basename($_SERVER['PHP_SELF']);
$folder = basename(dirname($_SERVER['PHP_SELF']));

function isActive(string $file, string $current, string $folder = ''): string
{
    if ($folder && basename(dirname($current)) === $folder)
        return 'active';
    return $current === $file ? 'active' : '';
}
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="<?= adminUrl() ?>" class="brand-link">
        <span class="brand-text font-weight-light" style="color:#FFD780">
            <b>Genshin</b> ✧ Admin
        </span>
    </a>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview">
                <li class="nav-item">
                    <a href="<?= adminUrl() ?>" class="nav-link <?= isActive('index.php', $current) ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Дашборд</p>
                    </a>
                </li>
                <li class="nav-header">КОНТЕНТ</li>
                <li class="nav-item">
                    <a href="<?= adminUrl('characters/') ?>"
                        class="nav-link <?= isActive('index.php', $current, 'characters') ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Персонажи</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('pages/') ?>"
                        class="nav-link <?= isActive('index.php', $current, 'pages') ?>">
                        <i class="nav-icon fas fa-file-alt"></i>
                        <p>Страницы</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('slides/') ?>"
                        class="nav-link <?= isActive('index.php', $current, 'slides') ?>">
                        <i class="nav-icon fas fa-images"></i>
                        <p>Слайдер</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('menu/') ?>" class="nav-link <?= isActive('index.php', $current, 'menu') ?>">
                        <i class="nav-icon fas fa-bars"></i>
                        <p>Меню сайта</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('media/') ?>"
                        class="nav-link <?= isActive('index.php', $current, 'media') ?>">
                        <i class="nav-icon fas fa-photo-video"></i>
                        <p>Медиа-библиотека</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('media/categories.php') ?>" class="nav-link">
                        <i class="nav-icon fas fa-folder-tree"></i>
                        <p>Категории медиа</p>
                    </a>
                </li>

                <li class="nav-header">СПРАВОЧНИКИ</li>
                <li class="nav-item">
                    <a href="<?= adminUrl('dictionaries/') ?>" class="nav-link">
                        <i class="nav-icon fas fa-database"></i>
                        <p>Все справочники</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= adminUrl('menu/groups.php') ?>" class="nav-link">
                        <i class="nav-icon fas fa-layer-group"></i>
                        <p>Группы меню (Footer)</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
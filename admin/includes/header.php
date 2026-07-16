<?php require_once __DIR__ . '/../config.php';
requireAuth(); ?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Админка') ?> — Genshin ✧ MyGame</title>

    <!-- AdminLTE 3 -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <!-- Дополнительные стили будут добавляться по мере необходимости -->
    <style>
        .content-wrapper {
            background: #1a1d29;
            min-height: 100vh;
        }

        .main-sidebar {
            background: #1e1e28 !important;
        }

        .main-header {
            background: #1e1e28 !important;
            border-bottom: 1px solid #2a2d3a;
        }

        .nav-sidebar .nav-link {
            color: #ccc !important;
        }

        .nav-sidebar .nav-link.active {
            background: rgba(56, 166, 194, .2) !important;
            color: #38a6c2 !important;
        }

        .card {
            background: #242734;
            border: 1px solid #2a2d3a;
        }

        .card-header {
            background: #1e1e28;
            border-bottom: 1px solid #2a2d3a;
            color: #FFD780;
        }

        body {
            color: #ccc;
        }

        .table {
            color: #ccc;
        }

        .form-control {
            background: #1a1d29;
            color: #ccc;
            border-color: #2a2d3a;
        }

        /* Красивые ссылки на страницы */
        .page-link-preview {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: rgba(56, 166, 194, 0.1);
            border: 1px solid rgba(56, 166, 194, 0.3);
            border-radius: 4px;
            color: #38a6c2;
            text-decoration: none;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .page-link-preview:hover {
            background: rgba(56, 166, 194, 0.2);
            border-color: #38a6c2;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(56, 166, 194, 0.3);
        }

        .page-link-preview i {
            font-size: 11px;
            opacity: 0.7;
        }

        .page-link-preview:hover i {
            opacity: 1;
        }

        .slug-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Адаптивность таблиц */
        @media screen and (max-width: 992px) {

            /* Таблица с горизонтальной прокруткой */
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            /* Фиксируем первые колонки */
            .table th:first-child,
            .table td:first-child {
                position: sticky;
                left: 0;
                background: #242734;
                z-index: 10;
                min-width: 60px;
            }

            .table th:nth-child(2),
            .table td:nth-child(2) {
                position: sticky;
                left: 60px;
                background: #242734;
                z-index: 9;
                min-width: 100px;
            }

            /* Фиксируем колонку действий справа */
            .table th:last-child,
            .table td:last-child {
                position: sticky;
                right: 0;
                background: #242734;
                z-index: 10;
                min-width: 120px;
            }
        }

        /* Карточный вид для очень маленьких экранов */
        @media screen and (max-width: 640px) {
            .table-responsive {
                overflow-x: visible;
            }

            .table,
            .table tbody,
            .table tr,
            .table td {
                display: block;
                width: 100%;
            }

            .table tr {
                margin-bottom: 15px;
                background: #242734;
                border-radius: 8px;
                padding: 15px;
                border: 1px solid #2a2d3a;
            }

            .table td {
                text-align: right;
                padding-left: 50%;
                position: relative;
                border-bottom: 1px solid #2a2d3a;
            }

            .table td::before {
                content: attr(data-label);
                position: absolute;
                left: 15px;
                width: 45%;
                text-align: left;
                font-weight: 600;
                color: #38a6c2;
            }

            .table thead {
                display: none;
            }

            /* Кнопки действий на всю ширину */
            .table td:last-child {
                text-align: center;
                padding-left: 15px;
            }

            .table td:last-child::before {
                display: none;
            }

            .table td:last-child .btn-group {
                display: flex;
                justify-content: center;
                gap: 10px;
            }

            .table td:last-child .btn {
                flex: 1;
                max-width: 120px;
            }

            /* Ограничение ширины колонки URL */
            @media screen and (max-width: 1400px) {

                .table td:nth-child(4),
                .table th:nth-child(4) {
                    max-width: 200px !important;
                    min-width: 120px !important;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .table td:nth-child(4) a {
                    display: block;
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                    max-width: 100%;
                }
            }

            @media screen and (max-width: 1200px) {

                .table td:nth-child(4),
                .table th:nth-child(4) {
                    max-width: 150px !important;
                    min-width: 100px !important;
                }
            }

            @media screen and (max-width: 992px) {

                .table td:nth-child(4),
                .table th:nth-child(4) {
                    max-width: 100px !important;
                    min-width: 80px !important;
                }
            }
        }
    </style>
</head>

<body class="hold-transition sidebar-mini dark-mode">
    <div class="wrapper">
        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-dark">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="<?= siteUrl() ?>" target="_blank" class="nav-link">
                        <i class="fas fa-external-link-alt"></i> Открыть сайт
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <span class="nav-link text-light">
                        <i class="fas fa-user"></i> <?= e(currentUser()['name']) ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= adminUrl('logout.php') ?>">
                        <i class="fas fa-sign-out-alt"></i> Выход
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Sidebar -->
        <?php include __DIR__ . '/sidebar.php'; ?>
<?php
require_once __DIR__ . '/../api/config.php';

// Определяем заголовок страницы (передается из вызывающего файла)
$pageTitle = $pageTitle ?? 'Главная';

// Получаем меню для шапки из БД
try {
    $pdo = getDB();
    $headerMenu = $pdo->query("
        SELECT title, url FROM menu_items 
        WHERE location = 'header' AND is_visible = 1 
        ORDER BY sort_order ASC
    ")->fetchAll();
} catch (Throwable $e) {
    $headerMenu = [];
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Genshin ✧ MyGame</title>
    <!-- Подключение иконки сайта -->
    <link rel="shortcut icon" href="./images/favicon.ico" type="image/x-icon">
    <!-- подключение шрифтов -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Caveat&family=Cormorant+Infant:wght@300&family=Open+Sans&family=Roboto&family=Shantell+Sans:wght@300&display=swap"
        rel="stylesheet">
    <!-- подключение слайдера -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    <!-- подключение css -->
    <link rel="stylesheet" href="css/Style.css">
    <link rel="stylesheet" href="css/Style_preloader.css">
</head>

<body>
    <div class="wrapper">
        <header class="header">
            <div class="container-header">
                <div class="header__inner">
                    <div class="header__burger-btn" id="burger">
                        <span></span><span></span><span></span>
                    </div>
                    <a href="/genshin-mygame.ru/" class="logo">
                        <img src="images/general/Logo.png" alt="MyGame" class="logo__img">
                        <div class="logo_title">MyGame</div>
                    </a>
                    <nav class="menu">
                        <ul class="menu__list">
                            <?php foreach ($headerMenu as $item): ?>
                                <li class="menu__list-item">
                                    <a
                                        href="<?= htmlspecialchars($item['url']) ?>"><?= htmlspecialchars($item['title']) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                    <auth class="user-auth">
                        <a href="#" class="menu__list-link">&#10023;</a>
                    </auth>
                </div>
            </div>
        </header>

        <main class="main">
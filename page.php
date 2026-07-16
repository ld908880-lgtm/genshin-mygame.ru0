<?php
// page.php - Динамический рендеринг страниц
require_once __DIR__ . '/api/config.php';

// 1. Определяем базовый путь (чтобы ссылки работали и на localhost, и на хостинге)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = rtrim($scriptDir, '/'); // например, '/genshin-mygame.ru'

// 2. Получаем и очищаем slug из URL
$slug = trim($_GET['slug'] ?? '', '/');

if ($slug === '') {
    header('Location: ' . $basePath . '/');
    exit;
}

// 3. Защита: разрешаем только латиницу, цифры и дефисы
if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
    http_response_code(404);
    die('Страница не найдена (неверный формат адреса)');
}

// 4. Запрос к базе данных
try {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT p.title, p.content, p.meta_title, p.meta_description 
        FROM pages p
        WHERE p.slug = ? AND p.is_published = 1
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $page = $stmt->fetch();

    if (!$page) {
        http_response_code(404);
        die('Страница не найдена или не опубликована');
    }

    // Устанавливаем переменные для HTML
    $pageTitle = $page['meta_title'] ?: $page['title'];
    $metaDesc = $page['meta_description'];

} catch (Throwable $e) {
    // Если произошла ошибка БД, показываем её (в продакшене лучше логировать, а не выводить)
    http_response_code(500);
    die('Ошибка сервера: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - Genshin ✧ MyGame</title>
    
    <?php if ($metaDesc): ?>
        <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">
    <?php endif; ?>
    
    <link rel="stylesheet" href="<?= $basePath ?>/css/Style.css">
    <link rel="stylesheet" href="<?= $basePath ?>/css/Style_preloader.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;800&family=Shantell+Sans:wght@200&display=swap" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <!-- HEADER -->
        <header>
            <div class="container-header">
                <div class="container">
                    <div class="header__inner">
                        <div class="logo">
                            <a href="<?= $basePath ?>/"><img src="<?= $basePath ?>/images/logo.png" alt="MyGame" class="logo__img"></a>
                        </div>
                        <nav class="menu">
                            <ul class="menu__list">
                                <li class="menu__list-item"><a href="<?= $basePath ?>/">На главную</a></li>
                                <li class="menu__list-item"><a href="<?= $basePath ?>/game.html">MyGame Play</a></li>
                            </ul>
                        </nav>
                        <div class="header__burger-btn" id="burger">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN CONTENT -->
        <main class="main">
            <div class="container" style="padding-top: 40px; padding-bottom: 40px;">
                <h1 class="font_h1_g20" style="margin-bottom: 20px;"><?= htmlspecialchars($page['title']) ?></h1>
                
                <div class="page-content" style="color: #ccc; line-height: 1.6; font-size: 16px;">
                    <!-- nl2br преобразует переносы строк из админки в HTML-теги <br> -->
                    <?= nl2br($page['content']) ?>
                </div>
            </div>
        </main>

        <!-- FOOTER -->
        <footer class="footer">
            <div class="container">
                <div class="footer__menu">
                    <div class="footer__menu-list">
                        <p class="footer__menu-title font_h1_g14">Полезные ссылки</p>
                        <ul>
                            <li class="footer__menu-item"><a href="https://genshin-impact-map.appsample.com/?map=teyvat" target="_blank">Интерактивная карта</a></li>
                            <li class="footer__menu-item"><a href="https://frzyc.github.io/genshin-optimizer/#/characters" target="_blank">Genshin Optimizer</a></li>
                            <li class="footer__menu-item"><a href="https://paimon.moe/" target="_blank">Paimon.moe</a></li>
                        </ul>
                    </div>
                    <div class="footer__menu-list">
                        <p class="footer__menu-title font_h1_g14">О нас</p>
                        <ul>
                            <li class="footer__menu-item"><a href="<?= $basePath ?>/team.html">Команда</a></li>
                        </ul>
                    </div>
                </div>
                <p class="footer__copy font_h1_14">Genshin ✧ MyGame не сотрудничает и не поддерживается HoYoverse (miHoYo).</p>
                <p class="footer__copy font_h1_14">Genshin ✧ MyGame Версия: 1.0.0</p>
            </div>
        </footer>
    </div>

    <!-- Мобильное меню (бургер) -->
    <div class="bg__mobile"></div>
    <div class="menu__mobile">
        <div class="Header_close" id="burger2"></div>
        <ul class="menu__mobile__list">
            <li class="menu__mobile__list-item"><a href="<?= $basePath ?>/" class="menu__mobile__list-link">На главную</a></li>
            <li class="menu__mobile__list-item"><a href="<?= $basePath ?>/game.html" class="menu__mobile__list-link">MyGame Play</a></li>
        </ul>
    </div>

    <script src="<?= $basePath ?>/Script.js"></script>
</body>
</html>
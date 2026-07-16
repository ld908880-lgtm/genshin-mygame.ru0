<?php
$pageTitle = 'Главная';
include __DIR__ . '/includes/header.php';
?>

<!-- Слайдер (заполняется через JS из api/slides.php) -->
<slider>
    <section class="top">
        <div class="container">
            <h1 class="title">Genshin &#10023; MyGame</h1>
            <a href="game.html" class="top__link">Play</a>
        </div>
    </section>
    <div class="slider">
        <div class="swiper">
            <div class="swiper-wrapper" id="swiper-wrapper">
                <!-- Слайды подгружаются динамически -->
            </div>
            <div class="swiper-pagination"></div </div>
        </div>
</slider>

<!-- Здесь может быть другой уникальный контент главной страницы -->

<?php include __DIR__ . '/includes/footer.php'; ?>
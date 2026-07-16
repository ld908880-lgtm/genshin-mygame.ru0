const model = [
    {type: 'menu_bar', value: [
        ['./index.html','На главную'],
        ['./characters.html','Персонажи'],
        ['./game.html','MyGamePlay']
    ]},
    {type: 'footer_bar', value: [
        ['./team.html','Команда']
    ]},
    {type: 'bar', value: [
        ['Полезные ссылки',[
            ['//ссылка1.com','_blank','Ссылка 1'],
            ['//ссылка2.ru','_blank','Ссылка 2'],
            ['//ссылка3.llg','_blank','Ссылка 3']
        ]],
        ['О нас',[
            ['./team.html','_self','Команда']
        ]]
    ]}
];

const $pathImg = './images/';
const $pathImgChar = './images/Character/';
const $pathImgGen = './images/General/';

const $linkTitle = document.querySelector('title');
const $head = document.querySelector('head');
const $containerHeader = document.querySelector(".container-header");
const $header_mobile = document.querySelector('header_mobile');
const $footer = document.querySelector('footer');

/* Подключаем файлы в теге <head> */
let linkHTMLTE = linkTitleEnd();
let linkHTMLHE = linkHead();
$linkTitle.insertAdjacentHTML('afterend', linkHTMLTE)
$head.insertAdjacentHTML('beforeend', linkHTMLHE)

model.forEach(block => {
    let html1, html2, html3 = '';
    if (block.type === 'menu_bar') {
        html1 = menu_bar(block);
        $containerHeader.insertAdjacentHTML('beforeend',html1);
        html2 = menu_bar_mobile(block);
        $header_mobile.insertAdjacentHTML('beforeend',html2);
    } else if (block.type === 'footer_bar') {
        html3 = footer(block);
        $footer.insertAdjacentHTML('beforeend',html3);
    };
})

function linkTitleEnd() {
    return `
    <!-- Подключение иконки сайта -->
    <link rel="shortcut icon" href="images/General/favicon.ico" type="image/x-icon">
    <!-- подключение шрифтов -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat&family=Cormorant+Infant:wght@300&family=Open+Sans&family=Roboto&family=Shantell+Sans:wght@300&display=swap" rel="stylesheet">`
}

function linkHead() {
    return `
    <!-- подключение css -->
    <link rel="stylesheet" type="text/css" href="css/Main.css">
    <link rel="stylesheet" type="text/css" href="css/Header.css">
    <link rel="stylesheet" type="text/css" href="css/Style.css">
    <link rel="stylesheet" type="text/css" href="css/Footer.css"></link>`
}

function menu_bar(block) {
    const html = block.value.map(item => `<li class="menu__list-item"><a href="${item[0]}" class="menu__list-link">${item[1]}</a></li>`);
    return `
    <div class="header__inner">
        <div class="header__burger-btn" id="burger"><span></span><span></span><span></span></div>
        <!-- Логотип сайта -->
        <a href="./index.html" class="logo">  
            <img src="${$pathImgGen}Logo.png" alt="Logo" class="logo__img">
            <div class="logo_title">MyGame</div>
        </a>
        <!-- Навигация -->
        <nav class="menu">
            <ul class="menu__list">
                ${html.join('')}
            </ul>
        </nav>
        <auth class="user-auth">
            <a href="#" class="menu__list-link">&#10023;</a>
        </auth>                    
    </div>`
}

function menu_bar_mobile(block) {
    const html = block.value.map(item => `<li class="menu__mobile__list-item"><a href="${item[0]}" class="menu__mobile__list-link">${item[1]}</a></li>`);
    return `
    <div class="bg__mobile"></div>
    <nav_mobile class="menu__mobile">
        <div class="Header_close"></div>
        <ul class="menu__mobile__list">
            ${html.join('')}
        </ul>
    </nav_mobile>`
}

function footer(block) {
    const html = block.value.map(item => `<li class="footer__menu-item"><a href="${item[0]}" class="footer__menu-link">${item[1]}</a></li>`);
    return `
    <div class="container font_h1_14">
        <nav class="footer__menu">
            <ul class="footer__menu-list">
                <li class="footer__menu-item"><p class="footer__menu-title">Полезные ссылки</p></li>
                <li class="footer__menu-item"><a href="https://genshin-impact-map.appsample.com/?map=teyvat" target="_blank" class="footer__menu-link">Интерактивная карта</a></li>
                <li class="footer__menu-item"><a href="https://frzyc.github.io/genshin-optimizer/#/characters" target="_blank" class="footer__menu-link">Genshin Optimizer</a></li>
                <li class="footer__menu-item"><a href="https://genshin-center.com" target="_blank" class="footer__menu-link">Genshin Center</a></li>
                <li class="footer__menu-item"><a href="https://paimon.moe/" target="_blank" class="footer__menu-link">Paimon.moe</a></li>
            </ul>
            <ul class="footer__menu-list">
                <li class="footer__menu-item"><p class="footer__menu-title">HoYoLAB</p></li>
                <li class="footer__menu-item"><a href="https://act.hoyolab.com/ys/event/signin-sea-v3/index.html?act_id=e202102251931481&hyl_auth_required=true&hyl_presentation_style=fullscreen&utm_source=hoyolab&utm_medium=tools&lang=ru-ru&bbs_theme=light&bbs_theme_device=1" target="_blank" class="footer__menu-link">Отметки - Ежедневный вход</a></li>
                <li class="footer__menu-item"><a href="https://act.hoyolab.com/app/community-game-records-sea/index.html?bbs_presentation_style=fullscreen&bbs_auth_required=true&v=350&gid=2&utm_source=hoyolab&utm_medium=tools&bbs_theme=light&bbs_theme_device=1#/ys" target="_blank" class="footer__menu-link">Боевые заслуги</a></li>
                <li class="footer__menu-item"><a href="https://act.hoyolab.com/ys/event/e20210923journal/index.html?utm_source=hoyolab&utm_medium=tools&lang=ru-ru&bbs_theme=light&bbs_theme_device=1#/" target="_blank" class="footer__menu-link">Заметки Путешественника</a></li>
            </ul>
            <ul class="footer__menu-list">
                <li class="footer__menu-item"><p class="footer__menu-title">HoYoverse</p></li>
                <li class="footer__menu-item"><a href="https://genshin.hoyoverse.com/ru/gift" target="_blank" class="footer__menu-link">Активация промокода</a></li>
                <!-- <li class="footer__menu-item"><a href="#" class="footer__menu-link">**</a></li> -->
            </ul>
            <ul class="footer__menu-list">
                <li class="footer__menu-item"><p class="footer__menu-title">О нас</p></li>
                ${html.join('')}
            </ul>
        </nav>
        <!--<ul class="app">
        <li class="app__item">
                <a href="#" class="app__item-link">
                    <img class="app__item-img" src="/images/General/HoYoverse_Logo.png" alt="Logo">
                </a>
            </li>
            <li class="app__item">
                <a href="#" class="app__item-link">
                    <img class="app__item-img" src="/image/Generel/Logo_game.jpg" alt="Logo" style="border-radius: 7px;">
                </a>
            </li>
        </ul>-->
        <div class="footer__copy">
            <br>
            <p class="footer_copy-text">&#10023; &#10023; &#10023;</p>
            <br>
            <p class="footer_copy-text">Genshin &#10023; MyGame не сотрудничает и не поддерживается HoYoverse (miHoYo).</p>
            <p class="footer_copy-text">Genshin &#10023; MyGame Версия: 1.0.0</p>
        </div>
        <!--<nav class="copy__nav">
            <ul class="copy__nav-list">
                <li class="copy__nav-item"><a href="#" class="copy__nav-link">Политика конфиденциальности</a></li>
                <li class="copy__nav-item"><a href="#" class="copy__nav-link">Карта сайта</a></li>
                <li class="copy__nav-item"><a href="#" class="copy__nav-link">Медиа</a></li>
            </ul>
        </nav> -->
    </div>`
}
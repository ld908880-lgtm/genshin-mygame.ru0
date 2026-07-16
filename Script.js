//===================================================================================================//
//   КОНСТАНТЫ И ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ
//===================================================================================================//
const URLSheets = './api/characters.php';

// Безопасное получение элементов (возвращает null, если элемента нет)
const btnItem = document.querySelectorAll('.btn__item');
const reset = document.querySelector('#reset');
const arSearch = document.querySelector('.SearchInput_input');
const delSearch = document.querySelector('.SearchInput_delete');
const arSearchPers = document.querySelector('.SearchInput_input_Pers');
const delSearchPers = document.querySelector('.SearchInput_delete_Pers');
const toggSel = document.querySelectorAll('.toggle');

let arr = []; // Глобальный массив данных персонажей

//===================================================================================================//
//   ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
//===================================================================================================//

// Современная асинхронная загрузка данных с обработкой ошибок
async function fetchData(url) {
    try {
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error(`HTTP ошибка! Статус: ${response.status}`);
        }
        return await response.json();
    } catch (error) {
        console.error('Ошибка при загрузке данных:', error);
        return null;
    }
}

// Функция для безопасного вывода сообщений об ошибках в DOM
function showErrorMessage(selector, message) {
    const container = document.querySelector(selector);
    if (container) {
        container.innerHTML = `<p style="color: #ff6b6b; text-align: center; padding: 20px;">${message}</p>`;
    }
}

//===================================================================================================//
//   ЛОГИКА ДЛЯ СТРАНИЦ "ПЕРСОНАЖИ" И "MYGAME PLAY"
//===================================================================================================//
if (document.title.includes("Персонажи") || document.title.includes("MyGame Play - Genshin")) {
    
    document.addEventListener('DOMContentLoaded', async function () {
        try {
            const data = await fetchData(URLSheets);
            
            if (data && data.Units) {
                arr = [...data.Units];
                renderData(arr);
                
                if (document.title.includes("MyGame Play - Genshin")) {
                    renderDataSelect(arr);
                }
                
                // Инициализация обработчиков событий только после успешной загрузки
                initGameEventListeners();
            } else {
                console.error('Неверный формат данных или пустой ответ от API');
                showErrorMessage('.sheetData', 'Не удалось загрузить данные персонажей. Попробуйте обновить страницу.');
            }
        } catch (error) {
            console.error('Критическая ошибка инициализации:', error);
            showErrorMessage('.sheetData', 'Произошла ошибка при загрузке данных.');
        }
    });

    function initGameEventListeners() {
        // Отключаем перезагрузку страницы при отправке формы
        const filterForm = document.getElementById('filter-form');
        if (filterForm) {
            filterForm.addEventListener('submit', function (event) { 
                event.preventDefault(); 
            });
        }

        // Обработчики кнопок фильтра
        btnItem.forEach(function (Element) { 
            Element.addEventListener('click', open); 
        });

        // Кнопка "Сбросить"
        if (reset) reset.addEventListener('click', ResetF);

        // Поле поиска персонажа по имени
        if (arSearch) arSearch.addEventListener('input', Search);
        if (delSearch) delSearch.addEventListener('click', DelSearch);
        
        toggSel.forEach(function (ElementT) { 
            ElementT.addEventListener('click', ToggleSearch); 
        });

        // Вывод выбранного (загаданного) персонажа
        if (arSearchPers) {
            arSearchPers.addEventListener('click', function() {
                clearPer();
                const item_p = document.querySelectorAll('.ch_item');
                if (item_p.length !== 0) {
                    const dropdown = document.querySelector('.dropdown-content');
                    if (dropdown) {
                        dropdown.style.display = 'block';
                        item_p.forEach(function (ElementP) {
                            ElementP.addEventListener('click', function() {
                                dropdown.style.display = 'none';
                                arSearchPers.value = ElementP.innerHTML;
                                
                                const partySetupImg = document.querySelector('.party_setup');
                                if (partySetupImg) {
                                    partySetupImg.src = './images/character/party_setup/Party_Setup_' + ElementP.getAttribute('id') + '.gif';
                                    partySetupImg.alt = ElementP.getAttribute('id');
                                }
                            });
                        });
                    }
                }
            });
        }

        if (delSearchPers) {
            delSearchPers.addEventListener('click', clearPer);
        }

        // Аккордеон
        document.querySelectorAll('.accordion-item__trigger').forEach((item) => {
            item.addEventListener('click', () => {
                const parent = item.parentNode;
                if (parent.classList.contains('accordion-item__active')) {
                    parent.classList.remove('accordion-item__active');
                } else {
                    document.querySelectorAll('.accordion-item')
                        .forEach((child) => child.classList.remove('accordion-item__active'));
                    parent.classList.add('accordion-item__active');
                }
            });
        });
    }
}

//===================================================================================================//
//   ФУНКЦИИ РЕНДЕРИНГА И ФИЛЬТРАЦИИ
//===================================================================================================//

function renderData(data) {
    const container = document.querySelector('.sheetData');
    if (!container) return;

    let out = '';
    for (let index = 0; index < data.length; index++) {
        const iconUrl = data[index].Icon_Path ? data[index].Icon_Path : `images/character/icon/${data[index].Name_En}_Icon.png`;
        const elementIcon = data[index].Element_Icon || 'Unknown';
        
        out += `<a href="#" onclick="return false;">`;
        out += `<div class="item">`;
        out += `<div class="item__bg item_star${data[index].Star}"></div>`;
        out += `<div class="item__icon">`;
        out += `<div class="container_img" style="background-image: url('${iconUrl}');"></div>`;
        out += `<div class="elem" style="background-image: url('images/dictionaries/elements/Element_${elementIcon}.png');"></div>`;
        out += `</div>`;
        out += `<div class="item__name">`;
        out += `<p class="font_h1_14">${data[index].Name}</p>`;
        out += `</div>`;
        out += `</div>`;
        out += `</a>`;
    }
    container.innerHTML = out;
}

function renderDataSelect(data) {
    const container = document.querySelector('.dropdown-content');
    if (!container) return;

    let out = '';
    for (let index = 0; index < data.length; index++) {
        out += `<div class="ch_item" id="${data[index].Name_En}">${data[index].Name}</div>\n`;
    }
    container.innerHTML = out;
}

function filterFunction() {
    const filter = arSearchPers ? arSearchPers.value.toUpperCase() : '';
    const content = document.querySelector('.dropdown-content');
    if (!content) return;
    
    const link = content.querySelectorAll('.ch_item');
    for (let i = 0; i < link.length; i++) {
        if (link[i].innerHTML.toUpperCase().indexOf(filter) > -1) {
            link[i].style.display = 'block';
        } else {
            link[i].style.display = 'none';
        }
    }
}

function clearPer() {
    if (arSearchPers) arSearchPers.value = "";
    const partySetupImg = document.querySelector('.party_setup');
    if (partySetupImg) {
        partySetupImg.src = './images/character/party_setup/Unknown_Icon.png'; // Убедитесь, что этот файл существует, или замените на заглушку
        partySetupImg.alt = 'Unknown';
    }
    filterFunction();
}

function Search() {
    if (document.title.includes("MyGame Play - Genshin") && arSearch) {
        arSearch.value = arSearch.value.substring(0, 1);
    }
    filterData(arr);
}

function DelSearch() {
    if (arSearch) arSearch.value = "";
    filterData(arr);
}

function ToggleSearch() {
    filterData(arr);
}

function ResetF() {
    for (let idx = 0; idx < btnItem.length; idx++) {
        const tabTargetf = btnItem[idx];
        const classArrf = Array.from(tabTargetf.classList);
        if (!classArrf.includes('btn__item-active')) {
            tabTargetf.classList.add('btn__item-active');
        }
    }
    if (arSearch) arSearch.value = "";
    filterData(arr);
}

function filterData(dataArray) {
    if (!Array.isArray(dataArray)) return;
    
    const adults = [];
    let bool = true;
    let strSearch = '';

    if (document.title.includes("MyGame Play - Genshin")) {
        const toggleEl = document.querySelector('.toggle');
        bool = toggleEl ? toggleEl.checked : true;
        strSearch = bool ? '' : "/";
    }

    let s1 = 0, s2 = 0;
    let s3 = '', s4 = '';
    let e1 = '', e2 = '', e3 = '', e4 = '', e5 = '', e6 = '', e7 = '';
    let r1 = '', r2 = '', r3 = '', r4 = '', r5 = '', r6 = '', r7 = '';
    let m1 = '', m2 = '', m3 = '';
    let w1 = '', w2 = '', w3 = '', w4 = '', w5 = '';

    if (arSearch && arSearch.value !== '') {
        strSearch = arSearch.value;
    }

    btnItem.forEach(function(itemBtn) {
        if (itemBtn.classList.contains('btn__item-active')) {
            if (itemBtn.classList.contains('btnS1')) s1 = 4;
            if (itemBtn.classList.contains('btnS2')) s2 = 5;
            if (itemBtn.classList.contains('btnS3')) s3 = "Муж";
            if (itemBtn.classList.contains('btnS4')) s4 = "Жен";
            if (itemBtn.classList.contains('btnE1')) e1 = "Anemo";
            if (itemBtn.classList.contains('btnE2')) e2 = "Geo";
            if (itemBtn.classList.contains('btnE3')) e3 = "Electro";
            if (itemBtn.classList.contains('btnE4')) e4 = "Dendro";
            if (itemBtn.classList.contains('btnE5')) e5 = "Hydro";
            if (itemBtn.classList.contains('btnE6')) e6 = "Pyro";
            if (itemBtn.classList.contains('btnE7')) e7 = "Cryo";
            if (itemBtn.classList.contains('btnR1')) r1 = "Мондштадт";
            if (itemBtn.classList.contains('btnR2')) r2 = "Ли Юэ";
            if (itemBtn.classList.contains('btnR3')) r3 = "Инадзума";
            if (itemBtn.classList.contains('btnR4')) r4 = "Сумеру";
            if (itemBtn.classList.contains('btnR5')) r5 = "Фонтейн";
            if (itemBtn.classList.contains('btnR6')) r6 = "Натлан";
            if (itemBtn.classList.contains('btnR7')) r7 = "Снежная";
            if (itemBtn.classList.contains('btnM1')) m1 = "Высокий";
            if (itemBtn.classList.contains('btnM2')) m2 = "Средний";
            if (itemBtn.classList.contains('btnM3')) m3 = "Лоли";
            if (itemBtn.classList.contains('btnW1')) w1 = "Sword";
            if (itemBtn.classList.contains('btnW2')) w2 = "Claymore";
            if (itemBtn.classList.contains('btnW3')) w3 = "Polearm";
            if (itemBtn.classList.contains('btnW4')) w4 = "Catalyst";
            if (itemBtn.classList.contains('btnW5')) w5 = "Bow";
        } 
    });

    for (let i = 0; i < dataArray.length; i++) {
        const item = dataArray[i];
        if ((item.Star == s1 || item.Star == s2 || (s1 === 0 && s2 === 0)) &&
            (item.Sex == s3 || item.Sex == s4 || (s3 === '' && s4 === '')) &&
            (item.Element_Icon == e1 || item.Element_Icon == e2 || item.Element_Icon == e3 || 
             item.Element_Icon == e4 || item.Element_Icon == e5 || item.Element_Icon == e6 || 
             item.Element_Icon == e7 || (e1 === '' && e2 === '' && e3 === '' && e4 === '' && e5 === '' && e6 === '' && e7 === '')) &&
            (item.Region == r1 || item.Region == r2 || item.Region == r3 || item.Region == r4 || 
             item.Region == r5 || item.Region == r6 || item.Region == r7 || (r1 === '' && r2 === '' && r3 === '' && r4 === '' && r5 === '' && r6 === '' && r7 === '')) &&
            (item.Model == m1 || item.Model == m2 || item.Model == m3 || (m1 === '' && m2 === '' && m3 === '')) &&
            (item.Weapon == w1 || item.Weapon == w2 || item.Weapon == w3 || item.Weapon == w4 || item.Weapon == w5 || (w1 === '' && w2 === '' && w3 === '' && w4 === '' && w5 === '')) &&
            (item.Name.toLowerCase().includes(strSearch.toLowerCase()) === bool)) {
            adults.push(item);
        }
    }
    renderData(adults);
}

function open(evt) {
    const tabTarget = evt.currentTarget;
    const classArr = Array.from(tabTarget.classList);
    
    if (classArr.includes('btn__item-active')) {
        tabTarget.classList.remove('btn__item-active');
    } else {
        tabTarget.classList.add('btn__item-active');
    }
    filterData(arr);
}

//===================================================================================================//
//   ЛОГИКА ДЛЯ ГЛАВНОЙ СТРАНИЦЫ (СЛАЙДЕР)
//===================================================================================================//
if (document.title.includes("Главная")) {
    document.addEventListener('DOMContentLoaded', async function () {
        try {
            const header = document.querySelector(".container-header");
            if (header) {
                header.classList.add("container-index");
            }

            const response = await fetch('./api/slides.php');
            if (!response.ok) {
                throw new Error(`HTTP ошибка при загрузке слайдов! Статус: ${response.status}`);
            }
            const slides = await response.json();

            const wrapper = document.getElementById('swiper-wrapper');
            if (!wrapper) {
                console.error('Контейнер #swiper-wrapper не найден в HTML');
                return;
            }

            let slidesHTML = '';
            slides.forEach(slide => {
                const mobileImage = slide.image_mobile_path || slide.image_path;
                slidesHTML += `<div class="swiper-slide hidemobile" style="background-image: url('${slide.image_path}');"></div>`;
                slidesHTML += `<div class="swiper-slide showmobile" style="background-image: url('${mobileImage}');"></div>`;
            });

            wrapper.innerHTML = slidesHTML;
            console.log('Загружено слайдов:', slides.length);

            // Безопасная инициализация Swiper
            if (typeof Swiper !== 'undefined') {
                new Swiper(".swiper", {
                    effect: "fade",
                    pagination: {
                        el: ".swiper-pagination",
                    },
                    autoplay: {
                        delay: 7000,
                        disableOnInteraction: false,
                    },
                });
            } else {
                console.error('Библиотека Swiper не подключена на странице');
            }
        } catch (err) {
            console.error('Ошибка загрузки слайдов:', err);
        }
    });
}

//===================================================================================================//
//   ЛОГИКА БУРГЕР-МЕНЮ (ДЛЯ ВСЕХ СТРАНИЦ)
//===================================================================================================//
document.addEventListener("DOMContentLoaded", function () {
    const burger = document.getElementById("burger");
    const burger2 = document.getElementById("burger2");
    const bgMobile = document.querySelector(".bg__mobile");
    const menuMobile = document.querySelector(".menu__mobile");

    if (burger && bgMobile && menuMobile) {
        burger.addEventListener("click", function () {
            bgMobile.classList.toggle("open");
            menuMobile.classList.toggle("open");
        });
    }

    if (burger2 && bgMobile && menuMobile) {
        burger2.addEventListener("click", function () {
            bgMobile.classList.toggle("open");
            menuMobile.classList.toggle("open");
        });
    }
});
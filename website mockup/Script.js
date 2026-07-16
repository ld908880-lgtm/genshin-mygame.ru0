//===================================================================================================//
//   константы
//===================================================================================================//
//console.log("Hello");  
const URLSheets = 'https://script.google.com/macros/s/AKfycbzwe7GkxrnqumdnqUOJg0MZ7TSOmjfu6PnLQ4Ew4omVnxTKXWxOjgqzqITsr-uxuJIk4g/exec';
const btnItem = document.querySelectorAll('.btn__item');  //ищем все кнопки фильтра
const reset = document.querySelector('#reset');          // Кнопка сброса настроек фильтра
const arSearch = document.querySelector('.SearchInput_input'); //поле фильтра имени персонажа
const delSearch = document.querySelector('.SearchInput_delete');
const arSearchPers = document.querySelector('.SearchInput_input_Pers'); //поле выбора персонажа
const delSearchPers = document.querySelector('.SearchInput_delete_Pers');
const toggSel = document.querySelectorAll('.toggle');
const hours = new Date().getHours();
const nameUser = "путешественник";
const thImgChar = 'images/Character/';
const thImgGen = 'images/General/';
let e = document.getElementById("char-select"); //поле выбора персонажа


//==================================================================================================//
//   код скрипта для бургер-меню
//===================================================================================================//
// Кнопки бургер-меню (после загрузки всех эл.страницы)
document.addEventListener("DOMContentLoaded", function(){
    document.getElementById("burger").addEventListener("click", function() {
        document.querySelector(".bg__mobile").classList.toggle("open");
        document.querySelector(".menu__mobile").classList.toggle("open");
    })
    document.getElementById("burger2").addEventListener("click", function() {
        document.querySelector(".bg__mobile").classList.toggle("open");
        document.querySelector(".menu__mobile").classList.toggle("open");
    })
})

//==================================================================================================//
//   код скрипта для станиц game и characters
//===================================================================================================//
if (document.title.includes("Персонажи") || document.title.includes("MyGame Play - Genshin")) {

    // получение JSON и вывод на экран при старте ---------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        getJSON(URLSheets, function (err, data) {
            if (err != null) {
                console.log('Status ERROR' + err);
            } else {
                arr = [...data.Units];
                renderData(arr);  //вывод на экран
                if (document.title.includes("MyGame Play - Genshin")){
                    renderDataSelect(arr);  //вывод на экран
                }
            }
        });
    });

    // отключаем перазагрузку страницы при нажатии кнопок на форме ----------------------------------------
    document.getElementById('filter-form').addEventListener('submit', function (event) {event.preventDefault();});

    //-----------------------------------------------------------------------------------------------------
    btnItem.forEach(function (Element) {Element.addEventListener('click', open);})

    // Кнопка "Сбросить" ----------------------------------------------------------------------------------
    reset.addEventListener('click', ResetF);

    // Поле поиска персонажа по имени ---------------------------------------------------------------------
    arSearch.addEventListener('input', Search);
    delSearch.addEventListener('click', DelSearch);

    toggSel.forEach(function (ElementT) {ElementT.addEventListener('click', ToggleSearch);})

    // Вывод выбранного (загаданного) персонажа -----------------------------------------------------------
    arSearchPers.addEventListener('click', function() {
        clearPer();
        let item_p = document.querySelectorAll('.ch_item');
        if (item_p.length != 0) {
            document.querySelector('.dropdown-content').style.display = 'block';
            item_p.forEach(function (ElementP) {
                ElementP.addEventListener('click', function() {
                    document.querySelector('.dropdown-content').style.display = 'none';
                    arSearchPers.value = ElementP.innerHTML; //текст в div;
                    document.querySelector('.party_setup').src = thImgChar+'Party_setup/Party_Setup_'
                        +ElementP.getAttribute('id')+'.gif';
                    document.querySelector('.party_setup').alt = ElementP.getAttribute('id');       
                });
            });
        };
    })

    function filterFunction() {
        var filter, content, link;
        filter = arSearchPers.value.toUpperCase();
        content = document.querySelector('.dropdown-content');
        link = content.querySelectorAll('.ch_item');
     
        for (var i = 0; i < link.length; i++) {
            if (link[i].innerHTML.toUpperCase().indexOf(filter) > -1) {
                link[i].style.display = 'block';
            } else {
                link[i].style.display = 'none';
            }
        }
    }

    delSearchPers.addEventListener('click', clearPer);

    function clearPer() {
        arSearchPers.value = "";
        document.querySelector('.party_setup').src = thImgChar+'Party_setup/Unknown_Icon.png';
        filterFunction();
    }

    // Аккордион ------------------------------------------------------------------------------------------
    document.querySelectorAll('.accordion-item__trigger').forEach((item) =>
        item.addEventListener('click', () => {
            const parent = item.parentNode;
            if (parent.classList.contains('accordion-item__active')) {
                parent.classList.remove('accordion-item__active');
            } else {
                document
                    .querySelectorAll('.accordion-item')
                    .forEach((child) => child.classList.remove('accordion-item__active'))
                parent.classList.add('accordion-item__active');
            }
        })
    )
}

//===================================================================================================//
//   функции
//===================================================================================================//

// обработка JSON -------------------------------------------------------------------------------------
function getJSON(url, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', url, true);
    xhr.responseType = 'json';
    xhr.onload = () => {
        if (xhr.status < 400) {
            callback(null, xhr.response);
        } else {
            callback(xhr.status)
        }
    };
    xhr.send();
}

// функция вывода иконок персонажей на экран ----------------------------------------------------------
function renderData(data) {
    let out = '';
    for (let index = 0; index < data.length; index++) {
        if (document.title.includes("MyGame Play - Genshin")){
            out += `<a href="#" onclick="return false;">` 
        } else {
            out += `<a href="characters/${data[index].Name_En}.html">` 
        }
        
        out += `<div class="item">`
        out += `<div class="item__bg item_star${data[index].Star}"></div>`
        out += `<div class="item__icon">`
        out += `<div class="container_img" style="background-image: url(${thImgChar}Icon/${data[index].Name_En}_Icon.png);"></div>`
        out += `<div class="elem" style="background-image: url(${thImgGen}Element/Element_${data[index].Element_Icon}.png);"></div>`
        out += `</div>`
        out += `<div class="item__name">`
        out += `<p class="font_h1_14">${data[index].Name}</p>`
        out += `</div>`
        out += `</div>`
        out += `</a>`
    }
    document.querySelector('.sheetData').innerHTML = out;
}

// функция вывода списка персонажей для выбора --------------------------------------------------------
function renderDataSelect(data) {
    let out = '';
   // out += `<div class="ch_item" id="">-- Выберите персонажа --</div>`
    for (let index = 0; index < data.length; index++) {
        out += `<div class="ch_item" id="${data[index].Name_En}">${data[index].Name}</div>`
    }
    document.querySelector('.dropdown-content').innerHTML = out;
}

// функция поиска по части строки в имени персонажа ---------------------------------------------------
function Search(){
    if (document.title.includes("MyGame Play - Genshin")){
        arSearch.value = arSearch.value.substring(0, 1);
    }
    filterData(arr);
}

// функция очистки поля поиска ------------------------------------------------------------------------
function DelSearch(){
    arSearch.value = "";
    filterData(arr);
}

// функция переключения режима поиска по букве --------------------------------------------------------
function ToggleSearch(){
    filterData(arr);
}

// функция очистки всех фильтров ----------------------------------------------------------------------
function ResetF(){
    for (let idx = 0; idx < btnItem.length; idx++) {
        const tabTargetf = btnItem[idx];  // определяем какая кнопка нажата
        const classArrf = Array.from(tabTargetf.classList);  //преобразование в массив
        // Если кнопка включена, то выключаем. Иначе - включаем
        if (!classArrf.includes('btn__item-active')) {
            tabTargetf.classList.add('btn__item-active');
    }
    arSearch.value = "";
    filterData(arr);
    }
}

// Фильтр данных персонажей ---------------------------------------------------------------------------
function filterData(arr) {
    // обнуляем все переменные
    const adults = [];
    if (document.title == "Персонажи"){
        bool = true;
        strSearch = '';   // поиск по подстроке
    } 

    if (document.title.includes("MyGame Play - Genshin")) {
        bool = document.querySelector('.toggle').checked;
        if (bool) {
            strSearch = '';
        } else {
            strSearch = "/"; // Строка поиска если нужно исключить строку
        }
    }
    
    s1 = 0; s2 = 0;  // Star
    s3 = ''; s4 = ''; //Sex
    e1 = ''; e2 = ''; e3 = ''; e4 = ''; e5 = ''; e6 = ''; e7 = ''; // Element_Icon
    r1 = ''; r2 = ''; r3 = ''; r4 = ''; r5 = ''; r6 = ''; r7 = ''; r8 = ''; //Region
    m1 = ''; m2 = ''; m3 = ''; //Model 
    w1 =''; w2 =''; w3 =''; w4 =''; w5 =''; //Weapon
    
    // значение строки поиска
    if (!arSearch.value == ''){strSearch = arSearch.value;}

    // в зависимости от "активности" кнопки заполняем параметры s1, s2 и т.д.
    btnItem.forEach(function(itemBtn){
        if (itemBtn.classList.contains('btn__item-active')) {
            if (itemBtn.classList.contains('btnS1')) { s1 = 4;}
            if (itemBtn.classList.contains('btnS2')) { s2 = 5;}
            if (itemBtn.classList.contains('btnS3')) { s3 = "Муж";}
            if (itemBtn.classList.contains('btnS4')) { s4 = "Жен";}
            if (itemBtn.classList.contains('btnE1')) { e1 = "Anemo";}
            if (itemBtn.classList.contains('btnE2')) { e2 = "Geo";}
            if (itemBtn.classList.contains('btnE3')) { e3 = "Electro";}
            if (itemBtn.classList.contains('btnE4')) { e4 = "Dendro";}
            if (itemBtn.classList.contains('btnE5')) { e5 = "Hydro";}
            if (itemBtn.classList.contains('btnE6')) { e6 = "Pyro";}
            if (itemBtn.classList.contains('btnE7')) { e7 = "Cryo";}
            if (itemBtn.classList.contains('btnR1')) { r1 = "Мондштадт";}
            if (itemBtn.classList.contains('btnR2')) { r2 = "Ли Юэ";}
            if (itemBtn.classList.contains('btnR3')) { r3 = "Инадзума";}
            if (itemBtn.classList.contains('btnR4')) { r4 = "Сумеру";}
            if (itemBtn.classList.contains('btnR5')) { r5= "Фонтейн";}
            if (itemBtn.classList.contains('btnR6')) { r6 = "Натлан";}
            if (itemBtn.classList.contains('btnR7')) { r7 = "Снежная"; }
            if (itemBtn.classList.contains('btnR8')) { r8 = "Мир"; }
            if (itemBtn.classList.contains('btnM1')) { m1 = "Высокий";}
            if (itemBtn.classList.contains('btnM2')) { m2 = "Средний";}
            if (itemBtn.classList.contains('btnM3')) { m3 = "Лоли";}
            if (itemBtn.classList.contains('btnW1')) { w1 = "Sword";}
            if (itemBtn.classList.contains('btnW2')) { w2 = "Claymore";}
            if (itemBtn.classList.contains('btnW3')) { w3 = "Polearm";}
            if (itemBtn.classList.contains('btnW4')) { w4 = "Catalyst";}
            if (itemBtn.classList.contains('btnW5')) { w5= "Bow";}
        } 
    })
    // фильтр данных
    for (let i = 0; i < arr.length; i++) {
        if ((arr[i].Star == s1 || arr[i].Star == s2) &&
            (arr[i].Sex == s3 || arr[i].Sex == s4) &&
            (arr[i].Element_Icon == e1 || arr[i].Element_Icon == e2 || 
                arr[i].Element_Icon == e3 || arr[i].Element_Icon == e4 || 
                arr[i].Element_Icon == e5 || arr[i].Element_Icon == e6 || arr[i].Element_Icon == e7) &&
            (arr[i].Region == r1 || arr[i].Region == r2 || 
                arr[i].Region == r3 || arr[i].Region == r4 || arr[i].Region == r5 || 
            arr[i].Region == r6 || arr[i].Region == r7 || arr[i].Region == r8) &&
            (arr[i].Model == m1 || arr[i].Model == m2 || arr[i].Model == m3) &&
            (arr[i].Weapon == w1 || arr[i].Weapon == w2 || arr[i].Weapon == w3 || 
                arr[i].Weapon == w4 || arr[i].Weapon == w5) &&
     //      (arr[i].Name.toLowerCase().includes(strSearch.toLowerCase()) == false) // исключение из списка
           (arr[i].Name.toLowerCase().includes(strSearch.toLowerCase()) == bool)
           ) {
            adults.push(arr[i])
        }
    }
   renderData(adults);
}

// обработка нажатия кнопки фильтра (активность) ------------------------------------------------------
function open(evt) {
    const tabTarget = evt.currentTarget;  // определяем какая кнопка нажата
    const classArr = Array.from(tabTarget.classList);  //преобразование в массив
    // Если кнопка включена, то выключаем. Иначе - включаем
    if (classArr.includes('btn__item-active')) {
        tabTarget.classList.remove('btn__item-active');
        filterData(arr);
    } else {
        tabTarget.classList.add('btn__item-active');
        filterData(arr);
    }
}

//-----------------------------------------------------------------------------------------------------

//********************************************************************************************* */

// Главная страница
if (document.title.includes("Главная")) {
    // прозрачное меню сайта
    document.querySelector(".container-header").classList.add("container-index");
    // слайдер
    const swiper = new Swiper(".swiper", {
        effect: "fade",
        pagination: {
          el: ".swiper-pagination",
        },
        autoplay: {
            delay: 7000,   // 7 секунд между картами
            disableOnInteraction: false,
        },
      });
}


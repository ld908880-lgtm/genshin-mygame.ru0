<?php
$pageTitle = 'MyGame Play';
include __DIR__ . '/includes/header.php';
?>

<div class="container__">
    <div class="accordion">
        <div class="accordion-item">
            <div class="accordion-item__trigger">
                <div class="accordion-item-title">Правила игры</div>
                <div class="accordion-item-img"></div>
            </div>
            <div class="accordion-item__content">
                <div rools_item>
                    <P>«MyGame» — отличная игра для развития абстрактного мышления. Основная задача процесса
                        – распознавание персонажа игры «Genshin Impact» по описанию. Умение распознавать –
                        одно из важных умений для развития интеллекта.</P><br>
                    <div class="font_cur">Ключевые особенности игры:</div>
                    <p> развивает речь, логику, учит анализировать информацию, сопоставлять.</p><br>
                    <div class="font_cur">Общее описание игры:</div>
                    <p>Цель игры — догадаться, какого персонажа выбрал соперник. Игрок, справившийся с
                        задачей первым, становится победителем.</p><br>
                    <div class="font_cur">Количество игроков:</div>
                    <p>Не менее двух. Кто кому задает вопросы - участники игры определяют самостояытельно.
                    </p><br>
                    <div class="font_cur">Ход игры:</div>
                    <p>&#10023; В соответсвующем поле выбирается загаданный персонаж:</p>
                    <img src="images/Other/Change_Pers.png" alt="Выбранный персонаж" class="rools__img">
                    <p>&#10023; Игроки поочередно задают своему сопернику уточняющие вопросы по категориям
                        фильтра, ответом на которые служат ответы "Да" или "Нет".</p>
                    <p>&#10023; Нажимая на соответствующую кнопку фильтра, Вы убираете персонажей с данной
                        характеристрикой.</p>
                    <p>&#10023; Победителем игры становится тот игрок, который первый угадал загаданного
                        персонажа соперника.</p>
                    <p>&#10023; Игрок, у которого отгадали персонажа, показывает его.</p>
                    <p>&#10023; Оставшиеся игроки могут продолжить игру до конца.</p><br>
                    <p>&#9888; Обратите внимание, что карточки персонажей - некликабельны.</p><br>
                </div>
                <div class="font_cur">Описание фильтра:</div>
                <p>&#10023; наличие / отсутствие буквы в имени персонажа:</p>
                <img src="images/Other/Filter1.png" alt="Фильтр по букве" class="rools__img">
                <img src="images/Other/Filter2.png" alt="Фильтр по букве" class="rools__img">
                <br>
                <p>&#10023; редкость персонажа:</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active" style="color: blueviolet;">
                        <div class="btn__bg"></div>
                        <div class="btn__img"></div>
                        <p>&#9733;</p>
                    </button>
                    <p>&emsp; - эпический персонаж, 4&#9733;</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active" style="color: yellow;">
                        <div class="btn__bg"></div>
                        <div class="btn__img"></div>
                        <p>&#9733;</p>
                    </button>
                    <p>&emsp; - легендарный персонаж, 5&#9733;</p><br>
                </div>
                <br>
                <p>&#10023; рост:</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Model/size_L.png);"></div>
                    </button>
                    <p>&emsp; - высокий персонаж</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Model/size_M.png);"></div>
                    </button>
                    <p>&emsp; - средний персонаж</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Model/size_S.png);"></div>
                    </button>
                    <p>&emsp; - низкий персонаж, лоли</p><br>
                </div>
                <br>
                <p>&#10023; пол:</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img"
                            style="background-image: url(images/Icon_Character.png); background-position: 7px 0px;">
                        </div>
                    </button>
                    <p>&emsp; - мужской персонаж</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img"
                            style="background-image: url(images/Icon_Character.png); background-position: -31px 0px;">
                        </div>
                    </button>
                    <p>&emsp; - женский персонаж</p><br>
                </div>
                <br>
                <p>&#10023; стихия</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Anemo.png);">
                        </div>
                    </button>
                    <p>&emsp; - Анемо</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Geo.png);"></div>
                    </button>
                    <p>&emsp; - Гео</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Electro.png);">
                        </div>
                    </button>
                    <p>&emsp; - Электро</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Dendro.png);">
                        </div>
                    </button>
                    <p>&emsp; - Дендро</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Hydro.png);">
                        </div>
                    </button>
                    <p>&emsp; - Гидро</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Pyro.png);"></div>
                    </button>
                    <p>&emsp; - Пиро</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Element_Cryo.png);"></div>
                    </button>
                    <p>&emsp; - Крио</p><br>
                </div>
                <br>
                <p>&#10023; регион</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Mondstadt_White.png);">
                        </div>
                    </button>
                    <p>&emsp; - Мондштадт</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Liyue_White.png);">
                        </div>
                    </button>
                    <p>&emsp; - Ли Юэ</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Inazuma_White.png);">
                        </div>
                    </button>
                    <p>&emsp; - Инадзума</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Sumeru_White.png);">
                        </div>
                    </button>
                    <p>&emsp; - Сумеру</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Fontaine_White.png);">
                        </div>
                    </button>
                    <p>&emsp; - Фонтейн</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Nation_Unknown.png);">
                        </div>
                    </button>
                    <p>&emsp; - Натлан</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Region/Emblem_Nation_Unknown.png);">
                        </div>
                    </button>
                    <p>&emsp; - Снежная</p>
                </div>
                <br>
                <p>&#10023; оружие</p>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Weapon/Sword_Icon.png);">
                        </div>
                    </button>
                    <p>&emsp; - одноручный меч</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Weapon/Claymore_Icon.png);"></div>
                    </button>
                    <p>&emsp; - двуручный меч, клеймор</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Weapon/Polearm_Icon.png);"></div>
                    </button>
                    <p>&emsp; - копьё</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Weapon/Catalyst_Icon.png);"></div>
                    </button>
                    <p>&emsp; - катализатор</p>
                </div>
                <div class="rools_item">
                    <button type="submit" class="btn__item_r btn__item-active">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/Weapon/Bow_Icon.png);">
                        </div>
                    </button>
                    <p>&emsp; - лук</p>
                </div><br>
                <div class="font_cur">Пример работы фильтра:</div>
                <p>Заданные вопросы и полученные на них ответы:</p>
                <P>1. В имени Вашего персонажа есть буква "Ф"? - Да.</P>
                <p>2. Ваш персонаж Гидро стихии? - Нет.</p>
                <p>3. Ваш персонаж девочка? - Да.</p>
                <p>4. Ваш персонаж каталист? - Нет.</p>
                <p>5. Ваш персонаж из Сумеру? - Нет.</p>
                <img src="images/Other/Filter3.png" alt="Фильтр по букве" class="rools__img">
                <p>-Это Фишль!!! - Верно!</p>
            </div>
        </div>

        <div class="accordion-item accordion-item__active">
            <div class="accordion-item__trigger">
                <div class="accordion-item-title">Выберите своего персонажа</div>
                <div class="accordion-item-img"></div>
            </div>
            <div class="accordion-item__content">
                <div class="character-party">
                    <div class="character-party__icon">
                        <img src="images/Party_setup/Unknown_Icon.png" alt="Party setup" class="party_setup">
                    </div>

                    <div class="p_search">
                        <div class="CharacterFilter_option">
                            <div class="SearchInput_inputWrapper">
                                <input class="SearchInput_input_Pers" id="char-select" type="search"
                                    placeholder="Выберите персонажа" value="" onkeyup="filterFunction()">
                                <div class="SearchInput_delete_Pers"></div>
                            </div>
                        </div>
                        <div class="dropdown-content" id="ch-select"></div>
                    </div>

                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-item__trigger">
                <div class="accordion-item-title">Фильтр персонажей</div>
                <div class="accordion-item-img"></div>
            </div>
            <div class="accordion-item__content">
                <div class="character_filter">
                    <form action="" id="filter-form">
                        <div class="toggle-group">
                            <p class="tgp">В имени персонажа есть введённая буква:</p>
                            <input id="toggle-on" class="toggle toggle-left" name="toggle" value="true" type="radio"
                                checked>
                            <label for="toggle-on" class="btn">Да</label>
                            <input id="toggle-off" class="toggle toggle-right" name="toggle" value="false" type="radio">
                            <label for="toggle-off" class="btn">Нет</label>
                        </div>
                        <div class="p_search">
                            <div class="CharacterFilter_option">
                                <div class="SearchInput_inputWrapper">
                                    <input class="SearchInput_input" type="text" placeholder="Введите букву" value="">
                                    <div class="SearchInput_delete"></div>
                                </div>
                            </div>
                        </div>
                        <div class="btn_group form_ss">
                            <div class="f_star">
                                <button type="submit" class="btn__item btn__item-active btnS1"
                                    style="color: blueviolet;">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img"></div>
                                    <p>&#9733;</p>
                                </button>
                                <button type="submit" class="btn__item btn__item-active btnS2" style="color: yellow;">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img"></div>
                                    <p>&#9733;</p>
                                </button>
                            </div>
                            <div class="f_model">
                                <button type="submit" class="btn__item btn__item-active btnM1">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img" style="background-image: url(images/Model/size_L.png);"></div>
                                </button>
                                <button type="submit" class="btn__item btn__item-active btnM2">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img" style="background-image: url(images/Model/size_M.png);"></div>
                                </button>
                                <button type="submit" class="btn__item btn__item-active btnM3">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img" style="background-image: url(images/Model/size_S.png);"></div>
                                </button>
                            </div>
                            <div class="f_sex">
                                <button type="submit" class="btn__item btn__item-active btnS3">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img"
                                        style="background-image: url(images/Icon_Character.png); background-position: 7px 0px;">
                                    </div>
                                </button>
                                <button type="submit" class="btn__item btn__item-active btnS4">
                                    <div class="btn__bg"></div>
                                    <div class="btn__img"
                                        style="background-image: url(images/Icon_Character.png); background-position: -31px 0px;">
                                    </div>
                                </button>
                            </div>
                        </div>
                        <div class="btn_group f_element">
                            <button type="submit" class="btn__item btn__item-active btnE1">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Anemo.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE2">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Geo.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE3">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Electro.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE4">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Dendro.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE5">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Hydro.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE6">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Pyro.png);"></div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnE7">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Element_Cryo.png);"></div>
                            </button>
                        </div>
                        <div class="btn_group f_region">
                            <button type="submit" class="btn__item btn__item-active btnR1">
                                <div class="btn__bg"></div>
                                <div class="btn__img"
                                    style="background-image: url(images/Region/Emblem_Mondstadt_White.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnR2">
                                <div class="btn__bg"></div>
                                <div class="btn__img"
                                    style="background-image: url(images/Region/Emblem_Liyue_White.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnR3">
                                <div class="btn__bg"></div>
                                <div class="btn__img"
                                    style="background-image: url(images/Region/Emblem_Inazuma_White.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnR4">
                                <div class="btn__bg"></div>
                                <div class="btn__img"
                                    style="background-image: url(images/Region/Emblem_Sumeru_White.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnR5">
                                <div class="btn__bg"></div>
                                <div class="btn__img"
                                    style="background-image: url(images/Region/Emblem_Fontaine_White.png);">
                                </div>
                            </button>
                            <!--<button type="submit" class="btn__item btn__item-active btnR6">
                                            <div class="btn__bg"></div>
                                            <div class="btn__img" style="background-image: url(images/Region/Emblem_Nation_Unknown.png);"></div></button>
                                        <button type="submit" class="btn__item btn__item-active btnR7">
                                            <div class="btn__bg"></div>
                                            <div class="btn__img" style="background-image: url(images/Region/Emblem_Nation_Unknown.png);"></div></button>-->
                        </div>

                        <div class="btn_group f_weapon">
                            <button type="submit" class="btn__item btn__item-active btnW1">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Weapon/Sword_Icon.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnW2">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Weapon/Claymore_Icon.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnW3">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Weapon/Polearm_Icon.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnW4">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Weapon/Catalyst_Icon.png);">
                                </div>
                            </button>
                            <button type="submit" class="btn__item btn__item-active btnW5">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/Weapon/Bow_Icon.png);"></div>
                            </button>
                        </div>
                    </form>
                    <!--<button class="btn_reset" type="button" onClick="window.location.reload();">Reset</button> -->
                    <button class="btn_reset SearchInput_inputWrapper" id="reset" type="button">Очистить
                        фильтр</button>
                </div>

                <div class="character_list">
                    <!-- Вывод персонажей -->
                    <div class="sheetData"></div>

                    <!-- ------------------------------------ -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Блок Preloader -->
    <div class="preloader">
        <!-- Добавляем готовую структуру Preloader -->
        <div class="sk-cube-grid">
            <div class="sk-cube sk-cube1"></div>
            <div class="sk-cube sk-cube2"></div>
            <div class="sk-cube sk-cube3"></div>
            <div class="sk-cube sk-cube4"></div>
            <div class="sk-cube sk-cube5"></div>
            <div class="sk-cube sk-cube6"></div>
            <div class="sk-cube sk-cube7"></div>
            <div class="sk-cube sk-cube8"></div>
            <div class="sk-cube sk-cube9"></div>
        </div>
    </div>

    <script>        // console.log(document.readyState,'1');
        window.addEventListener('load', () => { /* Страница загружена, включая все ресурсы */
            const preloader = document.querySelector('.preloader') /* находим блок Preloader */
            preloader.classList.add('preloader_hidden') /* добавляем ему класс для скрытия */
            // текущее состояние
            // console.log(document.readyState,'2');
        })
    </script>

<?php include __DIR__ . '/includes/footer.php'; ?>
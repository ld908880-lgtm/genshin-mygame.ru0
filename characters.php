<?php
$pageTitle = 'MyGame Play';
include __DIR__ . '/includes/header.php';
?>

<div class="container__">
    <div class="main__title-name">
        <h1 class="title-name font_h1_g20">Персонажи</h1>
    </div>

    <div class="character_filter">
        <form action="" id="filter-form">
            <div class="p_search">
                <div class="CharacterFilter_option">
                    <div class="SearchInput_inputWrapper">
                        <input class="SearchInput_input" type="text" placeholder="Введите имя персонажа" value="">
                        <div class="SearchInput_delete"></div>
                    </div>
                </div>
            </div>
            <div class="btn_group form_ss">
                <div class="f_star">
                    <button type="submit" class="btn__item btn__item-active btnS1" style="color: blueviolet;">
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
                        <div class="btn__img" style="background-image: url(images/General/Model/size_L.png);"></div>
                    </button>
                    <button type="submit" class="btn__item btn__item-active btnM2">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/General/Model/size_M.png);"></div>
                    </button>
                    <button type="submit" class="btn__item btn__item-active btnM3">
                        <div class="btn__bg"></div>
                        <div class="btn__img" style="background-image: url(images/General/Model/size_S.png);"></div>
                    </button>
                </div>
                <div class="f_sex">
                    <button type="submit" class="btn__item btn__item-active btnS3">
                        <div class="btn__bg"></div>
                        <div class="btn__img"
                            style="background-image: url(images/General/Icon_Character.png); background-position: 7px 0px;">
                        </div>
                    </button>
                    <button type="submit" class="btn__item btn__item-active btnS4">
                        <div class="btn__bg"></div>
                        <div class="btn__img"
                            style="background-image: url(images/General/Icon_Character.png); background-position: -31px 0px;">
                        </div>
                    </button>
                </div>
            </div>
            <div class="btn_group f_element">
                <button type="submit" class="btn__item btn__item-active btnE1">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Anemo.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE2">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Geo.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE3">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Electro.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE4">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Dendro.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE5">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Hydro.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE6">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Pyro.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnE7">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Element/Element_Cryo.png);"></div>
                </button>
            </div>
            <div class="btn_group f_region">
                <button type="submit" class="btn__item btn__item-active btnR1">
                    <div class="btn__bg"></div>
                    <div class="btn__img"
                        style="background-image: url(images/General/Region/Emblem_Mondstadt_White.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnR2">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Region/Emblem_Liyue_White.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnR3">
                    <div class="btn__bg"></div>
                    <div class="btn__img"
                        style="background-image: url(images/General/Region/Emblem_Inazuma_White.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnR4">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Region/Emblem_Sumeru_White.png);">
                    </div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnR5">
                    <div class="btn__bg"></div>
                    <div class="btn__img"
                        style="background-image: url(images/General/Region/Emblem_Fontaine_White.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnR6">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Region/Emblem_Natlan_White.png);">
                    </div>
                </button>
                <!--<button type="submit" class="btn__item btn__item-active btnR7">
                                <div class="btn__bg"></div>
                                <div class="btn__img" style="background-image: url(images/General/Region/Emblem_Snezhnaya_White.png);"></div></button>-->
                <button type="submit" class="btn__item btn__item-active btnR8">
                    <div class="btn__bg"></div>
                    <div class="btn__img"
                        style="background-image: url(images/General/Region/Emblem_Nation_Unknown.png);"></div>
                </button>
            </div>

            <div class="btn_group f_weapon">
                <button type="submit" class="btn__item btn__item-active btnW1">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Weapon/Sword_Icon.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnW2">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Weapon/Claymore_Icon.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnW3">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Weapon/Polearm_Icon.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnW4">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Weapon/Catalyst_Icon.png);"></div>
                </button>
                <button type="submit" class="btn__item btn__item-active btnW5">
                    <div class="btn__bg"></div>
                    <div class="btn__img" style="background-image: url(images/General/Weapon/Bow_Icon.png);"></div>
                </button>
            </div>
        </form>
        <!--<button class="btn_reset" type="button" onClick="window.location.reload();">Reset</button> -->
        <button class="btn_reset SearchInput_inputWrapper" id="reset" type="button">Очистить фильтр</button>
    </div>

    <div class="character_list">
        <!-- Вывод персонажей -->
        <div class="sheetData"></div>

        <!-- ------------------------------------ -->
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
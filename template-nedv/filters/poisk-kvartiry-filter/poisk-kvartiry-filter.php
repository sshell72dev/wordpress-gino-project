<?php
/**
 * Фильтр для страницы поиска квартир на карте (poisk-kvartiry)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}
?>

<section class="search-map">
    <div class="container">
        <form class="filters poisk-kvartiry-filters" action="" method="">
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-kvartiry-metro" id="poisk-kvartiry-metro">
                        <option value="">До метро</option>
                        <option value="Неважно">Неважно</option>
                        <option value="Пешком">Пешком</option>
                        <option value="Транспортом">Транспортом</option>
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">До метро</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">До метро</div>
                            <div class="custom-option" data-value="Неважно">Неважно</div>
                            <div class="custom-option" data-value="Пешком">Пешком</div>
                            <div class="custom-option" data-value="Транспортом">Транспортом</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-kvartiry-property_type" id="poisk-kvartiry-property_type">
                        <option value="">Тип недвижимости</option>
                        <!-- Options will be dynamically loaded by JS -->
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Тип недвижимости</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Тип недвижимости</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-kvartiry-rooms" id="poisk-kvartiry-rooms">
                        <option value="">Комнаты</option>
                        <!-- Options will be dynamically loaded by JS -->
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Комнаты</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Комнаты</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-kvartiry-price" id="poisk-kvartiry-price">
                        <option value="">Цена</option>
                        <option value="0-5000000">до 5 млн</option>
                        <option value="5000000-15000000">до 15 млн</option>
                        <option value="15000000-999999999">от 15 млн</option>
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Цена</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Цена</div>
                            <div class="custom-option" data-value="0-5000000">до 5 млн</div>
                            <div class="custom-option" data-value="5000000-15000000">до 15 млн</div>
                            <div class="custom-option" data-value="15000000-999999999">от 15 млн</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk filter-blk-more">
                <button type="button" class="btn map-filter-more" id="poisk-kvartiry-more-filters">Еще фильтры</button>
            </div>
            <div class="filter-blk filter-search flex">
                <div class="search">
                    <input type="text" name="poisk-kvartiry-search" id="poisk-kvartiry-search"
                        placeholder="Город, адрес, метро, район, ж/д, шоссе или ЖК">
                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/search.svg" alt="">
                </div>
                <button type="submit" class="btn btn-blue" id="poisk-kvartiry-search-button">Найти</button>
            </div>
        </form>
    </div>
    <div class="map-section">
        <div class="map-container">
            <div id="poisk-kvartiry-mapDiv" style="min-height: 500px; height: 100%;"></div>
            <div class="map-controls">
                <button class="map-control-btn" id="poisk-kvartiry-zoom-in" title="Приблизить">+</button>
                <button class="map-control-btn" id="poisk-kvartiry-zoom-out" title="Отдалить">−</button>
            </div>
            <div class="additionally">
                <select name="poisk-kvartiry-infrastructure" id="poisk-kvartiry-infrastructure">
                    <option value="Инфраструктура">Инфраструктура</option>
                    <option value="Магазины">Магазины</option>
                    <option value="Школы">Школы</option>
                    <option value="Детские сады">Детские сады</option>
                    <option value="Поликлиники">Поликлиники</option>
                </select>
                <button class="btn view-list" type="button" id="poisk-kvartiry-view-list">0 объектов списком</button>
                <button class="btn btn-blue btn-near" type="button" id="poisk-kvartiry-near-me"><img
                        src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/near_me.svg"
                        alt=""></button>
            </div>
        </div>
    </div>
</section>
<?php
/**
 * Фильтр для страницы поиска домов на карте (poisk-doma)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}
?>

<section class="search-map search-doma">
    <div class="container">
        <form class="filters poisk-doma-filters" action="" method="">
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-doma-metro" id="poisk-doma-metro">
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
                    <select name="poisk-doma-property_type" id="poisk-doma-property_type">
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
                    <select name="poisk-doma-floors" id="poisk-doma-floors">
                        <option value="">Этажей</option>
                        <!-- Options will be dynamically loaded by JS -->
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Этажей</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Этажей</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-doma-territory" id="poisk-doma-territory">
                        <option value="">Территория</option>
                        <option value="Благоустроенная">Благоустроенная</option>
                        <option value="Ландшафтный дизайн">Ландшафтный дизайн</option>
                        <option value="Газон">Газон</option>
                        <option value="Бассейн">Бассейн</option>
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Территория</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Территория</div>
                            <div class="custom-option" data-value="Благоустроенная">Благоустроенная</div>
                            <div class="custom-option" data-value="Ландшафтный дизайн">Ландшафтный дизайн</div>
                            <div class="custom-option" data-value="Газон">Газон</div>
                            <div class="custom-option" data-value="Бассейн">Бассейн</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk">
                <div class="custom-select-wrapper">
                    <select name="poisk-doma-price" id="poisk-doma-price">
                        <option value="">Цена</option>
                        <option value="10000000-999999999">от 10 млн</option>
                        <option value="15000000-999999999">от 15 млн</option>
                        <option value="50000000-999999999">от 50 млн</option>
                    </select>
                    <div class="custom-select">
                        <div class="custom-select__trigger">Цена</div>
                        <div class="custom-options">
                            <div class="custom-option selected" data-value="">Цена</div>
                            <div class="custom-option" data-value="10000000-999999999">от 10 млн</div>
                            <div class="custom-option" data-value="15000000-999999999">от 15 млн</div>
                            <div class="custom-option" data-value="50000000-999999999">от 50 млн</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="filter-blk filter-blk-more">
                <button type="button" class="btn map-filter-more" id="poisk-doma-more-filters">Еще фильтры</button>
            </div>
            <div class="filter-blk filter-search flex">
                <div class="search">
                    <input type="text" name="poisk-doma-search" id="poisk-doma-search"
                        placeholder="Город, адрес, метро, район, ж/д, шоссе или ЖК">
                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/search.svg" alt="">
                </div>
                <button type="submit" class="btn btn-blue" id="poisk-doma-search-button">Найти</button>
            </div>
        </form>
    </div>
    <div class="map-section">
        <div class="map-container">
            <div id="poisk-doma-mapDiv" style="min-height: 500px; height: 100%;"></div>
            <div class="map-controls">
                <button class="map-control-btn" id="poisk-doma-zoom-in" title="Приблизить">+</button>
                <button class="map-control-btn" id="poisk-doma-zoom-out" title="Отдалить">−</button>
            </div>
            <div class="additionally">
                <select name="poisk-doma-infrastructure" id="poisk-doma-infrastructure">
                    <option value="Инфраструктура">Инфраструктура</option>
                    <option value="Магазины">Магазины</option>
                    <option value="Школы">Школы</option>
                    <option value="Детские сады">Детские сады</option>
                    <option value="Поликлиники">Поликлиники</option>
                </select>
                <button class="btn view-list" type="button" id="poisk-doma-view-list">0 объектов списком</button>
                <button class="btn btn-blue btn-near" type="button" id="poisk-doma-near-me"><img
                        src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/near_me.svg"
                        alt=""></button>
            </div>
        </div>
    </div>
</section>
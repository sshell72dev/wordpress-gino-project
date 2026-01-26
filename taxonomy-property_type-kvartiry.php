<?php
/**
 * Template for kvartiry property type taxonomy
 *
 * @package nedv
 */

get_header();

// Получаем параметры из URL
$url_params = array(
    'property_type' => get_query_var('property_type', 'kvartiry'),
    'rooms' => isset($_GET['rooms']) ? sanitize_text_field($_GET['rooms']) : '',
    'area_from' => isset($_GET['area_from']) ? intval($_GET['area_from']) : '',
    'area_to' => isset($_GET['area_to']) ? intval($_GET['area_to']) : '',
    'price_from' => isset($_GET['price_from']) ? intval($_GET['price_from']) : '',
    'price_to' => isset($_GET['price_to']) ? intval($_GET['price_to']) : '',
    'finishing' => isset($_GET['finishing']) ? sanitize_text_field($_GET['finishing']) : '',
    'search' => isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '',
);

// Отладочная информация
echo '<div style="background: green; color: white; padding: 10px; margin: 10px 0;">';
echo '<strong>DEBUG: Используется шаблон taxonomy-property_type-kvartiry.php</strong><br>';
echo 'is_tax: ' . (is_tax() ? 'да' : 'нет') . '<br>';
echo 'is_tax(property_type): ' . (is_tax('property_type') ? 'да' : 'нет') . '<br>';
$current_term = get_queried_object();
echo 'Текущий термин: ' . ($current_term ? $current_term->slug : 'не определен') . '<br>';
echo 'get_query_var(property_type): ' . get_query_var('property_type') . '<br>';
echo '</div>';

// Получаем данные фильтрации через модуль
if (function_exists('nedv_kvartiry_get_filter_data')) {
    $filter_data = nedv_kvartiry_get_filter_data($url_params);
} else {
    echo '<div style="background: red; color: white; padding: 10px;">ОШИБКА: Функция nedv_kvartiry_get_filter_data не найдена!</div>';
    $filter_data = array(
        'property_types' => array(),
        'rooms_options' => array(),
        'finishing_options' => array(),
        'area_range' => array('min' => 0, 'max' => 0),
        'price_range' => array('min' => 0, 'max' => 0),
    );
}

// Получаем текущий термин
$current_term = get_queried_object();
?>

<div class="container">
    <div class="content">
        <h1><?php echo $current_term ? $current_term->name : 'Квартиры'; ?></h1>

        <?php if ($current_term && $current_term->description): ?>
            <p><?php echo $current_term->description; ?></p>
        <?php endif; ?>

        <!-- Форма фильтров -->
        <form class="filters kvartiry-filters property-filters" action="" method="">
            <!-- Скрытые поля для передачи URL параметров в JavaScript -->
            <input type="hidden" id="default_property_type"
                value="<?php echo esc_attr($url_params['property_type']); ?>">
            <input type="hidden" id="default_rooms" value="<?php echo esc_attr($url_params['rooms']); ?>">
            <input type="hidden" id="default_area_from" value="<?php echo esc_attr($url_params['area_from']); ?>">
            <input type="hidden" id="default_area_to" value="<?php echo esc_attr($url_params['area_to']); ?>">
            <input type="hidden" id="default_price_from" value="<?php echo esc_attr($url_params['price_from']); ?>">
            <input type="hidden" id="default_price_to" value="<?php echo esc_attr($url_params['price_to']); ?>">
            <input type="hidden" id="default_finishing" value="<?php echo esc_attr($url_params['finishing']); ?>">
            <input type="hidden" id="default_search" value="<?php echo esc_attr($url_params['search']); ?>">

            <div class="filter-blk filter1">
                <?php
                if (function_exists('nedv_kvartiry_generate_custom_select')) {
                    echo nedv_kvartiry_generate_custom_select('property_type', 'property_type', $filter_data['property_types'], $url_params['property_type'], 'Выберите...');
                } else {
                    echo '<select name="property_type" id="property_type"><option value="">Выберите...</option></select>';
                }
                ?>
            </div>

            <div class="filter-blk filter2">
                <?php
                if (function_exists('nedv_kvartiry_generate_custom_select')) {
                    echo nedv_kvartiry_generate_custom_select('rooms', 'rooms', $filter_data['rooms_options'], $url_params['rooms'], 'Выберите...');
                } else {
                    echo '<select name="rooms" id="rooms"><option value="">Выберите...</option></select>';
                }
                ?>
            </div>

            <div class="filter-blk filter3 filter-form">
                <span>Площадь, м²</span>
                <span>от</span>
                <input type="text" name="area_from"
                    placeholder="<?php echo isset($filter_data['area_range']['min']) ? $filter_data['area_range']['min'] : '0'; ?>"
                    value="<?php echo esc_attr($url_params['area_from']); ?>">
                <span>до</span>
                <input type="text" name="area_to"
                    placeholder="<?php echo isset($filter_data['area_range']['max']) ? $filter_data['area_range']['max'] : '0'; ?>"
                    value="<?php echo esc_attr($url_params['area_to']); ?>">
                <span>м²</span>
            </div>

            <div class="filter-blk filter4">
                <?php
                if (function_exists('nedv_kvartiry_generate_custom_select')) {
                    echo nedv_kvartiry_generate_custom_select('finishing', 'finishing', $filter_data['finishing_options'], $url_params['finishing'], 'Выберите...');
                } else {
                    echo '<select name="finishing" id="finishing"><option value="">Выберите...</option></select>';
                }
                ?>
            </div>

            <div class="filter-blk filter5 filter-form">
                <span>Цена</span>
                <span>от</span>
                <input type="text" name="price_from"
                    placeholder="<?php echo isset($filter_data['price_range']['min']) ? number_format($filter_data['price_range']['min'], 0, '', ' ') : '0'; ?>"
                    value="<?php echo esc_attr($url_params['price_from'] ? number_format($url_params['price_from'], 0, '', ' ') : ''); ?>">
                <span>до</span>
                <input type="text" name="price_to"
                    placeholder="<?php echo isset($filter_data['price_range']['max']) ? number_format($filter_data['price_range']['max'], 0, '', ' ') : '0'; ?>"
                    value="<?php echo esc_attr($url_params['price_to'] ? number_format($url_params['price_to'], 0, '', ' ') : ''); ?>">
                <span>₽</span>
            </div>

            <div class="filter-blk filter6">
                <div class="search">
                    <input type="text" name="search" placeholder="Адрес, ЖК или ID"
                        value="<?php echo esc_attr($url_params['search']); ?>">
                    <button type="submit" class="btn"></button>
                </div>
            </div>

            <div class="filter-more 1">
                <span class="filtr-more-btn">Еще фильтры</span>
                <a href="<?php echo home_url('/poisk-kvartir/'); ?>" class="filtr-view">Смотреть на карте</a>
                <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>

                <!-- Кнопка с количеством найденных объектов -->
                <button type="button" class="btn btn-blue filtr-btn-view">Показать 0 предложений</button>
            </div>
        </form>

        <!-- Фильтры и сортировка -->
        <div class="filters flex apartment-filters">
            <div class="filter-item">
                <span>Найдено предложений:</span>
                <span class="count">0</span>
            </div>
            <div class="filter-btn-group">
                <button class="filter-btn filter-btn-table icon1 active">Плиткой</button>
                <button class="filter-btn filter-btn-list icon2">Списком</button>
                <button class="filter-btn icon3">Показать на карте</button>
            </div>
            <div class="sort-dropdown flex">
                <span>Сортировать по:</span>
                <select name="sorting" id="sorting">
                    <option value="default">Умолчанию</option>
                    <option value="price_asc">По цене (сначала дешевле)</option>
                    <option value="price_desc">По цене (сначала дороже)</option>
                    <option value="area">По общей площади</option>
                    <option value="newest">Сначала новые</option>
                    <option value="oldest">Сначала старые</option>
                </select>
            </div>
        </div>

        <!-- Результаты поиска -->
        <div class="offers-row offers-table apartment-row">
            <!-- Результаты будут загружены через AJAX -->
            <p>Загрузка результатов...</p>
        </div>

        <!-- Кнопка "Показать еще" -->
        <div class="all load-more" style="display: none;">
            <button class="btn btn-outline-blue load-more-btn">Показать еще</button>
        </div>
    </div>
</div>

<?php get_footer(); ?>
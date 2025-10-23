<?php
/**
 * Template for Kvartiry Module
 * Displays apartment listings with filters
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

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

// Получаем данные фильтрации
$filter_data = nedv_kvartiry_get_filter_data($url_params);

// Получаем текущий термин
$current_term = get_queried_object();
?>

<div class="kvartiry-module">
    <!-- Заголовок страницы -->
    <div class="page-header">
        <h1><?php echo $current_term ? $current_term->name : 'Квартиры'; ?></h1>
        <?php if ($current_term && $current_term->description) : ?>
            <p><?php echo $current_term->description; ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Форма фильтров -->
    <form class="filters property-filters" action="" method="">
        <!-- Скрытые поля для передачи URL параметров в JavaScript -->
        <input type="hidden" id="default_property_type" value="<?php echo esc_attr($url_params['property_type']); ?>">
        <input type="hidden" id="default_rooms" value="<?php echo esc_attr($url_params['rooms']); ?>">
        <input type="hidden" id="default_area_from" value="<?php echo esc_attr($url_params['area_from']); ?>">
        <input type="hidden" id="default_area_to" value="<?php echo esc_attr($url_params['area_to']); ?>">
        <input type="hidden" id="default_price_from" value="<?php echo esc_attr($url_params['price_from']); ?>">
        <input type="hidden" id="default_price_to" value="<?php echo esc_attr($url_params['price_to']); ?>">
        <input type="hidden" id="default_finishing" value="<?php echo esc_attr($url_params['finishing']); ?>">
        <input type="hidden" id="default_search" value="<?php echo esc_attr($url_params['search']); ?>">
        
        <div class="filter-blk filter1">
            <?php echo nedv_kvartiry_generate_custom_select('property_type', 'property_type', $filter_data['property_types'], $url_params['property_type'], 'Выберите...'); ?>
        </div>
        
        <div class="filter-blk filter2">
            <?php echo nedv_kvartiry_generate_custom_select('rooms', 'rooms', $filter_data['rooms_options'], $url_params['rooms'], 'Выберите...'); ?>
        </div>
        
        <div class="filter-blk filter3 filter-form">
            <span>Площадь, м²</span>
            <span>от</span> 
            <input type="text" name="area_from" placeholder="<?php echo $filter_data['area_range']['min'] ?? '0'; ?>" value="<?php echo esc_attr($url_params['area_from']); ?>">
            <span>до</span>
            <input type="text" name="area_to" placeholder="<?php echo $filter_data['area_range']['max'] ?? '0'; ?>" value="<?php echo esc_attr($url_params['area_to']); ?>">
            <span>м²</span>
        </div>
        
        <div class="filter-blk filter4">
            <?php echo nedv_kvartiry_generate_custom_select('finishing', 'finishing', $filter_data['finishing_options'], $url_params['finishing'], 'Выберите...'); ?>
        </div>
        
        <div class="filter-blk filter5 filter-form">
            <span>Цена</span>
            <span>от</span> 
            <input type="text" name="price_from" placeholder="<?php echo isset($filter_data['price_range']['min']) ? number_format($filter_data['price_range']['min'], 0, '', ' ') : '0'; ?>" value="<?php echo esc_attr($url_params['price_from'] ? number_format($url_params['price_from'], 0, '', ' ') : ''); ?>">
            <span>до</span>
            <input type="text" name="price_to" placeholder="<?php echo isset($filter_data['price_range']['max']) ? number_format($filter_data['price_range']['max'], 0, '', ' ') : '0'; ?>" value="<?php echo esc_attr($url_params['price_to'] ? number_format($url_params['price_to'], 0, '', ' ') : ''); ?>">
            <span>₽</span>
        </div>
        
        <div class="filter-blk filter6">
            <div class="search">
                <input type="text" name="search" placeholder="Адрес, ЖК или ID" value="<?php echo esc_attr($url_params['search']); ?>">
                <button type="submit" class="btn"></button>
            </div>
        </div>
        
        <div class="filter-more">
            <span class="filtr-more-btn">Еще фильтры</span>
            <a href="#" class="filtr-view">Смотреть на карте</a>
            <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
            
            <!-- Кнопка с количеством найденных объектов -->
            <button class="btn btn-blue filtr-btn-view">Показать 0 предложений</button>
        </div>
    </form>
    
    <!-- Список предложений -->
    <div class="offer-list">
        <ul class="unstyled">
            <?php 
            // Получаем характеристики с подсчетом
            $features = nedv_get_property_features_with_count($url_params['property_type']);
            
            // Получаем комнаты с подсчетом
            $rooms = nedv_get_rooms_with_count($url_params['property_type']);
            
            // Объединяем характеристики и комнаты
            $all_offers = array_merge($features, $rooms);
            
            // Сортируем по количеству объектов (по убыванию)
            usort($all_offers, function($a, $b) {
                return $b['count'] - $a['count'];
            });
            
            // Ограничиваем количество показываемых предложений
            $all_offers = array_slice($all_offers, 0, 6);
            
            foreach ($all_offers as $offer) : ?>
                <li>
                    <a href="/harakteristiki/<?php echo $offer['slug']; ?>/">
                        <?php echo esc_html($offer['name']); ?>
                    </a> 
                    <span><?php echo number_format($offer['count'], 0, ',', ' '); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <button class="toggle-offers-btn">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-select2.svg'); ?>" alt="">
        </button>
    </div>
    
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
    </div>
    
    <!-- Кнопка "Показать еще" -->
    <div class="all load-more" style="display: none;">
        <button class="btn btn-outline-blue load-more-btn">Показать еще</button>
    </div>
</div>

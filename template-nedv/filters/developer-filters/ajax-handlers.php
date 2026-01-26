<?php
/**
 * AJAX обработчики для фильтров застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции фильтров
require_once get_template_directory() . '/template-nedv/filters/developer-filters/functions.php';

/**
 * AJAX обработчик для фильтрации объектов застройщика
 */
function nedv_ajax_filter_developer_properties()
{
    // Проверяем nonce
    if (!wp_verify_nonce($_POST['nonce'], 'nedv_ajax_nonce')) {
        wp_die('Security check failed');
    }

    $developer_id = intval($_POST['developer_id']);
    $filters = $_POST['filters'];

    if (!$developer_id) {
        wp_send_json_error('Invalid developer ID');
    }

    // Получаем отфильтрованные объекты
    $properties = nedv_get_filtered_developer_properties($developer_id, $filters);

    // Генерируем HTML для объектов
    $html = '';
    if (!empty($properties)) {
        ob_start();
        foreach ($properties as $property) {
            // Здесь можно подключить шаблон карточки объекта
            // get_template_part('template-nedv/filters/developer-filters/property-card', null, ['property' => $property]);
        }
        $html = ob_get_clean();
    }

    wp_send_json_success([
        'html' => $html,
        'total_objects' => count($properties),
        'filters_applied' => $filters
    ]);
}

/**
 * AJAX обработчик для получения объектов застройщика для карты
 */
function nedv_ajax_get_developer_map_objects()
{
    // Проверяем nonce
    if (!wp_verify_nonce($_POST['nonce'], 'nedv_ajax_nonce')) {
        wp_die('Security check failed');
    }

    $developer_id = intval($_POST['developer_id']);

    if (!$developer_id) {
        wp_send_json_error('Invalid developer ID');
    }

    // Получаем объекты застройщика
    $properties = get_posts([
        'post_type' => 'property',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'property_developer',
                'value' => $developer_id,
                'compare' => '='
            ]
        ],
        'post_status' => 'publish'
    ]);

    $map_objects = [];
    foreach ($properties as $property) {
        // Получаем координаты (если есть поле для координат)
        $coordinates = get_field('coordinates', $property->ID);

        // Если координат нет, используем координаты по умолчанию для Москвы с небольшим смещением
        if (!$coordinates || !is_array($coordinates) || count($coordinates) !== 2) {
            // Добавляем небольшое случайное смещение для каждого объекта
            $base_lat = 55.7539;
            $base_lng = 37.6208;
            $offset_lat = (rand(-100, 100) / 10000); // ±0.01 градуса
            $offset_lng = (rand(-100, 100) / 10000); // ±0.01 градуса
            $coordinates = [$base_lat + $offset_lat, $base_lng + $offset_lng];
        }

        // Получаем данные объекта - используем только базовые поля
        $title = get_the_title($property->ID);
        $complex = get_field('building', $property->ID) ?: 'ЖК';
        $price_raw = get_field('price', $property->ID) ?: '0';
        $area = get_field('area', $property->ID) ?: '0';
        $rooms = get_field('rooms', $property->ID) ?: '0';
        $floor = get_field('floor', $property->ID) ?: '0';
        $address = get_field('address', $property->ID) ?: '';

        // Обрабатываем поле metro (repeater)
        $metro_data = get_field('metro', $property->ID);
        $metro = '';
        if (!empty($metro_data) && is_array($metro_data)) {
            $metro_names = [];
            foreach ($metro_data as $metro_item) {
                if (isset($metro_item['name']) && isset($metro_item['walk_time'])) {
                    $metro_names[] = $metro_item['name'] . ' - ' . $metro_item['walk_time'] . ' мин пешком';
                }
            }
            $metro = !empty($metro_names) ? implode(', ', $metro_names) : '';
        }

        $delivery = get_field('delivery', $property->ID) ?: '';
        $description = get_field('description', $property->ID) ?: '';

        // Форматируем цену
        $price = is_numeric($price_raw) ? number_format($price_raw, 0, ',', ' ') . ' ₽' : $price_raw . ' ₽';

        // Форматируем площадь
        if (is_numeric($area)) {
            $area = number_format($area, 2, ',', ' ') . ' м²';
        }

        // Формируем заголовок
        $formatted_title = '';
        if ($rooms > 0) {
            $formatted_title = $rooms . '-комн. квартира, ';
        } elseif ($rooms == 0) {
            $formatted_title = 'Студия, ';
        }
        $formatted_title .= $area . ', ' . $floor . ' этаж';

        $map_objects[] = [
            'id' => $property->ID,
            'title' => $formatted_title,
            'complex' => $complex,
            'developer' => get_the_title($developer_id),
            'location' => $address,
            'metro' => $metro,
            'delivery' => $delivery,
            'price' => $price,
            'coordinates' => $coordinates,
            'tags' => [],
            'description' => $description,
            'address' => $address,
            'url' => get_permalink($property->ID)
        ];
    }

    wp_send_json_success([
        'objects' => $map_objects,
        'total' => count($map_objects)
    ]);
}

// Регистрируем AJAX обработчики
add_action('wp_ajax_nedv_filter_developer_properties', 'nedv_ajax_filter_developer_properties');
add_action('wp_ajax_nopriv_nedv_filter_developer_properties', 'nedv_ajax_filter_developer_properties');
add_action('wp_ajax_nedv_get_developer_map_objects', 'nedv_ajax_get_developer_map_objects');
add_action('wp_ajax_nopriv_nedv_get_developer_map_objects', 'nedv_ajax_get_developer_map_objects');

/**
 * Подключаем скрипты и стили для фильтров
 */
function nedv_enqueue_developer_filter_assets()
{
    if (is_singular('developer')) {
        wp_enqueue_script(
            'developer-filters',
            get_template_directory_uri() . '/template-nedv/filters/developer-filters/assets/js/developer-filters.js',
            ['jquery'],
            '1.0.0',
            true
        );

        wp_enqueue_style(
            'developer-filters',
            get_template_directory_uri() . '/template-nedv/filters/developer-filters/assets/css/developer-filters.css',
            [],
            '1.0.0'
        );

        // Передаем данные в JavaScript
        wp_localize_script('developer-filters', 'nedv_ajax', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nedv_ajax_nonce'),
            'developer_id' => get_the_ID()
        ]);
    }
}

add_action('wp_enqueue_scripts', 'nedv_enqueue_developer_filter_assets');
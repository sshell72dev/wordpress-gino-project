<?php
/**
 * AJAX обработчики для фильтрации объектов застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции
require_once get_template_directory() . '/template-nedv/filters/developer-filter/functions.php';

/**
 * AJAX обработчик для фильтрации объектов застройщика
 */
function nedv_ajax_filter_developer_properties()
{
    // Проверяем nonce
    check_ajax_referer('nedv_ajax_nonce', 'nonce');

    $developer_id = isset($_POST['developer_id']) ? intval($_POST['developer_id']) : 0;
    $filters = isset($_POST['filters']) ? $_POST['filters'] : [];
    $posts_per_page = isset($_POST['posts_per_page']) ? intval($_POST['posts_per_page']) : 12;
    $paged = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
    $view_type = isset($_POST['view_type']) ? sanitize_text_field($_POST['view_type']) : 'table';

    if (!$developer_id) {
        wp_send_json_error(['message' => 'Invalid developer ID']);
    }

    // Получаем отфильтрованные объекты
    $query = nedv_get_filtered_developer_properties($developer_id, $filters, $posts_per_page, $paged);

    // Генерируем HTML для объектов
    $html = '';
    if ($query->have_posts()) {
        ob_start();
        while ($query->have_posts()) {
            $query->the_post();
            $property_id = get_the_ID();
            echo nedv_render_developer_property_card($property_id);
        }
        $html = ob_get_clean();
    }

    wp_reset_postdata();

    wp_send_json_success([
        'html' => $html,
        'total_objects' => $query->found_posts,
        'found_posts' => $query->found_posts,
        'max_pages' => $query->max_num_pages,
        'current_page' => $paged,
        'filters_applied' => $filters,
        'view_type' => $view_type
    ]);
}

/**
 * AJAX обработчик для получения объектов застройщика для карты
 */
function nedv_ajax_get_developer_map_objects()
{
    // Проверяем nonce
    check_ajax_referer('nedv_ajax_nonce', 'nonce');

    $developer_id = isset($_POST['developer_id']) ? intval($_POST['developer_id']) : 0;

    if (!$developer_id) {
        wp_send_json_error(['message' => 'Invalid developer ID']);
    }

    // Получаем объекты застройщика
    $query = new WP_Query([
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
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $property_id = get_the_ID();

            // Получаем координаты
            $lat = get_field('latitude', $property_id);
            $lng = get_field('longitude', $property_id);

            // Если координат нет, используем координаты по умолчанию для Москвы с небольшим смещением
            if (!$lat || !$lng) {
                $base_lat = 55.7539;
                $base_lng = 37.6208;
                $offset_lat = (rand(-100, 100) / 10000);
                $offset_lng = (rand(-100, 100) / 10000);
                $lat = $base_lat + $offset_lat;
                $lng = $base_lng + $offset_lng;
            }

            // Получаем данные объекта
            $title = get_the_title($property_id);
            $complex = get_field('building', $property_id) ?: 'ЖК';
            $price_raw = get_field('price', $property_id) ?: 0;
            $area = get_field('area', $property_id) ?: 0;
            $rooms = get_field('rooms', $property_id) ?: 0;
            $floor = get_field('floor', $property_id) ?: 0;
            $address = get_field('address', $property_id) ?: '';

            // Обрабатываем поле metro
            $metro_data = get_field('metro', $property_id);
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

            $delivery = get_field('delivery', $property_id) ?: '';
            $description = get_field('description', $property_id) ?: '';

            // Форматируем цену
            $price = is_numeric($price_raw) ? number_format($price_raw, 0, ',', ' ') . ' ₽' : $price_raw . ' ₽';

            // Форматируем площадь
            $area_formatted = is_numeric($area) ? number_format($area, 2, '.', ' ') . ' м²' : $area;

            // Формируем заголовок
            $rooms_label = ($rooms == 0) ? 'Студия' : $rooms . '-комн.';
            $formatted_title = $rooms_label . ', ' . $area_formatted . ', ' . $floor . ' этаж';

            $map_objects[] = [
                'id' => $property_id,
                'title' => $formatted_title,
                'complex' => $complex,
                'developer' => get_the_title($developer_id),
                'location' => $address,
                'metro' => $metro,
                'delivery' => $delivery,
                'price' => $price,
                'coordinates' => [floatval($lat), floatval($lng)],
                'tags' => [],
                'description' => $description,
                'address' => $address,
                'url' => get_permalink($property_id)
            ];
        }
        wp_reset_postdata();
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
 * Подключаем скрипты и стили для фильтров застройщика
 */
function nedv_enqueue_developer_filter_assets()
{
    if (is_singular('developer')) {
        wp_enqueue_script(
            'developer-filter',
            get_template_directory_uri() . '/template-nedv/filters/developer-filter/assets/js/developer-filter.js',
            ['jquery'],
            '1.0.0',
            true
        );

        wp_enqueue_style(
            'developer-filter',
            get_template_directory_uri() . '/template-nedv/filters/developer-filter/assets/css/developer-filter.css',
            [],
            '1.0.0'
        );

        // Передаем данные в JavaScript
        wp_localize_script('developer-filter', 'nedvDeveloperFilter', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nedv_ajax_nonce'),
            'developer_id' => get_the_ID()
        ]);
    }
}

add_action('wp_enqueue_scripts', 'nedv_enqueue_developer_filter_assets');


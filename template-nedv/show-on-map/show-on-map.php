<?php
/**
 * Модуль "Показать на карте"
 * Обрабатывает переход на страницы с картой объектов недвижимости
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Модуль "Показать на карте"
 * Автоматически обрабатывает клики по кнопке "Показать на карте" на всех страницах
 * 
 * Подключен в functions.php через:
 * require_once get_template_directory() . '/template-nedv/show-on-map/show-on-map.php';
 */

/**
 * Подключение модуля "Показать на карте"
 */
function nedv_show_on_map_enqueue()
{
    $theme_uri = get_template_directory_uri();
    $theme_path = get_template_directory();

    // CSS (опционально, если нужны стили)
    $css_path = $theme_path . '/template-nedv/show-on-map/assets/css/show-on-map.css';
    if (file_exists($css_path)) {
        wp_enqueue_style(
            'nedv-show-on-map',
            $theme_uri . '/template-nedv/show-on-map/assets/css/show-on-map.css',
            [],
            defined('WP_DEBUG') && WP_DEBUG ? time() : '1.0.0'
        );
    }

    // JavaScript
    $js_path = $theme_path . '/template-nedv/show-on-map/assets/js/show-on-map.js';
    if (file_exists($js_path)) {
        wp_enqueue_script(
            'nedv-show-on-map',
            $theme_uri . '/template-nedv/show-on-map/assets/js/show-on-map.js',
            ['jquery'],
            defined('WP_DEBUG') && WP_DEBUG ? time() : '1.0.0',
            true
        );

        // Получаем URL страниц карты
        $kvartiry_map_url = home_url('/poisk-kvartiry/');
        $doma_map_url = home_url('/poisk-doma/');

        // Пытаемся найти страницы по шаблону
        $kvartiry_page = get_pages([
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-poisk-kvartiry.php',
            'number' => 1,
        ]);
        if (!empty($kvartiry_page)) {
            $kvartiry_map_url = get_permalink($kvartiry_page[0]->ID);
        }

        $doma_page = get_pages([
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-poisk-doma.php',
            'number' => 1,
        ]);
        if (!empty($doma_page)) {
            $doma_map_url = get_permalink($doma_page[0]->ID);
        }

        // Локализация данных для JavaScript
        wp_localize_script('nedv-show-on-map', 'nedvShowOnMap', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nedv_show_on_map_nonce'),
            'map_kvartiry_url' => $kvartiry_map_url,
            'map_doma_url' => $doma_map_url,
            'default_map_type' => 'kvartiry', // По умолчанию квартиры
        ]);
    }
}

add_action('wp_enqueue_scripts', 'nedv_show_on_map_enqueue');

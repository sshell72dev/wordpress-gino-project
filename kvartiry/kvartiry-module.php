<?php
/**
 * Модуль фильтрации квартир
 * 
 * @package Nedv
 * @subpackage Kvartiry
 * @version 1.0.0
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Инициализация модуля фильтрации квартир
 */
function nedv_kvartiry_init() {
    // Отладочная информация
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Nedv Kvartiry Module: Инициализация модуля');
    }
    
    // Подключаем основные файлы модуля
    require_once get_template_directory() . '/kvartiry/inc/filter-kvartiry.php';
    require_once get_template_directory() . '/kvartiry/inc/kvartiry-functions.php';
    
    // Инициализируем хуки
    add_action('wp_enqueue_scripts', 'nedv_kvartiry_enqueue_scripts');
    add_action('wp_ajax_get_filter_data', 'nedv_get_filter_data');
    add_action('wp_ajax_nopriv_get_filter_data', 'nedv_get_filter_data');
    add_action('wp_ajax_filter_properties', 'nedv_filter_properties');
    add_action('wp_ajax_nopriv_filter_properties', 'nedv_filter_properties');
    add_action('wp_ajax_load_more_posts', 'nedv_load_more_posts');
    add_action('wp_ajax_nopriv_load_more_posts', 'nedv_load_more_posts');
    
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Nedv Kvartiry Module: Модуль инициализирован успешно');
    }
}

/**
 * Подключение скриптов и стилей для модуля квартир
 */
function nedv_kvartiry_enqueue_scripts() {
    // Проверяем, что мы на странице квартир или на странице с фильтрами недвижимости
    if (!is_tax('property_type') && !is_page_template('template-nedv/kvartiry.php')) {
        return;
    }
    
    // Если это таксономия property_type, проверяем что это квартиры
    if (is_tax('property_type')) {
        $current_term = get_queried_object();
        if ($current_term && isset($current_term->slug) && $current_term->slug !== 'kvartiry') {
            return;
        }
    }
    
    // Подключаем jQuery (если еще не подключен)
    wp_enqueue_script('jquery');
    
    // Подключаем скрипты модуля
    wp_enqueue_script(
        'kvartiry-custom-select',
        get_template_directory_uri() . '/kvartiry/assets/js/custom-select-kvartiry.js',
        array('jquery'),
        '1.0.0',
        true
    );
    
    wp_enqueue_script(
        'kvartiry-filter',
        get_template_directory_uri() . '/kvartiry/assets/js/filter-kvartiry.js',
        array('jquery', 'kvartiry-custom-select'),
        '1.0.0',
        true
    );
    
    wp_enqueue_script(
        'kvartiry-main',
        get_template_directory_uri() . '/kvartiry/assets/js/kvartiry.js',
        array('jquery', 'kvartiry-filter'),
        '1.0.0',
        true
    );
    
    // Локализуем скрипты
    wp_localize_script('kvartiry-main', 'nedv_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('filter_properties_nonce'),
        'theme_url' => get_template_directory_uri(),
    ));
}

/**
 * Получение данных фильтрации для шаблона
 */
function nedv_kvartiry_get_filter_data($url_params = array()) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Nedv Kvartiry Module: Вызов nedv_kvartiry_get_filter_data');
    }

    if (!function_exists('nedv_get_filter_data_for_template')) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Nedv Kvartiry Module: ОШИБКА - функция nedv_get_filter_data_for_template не найдена');
        }
        return array(
            'property_types' => array(),
            'rooms_options' => array(),
            'finishing_options' => array(),
            'area_range' => array('min' => 0, 'max' => 0),
            'price_range' => array('min' => 0, 'max' => 0),
        );
    }

    $result = nedv_get_filter_data_for_template($url_params);
    
    // Отладочная информация
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Nedv Kvartiry Module: Результат nedv_get_filter_data_for_template: ' . print_r($result, true));
    }
    
    return $result;
}

/**
 * Генерация кастомного селекта для квартир
 */
function nedv_kvartiry_generate_custom_select($name, $id, $options, $default_value = '', $placeholder = 'Выберите...') {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Nedv Kvartiry Module: Вызов nedv_kvartiry_generate_custom_select');
    }
    
    if (!function_exists('generate_custom_select')) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Nedv Kvartiry Module: ОШИБКА - функция generate_custom_select не найдена');
        }
        return '<select name="' . esc_attr($name) . '" id="' . esc_attr($id) . '"><option value="">' . esc_html($placeholder) . '</option></select>';
    }
    
    return generate_custom_select($name, $id, $options, $default_value, $placeholder);
}

// Инициализируем модуль
add_action('init', 'nedv_kvartiry_init');

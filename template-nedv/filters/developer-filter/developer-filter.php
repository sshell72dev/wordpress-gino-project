<?php
/**
 * Главный файл модуля фильтрации объектов застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции только один раз
if (!function_exists('nedv_get_developer_filter_data')) {
    require_once get_template_directory() . '/template-nedv/filters/developer-filter/functions.php';
}

// Подключаем AJAX обработчики только один раз
if (!has_action('wp_ajax_nedv_filter_developer_properties')) {
    require_once get_template_directory() . '/template-nedv/filters/developer-filter/ajax-handler.php';
}

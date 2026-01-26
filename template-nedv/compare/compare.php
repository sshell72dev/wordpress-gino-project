<?php
/**
 * Модуль сравнения объектов
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

function nedv_compare_enqueue_scripts()
{
    // Подключаем везде, где может появиться кнопка сравнения
    wp_enqueue_script(
        'nedv-compare',
        get_template_directory_uri() . '/template-nedv/compare/assets/js/compare.js',
        ['jquery'],
        (defined('WP_DEBUG') && WP_DEBUG) ? time() : '1.0.0',
        true
    );

    wp_localize_script('nedv-compare', 'nedvCompare', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nedv_compare_nonce'),
    ]);

    wp_enqueue_style(
        'nedv-compare',
        get_template_directory_uri() . '/template-nedv/compare/assets/css/compare.css',
        [],
        '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'nedv_compare_enqueue_scripts');



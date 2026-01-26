<?php
/**
 * Модуль избранного
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Подключение скриптов и стилей модуля избранного
 */
function nedv_favorite_enqueue_scripts()
{
    // Подключаем скрипт избранного
    wp_enqueue_script(
        'nedv-favorite',
        get_template_directory_uri() . '/template-nedv/favorite/assets/js/favorite.js',
        ['jquery'],
        (defined('WP_DEBUG') && WP_DEBUG) ? time() : '1.0.1',
        true
    );

    // Локализуем скрипт для AJAX
    $localize = [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('nedv_favorite_nonce'),
    ];
    if (is_singular('property')) {
        $localize['currentId'] = get_the_ID();
    }
    wp_localize_script('nedv-favorite', 'nedvFavorite', $localize);
}
add_action('wp_enqueue_scripts', 'nedv_favorite_enqueue_scripts');

// Подключаем AJAX обработчик
require_once get_template_directory() . '/template-nedv/favorite/inc/ajax-handler.php';


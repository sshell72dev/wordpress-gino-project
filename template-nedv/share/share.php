<?php
/**
 * Модуль шаринга для single-property
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Подключение скриптов/стилей шаринга
 */
function nedv_share_enqueue()
{
	if (!is_singular('property')) {
		return;
	}

    // Стили (опционально, только если файл существует, чтобы избежать 404)
    $share_css_path = get_template_directory() . '/template-nedv/share/assets/css/share.css';
    if (file_exists($share_css_path)) {
        wp_enqueue_style(
            'nedv-share',
            get_template_directory_uri() . '/template-nedv/share/assets/css/share.css',
            [],
            '1.0.0'
        );
    }

	// Скрипт
	wp_enqueue_script(
		'nedv-share',
		get_template_directory_uri() . '/template-nedv/share/assets/js/share.js',
		['jquery'],
		(defined('WP_DEBUG') && WP_DEBUG) ? time() : '1.0.0',
		true
	);

	$share_data = [
		'url' => get_permalink(),
		'title' => get_the_title(),
		'text' => wp_strip_all_tags(get_field('description') ?: get_the_excerpt()),
	];
	wp_localize_script('nedv-share', 'nedvShare', $share_data);
}
add_action('wp_enqueue_scripts', 'nedv_share_enqueue');



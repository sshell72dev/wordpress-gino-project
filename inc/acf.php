<?php
// ACF PRO integration: options page and field groups

add_action('init', function () {
	if (function_exists('acf_add_options_page')) {
		acf_add_options_page([
			'page_title' => __('Настройки сайта', 'nedv'),
			'menu_title' => __('Настройки сайта', 'nedv'),
			'menu_slug' => 'nedv-site-settings',
			'capability' => 'manage_options',
			'position' => 59,
			'icon_url' => 'dashicons-admin-generic',
		]);

		acf_add_options_sub_page([
			'page_title' => __('Настройки сайта', 'nedv'),
			'menu_title' => __('Сайт', 'nedv'),
			'parent_slug' => 'nedv-site-settings',
			'menu_slug' => 'acf-options-footer',
		]);

		acf_add_options_sub_page([
			'page_title' => __('Настройки фильтров', 'nedv'),
			'menu_title' => __('Фильтры', 'nedv'),
			'parent_slug' => 'nedv-site-settings',
			'menu_slug' => 'acf-options-filters',
		]);
	}

});

// Автозагрузка ACF JSON из папки inc
add_filter('acf/settings/load_json', function ($paths) {
	$paths[] = get_template_directory() . '/inc';
	return $paths;
});

// Автосохранение ACF JSON в папку inc
add_filter('acf/settings/save_json', function ($path) {
	return get_template_directory() . '/inc';
});
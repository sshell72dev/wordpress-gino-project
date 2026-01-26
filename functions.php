<?php
/**
 * Theme bootstrap: assets and menus
 */

if (!defined('ABSPATH')) {
	exit;
}

// Theme setup
add_action('after_setup_theme', function () {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo');
});

// Load theme textdomain early
add_action('after_setup_theme', function () {
	load_theme_textdomain('nedv', get_template_directory() . '/languages');
});

// Register menus after translations are loaded
add_action('init', function () {
	register_nav_menus([
		'menu-1' => __('Primary Menu', 'nedv'),
		'menu-city' => __('Mobile City Menu', 'nedv'),
		'menu-suburban' => __('Mobile Suburban Menu', 'nedv'),
		'menu-info' => __('Mobile Info Menu', 'nedv'),
		'footer-urban' => __('Footer - Городская', 'nedv'),
		'footer-suburban' => __('Footer - Загородная', 'nedv'),
		'footer-client' => __('Footer - Для клиента', 'nedv'),
		'footer-info-1' => __('Footer - Инфо 1', 'nedv'),
		'footer-info-2' => __('Footer - Инфо 2', 'nedv'),
	]);
});

// Enqueue scripts and styles
add_action('wp_enqueue_scripts', function () {
	$theme_uri = get_template_directory_uri();

	// Проверяем, является ли текущая страница загородной недвижимостью
	// Если да, то не загружаем скрипты для квартир
	$is_zagorodnaya_page = false;
	if (is_tax('property_type')) {
		$term = get_queried_object();
		if ($term && isset($term->slug)) {
			$doma_types = ['doma', 'taunhausy', 'poselki', 'usadby'];
			if ($term->slug === 'zagorodnaya-nedvizhimost' || in_array($term->slug, $doma_types)) {
				$is_zagorodnaya_page = true;
			} elseif ($term->parent > 0) {
				$parent_term = get_term($term->parent, 'property_type');
				if ($parent_term && !is_wp_error($parent_term) && $parent_term->slug === 'zagorodnaya-nedvizhimost') {
					$is_zagorodnaya_page = true;
				}
			}
		}
	}

	// Styles
	wp_enqueue_style('nedv-swiper', $theme_uri . '/template-nedv/assets/css/swiper-bundle.css', [], '1.0.0');
	wp_enqueue_style('nedv-fancybox', $theme_uri . '/template-nedv/assets/css/fancybox.min.css', [], '1.0.0');
	wp_enqueue_style('nedv-style', $theme_uri . '/template-nedv/assets/css/style.css', ['nedv-swiper', 'nedv-fancybox'], '1.0.0');

	// Scripts (load in footer)
	wp_enqueue_script('nedv-swiper', $theme_uri . '/template-nedv/assets/js/swiper-bundle.js', [], '1.0.0', true);
	wp_enqueue_script('nedv-modal', $theme_uri . '/template-nedv/assets/js/modal.js', ['nedv-swiper'], '1.0.0', true);
	wp_enqueue_script('nedv-metro', $theme_uri . '/template-nedv/assets/js/metro.js', [], '1.0.0', true);
	wp_enqueue_script('nedv-fancybox', $theme_uri . '/template-nedv/assets/js/fancybox.umd.js', [], '1.0.0', true);
	wp_enqueue_script('nedv-index', $theme_uri . '/template-nedv/assets/js/index.js', ['nedv-modal'], '1.0.0', true);

	// Подключаем скрипт карты объектов для страниц застройщика
	if (is_singular('developer')) {
		// Подключаем Leaflet CSS и JS
		wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
		wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', true);
		wp_enqueue_script('nedv-objects', $theme_uri . '/template-nedv/assets/js/objects-dynamic.js', ['leaflet-js', 'jquery'], '1.0.0', true);

		// Подключаем стили для контактов застройщика
		wp_enqueue_style('developer-contacts', $theme_uri . '/template-nedv/assets/css/developer-contacts.css', [], '1.0.0');

		// Подключаем стили для маркеров карты
		wp_enqueue_style('map-markers', $theme_uri . '/template-nedv/assets/css/map-markers.css', [], '1.0.0');

		// Передаем данные в JavaScript для карты
		wp_localize_script('nedv-objects', 'nedv_ajax', [
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_ajax_nonce'),
			'developer_id' => get_the_ID()
		]);
	}

	// Подключаем скрипт фильтра для главной страницы
	if (is_page_template('page-home.php')) {
		wp_enqueue_style('home-filter-css', $theme_uri . '/template-nedv/filters/home-filter/assets/css/home-filter.css', [], '1.0.0');
		wp_enqueue_script('home-filter-js', $theme_uri . '/template-nedv/filters/home-filter/assets/js/home-filter.js', ['jquery'], '1.0.0', true);

		// Расширенный блок специальных предложений (стили/скрипты)
		$so_adv_css = get_template_directory() . '/template-nedv/blocks/special-offers-advanced/assets/css/special-offers-advanced.css';
		$so_adv_js = get_template_directory() . '/template-nedv/blocks/special-offers-advanced/assets/js/special-offers-advanced.js';
		if (file_exists($so_adv_css)) {
			wp_enqueue_style('special-offers-advanced', $theme_uri . '/template-nedv/blocks/special-offers-advanced/assets/css/special-offers-advanced.css', [], '1.0.0');
		}
		if (file_exists($so_adv_js)) {
			wp_enqueue_script('special-offers-advanced', $theme_uri . '/template-nedv/blocks/special-offers-advanced/assets/js/special-offers-advanced.js', [], (defined('WP_DEBUG') && WP_DEBUG) ? time() : '1.0.0', true);
		}
		// Передаем данные для AJAX
		wp_localize_script('home-filter-js', 'nedv_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_filter_nonce')
		]);
	}

	// Подключаем скрипт фильтра для страницы домов (doma-filter)
	if (is_tax('property_type')) {
		$term = get_queried_object();
		if ($term && isset($term->slug)) {
			// Определяем, является ли термин загородной недвижимостью (строго: zagorodnaya-nedvizhimost и её потомки)
			$zag_parent = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');
			$is_zagorodnaya = false;
			if ($zag_parent && !is_wp_error($zag_parent) && isset($zag_parent->term_id)) {
				$is_zagorodnaya = nedv_is_term_child_of((int) $term->term_id, (int) $zag_parent->term_id, 'property_type');
			}

			if ($is_zagorodnaya) {
				// Отключаем скрипты для квартир, если они были зарегистрированы
				wp_dequeue_script('nedv-filter-kvartiry');
				wp_dequeue_script('nedv-custom-select-kvartiry');
				wp_dequeue_script('nedv-filter-ui-kvartiry');
				wp_dequeue_script('nedv-filter');
				wp_dequeue_script('kvartiry-custom-select');
				wp_dequeue_script('kvartiry-filter');
				wp_dequeue_script('kvartiry-main');
				wp_deregister_script('nedv-filter-kvartiry');
				wp_deregister_script('nedv-custom-select-kvartiry');
				wp_deregister_script('nedv-filter-ui-kvartiry');
				wp_deregister_script('nedv-filter');

				// Подключаем doma-filter для загородной недвижимости
				$doma_css_path = get_template_directory() . '/template-nedv/filters/doma-filter/assets/css/doma-filter.css';
				$doma_js_path = get_template_directory() . '/template-nedv/filters/doma-filter/assets/js/doma-filter.js';
				$doma_css_ver = file_exists($doma_css_path) ? (string) filemtime($doma_css_path) : '1.0.0';
				$doma_js_ver = file_exists($doma_js_path) ? (string) filemtime($doma_js_path) : '1.0.0';

				wp_enqueue_style('doma-filter-css', $theme_uri . '/template-nedv/filters/doma-filter/assets/css/doma-filter.css', [], $doma_css_ver);
				wp_enqueue_script('doma-filter-js', $theme_uri . '/template-nedv/filters/doma-filter/assets/js/doma-filter.js', ['jquery'], $doma_js_ver, true);

				// Определяем, является ли текущая страница родительским термином
				$is_parent_term = ($term->slug === 'zagorodnaya-nedvizhimost');

				// Передаем данные для AJAX
				wp_localize_script('doma-filter-js', 'nedv_doma_ajax', [
					'is_parent_term' => $is_parent_term,
					'ajax_url' => admin_url('admin-ajax.php'),
					'nonce' => wp_create_nonce('nedv_doma_ajax_nonce')
				]);
			} elseif ($term->slug === 'gorodskaya-nedvizhimost' || $term->parent > 0) {
				// Проверяем, является ли термин дочерним для gorodskaya-nedvizhimost
				$parent_term = get_term($term->parent, 'property_type');
				$is_gorodskaya = ($term->slug === 'gorodskaya-nedvizhimost') ||
					($parent_term && !is_wp_error($parent_term) && $parent_term->slug === 'gorodskaya-nedvizhimost');

				if ($is_gorodskaya) {
					// Подключаем kvartiry-filter для городской недвижимости
					$kvartiry_css_path = get_template_directory() . '/template-nedv/filters/kvartiry-filter/assets/css/kvartiry-filter.css';
					$kvartiry_css_ver = file_exists($kvartiry_css_path) ? (string) filemtime($kvartiry_css_path) : '1.0.0';
					wp_enqueue_style('kvartiry-filter-css', $theme_uri . '/template-nedv/filters/kvartiry-filter/assets/css/kvartiry-filter.css', [], $kvartiry_css_ver);

					wp_enqueue_script('kvartiry-filter-js', $theme_uri . '/template-nedv/filters/kvartiry-filter/assets/js/kvartiry-filter.js', ['jquery'], '1.0.0', true);
					wp_localize_script('kvartiry-filter-js', 'kvartiryFilter', [
						'ajax_url' => admin_url('admin-ajax.php'),
						'nonce' => wp_create_nonce('nedv_kvartiry_filter_nonce'),
						'current_url' => get_permalink(),
					]);
				} else {
					// Для всех остальных типов недвижимости подключаем home-filter
					wp_enqueue_style('home-filter-css', $theme_uri . '/template-nedv/filters/home-filter/assets/css/home-filter.css', [], '1.0.0');
					wp_enqueue_script('home-filter-js', $theme_uri . '/template-nedv/filters/home-filter/assets/js/home-filter.js', ['jquery'], '1.0.0', true);

					// Передаем данные для AJAX
					wp_localize_script('home-filter-js', 'nedv_ajax', [
						'ajax_url' => admin_url('admin-ajax.php'),
						'nonce' => wp_create_nonce('nedv_filter_nonce')
					]);
				}
			} else {
				// Для всех остальных типов недвижимости (квартиры и т.д.) подключаем home-filter
				wp_enqueue_style('home-filter-css', $theme_uri . '/template-nedv/filters/home-filter/assets/css/home-filter.css', [], '1.0.0');
				wp_enqueue_script('home-filter-js', $theme_uri . '/template-nedv/filters/home-filter/assets/js/home-filter.js', ['jquery'], '1.0.0', true);

				// Передаем данные для AJAX
				wp_localize_script('home-filter-js', 'nedv_ajax', [
					'ajax_url' => admin_url('admin-ajax.php'),
					'nonce' => wp_create_nonce('nedv_filter_nonce')
				]);
			}
		}
	}

	// Подключаем скрипт фильтра для страницы характеристик с шаблоном kvartiry
	if (is_tax('property_feature') && get_query_var('template') === 'kvartiry') {
		wp_enqueue_style('home-filter-css', $theme_uri . '/template-nedv/filters/home-filter/assets/css/home-filter.css', [], '1.0.0');
		wp_enqueue_script('home-filter-js', $theme_uri . '/template-nedv/filters/home-filter/assets/js/home-filter.js', ['jquery'], '1.0.0', true);

		// Передаем данные для AJAX
		wp_localize_script('home-filter-js', 'nedv_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_filter_nonce')
		]);
	}

	// Подключаем скрипт фильтра для страницы поиска квартир на карте (poisk-kvartiry-filter)
	// Проверяем по названию шаблона или slug страницы
	$is_poisk_kvartiry = is_page_template('page-poisk-kvartiry.php') ||
		(is_page() && (get_page_template_slug() === 'page-poisk-kvartiry.php' || strpos($_SERVER['REQUEST_URI'], 'poisk-kvartiry') !== false));

	if ($is_poisk_kvartiry) {
		// Подключаем Leaflet CSS и JS (как в других модулях карты)
		wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
		// Важно: Leaflet должен загружаться ДО нашего скрипта, поэтому false (в head)
		wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', false);

		wp_enqueue_style('poisk-kvartiry-filter-css', $theme_uri . '/template-nedv/filters/poisk-kvartiry-filter/assets/css/poisk-kvartiry-filter.css', [], '1.0.0');
		// Наш скрипт зависит от leaflet-js, поэтому он загрузится после Leaflet
		wp_enqueue_script('poisk-kvartiry-filter-js', $theme_uri . '/template-nedv/filters/poisk-kvartiry-filter/assets/js/poisk-kvartiry-filter.js', ['jquery', 'leaflet-js'], '1.0.0', true);

		// Передаем данные для AJAX
		wp_localize_script('poisk-kvartiry-filter-js', 'nedv_poisk_kvartiry_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_poisk_kvartiry_ajax_nonce')
		]);
	}

	// Подключаем скрипт фильтра для страницы поиска домов на карте (poisk-doma-filter)
	// Проверяем по названию шаблона или slug страницы
	$is_poisk_doma = is_page_template('page-poisk-doma.php') ||
		(is_page() && (get_page_template_slug() === 'page-poisk-doma.php' || strpos($_SERVER['REQUEST_URI'], 'poisk-doma') !== false));

	if ($is_poisk_doma) {
		// Подключаем Leaflet CSS и JS (как в других модулях карты)
		wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
		// Важно: Leaflet должен загружаться ДО нашего скрипта, поэтому false (в head)
		wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', false);

		wp_enqueue_style('poisk-doma-filter-css', $theme_uri . '/template-nedv/filters/poisk-doma-filter/assets/css/poisk-doma-filter.css', [], '1.0.0');
		// Наш скрипт зависит от leaflet-js, поэтому он загрузится после Leaflet
		wp_enqueue_script('poisk-doma-filter-js', $theme_uri . '/template-nedv/filters/poisk-doma-filter/assets/js/poisk-doma-filter.js', ['jquery', 'leaflet-js'], '1.0.0', true);

		// Передаем данные для AJAX
		wp_localize_script('poisk-doma-filter-js', 'nedv_poisk_doma_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_poisk_doma_ajax_nonce')
		]);
	}

	// Отключаем скрипты для квартир на странице загородной недвижимости (с высоким приоритетом)
	if ($is_zagorodnaya_page) {
		add_action('wp_print_scripts', function () {
			wp_dequeue_script('nedv-filter-kvartiry');
			wp_dequeue_script('nedv-custom-select-kvartiry');
			wp_dequeue_script('nedv-filter-ui-kvartiry');
			wp_dequeue_script('nedv-filter');
			wp_dequeue_script('kvartiry-custom-select');
			wp_dequeue_script('kvartiry-filter');
			wp_dequeue_script('kvartiry-main');
		}, 100);
	}

	// Подключаем скрипт карты для страницы объекта (single-property)
	if (is_singular('property')) {
		// Подключаем Leaflet CSS и JS (если еще не подключены)
		if (!wp_style_is('leaflet-css', 'enqueued')) {
			wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4');
		}
		if (!wp_script_is('leaflet-js', 'enqueued')) {
			wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', false);
		}

		wp_enqueue_style('property-map-css', $theme_uri . '/template-nedv/inc/property-map/assets/css/property-map.css', [], '1.0.0');
		wp_enqueue_script('property-map-js', $theme_uri . '/template-nedv/inc/property-map/assets/js/property-map.js', ['jquery', 'leaflet-js'], time(), true);

		// Ипотечный калькулятор (parameters-block)
		$calc_js_path = get_template_directory() . '/template-nedv/assets/js/calc.js';
		if (file_exists($calc_js_path)) {
			wp_enqueue_script('nedv-calc', $theme_uri . '/template-nedv/assets/js/calc.js', [], (defined('WP_DEBUG') && WP_DEBUG) ? time() : time(), true);
		}

		// Передаем данные для AJAX (если нужен серверный геокодинг)
		wp_localize_script('property-map-js', 'nedv_property_map_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('nedv_property_map_nonce')
		]);
	}
});

// Include ACF definitions after init
add_action('init', function () {
	require_once get_template_directory() . '/inc/acf.php';
}, 1);

// Подключаем Walker для меню футера
require_once get_template_directory() . '/template-nedv/inc/footer-menu-walker.php';

// Подключаем общие функции для работы с типами отделки
require_once get_template_directory() . '/template-nedv/inc/finishing-functions.php';
require_once get_template_directory() . '/template-nedv/inc/property-card-template.php';

// Include blog generator
require_once get_template_directory() . '/inc/blog-generator.php';

// Подключаем AJAX обработчик для фильтра главной страницы
require_once get_template_directory() . '/template-nedv/filters/home-filter/ajax-handler.php';

// Подключаем AJAX обработчики для фильтров застройщика
require_once get_template_directory() . '/template-nedv/filters/developer-filters/ajax-handlers.php';

// Include Forms System
require_once get_template_directory() . '/template-nedv/forms/forms.php';

// Подключаем модуль избранного
require_once get_template_directory() . '/template-nedv/favorite/favorite.php';
// Share module
require_once get_template_directory() . '/template-nedv/share/share.php';
// Compare module
require_once get_template_directory() . '/template-nedv/compare/compare.php';
// Show on map module - модуль "Показать на карте"
require_once get_template_directory() . '/template-nedv/show-on-map/show-on-map.php';

// Добавляем настройки темы для системы форм
add_action('customize_register', function ($wp_customize) {
	// Секция для настроек форм
	$wp_customize->add_section('nedv_forms_settings', array(
		'title' => __('Настройки форм', 'nedv'),
		'priority' => 30,
	));

	// Настройка email получателя
	$wp_customize->add_setting('forms_recipient_email', array(
		'default' => get_option('admin_email'),
		'sanitize_callback' => 'sanitize_email',
	));

	$wp_customize->add_control('forms_recipient_email', array(
		'label' => __('Email получателя заявок', 'nedv'),
		'section' => 'nedv_forms_settings',
		'type' => 'email',
		'description' => __('На этот email будут отправляться все заявки с форм сайта', 'nedv'),
	));
});

// Seeder admin tool
require_once get_template_directory() . '/inc/seed.php';
// Property data generator
require_once get_template_directory() . '/inc/property-generator.php';
// Enhanced property generator with taxonomy support
require_once get_template_directory() . '/inc/property-generator-enhanced.php';
// WP-CLI commands
require_once get_template_directory() . '/inc/wp-cli-commands.php';
// Apartment filter functionality
require_once get_template_directory() . '/inc/filter-kvartiry.php';
// House filter functionality - новый модуль doma-filter
require_once get_template_directory() . '/template-nedv/filters/doma-filter/doma-ajax-handler.php';
// Kvartiry filter functionality - фильтр для квартир (gorodskaya-nedvizhimost)
$kvartiry_ajax_handler = get_template_directory() . '/template-nedv/filters/kvartiry-filter/kvartiry-ajax-handler.php';
if (file_exists($kvartiry_ajax_handler)) {
	require_once $kvartiry_ajax_handler;
}

// Search apartments on map filter functionality - новый модуль poisk-kvartiry-filter
require_once get_template_directory() . '/template-nedv/filters/poisk-kvartiry-filter/poisk-kvartiry-ajax-handler.php';
require_once get_template_directory() . '/template-nedv/filters/poisk-doma-filter/poisk-doma-ajax-handler.php';

// Property map functionality - модуль карты для страницы объекта
require_once get_template_directory() . '/template-nedv/inc/property-map/inc/ajax-handler.php';

// === Custom Post Types & Taxonomies ===
add_action('init', function () {
	// Properties (объекты)
	register_post_type('property', [
		'labels' => [
			'name' => __('Объекты', 'nedv'),
			'singular_name' => __('Объект', 'nedv'),
			'add_new' => __('Добавить объект', 'nedv'),
			'add_new_item' => __('Новый объект', 'nedv'),
			'edit_item' => __('Редактировать объект', 'nedv'),
			'new_item' => __('Новый объект', 'nedv'),
			'view_item' => __('Просмотр объекта', 'nedv'),
			'all_items' => __('Все объекты', 'nedv'),
			'menu_name' => __('Объекты', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'has_archive' => true,
		'rewrite' => ['slug' => 'kvartiry/%property_type%'],
		'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'page-attributes'],
		'menu_icon' => 'dashicons-building',
	]);

	// ЖК (комплексы)
	register_post_type('complex', [
		'labels' => [
			'name' => __('ЖК', 'nedv'),
			'singular_name' => __('ЖК', 'nedv'),
			'add_new_item' => __('Добавить ЖК', 'nedv'),
			'edit_item' => __('Редактировать ЖК', 'nedv'),
			'all_items' => __('Все ЖК', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'has_archive' => true,
		'rewrite' => ['slug' => 'zhk'],
		'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		'menu_icon' => 'dashicons-admin-multisite',
	]);


	register_post_type('poselki', [
		'labels' => [
			'name' => __('Коттеджные поселки', 'nedv'),
			'singular_name' => __('Коттеджные поселки', 'nedv'),
			'add_new_item' => __('Добавить Коттеджные поселки', 'nedv'),
			'edit_item' => __('Редактировать Коттеджные поселки', 'nedv'),
			'all_items' => __('Все Коттеджные поселки', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'has_archive' => true,
		'rewrite' => ['slug' => 'poselki'],
		'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		'menu_icon' => 'dashicons-admin-multisite',
	]);

	register_post_type('usadby', [
		'labels' => [
			'name' => __('Усадьбы', 'nedv'),
			'singular_name' => __('Усадьбы', 'nedv'),
			'add_new_item' => __('Добавить Усадьбы', 'nedv'),
			'edit_item' => __('Редактировать Усадьбы', 'nedv'),
			'all_items' => __('Все Усадьбы', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'has_archive' => true,
		'rewrite' => ['slug' => 'usadby'],
		'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		'menu_icon' => 'dashicons-admin-multisite',
	]);

	// Застройщики
	register_post_type('developer', [
		'labels' => [
			'name' => __('Застройщики', 'nedv'),
			'singular_name' => __('Застройщик', 'nedv'),
			'add_new_item' => __('Добавить застройщика', 'nedv'),
			'edit_item' => __('Редактировать застройщика', 'nedv'),
			'all_items' => __('Все застройщики', 'nedv'),
		],
		'public' => true,
		'has_archive' => true,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'zastroyschiki'],
		'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		'menu_icon' => 'dashicons-businessperson',
	]);

	// Отзывы
	register_post_type('review', [
		'labels' => [
			'name' => __('Отзывы', 'nedv'),
			'singular_name' => __('Отзыв', 'nedv'),
			'add_new_item' => __('Добавить отзыв', 'nedv'),
			'edit_item' => __('Редактировать отзыв', 'nedv'),
			'all_items' => __('Все отзывы', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'otzyvy'],
		'supports' => ['title', 'editor', 'thumbnail'],
		'menu_icon' => 'dashicons-testimonial',
	]);

	// Эксперты (сотрудники)
	register_post_type('expert', [
		'labels' => [
			'name' => __('Эксперты', 'nedv'),
			'singular_name' => __('Эксперт', 'nedv'),
			'add_new_item' => __('Добавить эксперта', 'nedv'),
			'edit_item' => __('Редактировать эксперта', 'nedv'),
			'all_items' => __('Все эксперты', 'nedv'),
		],
		'public' => true,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'eksperty'],
		'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'],
		'menu_icon' => 'dashicons-groups',
	]);

	// === Taxonomies ===
	// Тип недвижимости (квартиры, апартаменты, пентхаусы, таунхаусы, особняки, дома)
	register_taxonomy('property_type', ['property'], [
		'labels' => [
			'name' => __('Типы недвижимости', 'nedv'),
			'singular_name' => __('Тип', 'nedv'),
		],
		'public' => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'tip'],
	]);

	// Сегмент (Городская / Загородная)
	register_taxonomy('property_segment', ['property'], [
		'labels' => [
			'name' => __('Сегмент', 'nedv'),
			'singular_name' => __('Сегмент', 'nedv'),
		],
		'public' => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'segment'],
	]);

	// Локация (город/район/локации) — древовидная
	register_taxonomy('location', ['property', 'complex'], [
		'labels' => [
			'name' => __('Локации', 'nedv'),
			'singular_name' => __('Локация', 'nedv'),
		],
		'public' => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'lokatsii'],
	]);

	// Удобства/Характеристики (иконки инфры, паркинг, лифт и т.п.)
	register_taxonomy('property_feature', ['property'], [
		'labels' => [
			'name' => __('Характеристики', 'nedv'),
			'singular_name' => __('Характеристика', 'nedv'),
		],
		'public' => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'harakteristiki'],
	]);

	// Застройщик как таксономия для ЖК и Объектов (связь объектов с карточкой застройщика)
	register_taxonomy('developer_tax', ['property', 'complex'], [
		'labels' => [
			'name' => __('Застройщики', 'nedv'),
			'singular_name' => __('Застройщик', 'nedv'),
		],
		'public' => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite' => ['slug' => 'zastroyschik'],
	]);
});

// Flush permalinks on theme switch to register CPT rewrites
add_action('after_switch_theme', function () {
	flush_rewrite_rules();
});

// Добавляем поддержку кастомных URL для объектов недвижимости
add_filter('post_type_link', function ($post_link, $post, $leavename) {
	if ($post->post_type === 'property') {
		// Получаем тип недвижимости для объекта
		$terms = get_the_terms($post->ID, 'property_type');
		if ($terms && !is_wp_error($terms)) {
			$property_type = $terms[0]->slug;
			$post_link = str_replace('%property_type%', $property_type, $post_link);
		} else {
			// Если тип не указан, используем дефолтный
			$post_link = str_replace('%property_type%', 'kvartiry', $post_link);
		}
	}
	return $post_link;
}, 10, 3);

// Добавляем поддержку кастомных URL в rewrite rules
add_filter('rewrite_rules_array', function ($rules) {
	$new_rules = array();

	// Правило для объектов недвижимости с типом
	$new_rules['^kvartiry/([^/]+)/([^/]+)/?$'] = 'index.php?property=$matches[2]&property_type=$matches[1]';

	// Правило для объектов недвижимости без типа (дефолтный)
	$new_rules['^kvartiry/([^/]+)/?$'] = 'index.php?property=$matches[1]';

	return $new_rules + $rules;
});

// Функция для получения характеристик с подсчетом объектов
function nedv_get_features_with_count($property_type_slug = '')
{
	global $wpdb;

	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"tt.taxonomy = 'property_feature'"
	);

	// Если указан тип недвижимости, добавляем фильтр
	if (!empty($property_type_slug)) {
		$where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr2
			INNER JOIN {$wpdb->term_taxonomy} tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t2 ON tt2.term_id = t2.term_id
			WHERE tr2.object_id = p.ID 
			AND tt2.taxonomy = 'property_type' 
			AND t2.slug = %s
		)";
	}

	$query = "
		SELECT t.slug, t.name, COUNT(*) as count
		FROM {$wpdb->terms} t
		INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
		WHERE " . implode(' AND ', $where_conditions) . "
		GROUP BY t.term_id, t.slug, t.name
		ORDER BY count DESC
	";

	$results = $wpdb->get_results($query);

	$features = array();
	foreach ($results as $result) {
		$features[] = array(
			'slug' => $result->slug,
			'name' => $result->name,
			'count' => intval($result->count),
			'url' => home_url('/harakteristiki/' . $result->slug . '/')
		);
	}

	return $features;
}

// Функция для получения комнат с подсчетом объектов
function nedv_get_rooms_with_count($property_type_slug = '')
{
	global $wpdb;

	// Если указан тип недвижимости, используем JOIN для фильтрации
	if (!empty($property_type_slug)) {
		// Получаем термин по slug
		$term = get_term_by('slug', $property_type_slug, 'property_type');

		if ($term && !is_wp_error($term)) {
			// Получаем все дочерние термины (включая сам термин)
			$term_ids = array($term->term_id);
			$child_terms = get_term_children($term->term_id, 'property_type');

			if (!is_wp_error($child_terms) && !empty($child_terms)) {
				$term_ids = array_merge($term_ids, $child_terms);
			}

			// Преобразуем в строку для SQL
			$term_ids_placeholders = implode(',', array_map('intval', $term_ids));

			$query = "
				SELECT pm.meta_value as rooms, COUNT(DISTINCT p.ID) as count
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
				INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
				WHERE pm.meta_key = 'rooms'
				AND pm.meta_value != ''
				AND p.post_type = 'property'
				AND p.post_status = 'publish'
				AND tt.taxonomy = 'property_type'
				AND tt.term_id IN ({$term_ids_placeholders})
				GROUP BY pm.meta_value
				ORDER BY 
					CASE 
						WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
						WHEN pm.meta_value = 'free' OR pm.meta_value = '0' THEN 0
						ELSE CAST(pm.meta_value AS UNSIGNED)
					END
			";
		} else {
			// Если термин не найден, возвращаем пустой массив
			return array();
		}
	} else {
		$query = "
			SELECT pm.meta_value as rooms, COUNT(DISTINCT p.ID) as count
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE pm.meta_key = 'rooms'
			AND pm.meta_value != ''
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
			GROUP BY pm.meta_value
			ORDER BY 
				CASE 
					WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
					WHEN pm.meta_value = 'free' OR pm.meta_value = '0' THEN 0
					ELSE CAST(pm.meta_value AS UNSIGNED)
				END
		";
	}

	$results = $wpdb->get_results($query);

	// Проверка на ошибки SQL и отладка
	if (defined('WP_DEBUG') && WP_DEBUG) {
		if ($wpdb->last_error) {
			error_log('nedv_get_rooms_with_count SQL Error: ' . $wpdb->last_error);
			error_log('SQL Query: ' . $query);
		} else {
			error_log('nedv_get_rooms_with_count: property_type_slug = ' . $property_type_slug);
			error_log('nedv_get_rooms_with_count: results count = ' . ($results ? count($results) : 0));
			error_log('nedv_get_rooms_with_count: SQL Query = ' . $query);
		}
	}

	$rooms = array();
	if ($results && is_array($results)) {
		foreach ($results as $result) {
			if (!isset($result->rooms) || !isset($result->count)) {
				continue;
			}
			$room_value = trim($result->rooms);
			$room_count = 0;
			$label = '';
			$slug = '';

			// Обрабатываем строковые значения
			if ($room_value === 'studio' || $room_value === '1') {
				$label = '1-комнатные квартиры';
				$slug = 'studio';
				$room_count = 1;
			} elseif ($room_value === 'free' || $room_value === '0') {
				$label = 'Свободная планировка';
				$slug = 'free';
				$room_count = 0;
			} else {
				// Для числовых значений
				$room_count = intval($room_value);
				if ($room_count > 0) {
					$label = $room_count . '-комнатные квартиры';
					$slug = (string) $room_count;
				} else {
					// Пропускаем некорректные значения
					continue;
				}
			}

			// Формируем URL для фильтрации по комнатам
			$base_url = home_url('/kvartiry/');
			if (!empty($property_type_slug)) {
				$base_url = home_url('/tip/' . $property_type_slug . '/');
			}
			$url = add_query_arg('rooms', $slug, $base_url);

			$rooms[] = array(
				'slug' => $slug,
				'name' => $label,
				'count' => intval($result->count),
				'url' => $url,
				'type' => 'room' // Помечаем как комнаты
			);
		}
	}

	return $rooms;
}

// Обработка URL вида /kvartiry/{feature_slug}/ для фильтрации по характеристикам
add_action('init', function () {
	add_rewrite_rule(
		'^kvartiry/([^/]+)/?$',
		'index.php?property_feature=$matches[1]&template=kvartiry',
		'top'
	);
});

// Добавляем параметр для определения шаблона
add_filter('query_vars', function ($vars) {
	$vars[] = 'template';
	$vars[] = 'developer'; // Добавляем параметр developer для фильтрации по застройщику
	return $vars;
});

// Предотвращаем 404 для терминов таксономии с параметром developer
// Используем фильтр request, который работает на ранней стадии
add_filter('request', function ($query_vars) {
	// Если есть параметр developer в GET, добавляем его в query_vars
	if (isset($_GET['developer'])) {
		$query_vars['developer'] = sanitize_text_field($_GET['developer']);
	}

	// Проверяем URL на наличие архива комплексов /zhk/ (но НЕ single post)
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';
	// Только архив: /zhk/ или /zhk/?параметры, но НЕ /zhk/slug/
	if (preg_match('#^/zhk/?(?:\?|$)#', $request_uri)) {
		// Принудительно устанавливаем post_type для архива комплексов
		if (!isset($query_vars['post_type']) || empty($query_vars['post_type'])) {
			$query_vars['post_type'] = 'complex';
		}
	}

	return $query_vars;
}, 10, 1);

// Более ранняя проверка для предотвращения 404
add_action('wp', function () {
	global $wp_query;
	// Если это 404 и это термина таксономии property_type с параметром developer
	if ($wp_query->is_404() && isset($_GET['developer'])) {
		// Проверяем, можем ли мы найти термин таксономии
		if (isset($wp_query->query_vars['property_type'])) {
			$term = get_term_by('slug', $wp_query->query_vars['property_type'], 'property_type');
			if ($term && !is_wp_error($term)) {
				// Устанавливаем правильный запрос
				$wp_query->is_404 = false;
				$wp_query->is_tax = true;
				$wp_query->is_archive = true;
				$wp_query->queried_object = $term;
				$wp_query->queried_object_id = $term->term_id;
			}
		}
	}
}, 1);

// Альтернативный подход через template_redirect - более ранний хук
add_action('template_redirect', function () {
	global $wp_query;

	// Проверяем URL на наличие /tip/kvartiry/ или другого термина с параметром developer
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';

	// Исключаем страницы поиска на карте из обработки как таксономии
	if (preg_match('#^/(poisk-kvartir|poisk-kvartiry)/?#', $request_uri)) {
		return; // Не обрабатываем эти страницы как таксономию
	}

	if (preg_match('#/tip/([^/?]+)#', $request_uri, $matches)) {
		$term_slug = $matches[1];
		$term = get_term_by('slug', $term_slug, 'property_type');

		if ($term && !is_wp_error($term)) {
			// Если это 404, исправляем запрос
			if ($wp_query->is_404()) {
				$wp_query->is_404 = false;
				$wp_query->is_tax = true;
				$wp_query->is_archive = true;
			}

			// Устанавливаем правильный объект запроса
			$wp_query->queried_object = $term;
			$wp_query->queried_object_id = $term->term_id;
			$wp_query->query_vars['property_type'] = $term_slug;

			// Добавляем параметр developer если он есть
			if (isset($_GET['developer'])) {
				$wp_query->query_vars['developer'] = sanitize_text_field($_GET['developer']);
			}

			// Устанавливаем правильные флаги запроса
			$wp_query->set('property_type', $term_slug);
			$wp_query->set('post_type', 'property');
		}
	}
	// Проверка для архива комплексов /zhk/ (но НЕ single post)
	elseif (preg_match('#^/zhk/?(?:\?|$)#', $request_uri)) {
		// Проверяем, что это НЕ single post
		if (!is_singular('complex')) {
			// Всегда устанавливаем правильные флаги для архива комплексов
			$wp_query->is_404 = false;
			$wp_query->is_post_type_archive = true;
			$wp_query->is_archive = true;

			// Устанавливаем правильные флаги запроса
			$wp_query->set('post_type', 'complex');
			$wp_query->query_vars['post_type'] = 'complex';

			// Добавляем параметр developer если он есть
			if (isset($_GET['developer'])) {
				$wp_query->query_vars['developer'] = sanitize_text_field($_GET['developer']);
				$wp_query->set('developer', sanitize_text_field($_GET['developer']));
			}
		}
	}
}, 1);

// Дополнительная проверка через parse_request для более ранней обработки
add_action('parse_request', function ($wp) {
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';

	// Исключаем страницы поиска на карте из обработки как таксономии
	if (preg_match('#^/(poisk-kvartir|poisk-kvartiry)/?#', $request_uri)) {
		return; // Не обрабатываем эти страницы как таксономию
	}

	// Проверяем URL на наличие /tip/kvartiry/ или другого термина
	if (preg_match('#/tip/([^/?]+)#', $request_uri, $matches)) {
		$term_slug = $matches[1];
		$term = get_term_by('slug', $term_slug, 'property_type');

		if ($term && !is_wp_error($term)) {
			// Устанавливаем query_vars для правильного распознавания запроса
			$wp->query_vars['property_type'] = $term_slug;
			$wp->query_vars['taxonomy'] = 'property_type';
			$wp->query_vars['term'] = $term_slug;

			// Добавляем параметр developer если он есть
			if (isset($_GET['developer'])) {
				$wp->query_vars['developer'] = sanitize_text_field($_GET['developer']);
			}
		}
	}
	// Проверяем URL на наличие архива комплексов /zhk/ (но НЕ single post)
	elseif (preg_match('#^/zhk/?(?:\?|$)#', $request_uri)) {
		// Устанавливаем query_vars для правильного распознавания архива
		$wp->query_vars['post_type'] = 'complex';

		// Удаляем возможные конфликтующие параметры (только для архива)
		unset($wp->query_vars['name']);
		unset($wp->query_vars['p']);
		unset($wp->query_vars['page_id']);

		// Добавляем параметр developer если он есть
		if (isset($_GET['developer'])) {
			$wp->query_vars['developer'] = sanitize_text_field($_GET['developer']);
		}
	}
}, 1);

// Самый ранний перехват через wp hook до определения 404
add_action('wp', function () {
	global $wp_query;

	// Если это 404, проверяем, не является ли это запросом к таксономии или архиву с параметром developer
	if ($wp_query->is_404()) {
		$request_uri = $_SERVER['REQUEST_URI'] ?? '';

		// Исключаем страницы поиска на карте из обработки как таксономии
		if (preg_match('#^/(poisk-kvartir|poisk-kvartiry)/?#', $request_uri)) {
			return; // Не обрабатываем эти страницы как таксономию
		}

		// Проверка для таксономии property_type (/tip/kvartiry/)
		if (preg_match('#/tip/([^/?]+)#', $request_uri, $matches)) {
			$term_slug = $matches[1];
			$term = get_term_by('slug', $term_slug, 'property_type');

			if ($term && !is_wp_error($term)) {
				// Переопределяем запрос, чтобы WordPress распознал его как таксономию
				$wp_query->parse_query([
					'taxonomy' => 'property_type',
					'term' => $term_slug,
					'property_type' => $term_slug,
					'post_type' => 'property',
					'developer' => isset($_GET['developer']) ? sanitize_text_field($_GET['developer']) : ''
				]);

				// Устанавливаем правильные флаги
				$wp_query->is_404 = false;
				$wp_query->is_tax = true;
				$wp_query->is_archive = true;
				$wp_query->queried_object = $term;
				$wp_query->queried_object_id = $term->term_id;
			}
		}
		// Проверка для архива комплексов (/zhk/), но НЕ single post
		elseif (preg_match('#^/zhk/?(?:\?|$)#', $request_uri)) {
			// Проверяем, что это НЕ single post
			if (!is_singular('complex')) {
				// Переопределяем запрос для архива комплексов
				$wp_query->parse_query([
					'post_type' => 'complex',
					'developer' => isset($_GET['developer']) ? sanitize_text_field($_GET['developer']) : ''
				]);

				// Устанавливаем правильные флаги
				$wp_query->is_404 = false;
				$wp_query->is_post_type_archive = true;
				$wp_query->is_archive = true;

				// Принудительно устанавливаем post_type в query
				$wp_query->set('post_type', 'complex');
			}
		}
	}
}, 1);

/**
 * Проверяет, является ли термин дочерним для указанного родительского термина
 * 
 * @param int $term_id ID текущего термина
 * @param int $parent_term_id ID родительского термина
 * @param string $taxonomy Таксономия (по умолчанию 'property_type')
 * @return bool
 */
function nedv_is_term_child_of($term_id, $parent_term_id, $taxonomy = 'property_type')
{
	// Если это сам родительский термин
	if ($term_id == $parent_term_id) {
		return true;
	}

	$term = get_term($term_id, $taxonomy);

	if (!$term || is_wp_error($term)) {
		return false;
	}

	// Получаем всех предков термина (родитель, дедушка и т.д.)
	$ancestors = get_ancestors($term_id, $taxonomy, 'taxonomy');

	// Проверяем, содержится ли родительский термин в списке предков
	return in_array($parent_term_id, $ancestors);
}

// Фильтрация запроса для архива комплексов по параметру developer и для property_type по параметрам rooms/features
add_action('pre_get_posts', function ($query) {
	// Проверяем, что это основной запрос и не админка
	if (is_admin() || !$query->is_main_query()) {
		return;
	}

	// Проверяем URL на наличие /zhk/ (но НЕ single post)
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';

	// Исключаем страницы поиска на карте из обработки как таксономии
	if (preg_match('#^/(poisk-kvartir|poisk-kvartiry)/?#', $request_uri)) {
		return; // Не обрабатываем эти страницы как таксономию
	}

	// Модифицируем запрос для страницы zagorodnaya-nedvizhimost, чтобы включить все дочерние термины
	// Проверяем через query_vars и URL, так как is_tax() может не работать в pre_get_posts
	$taxonomy = $query->get('taxonomy');
	$property_type_term = $query->get('property_type');

	// Проверяем, что это запрос для таксономии property_type
	// НО только если это действительно таксономия (через /tip/), а не GET-параметр на странице
	// Также проверяем, что это не обычная страница (is_page)
	if (($taxonomy === 'property_type' || preg_match('#/tip/[^/]+#', $request_uri)) && !is_page()) {
		// Получаем термин из query vars или из URL
		$term = null;
		if (preg_match('#/tip/([^/]+)#', $request_uri, $matches)) {
			$term_slug = $matches[1];
			$term = get_term_by('slug', $term_slug, 'property_type');
		} else {
			$term = get_queried_object();
		}

		// Проверяем, есть ли параметр property_type в GET - если есть, не перезаписываем фильтр
		$has_property_type_param = !empty($_GET['property_type']);

		if ($term && isset($term->slug) && $term->slug === 'zagorodnaya-nedvizhimost' && !$has_property_type_param) {
			// Для родительского термина zagorodnaya-nedvizhimost включаем все дочерние термины
			// НО только если нет параметра property_type в GET
			$tax_query = $query->get('tax_query');
			if (!$tax_query || !is_array($tax_query)) {
				$tax_query = [];
			}

			// Находим существующий tax_query для property_type и модифицируем его
			$found = false;
			foreach ($tax_query as $key => $tax) {
				if (isset($tax['taxonomy']) && $tax['taxonomy'] === 'property_type') {
					$tax_query[$key]['include_children'] = true;
					$tax_query[$key]['field'] = 'term_id';
					$tax_query[$key]['terms'] = $term->term_id;
					$found = true;
					break;
				}
			}

			// Если не нашли, добавляем новый
			if (!$found) {
				$tax_query[] = [
					'taxonomy' => 'property_type',
					'field' => 'term_id',
					'terms' => $term->term_id,
					'include_children' => true,
				];
			}

			$query->set('tax_query', $tax_query);
		}

		// Аналогично для gorodskaya-nedvizhimost - не перезаписываем, если есть GET параметр property_type
		if ($term && isset($term->slug) && $term->slug === 'gorodskaya-nedvizhimost' && !$has_property_type_param) {
			// Для родительского термина gorodskaya-nedvizhimost включаем все дочерние термины
			// НО только если нет параметра property_type в GET
			$tax_query = $query->get('tax_query');
			if (!$tax_query || !is_array($tax_query)) {
				$tax_query = [];
			}

			// Находим существующий tax_query для property_type и модифицируем его
			$found = false;
			foreach ($tax_query as $key => $tax) {
				if (isset($tax['taxonomy']) && $tax['taxonomy'] === 'property_type') {
					$tax_query[$key]['include_children'] = true;
					$tax_query[$key]['field'] = 'term_id';
					$tax_query[$key]['terms'] = $term->term_id;
					$found = true;
					break;
				}
			}

			// Если не нашли, добавляем новый
			if (!$found) {
				$tax_query[] = [
					'taxonomy' => 'property_type',
					'field' => 'term_id',
					'terms' => $term->term_id,
					'include_children' => true,
				];
			}

			$query->set('tax_query', $tax_query);
		}
	}

	// Проверяем URL на наличие /zhk/ (но НЕ single post)
	$is_zhk_archive = preg_match('#^/zhk/?(?:\?|$)#', $request_uri);
	$is_single_complex = is_singular('complex');

	if ($is_zhk_archive && !$is_single_complex) {
		// Принудительно устанавливаем post_type
		$query->set('post_type', 'complex');

		// Устанавливаем post_status
		if (!$query->get('post_status')) {
			$query->set('post_status', 'publish');
		}

		$developer_id = isset($_GET['developer']) ? intval($_GET['developer']) : 0;

		if ($developer_id > 0) {
			// Добавляем фильтр по застройщику
			$existing_meta_query = $query->get('meta_query') ?: [];
			$existing_meta_query[] = [
				'key' => 'developer',
				'value' => $developer_id,
				'compare' => '='
			];

			$query->set('meta_query', $existing_meta_query);
		}

		// Убеждаемся, что запрос вернет посты
		if (!$query->get('posts_per_page')) {
			$query->set('posts_per_page', get_option('posts_per_page', 12));
		}
	}

	// Фильтрация для таксономии property_type по параметрам rooms и features
	// Используем уже определенные переменные $taxonomy и $property_type_term
	// НО только если это действительно таксономия (через /tip/), а не GET-параметр на странице
	// Также проверяем, что это не обычная страница (is_page)
	if (($taxonomy === 'property_type' || preg_match('#/tip/[^/]+#', $request_uri)) && !is_page()) {
		$existing_tax_query = $query->get('tax_query') ?: [];
		$existing_meta_query = $query->get('meta_query') ?: [];

		// Фильтр по property_type из GET параметра (если передан)
		// Это позволяет фильтровать по конкретному типу недвижимости на странице родительского термина
		if (!empty($_GET['property_type'])) {
			$property_type_slug = sanitize_text_field($_GET['property_type']);
			$property_type_term = get_term_by('slug', $property_type_slug, 'property_type');

			if ($property_type_term && !is_wp_error($property_type_term)) {
				// Удаляем существующий tax_query для property_type, если он есть
				// Используем array_values для переиндексации массива
				$filtered_tax_query = array();
				foreach ($existing_tax_query as $tax) {
					if (!isset($tax['taxonomy']) || $tax['taxonomy'] !== 'property_type') {
						$filtered_tax_query[] = $tax;
					}
				}
				$existing_tax_query = $filtered_tax_query;

				// Добавляем новый фильтр по конкретному типу недвижимости
				$existing_tax_query[] = array(
					'taxonomy' => 'property_type',
					'field' => 'slug',
					'terms' => $property_type_slug,
					'include_children' => false, // Не включаем дочерние термины
				);
			}
		}

		// Фильтр по характеристикам (features)
		if (!empty($_GET['features'])) {
			$features = is_array($_GET['features']) ? $_GET['features'] : array($_GET['features']);
			$features = array_map('sanitize_text_field', $features);
			$existing_tax_query[] = array(
				'taxonomy' => 'property_feature',
				'field' => 'slug',
				'terms' => $features,
			);
		}

		// Фильтр по комнатам (rooms)
		if (!empty($_GET['rooms'])) {
			$rooms = $_GET['rooms'];
			$rooms_array = [];

			// Обрабатываем как массив или строку с запятыми
			if (is_array($rooms)) {
				$rooms_array = array_map('sanitize_text_field', $rooms);
				$rooms_array = array_filter($rooms_array); // Убираем пустые значения
			} else {
				$rooms_value = sanitize_text_field($rooms);
				if (!empty($rooms_value)) {
					// Если строка содержит запятые, разбиваем на массив
					if (strpos($rooms_value, ',') !== false) {
						$rooms_array = array_map('trim', explode(',', $rooms_value));
						$rooms_array = array_filter($rooms_array); // Убираем пустые значения
					} else {
						$rooms_array = [$rooms_value];
					}
				}
			}

			if (!empty($rooms_array)) {
				if (count($rooms_array) === 1) {
					$single_room = $rooms_array[0];
					if ($single_room === 'studio') {
						$existing_meta_query[] = array(
							'key' => 'rooms',
							'value' => array('1', 'studio'),
							'compare' => 'IN',
						);
					} elseif ($single_room === 'free') {
						$existing_meta_query[] = array(
							'key' => 'rooms',
							'value' => array('0', 'free'),
							'compare' => 'IN',
						);
					} else {
						$existing_meta_query[] = array(
							'key' => 'rooms',
							'value' => $single_room,
							'compare' => '=',
						);
					}
				} else {
					// Множественные значения - используем IN
					$existing_meta_query[] = array(
						'key' => 'rooms',
						'value' => $rooms_array,
						'compare' => 'IN',
					);
				}
			}
		}

		// Устанавливаем обновленные запросы
		if (!empty($existing_tax_query)) {
			if (count($existing_tax_query) > 1) {
				$existing_tax_query['relation'] = 'AND';
			}
			$query->set('tax_query', $existing_tax_query);
		}

		if (!empty($existing_meta_query)) {
			if (count($existing_meta_query) > 1) {
				$existing_meta_query['relation'] = 'AND';
			}
			$query->set('meta_query', $existing_meta_query);
		}

		// Устанавливаем posts_per_page = 12 для страниц gorodskaya-nedvizhimost и её дочерних терминов
		// чтобы соответствовать AJAX запросам (per_page = 12)
		if (!empty($term) && isset($term->slug)) {
			$is_gorodskaya = false;
			if ($term->slug === 'gorodskaya-nedvizhimost') {
				$is_gorodskaya = true;
			} else {
				// Проверяем, является ли термин дочерним для gorodskaya-nedvizhimost
				$gorodskaya_parent = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');
				if ($gorodskaya_parent && !is_wp_error($gorodskaya_parent)) {
					$ancestors = get_ancestors($term->term_id, 'property_type');
					if (in_array($gorodskaya_parent->term_id, $ancestors)) {
						$is_gorodskaya = true;
					}
				}
			}

			if ($is_gorodskaya && !$query->get('posts_per_page')) {
				$query->set('posts_per_page', -1);
			}
		}
	}
}, 10, 1);

// Динамический выбор шаблона для таксономии property_type и характеристик
add_filter('template_include', function ($template) {
	// Проверяем, что это архив комплексов (но НЕ single post)
	$request_uri = $_SERVER['REQUEST_URI'] ?? '';
	$is_single_complex = is_singular('complex');

	// Если это single post, не перехватываем
	if ($is_single_complex) {
		return $template;
	}

	// Проверяем, что это архив комплексов (только /zhk/ или /zhk/?параметры)
	if (preg_match('#^/zhk/?(?:\?|$)#', $request_uri) || (is_post_type_archive('complex') && !$is_single_complex)) {
		$archive_template = get_template_directory() . '/archive-complex.php';
		if (file_exists($archive_template)) {
			return $archive_template;
		}
	}

	// Проверяем, что это архив таксономии property_type
	if (is_tax('property_type')) {
		$term = get_queried_object();

		if ($term) {
			// Получаем шаблон из ACF поля таксономии (приоритет)
			$custom_template = get_field('template', 'property_type_' . $term->term_id);

			if ($custom_template) {
				$template_path = get_template_directory() . '/template-nedv/' . $custom_template . '.php';

				// Если файл существует, используем его
				if (file_exists($template_path)) {
					return $template_path;
				}
			}

			// Если ACF поле не задано, проверяем специфические термины и их дочерние
			// Массив соответствий: term_id => template_name
			$term_template_map = array(
				20 => 'kvartiry',  // Термин ID=20 -> шаблон kvartiry.php
				21 => 'doma',      // Термин ID=21 -> шаблон doma.php
			);

			foreach ($term_template_map as $default_term_id => $template_name) {
				if ($term->term_id == $default_term_id || nedv_is_term_child_of($term->term_id, $default_term_id)) {
					$template_path = get_template_directory() . '/template-nedv/' . $template_name . '.php';

					// Если файл существует, используем его
					if (file_exists($template_path)) {
						return $template_path;
					}
					// Если нашли соответствие, прерываем цикл
					break;
				}
			}
		}
	}

	// Проверяем, что это архив таксономии property_feature с параметром template=kvartiry
	if (is_tax('property_feature') && get_query_var('template') === 'kvartiry') {
		$template_path = get_template_directory() . '/template-nedv/kvartiry.php';

		// Если файл существует, используем его
		if (file_exists($template_path)) {
			return $template_path;
		}
	}

	return $template;
});

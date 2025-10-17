<?php
/**
 * Theme bootstrap: assets and menus
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Theme setup
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
} );

// Load theme textdomain early
add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'nedv', get_template_directory() . '/languages' );
} );

// Register menus after translations are loaded
add_action( 'init', function () {
	register_nav_menus( [
		'menu-1'         => __( 'Primary Menu', 'nedv' ),
		'menu-city'      => __( 'Mobile City Menu', 'nedv' ),
		'menu-suburban'  => __( 'Mobile Suburban Menu', 'nedv' ),
		'menu-info'      => __( 'Mobile Info Menu', 'nedv' ),
	] );
} );

// Enqueue scripts and styles
add_action( 'wp_enqueue_scripts', function () {
	$theme_uri = get_template_directory_uri();

	// Styles
	wp_enqueue_style( 'nedv-swiper', $theme_uri . '/template-nedv/assets/css/swiper-bundle.css', [], '1.0.0' );
	wp_enqueue_style( 'nedv-fancybox', $theme_uri . '/template-nedv/assets/css/fancybox.min.css', [], '1.0.0' );
	wp_enqueue_style( 'nedv-style', $theme_uri . '/template-nedv/assets/css/style.css', [ 'nedv-swiper', 'nedv-fancybox' ], '1.0.0' );

	// Scripts (load in footer)
	wp_enqueue_script( 'nedv-swiper', $theme_uri . '/template-nedv/assets/js/swiper-bundle.js', [], '1.0.0', true );
	wp_enqueue_script( 'nedv-modal', $theme_uri . '/template-nedv/assets/js/modal.js', [ 'nedv-swiper' ], '1.0.0', true );
	wp_enqueue_script( 'nedv-metro', $theme_uri . '/template-nedv/assets/js/metro.js', [], '1.0.0', true );
	wp_enqueue_script( 'nedv-fancybox', $theme_uri . '/template-nedv/assets/js/fancybox.umd.js', [], '1.0.0', true );
	wp_enqueue_script( 'nedv-index', $theme_uri . '/template-nedv/assets/js/index.js', [ 'nedv-modal' ], '1.0.0', true );
} );

// Include ACF definitions
require_once get_template_directory() . '/inc/acf.php';
// Seeder admin tool
require_once get_template_directory() . '/inc/seed.php';
// Property data generator
require_once get_template_directory() . '/inc/property-generator.php';
// WP-CLI commands
require_once get_template_directory() . '/inc/wp-cli-commands.php';

// === Custom Post Types & Taxonomies ===
add_action( 'init', function () {
	// Properties (объекты)
	register_post_type( 'property', [
		'labels' => [
			'name'               => __( 'Объекты', 'nedv' ),
			'singular_name'      => __( 'Объект', 'nedv' ),
			'add_new'            => __( 'Добавить объект', 'nedv' ),
			'add_new_item'       => __( 'Новый объект', 'nedv' ),
			'edit_item'          => __( 'Редактировать объект', 'nedv' ),
			'new_item'           => __( 'Новый объект', 'nedv' ),
			'view_item'          => __( 'Просмотр объекта', 'nedv' ),
			'all_items'          => __( 'Все объекты', 'nedv' ),
			'menu_name'          => __( 'Объекты', 'nedv' ),
		],
		'public'             => true,
		'show_in_rest'       => true,
		'has_archive'        => true,
		'rewrite'            => [ 'slug' => 'kvartiry/%property_type%' ],
		'supports'           => [ 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'page-attributes' ],
		'menu_icon'          => 'dashicons-building',
	] );

	// ЖК (комплексы)
	register_post_type( 'complex', [
		'labels' => [
			'name'          => __( 'ЖК', 'nedv' ),
			'singular_name' => __( 'ЖК', 'nedv' ),
			'add_new_item'  => __( 'Добавить ЖК', 'nedv' ),
			'edit_item'     => __( 'Редактировать ЖК', 'nedv' ),
			'all_items'     => __( 'Все ЖК', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'        => true,
		'rewrite'      => [ 'slug' => 'zhk' ],
		'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
		'menu_icon'    => 'dashicons-admin-multisite',
	] );

	
	register_post_type( 'poselki', [
		'labels' => [
			'name'          => __( 'Коттеджные поселки', 'nedv' ),
			'singular_name' => __( 'Коттеджные поселки', 'nedv' ),
			'add_new_item'  => __( 'Добавить Коттеджные поселки', 'nedv' ),
			'edit_item'     => __( 'Редактировать Коттеджные поселки', 'nedv' ),
			'all_items'     => __( 'Все Коттеджные поселки', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'        => true,
		'rewrite'      => [ 'slug' => 'poselki' ],
		'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
		'menu_icon'    => 'dashicons-admin-multisite',
	] );
	
	register_post_type( 'usadby', [
		'labels' => [
			'name'          => __( 'Усадьбы', 'nedv' ),
			'singular_name' => __( 'Усадьбы', 'nedv' ),
			'add_new_item'  => __( 'Добавить Усадьбы', 'nedv' ),
			'edit_item'     => __( 'Редактировать Усадьбы', 'nedv' ),
			'all_items'     => __( 'Все Усадьбы', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'        => true,
		'rewrite'      => [ 'slug' => 'usadby' ],
		'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
		'menu_icon'    => 'dashicons-admin-multisite',
	] );

	// Застройщики
	register_post_type( 'developer', [
		'labels' => [
			'name'          => __( 'Застройщики', 'nedv' ),
			'singular_name' => __( 'Застройщик', 'nedv' ),
			'add_new_item'  => __( 'Добавить застройщика', 'nedv' ),
			'edit_item'     => __( 'Редактировать застройщика', 'nedv' ),
			'all_items'     => __( 'Все застройщики', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'zastroyschiki' ],
		'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
		'menu_icon'    => 'dashicons-businessperson',
	] );

	// Отзывы
	register_post_type( 'review', [
		'labels' => [
			'name'          => __( 'Отзывы', 'nedv' ),
			'singular_name' => __( 'Отзыв', 'nedv' ),
			'add_new_item'  => __( 'Добавить отзыв', 'nedv' ),
			'edit_item'     => __( 'Редактировать отзыв', 'nedv' ),
			'all_items'     => __( 'Все отзывы', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'otzyvy' ],
		'supports'     => [ 'title', 'editor', 'thumbnail' ],
		'menu_icon'    => 'dashicons-testimonial',
	] );

	// Эксперты (сотрудники)
	register_post_type( 'expert', [
		'labels' => [
			'name'          => __( 'Эксперты', 'nedv' ),
			'singular_name' => __( 'Эксперт', 'nedv' ),
			'add_new_item'  => __( 'Добавить эксперта', 'nedv' ),
			'edit_item'     => __( 'Редактировать эксперта', 'nedv' ),
			'all_items'     => __( 'Все эксперты', 'nedv' ),
		],
		'public'       => true,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'eksperty' ],
		'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
		'menu_icon'    => 'dashicons-groups',
	] );

	// === Taxonomies ===
	// Тип недвижимости (квартиры, апартаменты, пентхаусы, таунхаусы, особняки, дома)
	register_taxonomy( 'property_type', [ 'property' ], [
		'labels' => [
			'name'          => __( 'Типы недвижимости', 'nedv' ),
			'singular_name' => __( 'Тип', 'nedv' ),
		],
		'public'       => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'tip' ],
	] );

	// Сегмент (Городская / Загородная)
	register_taxonomy( 'property_segment', [ 'property' ], [
		'labels' => [
			'name'          => __( 'Сегмент', 'nedv' ),
			'singular_name' => __( 'Сегмент', 'nedv' ),
		],
		'public'       => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'segment' ],
	] );

	// Локация (город/район/локации) — древовидная
	register_taxonomy( 'location', [ 'property', 'complex' ], [
		'labels' => [
			'name'          => __( 'Локации', 'nedv' ),
			'singular_name' => __( 'Локация', 'nedv' ),
		],
		'public'       => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'lokatsii' ],
	] );

	// Удобства/Характеристики (иконки инфры, паркинг, лифт и т.п.)
	register_taxonomy( 'property_feature', [ 'property' ], [
		'labels' => [
			'name'          => __( 'Характеристики', 'nedv' ),
			'singular_name' => __( 'Характеристика', 'nedv' ),
		],
		'public'       => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'harakteristiki' ],
	] );

	// Застройщик как таксономия для ЖК и Объектов (связь объектов с карточкой застройщика)
	register_taxonomy( 'developer_tax', [ 'property', 'complex' ], [
		'labels' => [
			'name'          => __( 'Застройщики', 'nedv' ),
			'singular_name' => __( 'Застройщик', 'nedv' ),
		],
		'public'       => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'zastroyschik' ],
	] );
} );

// Flush permalinks on theme switch to register CPT rewrites
add_action( 'after_switch_theme', function () { flush_rewrite_rules(); } );

// Добавляем поддержку кастомных URL для объектов недвижимости
add_filter( 'post_type_link', function( $post_link, $post, $leavename ) {
	if ( $post->post_type === 'property' ) {
		// Получаем тип недвижимости для объекта
		$terms = get_the_terms( $post->ID, 'property_type' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$property_type = $terms[0]->slug;
			$post_link = str_replace( '%property_type%', $property_type, $post_link );
		} else {
			// Если тип не указан, используем дефолтный
			$post_link = str_replace( '%property_type%', 'kvartiry', $post_link );
		}
	}
	return $post_link;
}, 10, 3 );

// Добавляем поддержку кастомных URL в rewrite rules
add_filter( 'rewrite_rules_array', function( $rules ) {
	$new_rules = array();
	
	// Правило для объектов недвижимости с типом
	$new_rules['^kvartiry/([^/]+)/([^/]+)/?$'] = 'index.php?property=$matches[2]&property_type=$matches[1]';
	
	// Правило для объектов недвижимости без типа (дефолтный)
	$new_rules['^kvartiry/([^/]+)/?$'] = 'index.php?property=$matches[1]';
	
	return $new_rules + $rules;
} );

// AJAX обработчик для фильтрации недвижимости
add_action( 'wp_ajax_filter_properties', 'nedv_filter_properties' );
add_action( 'wp_ajax_nopriv_filter_properties', 'nedv_filter_properties' );

// AJAX обработчик для получения данных фильтров
add_action( 'wp_ajax_get_filter_data', 'nedv_get_filter_data' );
add_action( 'wp_ajax_nopriv_get_filter_data', 'nedv_get_filter_data' );

function nedv_filter_properties() {
	// Проверяем nonce для безопасности
	if ( ! wp_verify_nonce( $_POST['nonce'], 'filter_properties_nonce' ) ) {
		wp_die( 'Security check failed' );
	}
	
	$args = array(
		'post_type' => 'property',
		'posts_per_page' => -1, // Показываем все найденные объекты
		'post_status' => 'publish',
		'meta_query' => array(),
		'tax_query' => array(),
	);
	
	// Фильтр по типу недвижимости
	if ( ! empty( $_POST['property_type'] ) ) {
		$args['tax_query'][] = array(
			'taxonomy' => 'property_type',
			'field'    => 'slug',
			'terms'    => sanitize_text_field( $_POST['property_type'] ),
		);
	}
	
	// Фильтр по количеству комнат
	if ( ! empty( $_POST['rooms'] ) ) {
		$rooms = sanitize_text_field( $_POST['rooms'] );
		if ( $rooms === 'studio' ) {
			$args['meta_query'][] = array(
				'key'     => 'rooms',
				'value'   => '1',
				'compare' => '=',
			);
		} elseif ( $rooms === 'free' ) {
			$args['meta_query'][] = array(
				'key'     => 'rooms',
				'value'   => '0',
				'compare' => '=',
			);
		} else {
			$args['meta_query'][] = array(
				'key'     => 'rooms',
				'value'   => $rooms,  // Используем строковое значение
				'compare' => '=',
			);
		}
	}
	
	// Фильтр по площади
	if ( ! empty( $_POST['area_from'] ) || ! empty( $_POST['area_to'] ) ) {
		$area_query = array(
			'key'     => 'area',
			'type'    => 'NUMERIC',
		);
		
		if ( ! empty( $_POST['area_from'] ) ) {
			$area_query['value'] = intval( $_POST['area_from'] );
			$area_query['compare'] = '>=';
		}
		
		if ( ! empty( $_POST['area_to'] ) ) {
			if ( ! empty( $_POST['area_from'] ) ) {
				$area_query['value'] = array( intval( $_POST['area_from'] ), intval( $_POST['area_to'] ) );
				$area_query['compare'] = 'BETWEEN';
			} else {
				$area_query['value'] = intval( $_POST['area_to'] );
				$area_query['compare'] = '<=';
			}
		}
		
		$args['meta_query'][] = $area_query;
	}
	
	// Фильтр по цене
	if ( ! empty( $_POST['price_from'] ) || ! empty( $_POST['price_to'] ) ) {
		$price_query = array(
			'key'     => 'price',
			'type'    => 'NUMERIC',
		);
		
		if ( ! empty( $_POST['price_from'] ) ) {
			$price_query['value'] = intval( $_POST['price_from'] );
			$price_query['compare'] = '>=';
		}
		
		if ( ! empty( $_POST['price_to'] ) ) {
			if ( ! empty( $_POST['price_from'] ) ) {
				$price_query['value'] = array( intval( $_POST['price_from'] ), intval( $_POST['price_to'] ) );
				$price_query['compare'] = 'BETWEEN';
			} else {
				$price_query['value'] = intval( $_POST['price_to'] );
				$price_query['compare'] = '<=';
			}
		}
		
		$args['meta_query'][] = $price_query;
	}
	
	// Фильтр по отделке
	if ( ! empty( $_POST['finishing'] ) ) {
		$args['meta_query'][] = array(
			'key'     => 'finishing',
			'value'   => sanitize_text_field( $_POST['finishing'] ),
			'compare' => '=',
		);
	}
	
	// Фильтр по характеристикам
	if ( ! empty( $_POST['features'] ) ) {
		$features = is_array( $_POST['features'] ) ? $_POST['features'] : array( $_POST['features'] );
		$features = array_map( 'sanitize_text_field', $features );
		$args['tax_query'][] = array(
			'taxonomy' => 'property_feature',
			'field'    => 'slug',
			'terms'    => $features,
		);
	}
	
	// Поиск по тексту
	if ( ! empty( $_POST['search'] ) ) {
		$search_term = sanitize_text_field( $_POST['search'] );
		$args['s'] = $search_term;
		
		// Также ищем по ID
		if ( is_numeric( $search_term ) ) {
			$args['meta_query'][] = array(
				'key'     => 'property_id',
				'value'   => $search_term,
				'compare' => 'LIKE',
			);
		}
	}
	
	// Если есть несколько meta_query, добавляем relation
	if ( count( $args['meta_query'] ) > 1 ) {
		$args['meta_query']['relation'] = 'AND';
	}
	
	$query = new WP_Query( $args );
	
	$response = array(
		'success' => true,
		'found_posts' => $query->found_posts,
		'posts' => array(),
	);
	
	$response['args'] = $args;
	$response['query'] = $query->request;
	
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			
			$gallery = get_field( 'gallery' );
			$image_url = '';
			if ( $gallery && ! empty( $gallery[0] ) ) {
				$image_url = $gallery[0]['sizes']['medium'];
			}
			
			$response['posts'][] = array(
				'id' => get_the_ID(),
				'title' => get_the_title(),
				'permalink' => get_permalink(),
				'price' => get_field( 'price' ),
				'area' => get_field( 'area' ),
				'rooms' => get_field( 'rooms' ),
				'address' => get_field( 'address' ),
				'finishing' => get_field( 'finishing' ),
				'image' => $image_url,
				'price_per_m2' => get_field( 'price' ) && get_field( 'area' ) ? round( get_field( 'price' ) / get_field( 'area' ) ) : 0,
			);
		}
	}
	
	wp_reset_postdata();
	
	wp_send_json( $response );
}

function nedv_get_filter_data() {
	global $wpdb;
	
	// Проверяем nonce для безопасности
	if ( ! wp_verify_nonce( $_POST['nonce'], 'filter_properties_nonce' ) ) {
		wp_die( 'Security check failed' );
	}
	
	$current_filters = array();
	if ( isset( $_POST['current_filters'] ) ) {
		$current_filters = json_decode( stripslashes( $_POST['current_filters'] ), true );
	}
	
	$response = array(
		'success' => true,
		'property_types' => array(),
		'rooms_options' => array(),
		'finishing_options' => array(),
		'area_range' => array( 'min' => 0, 'max' => 0 ),
		'price_range' => array( 'min' => 0, 'max' => 0 ),
	);
	
	// Получаем ВСЕ типы недвижимости, но с правильными счетчиками
	$property_types_query = "
		SELECT t.slug, t.name, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->terms} t
		INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
		WHERE tt.taxonomy = 'property_type'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		GROUP BY t.slug, t.name
		ORDER BY t.name
	";
	
	$property_types_results = $wpdb->get_results( $property_types_query );
	foreach ( $property_types_results as $type ) {
		$response['property_types'][] = array(
			'value' => $type->slug,
			'label' => $type->name,
			'count' => intval( $type->count ),
		);
	}
	
	// Получаем ВСЕ уникальные значения комнат
	$rooms_query = "
		SELECT DISTINCT pm.meta_value as rooms, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'rooms'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		GROUP BY pm.meta_value
		ORDER BY CAST(pm.meta_value AS UNSIGNED)
	";
	
	$rooms_results = $wpdb->get_results( $rooms_query );
	foreach ( $rooms_results as $room ) {
		$room_value = intval( $room->rooms );
		if ( $room_value == 0 ) {
			$response['rooms_options'][] = array(
				'value' => 'free',
				'label' => 'Свободная планировка',
				'count' => $room->count,
			);
		} elseif ( $room_value == 1 ) {
			$response['rooms_options'][] = array(
				'value' => 'studio',
				'label' => 'Студия',
				'count' => $room->count,
			);
		} else {
			$response['rooms_options'][] = array(
				'value' => $room_value,
				'label' => $room_value . '-комнатная',
				'count' => $room->count,
			);
		}
	}
	
	// Получаем ВСЕ уникальные значения отделки
	$finishing_query = "
		SELECT DISTINCT pm.meta_value as finishing, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'finishing'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		GROUP BY pm.meta_value
		ORDER BY pm.meta_value
	";
	
	$finishing_results = $wpdb->get_results( $finishing_query );
	$finishing_labels = array(
		'euro' => 'Евро',
		'standard' => 'Стандарт',
		'furnished' => 'Чистовая с мебелью',
		'clean' => 'Чистовая',
		'pre-clean' => 'Предчистовая',
		'unfinished' => 'Без отделки',
	);
	
	foreach ( $finishing_results as $finishing ) {
		$finishing_value = $finishing->finishing;
		$response['finishing_options'][] = array(
			'value' => $finishing_value,
			'label' => isset( $finishing_labels[ $finishing_value ] ) ? $finishing_labels[ $finishing_value ] : $finishing_value,
			'count' => $finishing->count,
		);
	}
	
	// Получаем диапазон площадей с учетом текущих фильтров
	$area_where_conditions = array(
		"pm.meta_key = 'area'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"CAST(pm.meta_value AS UNSIGNED) > 0"
	);
	
	// Добавляем дополнительные фильтры для площади
	if ( ! empty( $current_filters['property_type'] ) ) {
		$property_type = sanitize_text_field( $current_filters['property_type'] );
		$area_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)";
	}
	
	if ( ! empty( $current_filters['rooms'] ) ) {
		$rooms = sanitize_text_field( $current_filters['rooms'] );
		if ( $rooms === 'studio' ) {
			$area_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '1'
			)";
		} elseif ( $rooms === 'free' ) {
			$area_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '0'
			)";
		} else {
			$area_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND CAST(pm2.meta_value AS UNSIGNED) = " . intval( $rooms ) . "
			)";
		}
	}
	
	if ( ! empty( $current_filters['finishing'] ) ) {
		$finishing = sanitize_text_field( $current_filters['finishing'] );
		$area_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm3 
			WHERE pm3.post_id = p.ID 
			AND pm3.meta_key = 'finishing' 
			AND pm3.meta_value = %s
		)";
	}
	
	if ( ! empty( $current_filters['price_from'] ) || ! empty( $current_filters['price_to'] ) ) {
		$price_condition = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm4 
			WHERE pm4.post_id = p.ID 
			AND pm4.meta_key = 'price' 
			AND CAST(pm4.meta_value AS UNSIGNED) > 0";
		
		if ( ! empty( $current_filters['price_from'] ) && ! empty( $current_filters['price_to'] ) ) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) BETWEEN " . intval( $current_filters['price_from'] ) . " AND " . intval( $current_filters['price_to'] );
		} elseif ( ! empty( $current_filters['price_from'] ) ) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) >= " . intval( $current_filters['price_from'] );
		} elseif ( ! empty( $current_filters['price_to'] ) ) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) <= " . intval( $current_filters['price_to'] );
		}
		
		$price_condition .= ")";
		$area_where_conditions[] = $price_condition;
	}
	
	// Строим запрос для площади с учетом всех фильтров
	$area_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode( ' AND ', $area_where_conditions ) . "
	";
	
	$area_result = $wpdb->get_row( $area_query );
	if ( $area_result ) {
		$response['area_range'] = array(
			'min' => intval( $area_result->min_area ),
			'max' => intval( $area_result->max_area ),
		);
	}
	
	// Получаем диапазон цен с учетом текущих фильтров
	$price_where_conditions = array(
		"pm.meta_key = 'price'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"CAST(pm.meta_value AS UNSIGNED) > 0"
	);
	
	// Добавляем дополнительные фильтры для цены
	if ( ! empty( $current_filters['property_type'] ) ) {
		$property_type = sanitize_text_field( $current_filters['property_type'] );
		$price_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)";
	}
	
	if ( ! empty( $current_filters['rooms'] ) ) {
		$rooms = sanitize_text_field( $current_filters['rooms'] );
		if ( $rooms === 'studio' ) {
			$price_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '1'
			)";
		} elseif ( $rooms === 'free' ) {
			$price_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '0'
			)";
		} else {
			$price_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND CAST(pm2.meta_value AS UNSIGNED) = " . intval( $rooms ) . "
			)";
		}
	}
	
	if ( ! empty( $current_filters['finishing'] ) ) {
		$finishing = sanitize_text_field( $current_filters['finishing'] );
		$price_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm3 
			WHERE pm3.post_id = p.ID 
			AND pm3.meta_key = 'finishing' 
			AND pm3.meta_value = %s
		)";
	}
	
	if ( ! empty( $current_filters['area_from'] ) || ! empty( $current_filters['area_to'] ) ) {
		$area_condition = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm4 
			WHERE pm4.post_id = p.ID 
			AND pm4.meta_key = 'area' 
			AND CAST(pm4.meta_value AS UNSIGNED) > 0";
		
		if ( ! empty( $current_filters['area_from'] ) && ! empty( $current_filters['area_to'] ) ) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) BETWEEN " . intval( $current_filters['area_from'] ) . " AND " . intval( $current_filters['area_to'] );
		} elseif ( ! empty( $current_filters['area_from'] ) ) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) >= " . intval( $current_filters['area_from'] );
		} elseif ( ! empty( $current_filters['area_to'] ) ) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) <= " . intval( $current_filters['area_to'] );
		}
		
		$area_condition .= ")";
		$price_where_conditions[] = $area_condition;
	}
	
	// Строим запрос для цены с учетом всех фильтров
	$price_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode( ' AND ', $price_where_conditions ) . "
	";
	
	$price_result = $wpdb->get_row( $price_query );
	if ( $price_result ) {
		$response['price_range'] = array(
			'min' => intval( $price_result->min_price ),
			'max' => intval( $price_result->max_price ),
		);
	}
	
	wp_send_json( $response );
}

// Добавляем скрипт для AJAX фильтрации
add_action( 'wp_enqueue_scripts', function() {
	if ( is_post_type_archive( 'property' ) || is_tax( 'property_type' ) ) {
		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 
			'nedv-filter', 
			get_template_directory_uri() . '/template-nedv/assets/js/filter.js', 
			array( 'jquery' ), 
			'1.0.0', 
			true 
		);
		wp_localize_script( 'jquery', 'nedv_ajax', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'filter_properties_nonce' ),
			'theme_url' => get_template_directory_uri(),
		) );
	}
} );

// Функция для получения характеристик с подсчетом объектов
function nedv_get_property_features_with_count( $property_type_slug = '' ) {
	global $wpdb;
	
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'"
	);
	
	// Если указан тип недвижимости, добавляем фильтр
	if ( ! empty( $property_type_slug ) ) {
		$where_conditions[] = $wpdb->prepare( "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)", $property_type_slug );
	}
	
	$query = "
		SELECT t.slug, t.name, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->terms} t
		INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
		WHERE tt.taxonomy = 'property_feature'
		AND " . implode( ' AND ', $where_conditions ) . "
		GROUP BY t.slug, t.name
		HAVING count > 0
		ORDER BY count DESC, t.name ASC
	";
	
	$results = $wpdb->get_results( $query );
	
	$features = array();
	foreach ( $results as $result ) {
		$features[] = array(
			'slug' => $result->slug,
			'name' => $result->name,
			'count' => intval( $result->count ),
			'url' => home_url( '/kvartiry/' . $result->slug . '/' )
		);
	}
	
	return $features;
}

// Функция для получения комнат с подсчетом объектов
function nedv_get_rooms_with_count( $property_type_slug = '' ) {
	global $wpdb;
	
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_key = 'bedrooms'",
		"pm.meta_value != ''"
	);
	
	// Если указан тип недвижимости, добавляем фильтр
	if ( ! empty( $property_type_slug ) ) {
		$where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)";
	}
	
	$query = "
		SELECT pm.meta_value as rooms, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode( ' AND ', $where_conditions ) . "
		GROUP BY pm.meta_value
		ORDER BY CAST(pm.meta_value AS UNSIGNED)
	";
	
	$results = $wpdb->get_results( $query );
	
	$rooms = array();
	foreach ( $results as $result ) {
		$room_count = intval( $result->rooms );
		$label = '';
		
		if ( $room_count == 0 ) {
			$label = 'Свободная планировка';
			$slug = 'free';
		} elseif ( $room_count == 1 ) {
			$label = 'Студия';
			$slug = 'studio';
		} else {
			$label = $room_count . '-комнатные';
			$slug = $room_count;
		}
		
		$rooms[] = array(
			'slug' => $slug,
			'name' => $label,
			'count' => intval( $result->count ),
			'url' => home_url( '/kvartiry/?rooms=' . $slug )
		);
	}
	
	return $rooms;
}

// Обработка URL вида /kvartiry/{feature_slug}/ для фильтрации по характеристикам
add_action( 'init', function() {
    add_rewrite_rule(
        '^kvartiry/([^/]+)/?$',
        'index.php?property_feature=$matches[1]&template=kvartiry',
        'top'
    );
} );

// Добавляем параметр для определения шаблона
add_filter( 'query_vars', function( $vars ) {
    $vars[] = 'template';
    return $vars;
} );

// Динамический выбор шаблона для таксономии property_type и характеристик
add_filter( 'template_include', function( $template ) {
    // Проверяем, что это архив таксономии property_type
    if ( is_tax( 'property_type' ) ) {
        $term = get_queried_object();
        
        if ( $term ) {
            // Получаем шаблон из ACF поля таксономии
            $custom_template = get_field( 'template', 'property_type_' . $term->term_id );
            
            if ( $custom_template ) {
                $template_path = get_template_directory() . '/template-nedv/' . $custom_template . '.php';
                
                // Если файл существует, используем его
                if ( file_exists( $template_path ) ) {
                    return $template_path;
                }
            }
        }
    }
    
    // Проверяем, что это архив таксономии property_feature с параметром template=kvartiry
    if ( is_tax( 'property_feature' ) && get_query_var( 'template' ) === 'kvartiry' ) {
        $template_path = get_template_directory() . '/template-nedv/kvartiry.php';
        
        // Если файл существует, используем его
        if ( file_exists( $template_path ) ) {
            return $template_path;
        }
    }
    
    return $template;
} );
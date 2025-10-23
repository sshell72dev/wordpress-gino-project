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

// Include Forms System
require_once get_template_directory() . '/template-nedv/forms/forms.php';

// Добавляем настройки темы для системы форм
add_action( 'customize_register', function( $wp_customize ) {
    // Секция для настроек форм
    $wp_customize->add_section( 'nedv_forms_settings', array(
        'title'    => __( 'Настройки форм', 'nedv' ),
        'priority' => 30,
    ) );
    
    // Настройка email получателя
    $wp_customize->add_setting( 'forms_recipient_email', array(
        'default'           => get_option('admin_email'),
        'sanitize_callback' => 'sanitize_email',
    ) );
    
    $wp_customize->add_control( 'forms_recipient_email', array(
        'label'    => __( 'Email получателя заявок', 'nedv' ),
        'section'  => 'nedv_forms_settings',
        'type'     => 'email',
        'description' => __( 'На этот email будут отправляться все заявки с форм сайта', 'nedv' ),
    ) );
} );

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
// House filter functionality
require_once get_template_directory() . '/inc/filter-doma.php';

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

// Функция для получения характеристик с подсчетом объектов
function nedv_get_features_with_count( $property_type_slug = '' ) {
	global $wpdb;
	
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"tt.taxonomy = 'property_feature'"
	);
	
	// Если указан тип недвижимости, добавляем фильтр
	if ( ! empty( $property_type_slug ) ) {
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
		WHERE " . implode( ' AND ', $where_conditions ) . "
		GROUP BY t.term_id, t.slug, t.name
		ORDER BY count DESC
	";
	
	$results = $wpdb->get_results( $query );
	
	$features = array();
	foreach ( $results as $result ) {
		$features[] = array(
			'slug' => $result->slug,
			'name' => $result->name,
			'count' => intval( $result->count ),
			'url' => home_url( '/harakteristiki/' . $result->slug . '/' )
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

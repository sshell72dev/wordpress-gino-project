<?php
/**
 * Template for kvartiry property type
 *
 * @package nedv
 */

get_header();

// Функция для получения данных фильтров
function get_filter_data_for_template() {
	global $wpdb;
	
	// Определяем текущий тип недвижимости
	$current_property_type = '';
	if (is_tax('property_type')) {
		$current_term = get_queried_object();
		if ($current_term && isset($current_term->slug)) {
			$current_property_type = $current_term->slug;
		}
	}
	
	// Fallback на квартиры
	if (empty($current_property_type)) {
		$current_property_type = 'kvartiry';
	}
	
	// Делаем переменную доступной глобально
	$GLOBALS['current_property_type'] = $current_property_type;
	
	$data = array(
		'property_types' => array(),
		'rooms_options' => array(),
		'finishing_options' => array(),
		'area_range' => array('min' => 0, 'max' => 0),
		'price_range' => array('min' => 0, 'max' => 0),
	);
	
	// Получаем типы недвижимости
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
	
	$property_types_results = $wpdb->get_results($property_types_query);
	foreach ($property_types_results as $type) {
		$data['property_types'][] = array(
			'value' => $type->slug,
			'label' => $type->name,
			'count' => $type->count,
		);
	}
	
	// Получаем опции комнатности
	$rooms_query = "
		SELECT pm.meta_value, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'rooms'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)
		GROUP BY pm.meta_value
		ORDER BY 
			CASE 
				WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
				WHEN pm.meta_value = 'free' THEN 0
				ELSE CAST(pm.meta_value AS UNSIGNED)
			END
	";
	
	$rooms_results = $wpdb->get_results($wpdb->prepare($rooms_query, $current_property_type));
	foreach ($rooms_results as $room) {
		$room_value = $room->meta_value;
		
		// Проверяем строковые значения
		if ( $room_value === 'studio' || $room_value === '1' ) {
			$data['rooms_options'][] = array(
				'value' => '1',
				'label' => '1-комнатная',
				'count' => $room->count,
			);
		} elseif ( $room_value === 'free' || $room_value === '0' ) {
			$data['rooms_options'][] = array(
				'value' => 'free',
				'label' => 'Свободная планировка',
				'count' => $room->count,
			);
		} else {
			// Для числовых значений
			$room_num = intval( $room_value );
			$data['rooms_options'][] = array(
				'value' => $room_num,
				'label' => $room_num . '-комнатная',
				'count' => $room->count,
			);
		}
	}
	
	// Получаем опции отделки
	$finishing_query = "
		SELECT pm.meta_value, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'finishing'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)
		GROUP BY pm.meta_value
		ORDER BY pm.meta_value
	";
	
	$finishing_results = $wpdb->get_results($wpdb->prepare($finishing_query, $current_property_type));
	$finishing_labels = array(
		'clean' => 'Чистовая',
		'euro' => 'Евро',
		'furnished' => 'Чистовая с мебелью',
		'standard' => 'Стандарт',
	);
	
	foreach ($finishing_results as $finishing) {
		$finishing_value = $finishing->meta_value;
		$data['finishing_options'][] = array(
			'value' => $finishing_value,
			'label' => isset($finishing_labels[$finishing_value]) ? $finishing_labels[$finishing_value] : $finishing_value,
			'count' => $finishing->count,
		);
	}
	
	// Получаем диапазон площадей
	$area_range_query = "
		SELECT 
			MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area,
			MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'area'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND CAST(pm.meta_value AS UNSIGNED) > 0
		AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)
	";
	
	$area_range_result = $wpdb->get_row($wpdb->prepare($area_range_query, $current_property_type));
	if ($area_range_result) {
		$data['area_range']['min'] = $area_range_result->min_area;
		$data['area_range']['max'] = $area_range_result->max_area;
	}
	
	// Получаем диапазон цен
	$price_range_query = "
		SELECT 
			MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price,
			MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'price'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND CAST(pm.meta_value AS UNSIGNED) > 0
		AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)
	";
	
	$price_range_result = $wpdb->get_row($wpdb->prepare($price_range_query, $current_property_type));
	if ($price_range_result) {
		$data['price_range']['min'] = $price_range_result->min_price;
		$data['price_range']['max'] = $price_range_result->max_price;
	}
	
	return $data;
}

// Функция для генерации кастомного селекта
function generate_custom_select($name, $id, $options, $default_value = '', $placeholder = 'Выберите...') {
	// Отладочная информация
	if (WP_DEBUG) {
		echo "<!-- DEBUG: generate_custom_select($name, $id, default_value: $default_value, options count: " . count($options) . ") -->";
	}
	
	$html = '<div class="custom-select-wrapper">';
	
	// Обычный select
	$html .= '<select name="' . esc_attr($name) . '" id="' . esc_attr($id) . '">';
	$html .= '<option value="">' . esc_html($placeholder) . '</option>';
	
	$selected_option = '';
	foreach ($options as $option) {
		$selected = ($option['value'] === $default_value) ? ' selected' : '';
		if ($selected) {
			$selected_option = $option['label'];
		}
		$html .= '<option value="' . esc_attr($option['value']) . '"' . $selected . '>' . esc_html($option['label']) . '</option>';
	}
	$html .= '</select>';
	
	// Кастомный select
	$html .= '<div class="custom-select">';
	$html .= '<div class="custom-select__trigger">' . esc_html($selected_option ?: $placeholder) . '</div>';
	$html .= '<div class="custom-options">';
	$html .= '<div class="custom-option' . ($default_value === '' ? ' selected' : '') . '" data-value="">' . esc_html($placeholder) . '</div>';
	
	foreach ($options as $option) {
		$selected_class = ($option['value'] === $default_value) ? ' selected' : '';
		$html .= '<div class="custom-option' . $selected_class . '" data-value="' . esc_attr($option['value']) . '">' . esc_html($option['label']) . '</div>';
	}
	
	$html .= '</div>';
	$html .= '</div>';
	$html .= '</div>';
	
	return $html;
}

// Функция для склонения слова "предложений"
function get_property_declension($count) {
	$last_digit = $count % 10;
	$last_two_digits = $count % 100;
	
	if ($last_two_digits >= 11 && $last_two_digits <= 19) {
		return 'предложений';
	} elseif ($last_digit === 1) {
		return 'предложение';
	} elseif ($last_digit >= 2 && $last_digit <= 4) {
		return 'предложения';
	} else {
		return 'предложений';
	}
}

// Получаем текущий термин и URL параметры
$current_term = get_queried_object();
$current_feature = null;

// Определяем, что это за страница
if ( is_tax( 'property_feature' ) && get_query_var( 'template' ) === 'kvartiry' ) {
	$current_feature = $current_term;
	$page_title = $current_feature->name;
	$page_subtitle = sprintf( __( 'В каталоге %s объектов с характеристикой "%s".', 'nedv' ), '', $current_feature->name );
} elseif ( is_tax( 'property_type' ) ) {
	$page_title = $current_term->name;
	$page_subtitle = sprintf( __( 'В каталоге более %s объектов премиум класса.', 'nedv' ), '' );
} else {
	$page_title = __( 'Квартиры', 'nedv' );
	$page_subtitle = __( 'В каталоге более объектов премиум класса.', 'nedv' );
}

$url_params = array(
	'property_type' => isset($_GET['property_type']) ? sanitize_text_field($_GET['property_type']) : '',
	'rooms' => isset($_GET['rooms']) ? sanitize_text_field($_GET['rooms']) : '',
	'area_from' => isset($_GET['area_from']) ? sanitize_text_field($_GET['area_from']) : '',
	'area_to' => isset($_GET['area_to']) ? sanitize_text_field($_GET['area_to']) : '',
	'price_from' => isset($_GET['price_from']) ? sanitize_text_field($_GET['price_from']) : '',
	'price_to' => isset($_GET['price_to']) ? sanitize_text_field($_GET['price_to']) : '',
	'finishing' => isset($_GET['finishing']) ? sanitize_text_field($_GET['finishing']) : '',
	'search' => isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '',
	'features' => isset($_GET['features']) ? (array) $_GET['features'] : array(),
);

// Устанавливаем тип недвижимости по умолчанию из текущего термина
if (empty($url_params['property_type']) && $current_term && isset($current_term->slug)) {
	if ( is_tax( 'property_type' ) ) {
		$url_params['property_type'] = $current_term->slug;
	}
}

// Если это страница характеристики, добавляем её в фильтры
if ( $current_feature ) {
	$url_params['features'][] = $current_feature->slug;
}

// Получаем данные фильтров
$filter_data = get_filter_data_for_template();

// Получаем текущий тип недвижимости из глобальной переменной
$current_property_type = isset($GLOBALS['current_property_type']) ? $GLOBALS['current_property_type'] : 'kvartiry';

// Заполняем значения по умолчанию из диапазонов, если они не указаны в URL
if (empty($url_params['area_from']) && isset($filter_data['area_range']['min'])) {
	$url_params['area_from'] = $filter_data['area_range']['min'];
}
if (empty($url_params['area_to']) && isset($filter_data['area_range']['max'])) {
	$url_params['area_to'] = $filter_data['area_range']['max'];
}
if (empty($url_params['price_from']) && isset($filter_data['price_range']['min'])) {
	$url_params['price_from'] = $filter_data['price_range']['min'];
}
if (empty($url_params['price_to']) && isset($filter_data['price_range']['max'])) {
	$url_params['price_to'] = $filter_data['price_range']['max'];
}

// Отладочная информация
if (WP_DEBUG) {
	echo "<!-- DEBUG: Current property type: " . $current_property_type . " -->";
	echo "<!-- DEBUG: URL params (after defaults): " . print_r($url_params, true) . " -->";
	echo "<!-- DEBUG: Area range: min=" . (isset($filter_data['area_range']['min']) ? $filter_data['area_range']['min'] : 'N/A') . ", max=" . (isset($filter_data['area_range']['max']) ? $filter_data['area_range']['max'] : 'N/A') . " -->";
	echo "<!-- DEBUG: Price range: min=" . (isset($filter_data['price_range']['min']) ? $filter_data['price_range']['min'] : 'N/A') . ", max=" . (isset($filter_data['price_range']['max']) ? $filter_data['price_range']['max'] : 'N/A') . " -->";
}
?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Главная', 'nedv' ); ?></a></li>
			<li class="breadcrumb-item"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Городская недвижимость', 'nedv' ); ?></a></li>
			<li class="breadcrumb-item active" aria-current="page"><?php single_term_title(); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="apartments-page">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h1 class="title"><?php echo esc_html( $page_title ); ?></h1>
					<p class="subtitle"><?php echo str_replace( '%s', '<span>' . $total_properties . '</span>', $page_subtitle ); ?></p>
				</div>
				
				<form class="filters property-filters" action="" method="">
					<!-- Скрытые поля для передачи URL параметров в JavaScript -->
					<input type="hidden" id="default_property_type" value="<?php echo esc_attr($url_params['property_type']); ?>">
					<input type="hidden" id="default_rooms" value="<?php echo esc_attr($url_params['rooms']); ?>">
					<input type="hidden" id="default_area_from" value="<?php echo esc_attr($url_params['area_from']); ?>">
					<input type="hidden" id="default_area_to" value="<?php echo esc_attr($url_params['area_to']); ?>">
					<input type="hidden" id="default_price_from" value="<?php echo esc_attr($url_params['price_from']); ?>">
					<input type="hidden" id="default_price_to" value="<?php echo esc_attr($url_params['price_to']); ?>">
					<input type="hidden" id="default_finishing" value="<?php echo esc_attr($url_params['finishing']); ?>">
					<input type="hidden" id="default_search" value="<?php echo esc_attr($url_params['search']); ?>">
					
					<div class="filter-blk filter1">
						<?php if (WP_DEBUG) echo "<!-- DEBUG: property_type select with " . count($filter_data['property_types']) . " options, default: " . $url_params['property_type'] . " -->"; ?>
						<?php echo generate_custom_select('property_type', 'property_type', $filter_data['property_types'], $url_params['property_type'], 'Выберите...'); ?>
					</div>
					<div class="filter-blk filter2">
						<?php if (WP_DEBUG) echo "<!-- DEBUG: rooms select with " . count($filter_data['rooms_options']) . " options, default: " . $url_params['rooms'] . " -->"; ?>
						<?php echo generate_custom_select('rooms', 'rooms', $filter_data['rooms_options'], $url_params['rooms'], 'Выберите...'); ?>
					</div>
					<div class="filter-blk filter3 filter-form">
						<span><?php esc_html_e( 'Площадь, м²', 'nedv' ); ?></span>
						<span><?php esc_html_e( 'от', 'nedv' ); ?></span> 
						<input type="text" name="area_from" placeholder="0" value="<?php echo esc_attr($url_params['area_from']); ?>">
						<span><?php esc_html_e( 'до', 'nedv' ); ?></span>
						<input type="text" name="area_to" placeholder="0" value="<?php echo esc_attr($url_params['area_to']); ?>">
						<span><?php esc_html_e( 'м²', 'nedv' ); ?></span>
					</div>
					<div class="filter-blk filter4">
						<?php if (WP_DEBUG) echo "<!-- DEBUG: finishing select with " . count($filter_data['finishing_options']) . " options, default: " . $url_params['finishing'] . " -->"; ?>
						<?php echo generate_custom_select('finishing', 'finishing', $filter_data['finishing_options'], $url_params['finishing'], 'Выберите...'); ?>
					</div>
					<div class="filter-blk filter5 filter-form">
						<span><?php esc_html_e( 'Цена', 'nedv' ); ?></span>
						<span><?php esc_html_e( 'от', 'nedv' ); ?></span> 
						<input type="text" name="price_from" placeholder="0" value="<?php echo esc_attr($url_params['price_from'] ? number_format($url_params['price_from'], 0, '', ' ') : ''); ?>">
						<span><?php esc_html_e( 'до', 'nedv' ); ?></span>
						<input type="text" name="price_to" placeholder="0" value="<?php echo esc_attr($url_params['price_to'] ? number_format($url_params['price_to'], 0, '', ' ') : ''); ?>">
						<span>₽</span>
					</div>
					<div class="filter-blk filter6">
						<div class="search">
							<input type="text" name="search" placeholder="<?php esc_attr_e( 'Адрес, ЖК или ID', 'nedv' ); ?>" value="<?php echo esc_attr($url_params['search']); ?>">
							<button type="submit" class="btn"></button>
						</div>
					</div>
					<div class="filter-more">
						<span class="filtr-more-btn"><?php esc_html_e( 'Еще фильтры', 'nedv' ); ?></span>
						<a href="#" class="filtr-view"><?php esc_html_e( 'Смотреть на карте', 'nedv' ); ?></a>
						<button type="reset" class="btn filtr-btn-reset"><?php esc_html_e( 'Сбросить фильтры', 'nedv' ); ?></button>
						<?php 
						// Получаем количество объектов с учетом всех фильтров
						$count_args = array(
							'post_type' => 'property',
							'post_status' => 'publish',
							'posts_per_page' => -1,
							'tax_query' => array(),
							'meta_query' => array(),
						);
						
						// Добавляем фильтр по типу недвижимости
						if ( ! empty( $url_params['property_type'] ) ) {
							$count_args['tax_query'][] = array(
								'taxonomy' => 'property_type',
								'field'    => 'slug',
								'terms'    => $url_params['property_type'],
							);
						}
						
						// Добавляем фильтр по характеристикам
						if ( ! empty( $url_params['features'] ) ) {
							$count_args['tax_query'][] = array(
								'taxonomy' => 'property_feature',
								'field'    => 'slug',
								'terms'    => $url_params['features'],
							);
						}
						
						// Добавляем фильтр по комнатам
						if ( ! empty( $url_params['rooms'] ) ) {
							$rooms = $url_params['rooms'];
							if ( $rooms === 'studio' ) {
								$count_args['meta_query'][] = array(
									'key'     => 'bedrooms',
									'value'   => '1',
									'compare' => '=',
								);
							} elseif ( $rooms === 'free' ) {
								$count_args['meta_query'][] = array(
									'key'     => 'bedrooms',
									'value'   => '0',
									'compare' => '=',
								);
							} else {
								$count_args['meta_query'][] = array(
									'key'     => 'bedrooms',
									'value'   => $rooms,
									'compare' => '=',
								);
							}
						}
						
						// Если есть несколько tax_query, добавляем relation
						if ( count( $count_args['tax_query'] ) > 1 ) {
							$count_args['tax_query']['relation'] = 'AND';
						}
						
						// Если есть несколько meta_query, добавляем relation
						if ( count( $count_args['meta_query'] ) > 1 ) {
							$count_args['meta_query']['relation'] = 'AND';
						}
						
						$count_query = new WP_Query( $count_args );
						$total_properties = $count_query->found_posts;
						wp_reset_postdata();
						
						$declension = get_property_declension($total_properties);
						?>
						<button class="btn btn-blue filtr-btn-view"><?php esc_html_e( 'Показать', 'nedv' ); ?> <?php echo $total_properties; ?> <?php echo $declension; ?></button>
					</div>
				</form>
				
				<div class="offer-list">
					<ul class="unstyled">
						<?php 
						// Получаем текущий тип недвижимости
						$current_property_type = '';
						if ( $current_term && isset($current_term->slug) ) {
							$current_property_type = $current_term->slug;
						}
						
						// Получаем характеристики с подсчетом
						$features = nedv_get_property_features_with_count( $current_property_type );
						
						// Получаем комнаты с подсчетом
						$rooms = nedv_get_rooms_with_count( $current_property_type );
						
						// Объединяем характеристики и комнаты
						$all_offers = array_merge( $features, $rooms );
						
						// Сортируем по количеству объектов (по убыванию)
						usort( $all_offers, function($a, $b) {
							return $b['count'] - $a['count'];
						});
						
						// Ограничиваем количество показываемых предложений
						$all_offers = array_slice( $all_offers, 0, 6 );
						
						foreach ( $all_offers as $offer ) : ?>
							<li>
								<a href="/harakteristiki/<?php echo $offer['slug']; ?>/">
									<?php echo esc_html( $offer['name'] ); ?>
								</a> 
								<span><?php echo number_format( $offer['count'], 0, ',', ' ' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<button class="toggle-offers-btn"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-select2.svg' ); ?>" alt=""></button>
				</div>
				
				<div class="filters flex apartment-filters">
					<div class="filter-item">
						<span><?php esc_html_e( 'Найдено предложений:', 'nedv' ); ?></span>
						<span class="count"><?php echo $total_properties; ?></span>
					</div>
					<div class="filter-btn-group">
						<button class="filter-btn filter-btn-table icon1 active"><?php esc_html_e( 'Плиткой', 'nedv' ); ?></button>
						<button class="filter-btn filter-btn-list icon2"><?php esc_html_e( 'Списком', 'nedv' ); ?></button>
						<button class="filter-btn icon3"><?php esc_html_e( 'Показать на карте', 'nedv' ); ?></button>
					</div>
					<div class="sort-dropdown flex">
						<span><?php esc_html_e( 'Сортировать по:', 'nedv' ); ?></span>
						<select name="sorting" id="sorting">
							<option value="default"><?php esc_html_e( 'Умолчанию', 'nedv' ); ?></option>
							<option value="price_asc"><?php esc_html_e( 'По цене (сначала дешевле)', 'nedv' ); ?></option>
							<option value="price_desc"><?php esc_html_e( 'По цене (сначала дороже)', 'nedv' ); ?></option>
							<option value="area"><?php esc_html_e( 'По общей площади', 'nedv' ); ?></option>
							<option value="newest"><?php esc_html_e( 'Сначала новые', 'nedv' ); ?></option>
							<option value="oldest"><?php esc_html_e( 'Сначала старые', 'nedv' ); ?></option>
						</select>
					</div>
				</div>
				
				<div class="offers-row offers-table apartment-row">
					<?php if ( have_posts() ) : ?>
						<?php while ( have_posts() ) : the_post(); ?>
							<div class="offer-item">
								<a href="<?php the_permalink(); ?>">
									<div class="offer-image">
										<?php if ( has_post_thumbnail() ) : ?>
											<div class="swiper offerSwiper">
												<div class="swiper-wrapper">
													<div class="swiper-slide">
														<?php the_post_thumbnail( 'large' ); ?>
													</div>
													<?php 
													$gallery = get_field( 'gallery' );
													if ( $gallery ) :
														foreach ( $gallery as $image ) : ?>
															<div class="swiper-slide">
																<img src="<?php echo esc_url( $image['sizes']['large'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>">
															</div>
														<?php endforeach;
													endif; ?>
												</div>
												<div class="swiper-btn">
													<div class="swiper-button-prev"></div>
													<div class="swiper-button-next"></div>
												</div>
												<div class="swiper-pagination"></div>
											</div>
										<?php endif; ?>
										
										<div class="offer-info flex">
											<span class="offer-id">ID <?php the_ID(); ?></span>
											<span class="favorite-btn"></span>
										</div>
									</div>
								</a>
								
								<div class="offer-content">
									<div class="offer-title">
										<a href="<?php the_permalink(); ?>">
											<span>
												<?php 
												$bedrooms = get_field( 'bedrooms' );
												$area = get_field( 'area' );
												$floor = get_field( 'floor' );
												if ( $bedrooms ) echo $bedrooms . '-комн. ';
												esc_html_e( 'квартира', 'nedv' );
												if ( $area ) echo ', ' . $area . ' м²';
												if ( $floor ) echo ', ' . $floor . ' этаж';
												?>
											</span>
										</a>
										<p><?php the_excerpt(); ?></p>
										<ul class="offer-tag unstyled">
											<li class="action"><?php esc_html_e( 'Акция', 'nedv' ); ?></li>
											<li><?php esc_html_e( 'С отделкой', 'nedv' ); ?></li>
											<li><?php esc_html_e( 'С мебелью', 'nedv' ); ?></li>
										</ul>
									</div>
									
									<div class="offer-developer">
										<ul class="offer-features unstyled">
											<li class="feature building"><?php esc_html_e( 'ЖК', 'nedv' ); ?> «<?php the_title(); ?>»</li>
											<li class="feature delivery"><?php esc_html_e( 'Сдача корпуса 4 кв. 2025', 'nedv' ); ?></li>
											<li class="feature metro"><?php esc_html_e( 'Маяковская - 10 мин пешком', 'nedv' ); ?></li>
											<li class="feature place"><?php echo get_field( 'address' ) ?: esc_html_e( 'Москва', 'nedv' ); ?></li>
										</ul>
										<a href="#" class="offer-developer-block">
											<p><?php esc_html_e( 'Застройщик', 'nedv' ); ?> <span><?php esc_html_e( 'VESNA', 'nedv' ); ?></span></p>
											<img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/developer1.svg' ); ?>" alt="VESNA">
										</a>
									</div>
									
									<div class="offer-price flex">
										<div class="price-block">
											<?php 
											$price = get_field( 'price' );
											if ( $price ) : ?>
												<span class="old-price"><?php echo number_format( $price * 1.2, 0, ',', ' ' ); ?> ₽</span>
												<span class="current-price"><?php echo number_format( $price, 0, ',', ' ' ); ?> ₽ <span class="analysis"></span></span>
												<span class="price-meter"><?php echo number_format( $price / ( $area ?: 1 ), 0, ',', ' ' ); ?> ₽/м²</span>
											<?php endif; ?>
										</div>
										<div class="offer-btn">
											<a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
											<button class="btn btn-green btn-modal" data-modal="#modal1" data-title="<?php esc_attr_e( 'Назначить просмотр', 'nedv' ); ?>"><?php esc_html_e( 'Назначить просмотр', 'nedv' ); ?></button>
											<a href="<?php the_permalink(); ?>" class="btn btn-outline-blue"><?php esc_html_e( 'Подробнее', 'nedv' ); ?></a>
										</div>
									</div>
									
									<div class="offer-descrition">
										<p><?php the_excerpt(); ?></p>
									</div>
								</div>
							</div>
						<?php endwhile; ?>
					<?php else : ?>
						<div class="no-content">
							<h2><?php esc_html_e( 'Квартиры не найдены', 'nedv' ); ?></h2>
							<p><?php esc_html_e( 'В данном разделе пока нет квартир.', 'nedv' ); ?></p>
						</div>
					<?php endif; ?>
				</div>
				
				<!-- Кнопка "Показать еще" -->
				<div class="all load-more" style="display: none;">
					<button class="btn btn-outline-blue load-more-btn">Показать еще</button>
				</div>
				
			</div>
		</div>
	</section>
	
	<?php
	// Подключаем повторяющиеся блоки
	include get_template_directory() . '/template-nedv/blocks/consultation.php';
	include get_template_directory() . '/template-nedv/blocks/reviews.php';
	include get_template_directory() . '/template-nedv/blocks/modals.php';
	?>
</main>

<script>
// Отладочная информация
console.log('Скрипт kvartiry.php загружен');
console.log('nedv_ajax объект:', typeof nedv_ajax !== 'undefined' ? nedv_ajax : 'не найден');
</script>

<?php
get_footer();
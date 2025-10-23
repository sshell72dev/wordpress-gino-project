<?php
/**
 * Вспомогательные функции для модуля квартир
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Получение данных фильтрации для шаблона
 */
function nedv_get_filter_data_for_template($url_params = array()) {
	global $wpdb;
	
	// Определяем текущий тип недвижимости
	$current_property_type = 'kvartiry';
	if (!empty($url_params['property_type'])) {
		$current_property_type = $url_params['property_type'];
	} elseif (is_tax('property_type')) {
		$current_term = get_queried_object();
		if ($current_term && isset($current_term->slug)) {
			$current_property_type = $current_term->slug;
		}
	}
	
	$filter_data = array(
		'property_types' => array(),
		'rooms_options' => array(),
		'finishing_options' => array(),
		'area_range' => array(),
		'price_range' => array(),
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
		$filter_data['property_types'][] = array(
			'value' => $type->slug,
			'label' => $type->name,
			'count' => $type->count,
		);
	}
	
	// Получаем опции комнат
	$rooms_query = "
		SELECT DISTINCT pm.meta_value as rooms, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
		INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
		WHERE pm.meta_key = 'rooms'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND tt.taxonomy = 'property_type'
		AND t.slug = %s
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
		$room_value = $room->rooms;
		
		if ($room_value === 'studio' || $room_value === '1') {
			$filter_data['rooms_options'][] = array(
				'value' => '1',
				'label' => '1-комнатная',
				'count' => $room->count,
			);
		} elseif ($room_value === 'free' || $room_value === '0') {
			$filter_data['rooms_options'][] = array(
				'value' => 'free',
				'label' => 'Свободная планировка',
				'count' => $room->count,
			);
		} else {
			$room_num = intval($room_value);
			$filter_data['rooms_options'][] = array(
				'value' => $room_num,
				'label' => $room_num . '-комнатная',
				'count' => $room->count,
			);
		}
	}
	
	// Получаем опции отделки
	$finishing_query = "
		SELECT DISTINCT pm.meta_value as finishing, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
		INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
		WHERE pm.meta_key = 'finishing'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND tt.taxonomy = 'property_type'
		AND t.slug = %s
		GROUP BY pm.meta_value
		ORDER BY pm.meta_value
	";
	
	$finishing_results = $wpdb->get_results($wpdb->prepare($finishing_query, $current_property_type));
	$finishing_labels = array(
		'euro' => 'Евро',
		'standard' => 'Стандарт',
		'furnished' => 'Чистовая с мебелью',
		'clean' => 'Чистовая',
		'pre-clean' => 'Предчистовая',
		'unfinished' => 'Без отделки',
	);
	
	foreach ($finishing_results as $finishing) {
		$finishing_value = $finishing->finishing;
		$filter_data['finishing_options'][] = array(
			'value' => $finishing_value,
			'label' => isset($finishing_labels[$finishing_value]) ? $finishing_labels[$finishing_value] : $finishing_value,
			'count' => $finishing->count,
		);
	}
	
	// Получаем диапазон площадей
	$area_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
		INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
		WHERE pm.meta_key = 'area'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND CAST(pm.meta_value AS UNSIGNED) > 0
		AND tt.taxonomy = 'property_type'
		AND t.slug = %s
	";
	
	$area_result = $wpdb->get_row($wpdb->prepare($area_query, $current_property_type));
	if ($area_result) {
		$filter_data['area_range'] = array(
			'min' => intval($area_result->min_area),
			'max' => intval($area_result->max_area),
		);
	}
	
	// Получаем диапазон цен
	$price_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
		INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
		WHERE pm.meta_key = 'price'
		AND p.post_type = 'property'
		AND p.post_status = 'publish'
		AND pm.meta_value != ''
		AND CAST(pm.meta_value AS UNSIGNED) > 0
		AND tt.taxonomy = 'property_type'
		AND t.slug = %s
	";
	
	$price_result = $wpdb->get_row($wpdb->prepare($price_query, $current_property_type));
	if ($price_result) {
		$filter_data['price_range'] = array(
			'min' => intval($price_result->min_price),
			'max' => intval($price_result->max_price),
		);
	}
	
	return $filter_data;
}

/**
 * Генерация кастомного селекта
 */
function generate_custom_select($name, $id, $options, $default_value = '', $placeholder = 'Выберите...') {
	$html = '<div class="custom-select-wrapper">';
	$html .= '<select name="' . esc_attr($name) . '" id="' . esc_attr($id) . '">';
	$html .= '<option value="">' . esc_html($placeholder) . '</option>';
	
	foreach ($options as $option) {
		$selected = ($option['value'] == $default_value) ? ' selected' : '';
		$html .= '<option value="' . esc_attr($option['value']) . '"' . $selected . '>' . esc_html($option['label']) . '</option>';
	}
	
	$html .= '</select>';
	$html .= '<div class="custom-select">';
	$html .= '<div class="custom-select__trigger">' . esc_html($placeholder) . '</div>';
	$html .= '<div class="custom-options">';
	$html .= '<div class="custom-option selected" data-value="">' . esc_html($placeholder) . '</div>';
	
	foreach ($options as $option) {
		$selected_class = ($option['value'] == $default_value) ? ' selected' : '';
		$html .= '<div class="custom-option' . $selected_class . '" data-value="' . esc_attr($option['value']) . '">' . esc_html($option['label']) . '</div>';
	}
	
	$html .= '</div>';
	$html .= '</div>';
	$html .= '</div>';
	
	return $html;
}

/**
 * Получение склонения для количества объектов
 */
function get_property_declension($count) {
	$last_digit = $count % 10;
	$last_two_digits = $count % 100;
	
	if ($last_two_digits >= 11 && $last_two_digits <= 19) {
		return 'предложений';
	} elseif ($last_digit == 1) {
		return 'предложение';
	} elseif ($last_digit >= 2 && $last_digit <= 4) {
		return 'предложения';
	} else {
		return 'предложений';
	}
}

/**
 * Получение характеристик недвижимости с подсчетом
 */
function nedv_get_property_features_with_count($property_type_slug = '') {
	global $wpdb;
	
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'"
	);
	
	// Если указан тип недвижимости, добавляем фильтр
	if (!empty($property_type_slug)) {
		$where_conditions[] = $wpdb->prepare("EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)", $property_type_slug);
	}
	
	$query = "
		SELECT t.slug, t.name, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->terms} t
		INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
		WHERE tt.taxonomy = 'property_feature'
		AND " . implode(' AND ', $where_conditions) . "
		GROUP BY t.slug, t.name
		HAVING count > 0
		ORDER BY count DESC, t.name ASC
	";
	
	$results = $wpdb->get_results($query);
	
	$features = array();
	foreach ($results as $result) {
		$features[] = array(
			'slug' => $result->slug,
			'name' => $result->name,
			'count' => $result->count,
		);
	}
	
	return $features;
}

/**
 * Получение комнат с подсчетом
 */
function nedv_get_rooms_with_count($property_type_slug = '') {
	global $wpdb;
	
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'"
	);
	
	// Если указан тип недвижимости, добавляем фильтр
	if (!empty($property_type_slug)) {
		$where_conditions[] = $wpdb->prepare("EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)", $property_type_slug);
	}
	
	$query = "
		SELECT pm.meta_value as rooms, COUNT(DISTINCT p.ID) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE pm.meta_key = 'rooms'
		AND " . implode(' AND ', $where_conditions) . "
		AND pm.meta_value != ''
		GROUP BY pm.meta_value
		HAVING count > 0
		ORDER BY 
			CASE 
				WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
				WHEN pm.meta_value = 'free' THEN 0
				ELSE CAST(pm.meta_value AS UNSIGNED)
			END
	";
	
	$results = $wpdb->get_results($query);
	
	$rooms = array();
	foreach ($results as $result) {
		$room_value = $result->rooms;
		
		if ($room_value === 'studio' || $room_value === '1') {
			$rooms[] = array(
				'slug' => '1',
				'name' => '1-комнатная',
				'count' => $result->count,
			);
		} elseif ($room_value === 'free' || $room_value === '0') {
			$rooms[] = array(
				'slug' => 'free',
				'name' => 'Свободная планировка',
				'count' => $result->count,
			);
		} else {
			$room_num = intval($room_value);
			$rooms[] = array(
				'slug' => $room_num,
				'name' => $room_num . '-комнатная',
				'count' => $result->count,
			);
		}
	}
	
	return $rooms;
}

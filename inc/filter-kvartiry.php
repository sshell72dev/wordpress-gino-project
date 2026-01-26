<?php
/**
 * Apartment Filter Functions
 * Handles backend functionality for apartment filtering
 */

if (!defined('ABSPATH')) {
	exit;
}

// AJAX handler for getting filter data
add_action('wp_ajax_get_filter_data', 'nedv_get_filter_data');
add_action('wp_ajax_nopriv_get_filter_data', 'nedv_get_filter_data');

function nedv_get_filter_data()
{
	// Проверяем nonce
	if (!wp_verify_nonce($_POST['nonce'], 'filter_properties_nonce')) {
		wp_die('Security check failed');
	}

	global $wpdb;

	// Получаем текущие фильтры
	$current_filters = array();
	if (!empty($_POST['current_filters'])) {
		$current_filters = json_decode(stripslashes($_POST['current_filters']), true);
		error_log('DEBUG: Получены фильтры: ' . print_r($current_filters, true));
	} else {
		error_log('DEBUG: current_filters пустые');
	}

	// Определяем текущий тип недвижимости
	$current_property_type = '';
	if (is_tax('property_type')) {
		$current_term = get_queried_object();
		if ($current_term && isset($current_term->slug)) {
			$current_property_type = $current_term->slug;
		}
	}

	// Если не удалось определить из URL, берем из фильтров
	if (empty($current_property_type) && !empty($current_filters['property_type'])) {
		$current_property_type = $current_filters['property_type'];
		error_log('DEBUG: Определен тип недвижимости из фильтров: ' . $current_property_type);
	}

	// Fallback на квартиры
	if (empty($current_property_type)) {
		$current_property_type = 'kvartiry';
		error_log('DEBUG: Используем fallback тип недвижимости: ' . $current_property_type);
	}

	error_log('DEBUG: Финальный тип недвижимости: ' . $current_property_type);

	$response = array(
		'success' => true,
		'property_types' => array(),
		'rooms_options' => array(),
		'finishing_options' => array(),
		'area_range' => array(),
		'price_range' => array(),
	);

	// ===== Property types (все доступные типы недвижимости) =====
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
		$response['property_types'][] = array(
			'value' => $type->slug,
			'label' => $type->name,
			'count' => $type->count,
		);
	}

	// ===== Rooms options (apply all filters EXCEPT rooms) =====
	$rooms_where = array(
		"pm.meta_key = 'rooms'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);
	$rooms_params = array($current_property_type);

	// Filter by property_type
	if (!empty($current_filters['property_type'])) {
		$rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
		$rooms_params[] = sanitize_text_field($current_filters['property_type']);
	}

	// Finishing filter
	if (!empty($current_filters['finishing'])) {
		$rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_f WHERE pm_f.post_id = p.ID AND pm_f.meta_key = 'finishing' AND pm_f.meta_value = %s)";
		$rooms_params[] = sanitize_text_field($current_filters['finishing']);
	}

	// Area filter
	if (!empty($current_filters['area_from']) || !empty($current_filters['area_to'])) {
		$area_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_a WHERE pm_a.post_id = p.ID AND pm_a.meta_key = 'area' AND CAST(pm_a.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['area_from']) && !empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['area_from']) . " AND " . intval($current_filters['area_to']);
		} elseif (!empty($current_filters['area_from'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) >= " . intval($current_filters['area_from']);
		} elseif (!empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) <= " . intval($current_filters['area_to']);
		}
		$area_cond .= ")";
		$rooms_where[] = $area_cond;
	}

	// Price filter
	if (!empty($current_filters['price_from']) || !empty($current_filters['price_to'])) {
		$price_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_p WHERE pm_p.post_id = p.ID AND pm_p.meta_key = 'price' AND CAST(pm_p.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['price_from']) && !empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['price_from']) . " AND " . intval($current_filters['price_to']);
		} elseif (!empty($current_filters['price_from'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) >= " . intval($current_filters['price_from']);
		} elseif (!empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) <= " . intval($current_filters['price_to']);
		}
		$price_cond .= ")";
		$rooms_where[] = $price_cond;
	}

	$rooms_query = "
		SELECT DISTINCT pm.meta_value as rooms, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode(' AND ', $rooms_where) . "
		GROUP BY pm.meta_value
		ORDER BY 
			CASE 
				WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
				WHEN pm.meta_value = 'free' THEN 0
				ELSE CAST(pm.meta_value AS UNSIGNED)
			END
	";

	$rooms_results = empty($rooms_params) ? $wpdb->get_results($rooms_query) : $wpdb->get_results($wpdb->prepare($rooms_query, $rooms_params));
	foreach ($rooms_results as $room) {
		$room_value = $room->rooms;

		// Проверяем строковые значения
		if ($room_value === 'studio' || $room_value === '1') {
			$response['rooms_options'][] = array(
				'value' => '1',
				'label' => '1-комнатная',
				'count' => $room->count,
			);
		} elseif ($room_value === 'free' || $room_value === '0') {
			$response['rooms_options'][] = array(
				'value' => 'free',
				'label' => 'Свободная планировка',
				'count' => $room->count,
			);
		} else {
			// Для числовых значений
			$room_num = intval($room_value);
			$response['rooms_options'][] = array(
				'value' => $room_num,
				'label' => $room_num . '-комнатная',
				'count' => $room->count,
			);
		}
	}

	// ===== Finishing options (apply all filters EXCEPT finishing) =====
	$fin_where = array(
		"pm.meta_key = 'finishing'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);
	$fin_params = array($current_property_type);

	// property_type
	if (!empty($current_filters['property_type'])) {
		$fin_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
		$fin_params[] = sanitize_text_field($current_filters['property_type']);
	}

	// rooms
	if (!empty($current_filters['rooms'])) {
		$rooms = sanitize_text_field($current_filters['rooms']);
		if ($rooms === 'studio') {
			$fin_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND pm_r.meta_value = '1')";
		} elseif ($rooms === 'free') {
			$fin_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND pm_r.meta_value = '0')";
		} else {
			$fin_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND CAST(pm_r.meta_value AS UNSIGNED) = " . intval($rooms) . ")";
		}
	}

	// area
	if (!empty($current_filters['area_from']) || !empty($current_filters['area_to'])) {
		$area_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_a WHERE pm_a.post_id = p.ID AND pm_a.meta_key = 'area' AND CAST(pm_a.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['area_from']) && !empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['area_from']) . " AND " . intval($current_filters['area_to']);
		} elseif (!empty($current_filters['area_from'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) >= " . intval($current_filters['area_from']);
		} elseif (!empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) <= " . intval($current_filters['area_to']);
		}
		$area_cond .= ")";
		$fin_where[] = $area_cond;
	}

	// price
	if (!empty($current_filters['price_from']) || !empty($current_filters['price_to'])) {
		$price_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_p WHERE pm_p.post_id = p.ID AND pm_p.meta_key = 'price' AND CAST(pm_p.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['price_from']) && !empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['price_from']) . " AND " . intval($current_filters['price_to']);
		} elseif (!empty($current_filters['price_from'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) >= " . intval($current_filters['price_from']);
		} elseif (!empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) <= " . intval($current_filters['price_to']);
		}
		$price_cond .= ")";
		$fin_where[] = $price_cond;
	}

	$finishing_query = "
		SELECT DISTINCT pm.meta_value as finishing, COUNT(*) as count
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode(' AND ', $fin_where) . "
		GROUP BY pm.meta_value
		ORDER BY pm.meta_value
	";

	$finishing_results = empty($fin_params) ? $wpdb->get_results($finishing_query) : $wpdb->get_results($wpdb->prepare($finishing_query, $fin_params));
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
		$response['finishing_options'][] = array(
			'value' => $finishing_value,
			'label' => isset($finishing_labels[$finishing_value]) ? $finishing_labels[$finishing_value] : $finishing_value,
			'count' => $finishing->count,
		);
	}

	// Получаем диапазон площадей с учетом текущих фильтров
	$area_where_conditions = array(
		"pm.meta_key = 'area'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"CAST(pm.meta_value AS UNSIGNED) > 0",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);

	// Добавляем дополнительные фильтры для площади
	if (!empty($current_filters['property_type'])) {
		$property_type = sanitize_text_field($current_filters['property_type']);
		$area_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)";
	}

	if (!empty($current_filters['rooms'])) {
		$rooms = sanitize_text_field($current_filters['rooms']);
		if ($rooms === 'studio') {
			$area_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '1'
			)";
		} elseif ($rooms === 'free') {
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
				AND CAST(pm2.meta_value AS UNSIGNED) = " . intval($rooms) . "
			)";
		}
	}

	if (!empty($current_filters['finishing'])) {
		$finishing = sanitize_text_field($current_filters['finishing']);
		$area_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm3 
			WHERE pm3.post_id = p.ID 
			AND pm3.meta_key = 'finishing' 
			AND pm3.meta_value = %s
		)";
	}

	if (!empty($current_filters['price_from']) || !empty($current_filters['price_to'])) {
		$price_condition = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm4 
			WHERE pm4.post_id = p.ID 
			AND pm4.meta_key = 'price' 
			AND CAST(pm4.meta_value AS UNSIGNED) > 0";

		if (!empty($current_filters['price_from']) && !empty($current_filters['price_to'])) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['price_from']) . " AND " . intval($current_filters['price_to']);
		} elseif (!empty($current_filters['price_from'])) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) >= " . intval($current_filters['price_from']);
		} elseif (!empty($current_filters['price_to'])) {
			$price_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) <= " . intval($current_filters['price_to']);
		}

		$price_condition .= ")";
		$area_where_conditions[] = $price_condition;
	}

	// Строим запрос для площади с учетом всех фильтров
	$area_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode(' AND ', $area_where_conditions) . "
	";

	// Подготавливаем параметры для запроса
	$area_params = array($current_property_type);
	if (!empty($current_filters['property_type'])) {
		$area_params[] = sanitize_text_field($current_filters['property_type']);
	}

	$area_result = $wpdb->get_row($wpdb->prepare($area_query, $area_params));
	if ($area_result) {
		$response['area_range'] = array(
			'min' => intval($area_result->min_area),
			'max' => intval($area_result->max_area),
		);
	}

	// Получаем диапазон цен с учетом текущих фильтров
	$price_where_conditions = array(
		"pm.meta_key = 'price'",
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"pm.meta_value != ''",
		"CAST(pm.meta_value AS UNSIGNED) > 0",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);

	// Добавляем дополнительные фильтры для цены
	if (!empty($current_filters['property_type'])) {
		$property_type = sanitize_text_field($current_filters['property_type']);
		$price_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
			WHERE tr.object_id = p.ID 
			AND tt.taxonomy = 'property_type' 
			AND t.slug = %s
		)";
	}

	if (!empty($current_filters['rooms'])) {
		$rooms = sanitize_text_field($current_filters['rooms']);
		if ($rooms === 'studio') {
			$price_where_conditions[] = "EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID 
				AND pm2.meta_key = 'rooms' 
				AND pm2.meta_value = '1'
			)";
		} elseif ($rooms === 'free') {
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
				AND CAST(pm2.meta_value AS UNSIGNED) = " . intval($rooms) . "
			)";
		}
	}

	if (!empty($current_filters['finishing'])) {
		$finishing = sanitize_text_field($current_filters['finishing']);
		$price_where_conditions[] = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm3 
			WHERE pm3.post_id = p.ID 
			AND pm3.meta_key = 'finishing' 
			AND pm3.meta_value = %s
		)";
	}

	if (!empty($current_filters['area_from']) || !empty($current_filters['area_to'])) {
		$area_condition = "EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm4 
			WHERE pm4.post_id = p.ID 
			AND pm4.meta_key = 'area' 
			AND CAST(pm4.meta_value AS UNSIGNED) > 0";

		if (!empty($current_filters['area_from']) && !empty($current_filters['area_to'])) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['area_from']) . " AND " . intval($current_filters['area_to']);
		} elseif (!empty($current_filters['area_from'])) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) >= " . intval($current_filters['area_from']);
		} elseif (!empty($current_filters['area_to'])) {
			$area_condition .= " AND CAST(pm4.meta_value AS UNSIGNED) <= " . intval($current_filters['area_to']);
		}

		$area_condition .= ")";
		$price_where_conditions[] = $area_condition;
	}

	// Строим запрос для цены с учетом всех фильтров
	$price_query = "
		SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
		FROM {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
		WHERE " . implode(' AND ', $price_where_conditions) . "
	";

	// Подготавливаем параметры для запроса
	$price_params = array($current_property_type);
	if (!empty($current_filters['property_type'])) {
		$price_params[] = sanitize_text_field($current_filters['property_type']);
	}

	$price_result = $wpdb->get_row($wpdb->prepare($price_query, $price_params));
	if ($price_result) {
		$response['price_range'] = array(
			'min' => intval($price_result->min_price),
			'max' => intval($price_result->max_price),
		);
	}

	// Подсчитываем общее количество найденных постов с учетом всех фильтров
	$count_where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);

	$count_params = array($current_property_type);
	if (!empty($current_filters['property_type'])) {
		$count_where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
		$count_params[] = sanitize_text_field($current_filters['property_type']);
	}

	if (!empty($current_filters['rooms'])) {
		$rooms_value = sanitize_text_field($current_filters['rooms']);
		// Если пришло значение "1", ищем как "studio" в базе данных
		if ($rooms_value === '1') {
			$count_where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND (pm_r.meta_value = 'studio' OR pm_r.meta_value = '1'))";
		} else {
			$count_where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND pm_r.meta_value = %s)";
			$count_params[] = $rooms_value;
		}
	}

	if (!empty($current_filters['finishing'])) {
		$count_where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_f WHERE pm_f.post_id = p.ID AND pm_f.meta_key = 'finishing' AND pm_f.meta_value = %s)";
		$count_params[] = sanitize_text_field($current_filters['finishing']);
	}

	if (!empty($current_filters['area_from']) || !empty($current_filters['area_to'])) {
		$area_condition = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_a WHERE pm_a.post_id = p.ID AND pm_a.meta_key = 'area' AND CAST(pm_a.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['area_from']) && !empty($current_filters['area_to'])) {
			$area_condition .= " AND CAST(pm_a.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['area_from']) . " AND " . intval($current_filters['area_to']);
		} elseif (!empty($current_filters['area_from'])) {
			$area_condition .= " AND CAST(pm_a.meta_value AS UNSIGNED) >= " . intval($current_filters['area_from']);
		} elseif (!empty($current_filters['area_to'])) {
			$area_condition .= " AND CAST(pm_a.meta_value AS UNSIGNED) <= " . intval($current_filters['area_to']);
		}
		$area_condition .= ")";
		$count_where_conditions[] = $area_condition;
	}

	if (!empty($current_filters['price_from']) || !empty($current_filters['price_to'])) {
		$price_condition = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_p WHERE pm_p.post_id = p.ID AND pm_p.meta_key = 'price' AND CAST(pm_p.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['price_from']) && !empty($current_filters['price_to'])) {
			$price_condition .= " AND CAST(pm_p.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['price_from']) . " AND " . intval($current_filters['price_to']);
		} elseif (!empty($current_filters['price_from'])) {
			$price_condition .= " AND CAST(pm_p.meta_value AS UNSIGNED) >= " . intval($current_filters['price_from']);
		} elseif (!empty($current_filters['price_to'])) {
			$price_condition .= " AND CAST(pm_p.meta_value AS UNSIGNED) <= " . intval($current_filters['price_to']);
		}
		$price_condition .= ")";
		$count_where_conditions[] = $price_condition;
	}

	$count_query = "SELECT COUNT(DISTINCT p.ID) as found_posts FROM {$wpdb->posts} p WHERE " . implode(' AND ', $count_where_conditions);
	$count_result = $wpdb->get_row($wpdb->prepare($count_query, $count_params));

	if ($count_result) {
		$response['found_posts'] = intval($count_result->found_posts);
	} else {
		$response['found_posts'] = 0;
	}

	// Загружаем посты для отображения результатов
	$posts_per_page = 6; // Показываем по 6 постов
	$posts_query = "SELECT DISTINCT p.* FROM {$wpdb->posts} p WHERE " . implode(' AND ', $count_where_conditions) . " ORDER BY p.post_date DESC LIMIT " . $posts_per_page;
	$posts_results = $wpdb->get_results($wpdb->prepare($posts_query, $count_params));

	$response['posts'] = array();
	foreach ($posts_results as $post) {
		$permalink = get_permalink($post->ID);

		// Безопасная обработка URL
		$property_url = '#';
		if ($permalink && $permalink !== false && $permalink !== null && $permalink !== '' && is_string($permalink)) {
			$property_url = $permalink;
		}

		$post_data = array(
			'ID' => $post->ID,
			'title' => $post->post_title ?: '',
			'excerpt' => $post->post_excerpt ?: '',
			'url' => $property_url,
			'area' => get_post_meta($post->ID, 'area', true) ?: '',
			'price' => get_post_meta($post->ID, 'price', true) ?: '',
			'price_per_m2' => get_post_meta($post->ID, 'price_per_m2', true) ?: '',
			'rooms' => get_post_meta($post->ID, 'rooms', true) ?: '',
			'floor' => get_post_meta($post->ID, 'floor', true) ?: '',
			'finishing' => get_post_meta($post->ID, 'finishing', true) ?: '',
			'address' => get_post_meta($post->ID, 'address', true) ?: '',
			'image' => get_the_post_thumbnail_url($post->ID, 'large') ?: '',
			'gallery' => get_field('gallery', $post->ID) ?: array(),
		);

		$response['posts'][] = $post_data;
	}

	// Добавляем информацию о пагинации
	$response['has_more'] = $response['found_posts'] > $posts_per_page;
	$response['posts_per_page'] = $posts_per_page;
	$response['current_page'] = 1;

	wp_send_json($response);
}

// AJAX handler for getting filter data
add_action('wp_ajax_get_filter_data', 'nedv_get_filter_data');
add_action('wp_ajax_nopriv_get_filter_data', 'nedv_get_filter_data');

// AJAX handler for filtering properties
add_action('wp_ajax_filter_properties', 'nedv_filter_properties');
add_action('wp_ajax_nopriv_filter_properties', 'nedv_filter_properties');

function nedv_filter_properties()
{
	// Проверяем nonce
	if (!wp_verify_nonce($_POST['nonce'], 'filter_properties_nonce')) {
		wp_die('Security check failed');
	}

	// Определяем текущий тип недвижимости
	$current_property_type = '';
	$current_term_id = null;

	// В AJAX запросах is_tax() не работает, поэтому используем данные из POST
	if (!empty($_POST['current_page_term'])) {
		$current_property_type = sanitize_text_field($_POST['current_page_term']);
		$term = get_term_by('slug', $current_property_type, 'property_type');
		if ($term && !is_wp_error($term)) {
			$current_term_id = $term->term_id;
		}
	} elseif (!empty($_POST['current_page_term_id'])) {
		$current_term_id = intval($_POST['current_page_term_id']);
		$term = get_term($current_term_id, 'property_type');
		if ($term && !is_wp_error($term)) {
			$current_property_type = $term->slug;
		}
	} elseif (is_tax('property_type')) {
		// Fallback для не-AJAX запросов
		$current_term = get_queried_object();
		if ($current_term && isset($current_term->slug)) {
			$current_property_type = $current_term->slug;
			$current_term_id = $current_term->term_id;
		}
	}

	// Если не удалось определить из текущей страницы, берем из POST property_type
	if (empty($current_property_type) && !empty($_POST['property_type'])) {
		$current_property_type = sanitize_text_field($_POST['property_type']);
		$term = get_term_by('slug', $current_property_type, 'property_type');
		if ($term && !is_wp_error($term)) {
			$current_term_id = $term->term_id;
		}
	}

	// Fallback на квартиры
	if (empty($current_property_type)) {
		$current_property_type = 'kvartiry';
		$term = get_term_by('slug', 'kvartiry', 'property_type');
		if ($term && !is_wp_error($term)) {
			$current_term_id = $term->term_id;
		}
	}

	error_log('[nedv_filter_properties] current_property_type: ' . $current_property_type);
	error_log('[nedv_filter_properties] current_term_id: ' . ($current_term_id ? $current_term_id : 'null'));
	error_log('[nedv_filter_properties] POST data: ' . print_r($_POST, true));

	// Определяем, нужно ли включать дочерние термины
	// Для gorodskaya-nedvizhimost и zagorodnaya-nedvizhimost включаем дочерние термины
	$include_children = false;
	if ($current_term_id) {
		$term_obj = get_term($current_term_id, 'property_type');
		if ($term_obj && !is_wp_error($term_obj)) {
			// Проверяем, является ли это родительским термином (имеет дочерние)
			$children = get_term_children($current_term_id, 'property_type');
			if (!is_wp_error($children) && !empty($children)) {
				$include_children = true;
				error_log('[nedv_filter_properties] Включаем дочерние термины. Дочерних: ' . count($children));
			}
		}
	}

	$args = array(
		'post_type' => 'property',
		'post_status' => 'publish',
		'posts_per_page' => 20,
		'paged' => 1,
		'meta_query' => array(),
		'tax_query' => array(
			array(
				'taxonomy' => 'property_type',
				'field' => $current_term_id ? 'term_id' : 'slug',
				'terms' => $current_term_id ? $current_term_id : $current_property_type,
				'include_children' => $include_children,
			),
		),
	);

	// Property type filter (уже добавлен в основной запрос)
	// if ( ! empty( $_POST['property_type'] ) ) {
	// 	$args['tax_query'][] = array(
	// 		'taxonomy' => 'property_type',
	// 		'field' => 'slug',
	// 		'terms' => sanitize_text_field( $_POST['property_type'] ),
	// 	);
	// }

	// Rooms filter
	if (!empty($_POST['rooms'])) {
		$rooms = sanitize_text_field($_POST['rooms']);
		if ($rooms === '1') {
			// Ищем как "studio" или "1" в базе данных
			$args['meta_query'][] = array(
				'key' => 'rooms',
				'value' => array('studio', '1'),
				'compare' => 'IN',
			);
		} elseif ($rooms === 'free') {
			$args['meta_query'][] = array(
				'key' => 'rooms',
				'value' => '0',
				'compare' => '=',
			);
		} else {
			$args['meta_query'][] = array(
				'key' => 'rooms',
				'value' => intval($rooms),
				'compare' => '=',
			);
		}
	}

	// Area filter
	if (!empty($_POST['area_from']) || !empty($_POST['area_to'])) {
		$area_query = array(
			'key' => 'area',
			'type' => 'NUMERIC',
		);

		if (!empty($_POST['area_from']) && !empty($_POST['area_to'])) {
			$area_query['value'] = array(intval($_POST['area_from']), intval($_POST['area_to']));
			$area_query['compare'] = 'BETWEEN';
		} elseif (!empty($_POST['area_from'])) {
			$area_query['value'] = intval($_POST['area_from']);
			$area_query['compare'] = '>=';
		} elseif (!empty($_POST['area_to'])) {
			$area_query['value'] = intval($_POST['area_to']);
			$area_query['compare'] = '<=';
		}

		$args['meta_query'][] = $area_query;
	}

	// Price filter
	if (!empty($_POST['price_from']) || !empty($_POST['price_to'])) {
		$price_query = array(
			'key' => 'price',
			'type' => 'NUMERIC',
		);

		if (!empty($_POST['price_from']) && !empty($_POST['price_to'])) {
			$price_query['value'] = array(intval($_POST['price_from']), intval($_POST['price_to']));
			$price_query['compare'] = 'BETWEEN';
		} elseif (!empty($_POST['price_from'])) {
			$price_query['value'] = intval($_POST['price_from']);
			$price_query['compare'] = '>=';
		} elseif (!empty($_POST['price_to'])) {
			$price_query['value'] = intval($_POST['price_to']);
			$price_query['compare'] = '<=';
		}

		$args['meta_query'][] = $price_query;
	}

	// Finishing filter
	if (!empty($_POST['finishing'])) {
		$args['meta_query'][] = array(
			'key' => 'finishing',
			'value' => sanitize_text_field($_POST['finishing']),
			'compare' => '=',
		);
	}

	// Search filter
	if (!empty($_POST['search'])) {
		$args['s'] = sanitize_text_field($_POST['search']);
	}

	// Sorting
	if (!empty($_POST['sorting'])) {
		$sorting = sanitize_text_field($_POST['sorting']);
		switch ($sorting) {
			case 'price_asc':
				$args['meta_key'] = 'price';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'ASC';
				break;
			case 'price_desc':
				$args['meta_key'] = 'price';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;
			case 'area_asc':
				$args['meta_key'] = 'area';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'ASC';
				break;
			case 'area_desc':
				$args['meta_key'] = 'area';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;
			case 'date_desc':
				$args['orderby'] = 'date';
				$args['order'] = 'DESC';
				break;
			case 'date_asc':
				$args['orderby'] = 'date';
				$args['order'] = 'ASC';
				break;
			default:
				$args['orderby'] = 'date';
				$args['order'] = 'DESC';
		}
	}

	error_log('[nedv_filter_properties] WP_Query args: ' . print_r($args, true));

	$query = new WP_Query($args);

	error_log('[nedv_filter_properties] Query found_posts: ' . $query->found_posts);
	error_log('[nedv_filter_properties] Query post_count: ' . $query->post_count);

	$posts = array();

	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post();
			$post_id = get_the_ID();

			$posts[] = array(
				'id' => $post_id,
				'ID' => $post_id,
				'title' => get_the_title(),
				'permalink' => get_permalink(),
				'url' => get_permalink(),
				'excerpt' => get_the_excerpt(),
				'image' => get_the_post_thumbnail_url($post_id, 'medium'),
				'area' => get_post_meta($post_id, 'area', true),
				'rooms' => get_post_meta($post_id, 'rooms', true),
				'floor' => get_post_meta($post_id, 'floor', true),
				'price' => get_post_meta($post_id, 'price', true),
				'price_per_m2' => get_post_meta($post_id, 'price_per_m2', true),
				'finishing' => get_post_meta($post_id, 'finishing', true),
				'address' => get_post_meta($post_id, 'address', true),
			);
		}
		wp_reset_postdata();
	}

	error_log('[nedv_filter_properties] Returning found_posts: ' . $query->found_posts);
	error_log('[nedv_filter_properties] Returning posts count: ' . count($posts));

	wp_send_json(array(
		'success' => true,
		'posts' => $posts,
		'found_posts' => $query->found_posts,
		'max_num_pages' => $query->max_num_pages,
	));
}

// Helper function for getting property features with count
function nedv_get_property_features_with_count($property_type_slug = '')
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
				SELECT t.slug, t.name, COUNT(DISTINCT p.ID) as count
				FROM {$wpdb->terms} t
				INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
				INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
				INNER JOIN {$wpdb->term_relationships} tr2 ON p.ID = tr2.object_id
				INNER JOIN {$wpdb->term_taxonomy} tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
				WHERE tt.taxonomy = 'property_feature'
				AND tt2.taxonomy = 'property_type'
				AND tt2.term_id IN ({$term_ids_placeholders})
				AND p.post_type = 'property'
				AND p.post_status = 'publish'
				GROUP BY t.slug, t.name
				HAVING count > 0
				ORDER BY count DESC, t.name ASC
			";
		} else {
			// Если термин не найден, возвращаем пустой массив
			return array();
		}
	} else {
		$query = "
			SELECT t.slug, t.name, COUNT(DISTINCT p.ID) as count
			FROM {$wpdb->terms} t
			INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
			INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
			WHERE tt.taxonomy = 'property_feature'
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
			GROUP BY t.slug, t.name
			HAVING count > 0
			ORDER BY count DESC, t.name ASC
		";
	}

	$results = $wpdb->get_results($query);

	// Проверка на ошибки SQL и отладка
	if (defined('WP_DEBUG') && WP_DEBUG) {
		if ($wpdb->last_error) {
			error_log('nedv_get_property_features_with_count SQL Error: ' . $wpdb->last_error);
			error_log('SQL Query: ' . $query);
		} else {
			error_log('nedv_get_property_features_with_count: property_type_slug = ' . $property_type_slug);
			error_log('nedv_get_property_features_with_count: results count = ' . ($results ? count($results) : 0));
			error_log('nedv_get_property_features_with_count: SQL Query = ' . $query);
		}
	}

	// Список характеристик, которые имеют смысл показывать в формате "Квартиры с/у"
	$meaningful_features = array(
		'metro' => array('name' => 'Квартиры у метро', 'prep' => 'у'),
		'terrace' => array('name' => 'Квартиры с террасой', 'prep' => 'с'),
		'balcony' => array('name' => 'Квартиры с балконом', 'prep' => 'с'),
		'loggia' => array('name' => 'Квартиры с лоджией', 'prep' => 'с'),
		'parking' => array('name' => 'Квартиры с паркингом', 'prep' => 'с'),
		'garage' => array('name' => 'Квартиры с гаражом', 'prep' => 'с'),
		'garden' => array('name' => 'Квартиры с садом', 'prep' => 'с'),
		'park' => array('name' => 'Квартиры с парком', 'prep' => 'с'),
		'playground' => array('name' => 'Квартиры с детской площадкой', 'prep' => 'с'),
		'fireplace' => array('name' => 'Квартиры с камином', 'prep' => 'с'),
		'sauna' => array('name' => 'Квартиры с сауной', 'prep' => 'с'),
		'jacuzzi' => array('name' => 'Квартиры с джакузи', 'prep' => 'с'),
		'wardrobe' => array('name' => 'Квартиры с гардеробной', 'prep' => 'с'),
		'storage' => array('name' => 'Квартиры с кладовкой', 'prep' => 'с'),
		'study' => array('name' => 'Квартиры с кабинетом', 'prep' => 'с'),
		'home_cinema' => array('name' => 'Квартиры с домашним кинотеатром', 'prep' => 'с'),
		'gym' => array('name' => 'Квартиры со спортзалом', 'prep' => 'с'),
		'fitness' => array('name' => 'Квартиры с фитнес-центром', 'prep' => 'с'),
		'view' => array('name' => 'Видовые квартиры', 'prep' => ''),
		'multi_level' => array('name' => 'Трехуровневые квартиры', 'prep' => ''),
	);

	// Дополнительные проверки по названию (на случай, если slug не совпадает)
	$name_patterns = array(
		'метро' => 'Квартиры у метро',
		'террас' => 'Квартиры с террасой',
		'балкон' => 'Квартиры с балконом',
		'лоджи' => 'Квартиры с лоджией',
		'паркинг' => 'Квартиры с паркингом',
		'гараж' => 'Квартиры с гаражом',
		'сад' => 'Квартиры с садом',
		'парк' => 'Квартиры с парком',
		'детск' => 'Квартиры с детской площадкой',
		'камин' => 'Квартиры с камином',
		'саун' => 'Квартиры с сауной',
		'джакузи' => 'Квартиры с джакузи',
		'гардероб' => 'Квартиры с гардеробной',
		'кладов' => 'Квартиры с кладовкой',
		'кабинет' => 'Квартиры с кабинетом',
		'кинотеатр' => 'Квартиры с домашним кинотеатром',
		'спортзал' => 'Квартиры со спортзалом',
		'фитнес' => 'Квартиры с фитнес-центром',
		'видов' => 'Видовые квартиры',
		'трехуровнев' => 'Трехуровневые квартиры',
	);

	$features = array();
	if ($results && is_array($results)) {
		foreach ($results as $result) {
			if (isset($result->slug) && isset($result->name) && isset($result->count)) {
				$feature_name = null;

				// Сначала проверяем по slug
				if (isset($meaningful_features[$result->slug])) {
					$feature_data = $meaningful_features[$result->slug];
					$feature_name = $feature_data['name'];
				} else {
					// Если не нашли по slug, проверяем по названию
					$name_lower = mb_strtolower($result->name);
					foreach ($name_patterns as $pattern => $formatted_name) {
						if (strpos($name_lower, $pattern) !== false) {
							$feature_name = $formatted_name;
							break;
						}
					}
				}

				// Пропускаем характеристики, которые не имеют смысла в формате "Квартиры с/у"
				if (!$feature_name) {
					continue;
				}

				// Формируем URL для фильтрации по характеристике
				$base_url = home_url('/kvartiry/');
				if (!empty($property_type_slug)) {
					$base_url = home_url('/tip/' . $property_type_slug . '/');
				}
				$url = add_query_arg('features', $result->slug, $base_url);

				$features[] = array(
					'slug' => $result->slug,
					'name' => $feature_name,
					'count' => intval($result->count),
					'url' => $url,
					'type' => 'feature' // Помечаем как характеристику
				);
			}
		}
	}

	return $features;
}

// Функция для загрузки скриптов фильтрации
function nedv_enqueue_filter_scripts()
{
	// Загружаем скрипты для всех типов недвижимости
	if (is_tax('property_type')) {
		$current_term = get_queried_object();
		$current_page_term = '';
		$current_page_term_id = '';

		if ($current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
			$current_page_term = $current_term->slug;
			$current_page_term_id = $current_term->term_id;
		}

		wp_enqueue_script('jquery');
		wp_enqueue_script('nedv-filter-kvartiry', get_template_directory_uri() . '/template-nedv/assets/js/filter-kvartiry.js', array('jquery'), '1.0.0', true);
		wp_enqueue_script('nedv-custom-select-kvartiry', get_template_directory_uri() . '/template-nedv/assets/js/custom-select-kvartiry.js', array('jquery'), '1.0.0', true);
		wp_enqueue_script('nedv-filter-ui-kvartiry', get_template_directory_uri() . '/template-nedv/assets/js/filter-ui-kvartiry.js', array('jquery'), '1.0.0', true);
		wp_enqueue_script('nedv-filter', get_template_directory_uri() . '/template-nedv/assets/js/filter.js', array('jquery', 'nedv-filter-kvartiry', 'nedv-custom-select-kvartiry', 'nedv-filter-ui-kvartiry'), '1.0.1', true);
		wp_localize_script('jquery', 'nedv_ajax', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('filter_properties_nonce'),
			'theme_url' => get_template_directory_uri(),
			'current_page_term' => $current_page_term,
			'current_page_term_id' => $current_page_term_id,
		));
	}
}

// AJAX handler for loading more posts
function nedv_load_more_posts()
{
	// Проверяем nonce
	if (!wp_verify_nonce($_POST['nonce'], 'filter_properties_nonce')) {
		error_log('Load more posts: Security check failed. Nonce: ' . $_POST['nonce']);
		wp_send_json_error('Security check failed');
	}

	error_log('Load more posts: Security check passed');

	global $wpdb;

	// Получаем параметры
	$page = intval($_POST['page']);
	$posts_per_page = 6;
	$offset = ($page - 1) * $posts_per_page;

	error_log('Load more posts: Page = ' . $page . ', Offset = ' . $offset . ', Posts per page = ' . $posts_per_page);

	// Получаем фильтры
	$current_filters = array();
	if (isset($_POST['current_filters'])) {
		$current_filters = json_decode(stripslashes($_POST['current_filters']), true);
		error_log('Load more posts: Current filters = ' . print_r($current_filters, true));
	}

	// Определяем тип недвижимости
	$current_property_type = 'kvartiry'; // По умолчанию
	if (!empty($current_filters['property_type'])) {
		$current_property_type = sanitize_text_field($current_filters['property_type']);
	} else {
		// Пытаемся определить из URL
		$url_path = $_SERVER['REQUEST_URI'];
		if (strpos($url_path, '/kvartiry/') !== false) {
			$current_property_type = 'kvartiry';
		} elseif (strpos($url_path, '/doma/') !== false) {
			$current_property_type = 'doma';
		} elseif (strpos($url_path, '/apartamenty/') !== false) {
			$current_property_type = 'apartamenty';
		}
	}

	// Строим условия для запроса
	$where_conditions = array(
		"p.post_type = 'property'",
		"p.post_status = 'publish'",
		"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)"
	);

	$params = array($current_property_type);

	// Применяем фильтры
	if (!empty($current_filters['rooms'])) {
		$rooms_value = sanitize_text_field($current_filters['rooms']);
		if ($rooms_value === '1') {
			$where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND (pm_r.meta_value = 'studio' OR pm_r.meta_value = '1'))";
		} else {
			$where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_r WHERE pm_r.post_id = p.ID AND pm_r.meta_key = 'rooms' AND pm_r.meta_value = %s)";
			$params[] = $rooms_value;
		}
	}

	if (!empty($current_filters['finishing'])) {
		$where_conditions[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_f WHERE pm_f.post_id = p.ID AND pm_f.meta_key = 'finishing' AND pm_f.meta_value = %s)";
		$params[] = sanitize_text_field($current_filters['finishing']);
	}

	if (!empty($current_filters['area_from']) || !empty($current_filters['area_to'])) {
		$area_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_a WHERE pm_a.post_id = p.ID AND pm_a.meta_key = 'area' AND CAST(pm_a.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['area_from']) && !empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['area_from']) . " AND " . intval($current_filters['area_to']);
		} elseif (!empty($current_filters['area_from'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) >= " . intval($current_filters['area_from']);
		} elseif (!empty($current_filters['area_to'])) {
			$area_cond .= " AND CAST(pm_a.meta_value AS UNSIGNED) <= " . intval($current_filters['area_to']);
		}
		$area_cond .= ")";
		$where_conditions[] = $area_cond;
	}

	if (!empty($current_filters['price_from']) || !empty($current_filters['price_to'])) {
		$price_cond = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_p WHERE pm_p.post_id = p.ID AND pm_p.meta_key = 'price' AND CAST(pm_p.meta_value AS UNSIGNED) > 0";
		if (!empty($current_filters['price_from']) && !empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) BETWEEN " . intval($current_filters['price_from']) . " AND " . intval($current_filters['price_to']);
		} elseif (!empty($current_filters['price_from'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) >= " . intval($current_filters['price_from']);
		} elseif (!empty($current_filters['price_to'])) {
			$price_cond .= " AND CAST(pm_p.meta_value AS UNSIGNED) <= " . intval($current_filters['price_to']);
		}
		$price_cond .= ")";
		$where_conditions[] = $price_cond;
	}

	// Загружаем посты
	$posts_query = "SELECT DISTINCT p.* FROM {$wpdb->posts} p WHERE " . implode(' AND ', $where_conditions) . " ORDER BY p.post_date DESC LIMIT " . $posts_per_page . " OFFSET " . $offset;
	$posts_results = $wpdb->get_results($wpdb->prepare($posts_query, $params));

	$response = array();
	$response['posts'] = array();

	foreach ($posts_results as $post) {
		$permalink = get_permalink($post->ID);

		// Безопасная обработка URL
		$property_url = '#';
		if ($permalink && $permalink !== false && $permalink !== null && $permalink !== '' && is_string($permalink)) {
			$property_url = $permalink;
		}

		$post_data = array(
			'ID' => $post->ID,
			'title' => $post->post_title ?: '',
			'excerpt' => $post->post_excerpt ?: '',
			'url' => $property_url,
			'area' => get_post_meta($post->ID, 'area', true) ?: '',
			'price' => get_post_meta($post->ID, 'price', true) ?: '',
			'price_per_m2' => get_post_meta($post->ID, 'price_per_m2', true) ?: '',
			'rooms' => get_post_meta($post->ID, 'rooms', true) ?: '',
			'floor' => get_post_meta($post->ID, 'floor', true) ?: '',
			'finishing' => get_post_meta($post->ID, 'finishing', true) ?: '',
			'address' => get_post_meta($post->ID, 'address', true) ?: '',
			'image' => get_the_post_thumbnail_url($post->ID, 'large') ?: '',
			'gallery' => get_field('gallery', $post->ID) ?: array(),
		);

		$response['posts'][] = $post_data;
	}

	// Проверяем, есть ли еще посты
	$total_query = "SELECT COUNT(DISTINCT p.ID) as total FROM {$wpdb->posts} p WHERE " . implode(' AND ', $where_conditions);
	$total_result = $wpdb->get_row($wpdb->prepare($total_query, $params));
	$total_posts = intval($total_result->total);

	$response['has_more'] = ($offset + $posts_per_page) < $total_posts;
	$response['current_page'] = $page;
	$response['total_posts'] = $total_posts;
	$response['success'] = true;

	error_log('Load more posts: Sending response - Posts count: ' . count($response['posts']) . ', Total posts: ' . $total_posts . ', Has more: ' . ($response['has_more'] ? 'yes' : 'no'));

	wp_send_json($response);
}

// AJAX handler for loading more posts
add_action('wp_ajax_load_more_posts', 'nedv_load_more_posts');
add_action('wp_ajax_nopriv_load_more_posts', 'nedv_load_more_posts');

// Подключаем функцию к хуку wp_enqueue_scripts
add_action('wp_enqueue_scripts', 'nedv_enqueue_filter_scripts');



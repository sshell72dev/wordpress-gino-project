<?php
/**
 * Функции фильтра для домов
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получить term_id родительского термина загородной недвижимости
 */
if (!function_exists('nedv_doma_get_zagorod_parent_term_id')) {
    function nedv_doma_get_zagorod_parent_term_id()
    {
        $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');
        if (!$parent_term || is_wp_error($parent_term)) {
            return 0;
        }
        return (int) $parent_term->term_id;
    }
}

/**
 * Получение данных фильтрации для домов
 */
if (!function_exists('nedv_doma_get_filter_data')) {
    function nedv_doma_get_filter_data($url_params = [])
    {
        global $wpdb;

        // Получаем родительский термин "zagorodnaya-nedvizhimost"
        $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

        if (!$parent_term || is_wp_error($parent_term)) {
            return [
                'property_types' => [],
                'rooms_options' => [],
                'floors_options' => [],
                'finishing_options' => [],
                'land_area_range' => ['min' => 0, 'max' => 0],
                'price_range' => ['min' => 0, 'max' => 0],
            ];
        }

        // Определяем текущий термин из URL
        $current_term = get_queried_object();
        $current_property_type = $url_params['property_type'] ?? '';

        if (empty($current_property_type) && $current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
            $current_property_type = $current_term->slug;

            // Если это родительский термин zagorodnaya-nedvizhimost, используем пустое значение
            if ($current_property_type === 'zagorodnaya-nedvizhimost') {
                $current_property_type = '';
            }
        }

        // Получаем все дочерние термины zagorodnaya-nedvizhimost
        $child_terms = get_terms([
            'taxonomy' => 'property_type',
            'parent' => $parent_term->term_id,
            'hide_empty' => false,
        ]);

        $available_terms = [];
        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $available_terms = $child_terms;
        } else {
            // Если дочерних терминов нет, пробуем получить все термины, которые связаны с объектами загородной недвижимости
            $all_terms = get_terms([
                'taxonomy' => 'property_type',
                'hide_empty' => true,
            ]);

            if (!is_wp_error($all_terms) && !empty($all_terms)) {
                foreach ($all_terms as $term) {
                    // Проверяем, является ли термин дочерним для zagorodnaya-nedvizhimost
                    if ($term->parent == $parent_term->term_id) {
                        $available_terms[] = $term;
                    }
                }
            }
        }

        // Если нет дочерних терминов, но есть текущий термин, добавляем его
        if (empty($available_terms) && !empty($current_property_type)) {
            $term = get_term_by('slug', $current_property_type, 'property_type');
            if ($term && !is_wp_error($term) && $term->parent == $parent_term->term_id) {
                $available_terms = [$term];
            }
        }

        $result = [
            'property_types' => [],
            'rooms_options' => [],
            'floors_options' => [],
            'finishing_options' => [],
            'land_area_range' => ['min' => 0, 'max' => 0],
            'price_range' => ['min' => 0, 'max' => 0],
        ];

        // Формируем список типов недвижимости для селекта
        if (!empty($available_terms)) {
            foreach ($available_terms as $term) {
                if (!is_wp_error($term)) {
                    $result['property_types'][] = [
                        'value' => $term->slug,
                        'label' => $term->name,
                        'count' => intval($term->count),
                    ];
                }
            }
        } elseif (!empty($current_property_type)) {
            // Если не нашли дочерние термины, но есть текущий термин - добавляем его
            $term = get_term_by('slug', $current_property_type, 'property_type');
            if ($term && !is_wp_error($term)) {
                $result['property_types'][] = [
                    'value' => $term->slug,
                    'label' => $term->name,
                    'count' => intval($term->count),
                ];
            }
        }

        // Строим базовый WHERE для фильтрации только по загородной недвижимости
        $base_where = [
            "p.post_type = 'property'",
            "p.post_status = 'publish'",
            "EXISTS (
                SELECT 1 FROM {$wpdb->term_relationships} tr 
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                WHERE tr.object_id = p.ID 
                AND tt.taxonomy = 'property_type' 
                AND (tt.term_id = {$parent_term->term_id} OR tt.parent = {$parent_term->term_id})
            )"
        ];
        $base_params = [];

        // Применяем фильтр по типу недвижимости, если указан (но базовая фильтрация по zagorodnaya-nedvizhimost остается)
        if (!empty($current_property_type)) {
            $base_where[] = "EXISTS (
                SELECT 1 FROM {$wpdb->term_relationships} tr2 
                INNER JOIN {$wpdb->term_taxonomy} tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id 
                INNER JOIN {$wpdb->terms} t2 ON tt2.term_id = t2.term_id 
                WHERE tr2.object_id = p.ID 
                AND tt2.taxonomy = 'property_type' 
                AND t2.slug = %s
            )";
            $base_params[] = $current_property_type;
        }

        // Убеждаемся, что текущий термин есть в списке property_types
        if (!empty($current_property_type)) {
            $term_exists = false;
            foreach ($result['property_types'] as $type) {
                if ($type['value'] === $current_property_type) {
                    $term_exists = true;
                    break;
                }
            }
            if (!$term_exists) {
                $term = get_term_by('slug', $current_property_type, 'property_type');
                if ($term && !is_wp_error($term) && $term->parent == $parent_term->term_id) {
                    $result['property_types'][] = [
                        'value' => $term->slug,
                        'label' => $term->name,
                        'count' => intval($term->count),
                    ];
                }
            }
        }

        // Получаем комнаты (только для загородной недвижимости)
        $rooms_where = $base_where;
        $rooms_where[] = "pm.meta_key = 'rooms'";
        $rooms_where[] = "pm.meta_value != ''";
        $rooms_where[] = "pm.meta_value IS NOT NULL";

        $rooms_query = "
            SELECT DISTINCT pm.meta_value AS room_value, COUNT(DISTINCT p.ID) AS count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $rooms_where) . "
            GROUP BY pm.meta_value
            ORDER BY
                CASE
                    WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
                    WHEN pm.meta_value = 'free' OR pm.meta_value = '0' THEN 0
                    ELSE CAST(pm.meta_value AS UNSIGNED)
                END
        ";

        if (!empty($base_params)) {
            $rooms_query = $wpdb->prepare($rooms_query, $base_params);
        }

        $rooms_results = $wpdb->get_results($rooms_query);
        if ($rooms_results) {
            foreach ($rooms_results as $room) {
                $raw_value = $room->room_value;
                $count = intval($room->count);

                if ($raw_value === 'free' || $raw_value === '0') {
                    $result['rooms_options'][] = [
                        'value' => 'free',
                        'label' => 'Свободная планировка',
                        'count' => $count,
                    ];
                    continue;
                }

                if ($raw_value === 'studio') {
                    $result['rooms_options'][] = [
                        'value' => '1',
                        'label' => 'Студия',
                        'count' => $count,
                    ];
                    continue;
                }

                $room_value = intval($raw_value);
                if ($room_value <= 0) {
                    continue;
                }

                $result['rooms_options'][] = [
                    'value' => (string) $room_value,
                    'label' => sprintf('%d-комнатный', $room_value),
                    'count' => $count,
                ];
            }
        }

        // Получаем этажи (только для загородной недвижимости)
        $floors_where = $base_where;
        $floors_where[] = "pm.meta_key = 'floors'";
        $floors_where[] = "pm.meta_value != ''";
        $floors_where[] = "pm.meta_value IS NOT NULL";

        $floors_query = "
            SELECT DISTINCT pm.meta_value AS floor_value, COUNT(DISTINCT p.ID) AS count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $floors_where) . "
            GROUP BY pm.meta_value
            ORDER BY CAST(pm.meta_value AS UNSIGNED)
        ";

        if (!empty($base_params)) {
            $floors_query = $wpdb->prepare($floors_query, $base_params);
        }

        $floors_results = $wpdb->get_results($floors_query);
        if ($floors_results) {
            foreach ($floors_results as $floor) {
                $floor_value = intval($floor->floor_value);
                if ($floor_value <= 0) {
                    continue;
                }

                $result['floors_options'][] = [
                    'value' => (string) $floor_value,
                    'label' => (string) $floor_value,
                    'count' => intval($floor->count),
                ];
            }
        }

        // Получаем отделку (только для загородной недвижимости)
        $finishing_where = $base_where;
        $finishing_where[] = "pm.meta_key = 'finishing'";
        $finishing_where[] = "pm.meta_value != ''";
        $finishing_where[] = "pm.meta_value IS NOT NULL";

        $finishing_query = "
            SELECT DISTINCT pm.meta_value as finishing_value, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $finishing_where) . "
            GROUP BY pm.meta_value
            ORDER BY pm.meta_value ASC
        ";

        if (!empty($base_params)) {
            $finishing_query = $wpdb->prepare($finishing_query, $base_params);
        }

        $finishing_db = $wpdb->get_results($finishing_query);
        if ($finishing_db) {
            $finishing_labels = [
                'clean' => 'Чистовая',
                'euro' => 'Евро',
                'furnished' => 'Чистовая с мебелью',
                'standard' => 'Стандарт',
                'pre-clean' => 'Предчистовая',
                'unfinished' => 'Без отделки'
            ];

            foreach ($finishing_db as $finishing) {
                $label = isset($finishing_labels[$finishing->finishing_value])
                    ? $finishing_labels[$finishing->finishing_value]
                    : $finishing->finishing_value;

                $result['finishing_options'][] = [
                    'value' => $finishing->finishing_value,
                    'label' => $label,
                    'count' => intval($finishing->count),
                ];
            }
        }

        // Получаем диапазон площади участка (только для загородной недвижимости)
        $land_area_where = $base_where;
        $land_area_where[] = "pm.meta_key = 'land_area'";
        $land_area_where[] = "pm.meta_value != ''";
        $land_area_where[] = "pm.meta_value IS NOT NULL";
        $land_area_where[] = "CAST(pm.meta_value AS UNSIGNED) > 0";

        $land_area_query = "
            SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_land_area, 
                   MAX(CAST(pm.meta_value AS UNSIGNED)) as max_land_area
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $land_area_where) . "
        ";

        if (!empty($base_params)) {
            $land_area_query = $wpdb->prepare($land_area_query, $base_params);
        }

        $land_area_range = $wpdb->get_row($land_area_query);
        if ($land_area_range) {
            $result['land_area_range'] = [
                'min' => intval($land_area_range->min_land_area ?: 0),
                'max' => intval($land_area_range->max_land_area ?: 0),
            ];
        }

        // Получаем диапазон цены (только для загородной недвижимости)
        $price_where = $base_where;
        $price_where[] = "pm.meta_key = 'price'";
        $price_where[] = "pm.meta_value != ''";
        $price_where[] = "pm.meta_value IS NOT NULL";
        $price_where[] = "CAST(pm.meta_value AS UNSIGNED) > 0";

        $price_query = "
            SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, 
                   MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $price_where) . "
        ";

        if (!empty($base_params)) {
            $price_query = $wpdb->prepare($price_query, $base_params);
        }

        $price_range = $wpdb->get_row($price_query);
        if ($price_range) {
            $result['price_range'] = [
                'min' => intval($price_range->min_price ?: 0),
                'max' => intval($price_range->max_price ?: 0),
            ];
        }

        return $result;
    }
}

/**
 * Получение диапазона значений мета-поля
 */
if (!function_exists('nedv_doma_get_meta_range')) {
    function nedv_doma_get_meta_range($meta_key, $property_type_slug)
    {
        global $wpdb;

        $range = ['min' => 0, 'max' => 0];

        if (empty($meta_key) || empty($property_type_slug)) {
            return $range;
        }

        $query = $wpdb->prepare(
            "
            SELECT
                MIN(CAST(pm.meta_value AS UNSIGNED)) AS min_val,
                MAX(CAST(pm.meta_value AS UNSIGNED)) AS max_val
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
            INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
            INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
            WHERE pm.meta_key = %s
                AND pm.meta_value != ''
                AND CAST(pm.meta_value AS UNSIGNED) > 0
                AND p.post_type = 'property'
                AND p.post_status = 'publish'
                AND tt.taxonomy = 'property_type'
                AND t.slug = %s
        ",
            $meta_key,
            $property_type_slug
        );

        $result = $wpdb->get_row($query);

        if ($result) {
            $range['min'] = intval($result->min_val);
            $range['max'] = intval($result->max_val);
        }

        return $range;
    }
}

/**
 * Получение характеристик недвижимости с подсчетом для домов
 * Фильтрует только по zagorodnaya-nedvizhimost
 */
if (!function_exists('nedv_doma_get_property_features_with_count')) {
    function nedv_doma_get_property_features_with_count($property_type_slug = '')
    {
        global $wpdb;

        // Получаем родительский термин zagorodnaya-nedvizhimost
        $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

        if (!$parent_term || is_wp_error($parent_term)) {
            return [];
        }

        $is_parent_context = empty($property_type_slug) || $property_type_slug === 'zagorodnaya-nedvizhimost';

        $where_conditions = array(
            "p.post_type = 'property'",
            "p.post_status = 'publish'",
            // Базовая фильтрация по zagorodnaya-nedvizhimost
            "EXISTS (
                SELECT 1 FROM {$wpdb->term_relationships} tr 
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                WHERE tr.object_id = p.ID 
                AND tt.taxonomy = 'property_type' 
                AND (tt.term_id = {$parent_term->term_id} OR tt.parent = {$parent_term->term_id})
            )"
        );

        // Если указан конкретный тип недвижимости, добавляем дополнительный фильтр
        if (!$is_parent_context) {
            $term = get_term_by('slug', $property_type_slug, 'property_type');

            if ($term && !is_wp_error($term) && $term->parent == $parent_term->term_id) {
                $where_conditions[] = "EXISTS (
                    SELECT 1 FROM {$wpdb->term_relationships} tr2
                    INNER JOIN {$wpdb->term_taxonomy} tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
                    WHERE tr2.object_id = p.ID 
                    AND tt2.taxonomy = 'property_type' 
                    AND tt2.term_id = {$term->term_id}
                )";
            }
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
        if ($results && is_array($results)) {
            foreach ($results as $result) {
                // Формируем URL для фильтрации по характеристикам
                $base_url = home_url('/tip/zagorodnaya-nedvizhimost/');
                if (!$is_parent_context) {
                    $base_url = home_url('/tip/' . $property_type_slug . '/');
                }
                $url = add_query_arg('features', $result->slug, $base_url);

                $features[] = array(
                    'slug' => $result->slug,
                    'name' => $result->name,
                    'count' => intval($result->count),
                    'url' => $url,
                    'type' => 'feature'
                );
            }
        }

        return $features;
    }
}

/**
 * Получение комнат с подсчетом для домов
 * Фильтрует только по zagorodnaya-nedvizhimost
 */
if (!function_exists('nedv_doma_get_rooms_with_count')) {
    function nedv_doma_get_rooms_with_count($property_type_slug = '')
    {
        global $wpdb;

        // Получаем родительский термин zagorodnaya-nedvizhimost
        $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

        if (!$parent_term || is_wp_error($parent_term)) {
            return array();
        }

        $is_parent_context = empty($property_type_slug) || $property_type_slug === 'zagorodnaya-nedvizhimost';

        // Базовая фильтрация по zagorodnaya-nedvizhimost
        $base_where = [
            "pm.meta_key = 'rooms'",
            "pm.meta_value != ''",
            "p.post_type = 'property'",
            "p.post_status = 'publish'",
            "EXISTS (
                SELECT 1 FROM {$wpdb->term_relationships} tr 
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                WHERE tr.object_id = p.ID 
                AND tt.taxonomy = 'property_type' 
                AND (tt.term_id = {$parent_term->term_id} OR tt.parent = {$parent_term->term_id})
            )"
        ];

        // Если указан конкретный тип недвижимости, добавляем дополнительный фильтр
        if (!$is_parent_context) {
            $term = get_term_by('slug', $property_type_slug, 'property_type');

            if ($term && !is_wp_error($term) && $term->parent == $parent_term->term_id) {
                $base_where[] = "EXISTS (
                    SELECT 1 FROM {$wpdb->term_relationships} tr2
                    INNER JOIN {$wpdb->term_taxonomy} tt2 ON tr2.term_taxonomy_id = tt2.term_taxonomy_id
                    WHERE tr2.object_id = p.ID 
                    AND tt2.taxonomy = 'property_type' 
                    AND tt2.term_id = {$term->term_id}
                )";
            }
        }

        $query = "
            SELECT pm.meta_value as rooms, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE " . implode(' AND ', $base_where) . "
            GROUP BY pm.meta_value
            ORDER BY 
                CASE 
                    WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
                    WHEN pm.meta_value = 'free' OR pm.meta_value = '0' THEN 0
                    ELSE CAST(pm.meta_value AS UNSIGNED)
                END
        ";

        $results = $wpdb->get_results($query);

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
                    $label = '1-комнатные дома';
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
                        $label = $room_count . '-комнатные дома';
                        $slug = (string) $room_count;
                    } else {
                        // Пропускаем некорректные значения
                        continue;
                    }
                }

                // Формируем URL для фильтрации по комнатам
                $base_url = home_url('/tip/zagorodnaya-nedvizhimost/');
                if (!$is_parent_context) {
                    $base_url = home_url('/tip/' . $property_type_slug . '/');
                }
                $url = add_query_arg('rooms', $slug, $base_url);

                $rooms[] = array(
                    'slug' => $slug,
                    'name' => $label,
                    'count' => intval($result->count),
                    'url' => $url,
                    'type' => 'room'
                );
            }
        }

        return $rooms;
    }
}


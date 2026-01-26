<?php
/**
 * Функции для фильтра квартир
 * Работает только с терминами из gorodskaya-nedvizhimost
 *
 * @package nedv
 */

if (!function_exists('nedv_kvartiry_get_filter_data')) {
    function nedv_kvartiry_get_filter_data($url_params = [])
    {
        global $wpdb;

        // Получаем родительский термин "gorodskaya-nedvizhimost"
        $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

        if (!$parent_term || is_wp_error($parent_term)) {
            return [
                'property_types' => [],
                'rooms_options' => [],
                'finishing_options' => [],
                'area_range' => ['min' => 0, 'max' => 0],
                'price_range' => ['min' => 0, 'max' => 0],
            ];
        }

        // Получаем все дочерние термины gorodskaya-nedvizhimost
        $child_terms = get_terms([
            'taxonomy' => 'property_type',
            'parent' => $parent_term->term_id,
            'hide_empty' => false,
        ]);

        $available_terms = [];
        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $available_terms = $child_terms;
        } else {
            // Если дочерних терминов нет, пробуем получить все термины, которые связаны с объектами городской недвижимости
            $all_terms = get_terms([
                'taxonomy' => 'property_type',
                'hide_empty' => true,
            ]);

            if (!is_wp_error($all_terms) && !empty($all_terms)) {
                foreach ($all_terms as $term) {
                    // Проверяем, является ли термин дочерним для gorodskaya-nedvizhimost
                    if ($term->parent == $parent_term->term_id) {
                        $available_terms[] = $term;
                    }
                }
            }
        }

        // Если текущий термин - это сам gorodskaya-nedvizhimost, используем все дочерние
        $current_term = get_queried_object();
        $current_property_type = $url_params['property_type'] ?? '';

        if (empty($current_property_type) && $current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
            if ($current_term->slug === 'gorodskaya-nedvizhimost') {
                // Если это родительский термин, используем все дочерние
                $current_property_type = '';
            } else {
                $current_property_type = $current_term->slug;
            }
        }

        $result = [
            'property_types' => [],
            'rooms_options' => [],
            'finishing_options' => [],
            'area_range' => ['min' => 0, 'max' => 0],
            'price_range' => ['min' => 0, 'max' => 0],
        ];

        // Формируем список типов недвижимости (только дочерние термины gorodskaya-nedvizhimost)
        foreach ($available_terms as $term) {
            if (!is_wp_error($term)) {
                $result['property_types'][] = [
                    'value' => $term->slug,
                    'label' => $term->name,
                    'count' => intval($term->count),
                ];
            }
        }

        // Если нет дочерних терминов, но есть текущий термин, добавляем его
        if (empty($result['property_types']) && !empty($current_property_type)) {
            $term = get_term_by('slug', $current_property_type, 'property_type');
            if ($term && !is_wp_error($term) && $term->parent == $parent_term->term_id) {
                $result['property_types'][] = [
                    'value' => $term->slug,
                    'label' => $term->name,
                    'count' => intval($term->count),
                ];
            }
        }

        // Строим базовый WHERE для фильтрации только по городской недвижимости
        $base_where = [
            "p.post_type = 'property'",
            "p.post_status = 'publish'",
            "EXISTS (
                SELECT 1 FROM {$wpdb->term_relationships} tr 
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
                WHERE tr.object_id = p.ID 
                AND tt.taxonomy = 'property_type' 
                AND (tt.term_id = {$parent_term->term_id} OR tt.parent = {$parent_term->term_id})
            )"
        ];
        $base_params = [];

        // Применяем фильтр по типу недвижимости, если указан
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

        // Получаем опции комнатности
        $rooms_query = "
            SELECT DISTINCT pm.meta_value as room_value, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'rooms'
            AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
            GROUP BY pm.meta_value
            ORDER BY CAST(pm.meta_value AS UNSIGNED) ASC
        ";

        if (!empty($base_params)) {
            $rooms_query = $wpdb->prepare($rooms_query, $base_params);
        }

        $rooms_db = $wpdb->get_results($rooms_query);
        foreach ($rooms_db as $room) {
            $room_label = $room->room_value;
            if (is_numeric($room->room_value)) {
                $room_label = $room->room_value . '-комнатная';
            }
            $result['rooms_options'][] = [
                'value' => $room->room_value,
                'label' => $room_label,
                'count' => intval($room->count),
            ];
        }

        // Получаем опции отделки
        $finishing_query = "
            SELECT DISTINCT pm.meta_value as finishing_value, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'finishing'
            AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
            GROUP BY pm.meta_value
            ORDER BY pm.meta_value ASC
        ";

        if (!empty($base_params)) {
            $finishing_query = $wpdb->prepare($finishing_query, $base_params);
        }

        $finishing_db = $wpdb->get_results($finishing_query);
        foreach ($finishing_db as $finishing) {
            $finishing_labels = [
                'clean' => 'Чистовая',
                'euro' => 'Евро',
                'furnished' => 'Чистовая с мебелью',
                'standard' => 'Стандарт',
                'pre-clean' => 'Предчистовая',
                'unfinished' => 'Без отделки'
            ];
            $label = isset($finishing_labels[$finishing->finishing_value])
                ? $finishing_labels[$finishing->finishing_value]
                : $finishing->finishing_value;

            $result['finishing_options'][] = [
                'value' => $finishing->finishing_value,
                'label' => $label,
                'count' => intval($finishing->count),
            ];
        }

        // Получаем диапазон площади
        $area_query = "
            SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, 
                   MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'area'
            AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
            AND CAST(pm.meta_value AS UNSIGNED) > 0
        ";

        if (!empty($base_params)) {
            $area_query = $wpdb->prepare($area_query, $base_params);
        }

        $area_range = $wpdb->get_row($area_query);
        if ($area_range) {
            $result['area_range'] = [
                'min' => intval($area_range->min_area ?: 0),
                'max' => intval($area_range->max_area ?: 0),
            ];
        }

        // Получаем диапазон цены
        $price_query = "
            SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, 
                   MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'price'
            AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
            AND CAST(pm.meta_value AS UNSIGNED) > 0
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


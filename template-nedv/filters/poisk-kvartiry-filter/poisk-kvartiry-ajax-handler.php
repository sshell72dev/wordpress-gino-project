<?php
/**
 * AJAX обработчик для фильтра поиска квартир на карте (poisk-kvartiry-filter)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получение данных фильтра поиска квартир на карте
 */
function nedv_poisk_kvartiry_get_filter_data()
{
    error_log('[poisk-kvartiry-filter] nedv_poisk_kvartiry_get_filter_data called');
    error_log('[poisk-kvartiry-filter] POST data: ' . print_r($_POST, true));

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_kvartiry_ajax_nonce')) {
        error_log('[poisk-kvartiry-filter] Nonce verification failed');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    global $wpdb;

    $response = [
        'property_types' => [],
        'rooms' => [],
        'total_properties' => 0
    ];

    // Получаем типы недвижимости для городской недвижимости
    $property_types_query = "
        SELECT DISTINCT t.slug, t.name, COUNT(DISTINCT p.ID) as count
        FROM {$wpdb->terms} t
        INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
        INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
        INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
        WHERE tt.taxonomy = 'property_type'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        AND t.slug IN ('kvartiry', 'apartamenty', 'penthausy', 'taunhausy', 'osobnyaki')
        GROUP BY t.slug, t.name
        ORDER BY t.name
    ";
    $property_types_results = $wpdb->get_results($property_types_query);
    $property_types = [];
    foreach ($property_types_results as $type) {
        $property_types[] = [
            'value' => $type->slug,
            'label' => $type->name,
            'count' => $type->count,
        ];
    }

    // Применяем сортировку и кастомные названия из ACF
    $sort_settings = nedv_get_property_type_sort_order_from_admin();

    if ($sort_settings && !empty($sort_settings['sort_order'])) {
        $sort_order = $sort_settings['sort_order'];
        $filtered_property_types = [];
        $existing_slugs = array_column($property_types, 'value');

        foreach ($sort_order as $slug) {
            $key = array_search($slug, $existing_slugs);
            if ($key !== false) {
                $filtered_property_types[] = $property_types[$key];
            }
        }

        foreach ($property_types as $type) {
            if (!in_array($type['value'], $sort_order)) {
                $filtered_property_types[] = $type;
            }
        }

        $property_types = $filtered_property_types;
    }

    if ($sort_settings && !empty($sort_settings['custom_labels'])) {
        foreach ($property_types as &$type) {
            $slug = $type['value'];
            if (isset($sort_settings['custom_labels'][$slug])) {
                $type['label'] = $sort_settings['custom_labels'][$slug];
            } else {
                foreach ($sort_settings['custom_labels'] as $label_slug => $label_text) {
                    if (strpos($slug, $label_slug) !== false || strpos($label_slug, $slug) !== false) {
                        $correct_slug = strlen($slug) < strlen($label_slug) ? $slug : $label_slug;
                        if ($slug === $correct_slug) {
                            $type['label'] = $label_text;
                            break;
                        }
                    }
                }
            }
        }
        unset($type);
    }

    $response['property_types'] = $property_types;

    // Получаем опции комнатности
    $rooms_query = "
        SELECT DISTINCT pm.meta_value as room_value, COUNT(DISTINCT p.ID) as count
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
        AND t.slug IN ('kvartiry', 'apartamenty', 'penthausy', 'taunhausy', 'osobnyaki')
        GROUP BY pm.meta_value
        ORDER BY CAST(pm.meta_value AS UNSIGNED)
    ";
    $rooms_results = $wpdb->get_results($rooms_query);
    foreach ($rooms_results as $room) {
        $room_value = $room->room_value;
        if ($room_value === 'studio') {
            $response['rooms'][] = ['value' => 'studio', 'label' => 'Студия', 'count' => $room->count];
        } elseif ($room_value === 'free') {
            $response['rooms'][] = ['value' => 'free', 'label' => 'Свободная планировка', 'count' => $room->count];
        } else {
            $room_num = intval($room_value);
            if ($room_num > 0) {
                $response['rooms'][] = ['value' => (string) $room_num, 'label' => $room_num . '-комнатная', 'count' => $room->count];
            }
        }
    }

    // Получаем общее количество объектов
    $total_query = "
        SELECT COUNT(DISTINCT p.ID) as total
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
        INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
        INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
        WHERE p.post_type = 'property'
        AND p.post_status = 'publish'
        AND tt.taxonomy = 'property_type'
        AND t.slug IN ('kvartiry', 'apartamenty', 'penthausy', 'taunhausy', 'osobnyaki')
    ";
    $total_result = $wpdb->get_row($total_query);
    $response['total_properties'] = $total_result ? $total_result->total : 0;

    error_log('[poisk-kvartiry-filter] Sending filter data response. Property types: ' . count($response['property_types']) . ', Rooms: ' . count($response['rooms']) . ', Total: ' . $response['total_properties']);
    wp_send_json_success($response);
}

/**
 * Получение объектов недвижимости для карты
 */
function nedv_poisk_kvartiry_get_map_properties()
{
    error_log('[poisk-kvartiry-filter] nedv_poisk_kvartiry_get_map_properties called');
    error_log('[poisk-kvartiry-filter] POST data: ' . print_r($_POST, true));

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_kvartiry_ajax_nonce')) {
        error_log('[poisk-kvartiry-filter] Nonce verification failed');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Очистка и валидация параметров (поддерживаем и с префиксом poisk-kvartiry-, и без)
    $metro = sanitize_text_field($_POST['poisk-kvartiry-metro'] ?? $_POST['metro'] ?? '');
    $property_type = sanitize_text_field($_POST['poisk-kvartiry-property_type'] ?? $_POST['property_type'] ?? '');
    $rooms = sanitize_text_field($_POST['poisk-kvartiry-rooms'] ?? $_POST['rooms'] ?? '');
    $price_range = sanitize_text_field($_POST['poisk-kvartiry-price'] ?? $_POST['price'] ?? '');
    $search = sanitize_text_field($_POST['poisk-kvartiry-search'] ?? $_POST['search'] ?? '');
    $features = sanitize_text_field($_POST['poisk-kvartiry-features'] ?? $_POST['features'] ?? '');

    // Поддержка area_from, area_to, price_from, price_to (для совместимости с другими фильтрами)
    $area_from = intval(str_replace(' ', '', $_POST['area_from'] ?? $_POST['poisk-kvartiry-area_from'] ?? '0'));
    $area_to = intval(str_replace(' ', '', $_POST['area_to'] ?? $_POST['poisk-kvartiry-area_to'] ?? '0'));
    $price_from = intval(str_replace(' ', '', $_POST['price_from'] ?? $_POST['poisk-kvartiry-price_from'] ?? '0'));
    $price_to = intval(str_replace(' ', '', $_POST['price_to'] ?? $_POST['poisk-kvartiry-price_to'] ?? '0'));

    error_log('[poisk-kvartiry-filter] Parsed filters - metro: ' . $metro . ', property_type: ' . $property_type . ', rooms: ' . $rooms . ', price_range: ' . $price_range . ', search: ' . $search . ', features: ' . $features . ', area_from: ' . $area_from . ', area_to: ' . $area_to . ', price_from: ' . $price_from . ', price_to: ' . $price_to);

    // Парсим ценовой диапазон из price_range (формат "min-max")
    $price_min = 0;
    $price_max = 0;
    if (!empty($price_range) && strpos($price_range, '-') !== false) {
        list($price_min, $price_max) = explode('-', $price_range);
        $price_min = intval($price_min);
        $price_max = intval($price_max);
    }

    // Если price_from и price_to переданы отдельно, используем их (приоритет над price_range)
    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0) {
            $price_min = $price_from;
        }
        if ($price_to > 0) {
            $price_max = $price_to;
        }
    }

    // Построение WP_Query
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => -1, // Все объекты для карты
        'tax_query' => [],
        'meta_query' => []
    ];

    // Фильтр по типу недвижимости (таксономия)
    if (!empty($property_type)) {
        // Проверяем, является ли это родительским термином (gorodskaya-nedvizhimost или zagorodnaya-nedvizhimost)
        $term = get_term_by('slug', $property_type, 'property_type');
        $is_parent_term = false;

        if ($term && !is_wp_error($term)) {
            // Проверяем, является ли это родительским термином (имеет дочерние термины)
            $children = get_term_children($term->term_id, 'property_type');
            $is_parent_term = !empty($children) && !is_wp_error($children);
        }

        if ($is_parent_term) {
            // Для родительского термина включаем все дочерние термины
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $term->term_id,
                'include_children' => true
            ];
        } else {
            // Для обычного термина используем slug
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => $property_type
            ];
        }
    }
    // Если тип не выбран, не добавляем фильтр - показываем все объекты

    // Фильтр по комнатам (используем rooms для совместимости с другими фильтрами)
    if (!empty($rooms)) {
        // Поддержка формата "1,2,3" (несколько значений через запятую)
        if (strpos($rooms, ',') !== false) {
            $rooms_array = array_map('trim', explode(',', $rooms));
            $rooms_meta_query = ['relation' => 'OR'];
            foreach ($rooms_array as $room) {
                if ($room === '1') {
                    // Для "1" ищем как "studio" или "1"
                    $rooms_meta_query[] = [
                        'key' => 'rooms',
                        'value' => array('studio', '1'),
                        'compare' => 'IN',
                    ];
                } else {
                    $rooms_meta_query[] = [
                        'key' => 'rooms',
                        'value' => $room,
                        'compare' => '=',
                        'type' => 'CHAR',
                    ];
                }
            }
            $args['meta_query'][] = $rooms_meta_query;
        } else {
            // Одно значение
            if ($rooms === '1') {
                // Для "1" ищем как "studio" или "1"
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => array('studio', '1'),
                    'compare' => 'IN',
                ];
            } elseif ($rooms === 'free') {
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => '0',
                    'compare' => '=',
                ];
            } else {
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => intval($rooms),
                    'compare' => '=',
                    'type' => 'CHAR',
                ];
            }
        }
    }

    // Фильтр по площади
    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => [$area_from, $area_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC',
            ];
        } elseif ($area_from > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_from,
                'compare' => '>=',
                'type' => 'NUMERIC',
            ];
        } elseif ($area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_to,
                'compare' => '<=',
                'type' => 'NUMERIC',
            ];
        }
    }

    // Фильтр по цене
    if ($price_min > 0 && $price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => [$price_min, $price_max],
            'compare' => 'BETWEEN',
            'type' => 'NUMERIC',
        ];
    } elseif ($price_min > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => $price_min,
            'compare' => '>=',
            'type' => 'NUMERIC',
        ];
    } elseif ($price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => $price_max,
            'compare' => '<=',
            'type' => 'NUMERIC',
        ];
    }

    // Фильтр по метро (через мета-поле metro)
    if (!empty($metro) && $metro !== 'Неважно') {
        // Здесь нужна дополнительная логика для фильтрации по удаленности от метро
        // Пока оставим пустым, так как нужны координаты метро
    }

    // Фильтр по характеристикам (features) - таксономия property_feature
    if (!empty($features)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_feature',
            'field' => 'slug',
            'terms' => $features,
        ];
    }

    // Поиск по заголовку, адресу, ID
    if (!empty($search)) {
        $args['s'] = $search;
    }

    // Если есть несколько tax_query, добавляем relation
    if (count($args['tax_query']) > 1) {
        $args['tax_query']['relation'] = 'AND';
    }

    // Если есть несколько meta_query, добавляем relation
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    try {
        error_log('[poisk-kvartiry-filter] WP_Query args: ' . print_r($args, true));
        $query = new WP_Query($args);

        error_log('[poisk-kvartiry-filter] Query found posts: ' . $query->found_posts);
        error_log('[poisk-kvartiry-filter] Query post count: ' . $query->post_count);

        $properties = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                // Получаем все данные для карточки (как в home-filter)
                $rooms = get_field('rooms');
                $area = get_field('area');
                $floor = get_field('floor');
                $price = get_field('price');
                $old_price = get_field('old_price');
                $building = get_field('building');
                $delivery = get_field('delivery');
                $metro_field = get_field('metro');
                $address = get_field('address');
                $developer = get_field('property_developer');
                $finishing_field = get_field('finishing');
                $is_action = get_field('property_is_action');

                // Обрабатываем метро (может быть repeater)
                $metro_text = '';
                if ($metro_field && is_array($metro_field) && !empty($metro_field)) {
                    $metro_item = $metro_field[0];
                    $metro_name = $metro_item['name'] ?? '';
                    $metro_walk = $metro_item['walk'] ?? '';
                    if ($metro_name) {
                        $metro_text = $metro_name;
                        if ($metro_walk) {
                            $metro_text .= ' - ' . $metro_walk;
                        }
                    }
                } elseif (is_string($metro_field) && !empty($metro_field)) {
                    $metro_text = $metro_field;
                }

                // Обрабатываем застройщика
                $developer_name = '';
                $developer_url = '';
                $developer_logo = '';
                if ($developer) {
                    $developer_name = get_the_title($developer);
                    $developer_url = get_permalink($developer);
                    $developer_logo = get_field('developer_logo', $developer);
                }

                // Обрабатываем отделку
                $finishing_labels = array(
                    'clean' => 'Чистовая',
                    'euro' => 'Евро',
                    'furnished' => 'Чистовая с мебелью',
                    'standard' => 'Стандарт',
                    'pre-clean' => 'Предчистовая',
                    'unfinished' => 'Без отделки'
                );
                $finishing_text = isset($finishing_labels[$finishing_field]) ? $finishing_labels[$finishing_field] : $finishing_field;

                $property_data = [
                    'id' => $post_id,
                    'title' => get_the_title(),
                    'permalink' => get_permalink(),
                    'price' => $price,
                    'old_price' => $old_price,
                    'area' => $area,
                    'rooms' => $rooms,
                    'floor' => $floor,
                    'address' => $address,
                    'building' => $building,
                    'delivery' => $delivery,
                    'metro' => $metro_text,
                    'developer' => $developer ? $developer : '',
                    'developer_name' => $developer_name,
                    'developer_url' => $developer_url,
                    'developer_logo' => $developer_logo,
                    'finishing' => $finishing_text,
                    'is_action' => $is_action,
                    'excerpt' => get_the_excerpt(),
                    'thumbnail' => get_the_post_thumbnail_url($post_id, 'medium'),
                ];

                // Пытаемся получить координаты разными способами
                $coordinates = null;

                // Способ 1: Поле coordinates (может быть массивом)
                $coordinates_field = get_field('coordinates', $post_id);
                if ($coordinates_field && is_array($coordinates_field) && count($coordinates_field) === 2) {
                    $coordinates = $coordinates_field;
                    error_log('[poisk-kvartiry-filter] Property ' . $post_id . ' - coordinates from field coordinates: ' . print_r($coordinates, true));
                } else {
                    // Способ 2: Отдельные поля latitude и longitude
                    $lat = get_field('latitude', $post_id);
                    $lng = get_field('longitude', $post_id);
                    if (!empty($lat) && !empty($lng) && is_numeric($lat) && is_numeric($lng)) {
                        $coordinates = [floatval($lat), floatval($lng)];
                        error_log('[poisk-kvartiry-filter] Property ' . $post_id . ' - coordinates from lat/lng fields: ' . print_r($coordinates, true));
                    }
                }

                // Если координат нет, генерируем случайные вокруг Москвы (как в developer-filters)
                if (!$coordinates) {
                    $base_lat = 55.7539;
                    $base_lng = 37.6208;
                    // Используем ID поста для генерации уникального смещения
                    $offset_lat = ((($post_id % 200) - 100) / 1000); // ±0.1 градуса
                    $offset_lng = (((($post_id * 3) % 200) - 100) / 1000); // ±0.1 градуса
                    $coordinates = [$base_lat + $offset_lat, $base_lng + $offset_lng];
                    error_log('[poisk-kvartiry-filter] Property ' . $post_id . ' - generated coordinates: ' . print_r($coordinates, true));
                }

                // Добавляем координаты в данные
                $property_data['latitude'] = $coordinates[0];
                $property_data['longitude'] = $coordinates[1];
                $property_data['coordinates'] = $coordinates;

                // Добавляем в массив (теперь всегда есть координаты)
                $properties[] = $property_data;
                error_log('[poisk-kvartiry-filter] Property ' . $post_id . ' added to results with coordinates: ' . $coordinates[0] . ', ' . $coordinates[1]);
            }
        }

        wp_reset_postdata();

        error_log('[poisk-kvartiry-filter] Sending ' . count($properties) . ' properties with coordinates out of ' . $query->found_posts . ' total');
        wp_send_json_success([
            'properties' => $properties,
            'total' => $query->found_posts,
        ]);

    } catch (Exception $e) {
        error_log('[poisk-kvartiry-filter] Error in nedv_poisk_kvartiry_get_map_properties: ' . $e->getMessage());
        error_log('[poisk-kvartiry-filter] Error trace: ' . $e->getTraceAsString());
        wp_send_json_error(['message' => 'Произошла ошибка при загрузке объектов.']);
    }
}

/**
 * Подсчет количества объектов
 */
function nedv_poisk_kvartiry_count_properties()
{
    error_log('[poisk-kvartiry-filter] nedv_poisk_kvartiry_count_properties called');

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_kvartiry_ajax_nonce')) {
        error_log('[poisk-kvartiry-filter] Nonce verification failed in count_properties');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Очистка и валидация параметров
    $metro = sanitize_text_field($_POST['poisk-kvartiry-metro'] ?? $_POST['metro'] ?? '');
    $property_type = sanitize_text_field($_POST['poisk-kvartiry-property_type'] ?? $_POST['property_type'] ?? '');
    $rooms = sanitize_text_field($_POST['poisk-kvartiry-rooms'] ?? $_POST['rooms'] ?? '');
    $price_range = sanitize_text_field($_POST['poisk-kvartiry-price'] ?? $_POST['price'] ?? '');
    $search = sanitize_text_field($_POST['poisk-kvartiry-search'] ?? $_POST['search'] ?? '');
    $features = sanitize_text_field($_POST['poisk-kvartiry-features'] ?? $_POST['features'] ?? '');

    // Поддержка area_from, area_to, price_from, price_to (для совместимости с другими фильтрами)
    $area_from = intval(str_replace(' ', '', $_POST['area_from'] ?? $_POST['poisk-kvartiry-area_from'] ?? '0'));
    $area_to = intval(str_replace(' ', '', $_POST['area_to'] ?? $_POST['poisk-kvartiry-area_to'] ?? '0'));
    $price_from = intval(str_replace(' ', '', $_POST['price_from'] ?? $_POST['poisk-kvartiry-price_from'] ?? '0'));
    $price_to = intval(str_replace(' ', '', $_POST['price_to'] ?? $_POST['poisk-kvartiry-price_to'] ?? '0'));

    // Парсим ценовой диапазон из price_range (формат "min-max")
    $price_min = 0;
    $price_max = 0;
    if (!empty($price_range) && strpos($price_range, '-') !== false) {
        list($price_min, $price_max) = explode('-', $price_range);
        $price_min = intval($price_min);
        $price_max = intval($price_max);
    }

    // Если price_from и price_to переданы отдельно, используем их (приоритет над price_range)
    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0) {
            $price_min = $price_from;
        }
        if ($price_to > 0) {
            $price_max = $price_to;
        }
    }

    // Построение WP_Query (только для подсчета)
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => 1, // Минимум для подсчета
        'tax_query' => [],
        'meta_query' => []
    ];

    // Фильтр по типу недвижимости (таксономия)
    if (!empty($property_type)) {
        // Проверяем, является ли это родительским термином (gorodskaya-nedvizhimost или zagorodnaya-nedvizhimost)
        $term = get_term_by('slug', $property_type, 'property_type');
        $is_parent_term = false;

        if ($term && !is_wp_error($term)) {
            // Проверяем, является ли это родительским термином (имеет дочерние термины)
            $children = get_term_children($term->term_id, 'property_type');
            $is_parent_term = !empty($children) && !is_wp_error($children);
        }

        if ($is_parent_term) {
            // Для родительского термина включаем все дочерние термины
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $term->term_id,
                'include_children' => true
            ];
        } else {
            // Для обычного термина используем slug
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => $property_type
            ];
        }
    }
    // Если тип не выбран, не добавляем фильтр - показываем все объекты

    // Фильтр по комнатам (используем rooms для совместимости с другими фильтрами)
    if (!empty($rooms)) {
        // Поддержка формата "1,2,3" (несколько значений через запятую)
        if (strpos($rooms, ',') !== false) {
            $rooms_array = array_map('trim', explode(',', $rooms));
            $rooms_meta_query = ['relation' => 'OR'];
            foreach ($rooms_array as $room) {
                if ($room === '1') {
                    // Для "1" ищем как "studio" или "1"
                    $rooms_meta_query[] = [
                        'key' => 'rooms',
                        'value' => array('studio', '1'),
                        'compare' => 'IN',
                    ];
                } else {
                    $rooms_meta_query[] = [
                        'key' => 'rooms',
                        'value' => $room,
                        'compare' => '=',
                        'type' => 'CHAR',
                    ];
                }
            }
            $args['meta_query'][] = $rooms_meta_query;
        } else {
            // Одно значение
            if ($rooms === '1') {
                // Для "1" ищем как "studio" или "1"
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => array('studio', '1'),
                    'compare' => 'IN',
                ];
            } elseif ($rooms === 'free') {
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => '0',
                    'compare' => '=',
                ];
            } else {
                $args['meta_query'][] = [
                    'key' => 'rooms',
                    'value' => intval($rooms),
                    'compare' => '=',
                    'type' => 'CHAR',
                ];
            }
        }
    }

    // Фильтр по площади
    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => [$area_from, $area_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC',
            ];
        } elseif ($area_from > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_from,
                'compare' => '>=',
                'type' => 'NUMERIC',
            ];
        } elseif ($area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_to,
                'compare' => '<=',
                'type' => 'NUMERIC',
            ];
        }
    }

    // Фильтр по цене
    if ($price_min > 0 && $price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => [$price_min, $price_max],
            'compare' => 'BETWEEN',
            'type' => 'NUMERIC',
        ];
    } elseif ($price_min > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => $price_min,
            'compare' => '>=',
            'type' => 'NUMERIC',
        ];
    } elseif ($price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => $price_max,
            'compare' => '<=',
            'type' => 'NUMERIC',
        ];
    }

    // Фильтр по характеристикам (features) - таксономия property_feature
    if (!empty($features)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_feature',
            'field' => 'slug',
            'terms' => $features,
        ];
    }

    // Поиск
    if (!empty($search)) {
        $args['s'] = $search;
    }

    // Если есть несколько tax_query, добавляем relation
    if (count($args['tax_query']) > 1) {
        $args['tax_query']['relation'] = 'AND';
    }

    // Если есть несколько meta_query, добавляем relation
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    // Выполнение запроса
    error_log('[poisk-kvartiry-filter] Count query args: ' . print_r($args, true));
    $query = new WP_Query($args);
    $total = $query->found_posts;
    wp_reset_postdata();

    error_log('[poisk-kvartiry-filter] Count result: ' . $total);
    wp_send_json_success([
        'total' => $total
    ]);
}

// Регистрация AJAX обработчиков
/**
 * Получение названия термина по slug
 */
function nedv_poisk_kvartiry_get_term_name()
{
    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_kvartiry_ajax_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    $slug = sanitize_text_field($_POST['slug'] ?? '');
    if (empty($slug)) {
        wp_send_json_error(['message' => 'Slug не указан']);
        return;
    }

    $term = get_term_by('slug', $slug, 'property_type');
    if ($term && !is_wp_error($term)) {
        wp_send_json_success([
            'name' => $term->name,
            'slug' => $term->slug
        ]);
    } else {
        wp_send_json_error(['message' => 'Термин не найден']);
    }
}

add_action('wp_ajax_nedv_poisk_kvartiry_get_filter_data', 'nedv_poisk_kvartiry_get_filter_data');
add_action('wp_ajax_nopriv_nedv_poisk_kvartiry_get_filter_data', 'nedv_poisk_kvartiry_get_filter_data');

add_action('wp_ajax_nedv_poisk_kvartiry_get_map_properties', 'nedv_poisk_kvartiry_get_map_properties');
add_action('wp_ajax_nopriv_nedv_poisk_kvartiry_get_map_properties', 'nedv_poisk_kvartiry_get_map_properties');

add_action('wp_ajax_nedv_poisk_kvartiry_count_properties', 'nedv_poisk_kvartiry_count_properties');
add_action('wp_ajax_nopriv_nedv_poisk_kvartiry_count_properties', 'nedv_poisk_kvartiry_count_properties');

add_action('wp_ajax_nedv_poisk_kvartiry_get_term_name', 'nedv_poisk_kvartiry_get_term_name');
add_action('wp_ajax_nopriv_nedv_poisk_kvartiry_get_term_name', 'nedv_poisk_kvartiry_get_term_name');


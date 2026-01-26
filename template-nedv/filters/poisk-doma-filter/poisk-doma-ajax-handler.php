<?php
/**
 * AJAX обработчик для фильтра поиска домов на карте (poisk-doma-filter)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получение данных фильтра поиска домов на карте
 */
function nedv_poisk_doma_get_filter_data()
{
    error_log('[poisk-doma-filter] nedv_poisk_doma_get_filter_data called');

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_doma_ajax_nonce')) {
        error_log('[poisk-doma-filter] Nonce verification failed');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    global $wpdb;

    $response = [
        'property_types' => [],
        'floors' => [],
        'total_properties' => 0
    ];

    // Получаем типы недвижимости для загородной недвижимости (термин 21 и его дочерние)
    $parent_term_id = 21;
    $parent_term = get_term($parent_term_id, 'property_type');

    if ($parent_term && !is_wp_error($parent_term)) {
        // Получаем все дочерние термины (включая вложенные)
        $child_terms = get_term_children($parent_term_id, 'property_type');

        // Формируем массив ID всех терминов: родительский + все дочерние
        $term_ids = [$parent_term_id];
        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $term_ids = array_merge($term_ids, $child_terms);
        }

        // Получаем типы недвижимости по ID терминов
        $property_types_query = "
            SELECT DISTINCT t.term_id, t.slug, t.name, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->terms} t
            INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
            WHERE tt.taxonomy = 'property_type'
            AND p.post_type = 'property'
            AND p.post_status = 'publish'
            AND t.term_id IN (" . implode(',', array_map('intval', $term_ids)) . ")
            GROUP BY t.term_id, t.slug, t.name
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
    } else {
        // Fallback: используем slug если термин не найден
        $property_types_query = "
            SELECT DISTINCT t.slug, t.name, COUNT(DISTINCT p.ID) as count
            FROM {$wpdb->terms} t
            INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
            INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
            INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
            WHERE tt.taxonomy = 'property_type'
            AND p.post_type = 'property'
            AND p.post_status = 'publish'
            AND t.slug IN ('doma', 'taunhausy', 'poselki', 'usadby')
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
    }

    // Получаем опции этажей для термина 21 и его дочерних
    $parent_term_id = 21;
    $parent_term = get_term($parent_term_id, 'property_type');

    $term_ids_for_floors = [];
    if ($parent_term && !is_wp_error($parent_term)) {
        $child_terms = get_term_children($parent_term_id, 'property_type');
        $term_ids_for_floors = [$parent_term_id];
        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $term_ids_for_floors = array_merge($term_ids_for_floors, $child_terms);
        }
    } else {
        // Fallback: получаем по slug
        $term_ids_for_floors = [];
    }

    $floors_query = "
        SELECT DISTINCT pm.meta_value as floor_value, COUNT(DISTINCT p.ID) as count
        FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
        INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
        INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
        WHERE pm.meta_key = 'floors'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        AND pm.meta_value != ''
        AND tt.taxonomy = 'property_type'
        " . (!empty($term_ids_for_floors) ? "AND t.term_id IN (" . implode(',', array_map('intval', $term_ids_for_floors)) . ")" : "AND t.slug IN ('doma', 'taunhausy', 'poselki', 'usadby')") . "
        GROUP BY pm.meta_value
        ORDER BY CAST(pm.meta_value AS UNSIGNED)
    ";
    $floors_results = $wpdb->get_results($floors_query);
    foreach ($floors_results as $floor) {
        $floor_num = intval($floor->floor_value);
        if ($floor_num > 0) {
            $response['floors'][] = [
                'value' => (string) $floor_num,
                'label' => $floor_num . ' этажа',
                'count' => $floor->count
            ];
        }
    }

    // Получаем общее количество объектов для термина 21 и его дочерних
    $parent_term_id = 21;
    $parent_term = get_term($parent_term_id, 'property_type');

    $term_ids_for_total = [];
    if ($parent_term && !is_wp_error($parent_term)) {
        $child_terms = get_term_children($parent_term_id, 'property_type');
        $term_ids_for_total = [$parent_term_id];
        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $term_ids_for_total = array_merge($term_ids_for_total, $child_terms);
        }
    }

    $total_query = "
        SELECT COUNT(DISTINCT p.ID) as total
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
        INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
        INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
        WHERE p.post_type = 'property'
        AND p.post_status = 'publish'
        AND tt.taxonomy = 'property_type'
        " . (!empty($term_ids_for_total) ? "AND t.term_id IN (" . implode(',', array_map('intval', $term_ids_for_total)) . ")" : "AND t.slug IN ('doma', 'taunhausy', 'poselki', 'usadby')") . "
    ";
    $total_result = $wpdb->get_row($total_query);
    $response['total_properties'] = $total_result ? $total_result->total : 0;

    error_log('[poisk-doma-filter] Sending filter data response. Property types: ' . count($response['property_types']) . ', Floors: ' . count($response['floors']) . ', Total: ' . $response['total_properties']);
    wp_send_json_success($response);
}

/**
 * Получение объектов недвижимости для карты
 */
function nedv_poisk_doma_get_map_properties()
{
    error_log('[poisk-doma-filter] nedv_poisk_doma_get_map_properties called');

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_doma_ajax_nonce')) {
        error_log('[poisk-doma-filter] Nonce verification failed');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Очистка и валидация параметров
    // Сначала проверяем POST, затем GET (для поддержки параметров из URL)
    $metro = sanitize_text_field($_POST['poisk-doma-metro'] ?? $_POST['metro'] ?? $_GET['metro'] ?? '');
    $property_type_raw = sanitize_text_field($_POST['poisk-doma-property_type'] ?? $_POST['property_type'] ?? $_GET['property_type'] ?? '');
    $floors = sanitize_text_field($_POST['poisk-doma-floors'] ?? $_POST['floors'] ?? $_GET['floors'] ?? '');
    $territory = sanitize_text_field($_POST['poisk-doma-territory'] ?? $_POST['territory'] ?? $_GET['territory'] ?? '');
    $price_range = sanitize_text_field($_POST['poisk-doma-price'] ?? $_POST['price'] ?? $_GET['price'] ?? '');
    $search = sanitize_text_field($_POST['poisk-doma-search'] ?? $_POST['search'] ?? $_GET['search'] ?? '');
    $features = sanitize_text_field($_POST['poisk-doma-features'] ?? $_POST['features'] ?? $_GET['features'] ?? '');

    // Нормализация property_type: если передан составной slug (например, taunhausy-zagorodnaya-nedvizhimost),
    // извлекаем правильный slug термина
    $property_type = '';
    if (!empty($property_type_raw)) {
        // Сначала проверяем, существует ли термин с таким slug
        $term = get_term_by('slug', $property_type_raw, 'property_type');

        if ($term && !is_wp_error($term)) {
            // Термин найден, используем его slug
            $property_type = $term->slug;
        } else {
            // Термин не найден, пытаемся извлечь правильный slug
            // Получаем дочерние термины родителя zagorodnaya-nedvizhimost динамически
            $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');
            $possible_slugs = [];

            if ($parent_term && !is_wp_error($parent_term)) {
                // Получаем прямые дочерние термины (только первого уровня)
                $child_terms = get_terms([
                    'taxonomy' => 'property_type',
                    'parent' => $parent_term->term_id,
                    'hide_empty' => false,
                ]);

                if (!is_wp_error($child_terms) && !empty($child_terms)) {
                    foreach ($child_terms as $child_term) {
                        $possible_slugs[] = $child_term->slug;
                    }
                }

                error_log('[poisk-doma-filter] Получены дочерние термины zagorodnaya-nedvizhimost: ' . implode(', ', $possible_slugs));
            } else {
                // Fallback: если не удалось найти родителя по slug, используем ID 21
                $parent_term_id = 21;
                $parent_term = get_term($parent_term_id, 'property_type');

                if ($parent_term && !is_wp_error($parent_term)) {
                    $child_terms = get_terms([
                        'taxonomy' => 'property_type',
                        'parent' => $parent_term_id,
                        'hide_empty' => false,
                    ]);

                    if (!is_wp_error($child_terms) && !empty($child_terms)) {
                        foreach ($child_terms as $child_term) {
                            $possible_slugs[] = $child_term->slug;
                        }
                    }
                }
            }

            // Если не удалось получить дочерние термины, используем fallback список
            if (empty($possible_slugs)) {
                $possible_slugs = ['taunhausy', 'doma', 'poselki', 'usadby'];
                error_log('[poisk-doma-filter] Используется fallback список slug\'ов');
            }

            // Проверяем, начинается ли значение с одного из известных slug'ов
            foreach ($possible_slugs as $slug) {
                if (strpos($property_type_raw, $slug) === 0) {
                    $term = get_term_by('slug', $slug, 'property_type');
                    if ($term && !is_wp_error($term)) {
                        $property_type = $slug;
                        error_log('[poisk-doma-filter] Нормализован property_type: ' . $property_type_raw . ' -> ' . $property_type);
                        break;
                    }
                }
            }

            // Если не нашли, пробуем разбить по дефису и взять первую часть
            if (empty($property_type) && strpos($property_type_raw, '-') !== false) {
                $parts = explode('-', $property_type_raw);
                $first_part = $parts[0];
                $term = get_term_by('slug', $first_part, 'property_type');
                if ($term && !is_wp_error($term)) {
                    $property_type = $first_part;
                    error_log('[poisk-doma-filter] Нормализован property_type (извлечена первая часть): ' . $property_type_raw . ' -> ' . $property_type);
                }
            }

            // Если все еще не нашли, используем исходное значение (на случай, если это правильный slug)
            if (empty($property_type)) {
                $property_type = $property_type_raw;
            }
        }
    }

    error_log('[poisk-doma-filter] Parsed filters - metro: ' . $metro . ', property_type: ' . $property_type . ' (raw: ' . $property_type_raw . '), floors: ' . $floors . ', territory: ' . $territory . ', price_range: ' . $price_range . ', search: ' . $search);

    // Парсим ценовой диапазон
    $price_min = 0;
    $price_max = 0;

    // Проверяем, есть ли price_min и price_max в GET (из URL параметров)
    if (isset($_GET['price_min']) || isset($_GET['price_max'])) {
        $price_min = isset($_GET['price_min']) ? intval(str_replace(' ', '', $_GET['price_min'])) : 0;
        $price_max = isset($_GET['price_max']) ? intval(str_replace(' ', '', $_GET['price_max'])) : 999999999;
    } elseif (!empty($price_range) && strpos($price_range, '-') !== false) {
        // Если price_range передан в формате "min-max"
        list($price_min, $price_max) = explode('-', $price_range);
        $price_min = intval($price_min);
        $price_max = intval($price_max);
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
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type
        ];
    } else {
        // Если тип не выбран, получаем все термины, которые являются дочерними для термина с ID=21 (или сам термин 21)
        $parent_term_id = 21; // ID родительского термина для загородной недвижимости
        $parent_term = get_term($parent_term_id, 'property_type');

        if ($parent_term && !is_wp_error($parent_term)) {
            // Получаем все дочерние термины (включая вложенные)
            $child_terms = get_term_children($parent_term_id, 'property_type');

            // Формируем массив ID всех терминов: родительский + все дочерние
            $term_ids = [$parent_term_id];
            if (!is_wp_error($child_terms) && !empty($child_terms)) {
                $term_ids = array_merge($term_ids, $child_terms);
            }

            error_log('[poisk-doma-filter] Parent term ID: ' . $parent_term_id . ', Child terms: ' . print_r($term_ids, true));

            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $term_ids,
            ];
        } else {
            // Fallback на slug, если термин не найден
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => ['doma', 'taunhausy', 'poselki', 'usadby'],
            ];
        }
    }

    // Фильтр по этажам
    if (!empty($floors)) {
        $args['meta_query'][] = [
            'key' => 'floors',
            'value' => $floors,
            'compare' => '=',
            'type' => 'CHAR',
        ];
    }

    // Фильтр по территории
    if (!empty($territory)) {
        // Территория может быть в разных полях, проверяем common_areas или territory
        $args['meta_query'][] = [
            'key' => 'territory',
            'value' => $territory,
            'compare' => 'LIKE',
            'type' => 'CHAR',
        ];
    }

    // Фильтр по цене
    if ($price_min > 0 && $price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => [$price_min, $price_max],
            'compare' => 'BETWEEN',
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

    // Фильтр по метро (через мета-поле metro)
    if (!empty($metro) && $metro !== 'Неважно') {
        // Для домов метро обычно не актуально, но оставим логику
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
        error_log('[poisk-doma-filter] WP_Query args: ' . print_r($args, true));
        $query = new WP_Query($args);

        error_log('[poisk-doma-filter] Query found posts: ' . $query->found_posts);
        error_log('[poisk-doma-filter] Query post count: ' . $query->post_count);

        $properties = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                // Получаем все данные для карточки домов (как в doma-filter)
                $price = get_field('price');
                $old_price = get_field('old_price');
                $area = get_field('area');
                $land_area = get_field('land_area');
                $property_type_field = get_field('property_type');
                $finishing_field = get_field('finishing');
                $furnished = get_field('furnished');
                $address = get_field('address');
                $distance_from_mkad = get_field('distance_from_mkad');
                $metro_field = get_field('metro');
                $developer_id = get_field('developer');

                // Обрабатываем метро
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
                if ($developer_id) {
                    $developer_name = get_the_title($developer_id);
                    $developer_url = get_permalink($developer_id);
                    $developer_logo = get_field('developer_logo', $developer_id);
                }

                $property_data = [
                    'id' => $post_id,
                    'title' => get_the_title(),
                    'permalink' => get_permalink(),
                    'price' => $price,
                    'old_price' => $old_price,
                    'area' => $area,
                    'land_area' => $land_area,
                    'property_type' => $property_type_field,
                    'finishing' => $finishing_field,
                    'furnished' => $furnished,
                    'address' => $address,
                    'distance_from_mkad' => $distance_from_mkad,
                    'metro' => $metro_text,
                    'developer' => $developer_id ? $developer_id : '',
                    'developer_name' => $developer_name,
                    'developer_url' => $developer_url,
                    'developer_logo' => $developer_logo,
                    'excerpt' => get_the_excerpt(),
                    'thumbnail' => get_the_post_thumbnail_url($post_id, 'medium'),
                ];

                // Пытаемся получить координаты разными способами
                $coordinates = null;

                // Способ 1: Поле coordinates (может быть массивом)
                $coordinates_field = get_field('coordinates', $post_id);
                if ($coordinates_field && is_array($coordinates_field) && count($coordinates_field) === 2) {
                    $coordinates = $coordinates_field;
                    error_log('[poisk-doma-filter] Property ' . $post_id . ' - coordinates from field coordinates: ' . print_r($coordinates, true));
                } else {
                    // Способ 2: Отдельные поля latitude и longitude
                    $lat = get_field('latitude', $post_id);
                    $lng = get_field('longitude', $post_id);
                    if (!empty($lat) && !empty($lng) && is_numeric($lat) && is_numeric($lng)) {
                        $coordinates = [floatval($lat), floatval($lng)];
                        error_log('[poisk-doma-filter] Property ' . $post_id . ' - coordinates from lat/lng fields: ' . print_r($coordinates, true));
                    }
                }

                // Если координат нет, генерируем случайные вокруг Москвы
                if (!$coordinates) {
                    $base_lat = 55.7539;
                    $base_lng = 37.6208;
                    // Используем ID поста для генерации уникального смещения
                    $offset_lat = ((($post_id % 200) - 100) / 1000); // ±0.1 градуса
                    $offset_lng = (((($post_id * 3) % 200) - 100) / 1000); // ±0.1 градуса
                    $coordinates = [$base_lat + $offset_lat, $base_lng + $offset_lng];
                    error_log('[poisk-doma-filter] Property ' . $post_id . ' - generated coordinates: ' . print_r($coordinates, true));
                }

                // Добавляем координаты в данные
                $property_data['latitude'] = $coordinates[0];
                $property_data['longitude'] = $coordinates[1];
                $property_data['coordinates'] = $coordinates;

                // Добавляем в массив (теперь всегда есть координаты)
                $properties[] = $property_data;
                error_log('[poisk-doma-filter] Property ' . $post_id . ' added to results with coordinates: ' . $coordinates[0] . ', ' . $coordinates[1]);
            }
        }

        wp_reset_postdata();

        error_log('[poisk-doma-filter] Sending ' . count($properties) . ' properties with coordinates out of ' . $query->found_posts . ' total');
        wp_send_json_success([
            'properties' => $properties,
            'total' => $query->found_posts,
        ]);

    } catch (Exception $e) {
        error_log('[poisk-doma-filter] Error in nedv_poisk_doma_get_map_properties: ' . $e->getMessage());
        error_log('[poisk-doma-filter] Error trace: ' . $e->getTraceAsString());
        wp_send_json_error(['message' => 'Произошла ошибка при загрузке объектов.']);
    }
}

/**
 * Подсчет количества объектов
 */
function nedv_poisk_doma_count_properties()
{
    error_log('[poisk-doma-filter] nedv_poisk_doma_count_properties called');

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_poisk_doma_ajax_nonce')) {
        error_log('[poisk-doma-filter] Nonce verification failed in count_properties');
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Очистка и валидация параметров
    $metro = sanitize_text_field($_POST['poisk-doma-metro'] ?? $_POST['metro'] ?? '');
    $property_type = sanitize_text_field($_POST['poisk-doma-property_type'] ?? $_POST['property_type'] ?? '');
    $floors = sanitize_text_field($_POST['poisk-doma-floors'] ?? $_POST['floors'] ?? '');
    $territory = sanitize_text_field($_POST['poisk-doma-territory'] ?? $_POST['territory'] ?? '');
    $price_range = sanitize_text_field($_POST['poisk-doma-price'] ?? $_POST['price'] ?? '');
    $search = sanitize_text_field($_POST['poisk-doma-search'] ?? $_POST['search'] ?? '');
    $features = sanitize_text_field($_POST['poisk-doma-features'] ?? $_POST['features'] ?? '');

    // Парсим ценовой диапазон
    $price_min = 0;
    $price_max = 0;
    if (!empty($price_range) && strpos($price_range, '-') !== false) {
        list($price_min, $price_max) = explode('-', $price_range);
        $price_min = intval($price_min);
        $price_max = intval($price_max);
    }

    // Построение WP_Query
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => 1, // Только для подсчета
        'tax_query' => [],
        'meta_query' => []
    ];

    // Фильтр по типу недвижимости
    if (!empty($property_type)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type
        ];
    } else {
        // Если тип не выбран, получаем все термины, которые являются дочерними для термина с ID=21 (или сам термин 21)
        $parent_term_id = 21; // ID родительского термина для загородной недвижимости
        $parent_term = get_term($parent_term_id, 'property_type');

        if ($parent_term && !is_wp_error($parent_term)) {
            // Получаем все дочерние термины (включая вложенные)
            $child_terms = get_term_children($parent_term_id, 'property_type');

            // Формируем массив ID всех терминов: родительский + все дочерние
            $term_ids = [$parent_term_id];
            if (!is_wp_error($child_terms) && !empty($child_terms)) {
                $term_ids = array_merge($term_ids, $child_terms);
            }

            error_log('[poisk-doma-filter] Count query - Parent term ID: ' . $parent_term_id . ', Child terms: ' . print_r($term_ids, true));

            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $term_ids,
            ];
        } else {
            // Fallback на slug, если термин не найден
            $args['tax_query'][] = [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => ['doma', 'taunhausy', 'poselki', 'usadby'],
            ];
        }
    }

    // Фильтр по этажам
    if (!empty($floors)) {
        $args['meta_query'][] = [
            'key' => 'floors',
            'value' => $floors,
            'compare' => '=',
            'type' => 'CHAR',
        ];
    }

    // Фильтр по территории
    if (!empty($territory)) {
        $args['meta_query'][] = [
            'key' => 'territory',
            'value' => $territory,
            'compare' => 'LIKE',
            'type' => 'CHAR',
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

    // Фильтр по цене
    if ($price_min > 0 && $price_max > 0) {
        $args['meta_query'][] = [
            'key' => 'price',
            'value' => [$price_min, $price_max],
            'compare' => 'BETWEEN',
            'type' => 'NUMERIC',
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
    error_log('[poisk-doma-filter] Count query args: ' . print_r($args, true));
    $query = new WP_Query($args);
    $total = $query->found_posts;
    wp_reset_postdata();

    error_log('[poisk-doma-filter] Count result: ' . $total);
    wp_send_json_success([
        'total' => $total
    ]);
}

// Регистрация AJAX обработчиков
add_action('wp_ajax_nedv_poisk_doma_get_filter_data', 'nedv_poisk_doma_get_filter_data');
add_action('wp_ajax_nopriv_nedv_poisk_doma_get_filter_data', 'nedv_poisk_doma_get_filter_data');

add_action('wp_ajax_nedv_poisk_doma_get_map_properties', 'nedv_poisk_doma_get_map_properties');
add_action('wp_ajax_nopriv_nedv_poisk_doma_get_map_properties', 'nedv_poisk_doma_get_map_properties');

add_action('wp_ajax_nedv_poisk_doma_count_properties', 'nedv_poisk_doma_count_properties');
add_action('wp_ajax_nopriv_nedv_poisk_doma_count_properties', 'nedv_poisk_doma_count_properties');


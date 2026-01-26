<?php
/**
 * AJAX обработчик для фильтра главной страницы
 * Генерирует HTML карточек недвижимости
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Генерация HTML карточек недвижимости
 */
function nedv_filter_home_generate_cards()
{
    error_log('nedv_filter_home_generate_cards - RAW POST data: ' . print_r($_POST, true));

    $property_type = sanitize_text_field($_POST['property_type'] ?? '');
    // Обработка массива rooms
    $rooms = [];
    if (isset($_POST['rooms'])) {
        if (is_array($_POST['rooms'])) {
            $rooms = array_map('sanitize_text_field', $_POST['rooms']);
            $rooms = array_filter($rooms); // Убираем пустые значения
        } else {
            $rooms_value = sanitize_text_field($_POST['rooms']);
            if (!empty($rooms_value)) {
                $rooms = [$rooms_value];
            }
        }
    }
    $area_from = intval(str_replace(' ', '', $_POST['area_from'] ?? '0'));
    $area_to = intval(str_replace(' ', '', $_POST['area_to'] ?? '0'));
    $finishing = sanitize_text_field($_POST['finishing'] ?? '');
    $price_from = intval(str_replace(' ', '', $_POST['price_from'] ?? '0'));
    $price_to = intval(str_replace(' ', '', $_POST['price_to'] ?? '0'));
    $search = sanitize_text_field($_POST['search'] ?? '');
    $per_page = intval($_POST['per_page'] ?? 6);
    if ($per_page <= 0) {
        $per_page = 6;
    }
    $page = intval($_POST['page'] ?? 1);
    if ($page <= 0) {
        $page = 1;
    }

    error_log('nedv_filter_home_generate_cards - Parsed values:');
    error_log('  property_type: "' . $property_type . '"');
    error_log('  rooms: ' . json_encode($rooms));
    error_log('  area_from: ' . $area_from);
    error_log('  area_to: ' . $area_to);
    error_log('  finishing: "' . $finishing . '"');
    error_log('  price_from: ' . $price_from);
    error_log('  price_to: ' . $price_to);
    error_log('  search: "' . $search . '"');

    // Проверка nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'nedv_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Формируем запрос
    $args = [
        'post_type' => 'property',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'post_status' => 'publish',
        'meta_query' => []
    ];

    // Фильтр по типу недвижимости (используем таксономию, а не мета-поле)
    if (!empty($property_type)) {
        error_log('nedv_filter_home_generate_cards - Adding property_type taxonomy filter: "' . $property_type . '"');
        $args['tax_query'] = [
            [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => $property_type,
                'operator' => 'IN'
            ]
        ];
    } else {
        error_log('nedv_filter_home_generate_cards - property_type is empty, skipping filter');
    }

    // Фильтр по количеству комнат (поддержка множественного выбора)
    if (!empty($rooms) && is_array($rooms)) {
        error_log('nedv_filter_home_generate_cards - Adding rooms filter: ' . json_encode($rooms));
        if (count($rooms) === 1) {
            // Одно значение
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms[0],
                'compare' => '=',
                'type' => 'NUMERIC'
            ];
        } else {
            // Несколько значений - используем OR
            $rooms_conditions = [];
            foreach ($rooms as $room) {
                $rooms_conditions[] = [
                    'key' => 'rooms',
                    'value' => $room,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ];
            }
            $args['meta_query'][] = array_merge(
                ['relation' => 'OR'],
                $rooms_conditions
            );
        }
    } else {
        error_log('nedv_filter_home_generate_cards - rooms is empty, skipping filter');
    }

    // Фильтр по площади
    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => [$area_from, $area_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif ($area_from > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_from,
                'compare' => '>=',
                'type' => 'NUMERIC'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_to,
                'compare' => '<=',
                'type' => 'NUMERIC'
            ];
        }
    }

    // Фильтр по отделке
    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '='
        ];
    }

    // Фильтр по цене
    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0 && $price_to > 0) {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => [$price_from, $price_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif ($price_from > 0) {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => $price_from,
                'compare' => '>=',
                'type' => 'NUMERIC'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => $price_to,
                'compare' => '<=',
                'type' => 'NUMERIC'
            ];
        }
    }

    // Поиск по тексту
    if (!empty($search)) {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => 'address',
                'value' => $search,
                'compare' => 'LIKE'
            ],
            [
                'key' => 'building',
                'value' => $search,
                'compare' => 'LIKE'
            ],
            [
                'key' => 'property_id',
                'value' => $search,
                'compare' => 'LIKE'
            ]
        ];
    }

    try {
        // Выполняем запрос
        $query = new WP_Query($args);
        $total = $query->found_posts;
        $returned = $query->post_count;
        $max_pages = max(1, intval($query->max_num_pages));

        // Генерируем HTML карточек
        $html_cards = '';

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $html_cards .= nedv_generate_property_card();
            }
            wp_reset_postdata();
        } else {
            $html_cards = '<div class="no-content"><h2>Объекты не найдены</h2><p>Попробуйте изменить параметры фильтра.</p></div>';
        }

        $response = [
            'total' => number_format($total, 0, '.', ' '),
            'returned' => $returned,
            'page' => $page,
            'max_pages' => $max_pages,
            'html' => $html_cards
        ];

        wp_send_json_success($response);
    } catch (Exception $e) {
        wp_send_json_error([
            'message' => 'Произошла ошибка при выполнении поиска: ' . $e->getMessage()
        ]);
    }
}
add_action('wp_ajax_nedv_filter_properties', 'nedv_filter_home_generate_cards');
add_action('wp_ajax_nopriv_nedv_filter_properties', 'nedv_filter_home_generate_cards');

/**
 * Подсчет количества записей без генерации HTML (для обновления кнопки)
 */
function nedv_filter_home_count_properties()
{
    error_log('nedv_filter_home_count_properties - RAW POST data: ' . print_r($_POST, true));

    $property_type = sanitize_text_field($_POST['property_type'] ?? '');
    // Обработка массива rooms
    $rooms = [];
    if (isset($_POST['rooms'])) {
        if (is_array($_POST['rooms'])) {
            $rooms = array_map('sanitize_text_field', $_POST['rooms']);
            $rooms = array_filter($rooms); // Убираем пустые значения
        } else {
            $rooms_value = sanitize_text_field($_POST['rooms']);
            if (!empty($rooms_value)) {
                $rooms = [$rooms_value];
            }
        }
    }
    $area_from = intval(str_replace(' ', '', $_POST['area_from'] ?? '0'));
    $area_to = intval(str_replace(' ', '', $_POST['area_to'] ?? '0'));
    $finishing = sanitize_text_field($_POST['finishing'] ?? '');
    $price_from = intval(str_replace(' ', '', $_POST['price_from'] ?? '0'));
    $price_to = intval(str_replace(' ', '', $_POST['price_to'] ?? '0'));
    $search = sanitize_text_field($_POST['search'] ?? '');

    error_log('nedv_filter_home_count_properties - Parsed values:');
    error_log('  property_type: "' . $property_type . '" (raw: "' . ($_POST['property_type'] ?? '') . '")');
    error_log('  rooms: ' . json_encode($rooms));
    error_log('  area_from: ' . $area_from);
    error_log('  area_to: ' . $area_to);
    error_log('  finishing: "' . $finishing . '"');
    error_log('  price_from: ' . $price_from);
    error_log('  price_to: ' . $price_to);
    error_log('  search: "' . $search . '"');

    // Проверка nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'nedv_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Формируем запрос (только для подсчета)
    $args = [
        'post_type' => 'property',
        'posts_per_page' => 1, // Минимум для подсчета
        'post_status' => 'publish',
        'meta_query' => []
    ];

    // Фильтр по типу недвижимости (используем таксономию, а не мета-поле)
    if (!empty($property_type)) {
        error_log('nedv_filter_home_count_properties - Adding property_type taxonomy filter: "' . $property_type . '"');
        $args['tax_query'] = [
            [
                'taxonomy' => 'property_type',
                'field' => 'slug',
                'terms' => $property_type,
                'operator' => 'IN'
            ]
        ];
    } else {
        error_log('nedv_filter_home_count_properties - property_type is empty, skipping filter');
    }

    // Фильтр по количеству комнат (поддержка множественного выбора)
    if (!empty($rooms) && is_array($rooms)) {
        error_log('nedv_filter_home_count_properties - Adding rooms filter: ' . json_encode($rooms));
        if (count($rooms) === 1) {
            // Одно значение
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms[0],
                'compare' => '=',
                'type' => 'NUMERIC'
            ];
        } else {
            // Несколько значений - используем OR
            $rooms_conditions = [];
            foreach ($rooms as $room) {
                $rooms_conditions[] = [
                    'key' => 'rooms',
                    'value' => $room,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ];
            }
            $args['meta_query'][] = array_merge(
                ['relation' => 'OR'],
                $rooms_conditions
            );
        }
    } else {
        error_log('nedv_filter_home_count_properties - rooms is empty, skipping filter');
    }

    // Фильтр по площади
    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => [$area_from, $area_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif ($area_from > 0) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_from,
                'compare' => '>=',
                'type' => 'NUMERIC'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => $area_to,
                'compare' => '<=',
                'type' => 'NUMERIC'
            ];
        }
    }

    // Фильтр по отделке
    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '='
        ];
    }

    // Фильтр по цене
    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0 && $price_to > 0) {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => [$price_from, $price_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif ($price_from > 0) {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => $price_from,
                'compare' => '>=',
                'type' => 'NUMERIC'
            ];
        } else {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => $price_to,
                'compare' => '<=',
                'type' => 'NUMERIC'
            ];
        }
    }

    // Поиск по тексту
    if (!empty($search)) {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => 'address',
                'value' => $search,
                'compare' => 'LIKE'
            ],
            [
                'key' => 'building',
                'value' => $search,
                'compare' => 'LIKE'
            ],
            [
                'key' => 'property_id',
                'value' => $search,
                'compare' => 'LIKE'
            ]
        ];
    }

    try {
        error_log('nedv_filter_home_count_properties - WP_Query args: ' . print_r($args, true));

        // Выполняем запрос только для подсчета
        $query = new WP_Query($args);
        $total = $query->found_posts;

        error_log('nedv_filter_home_count_properties - Found posts: ' . $total);

        $response = [
            'total' => number_format($total, 0, '.', ' ')
        ];

        error_log('nedv_filter_home_count_properties - Response: ' . print_r($response, true));

        wp_send_json_success($response);
    } catch (Exception $e) {
        error_log('nedv_filter_home_count_properties - Exception: ' . $e->getMessage());
        wp_send_json_error([
            'message' => 'Произошла ошибка при подсчете: ' . $e->getMessage()
        ]);
    }
}
add_action('wp_ajax_nedv_count_properties', 'nedv_filter_home_count_properties');
add_action('wp_ajax_nopriv_nedv_count_properties', 'nedv_filter_home_count_properties');

/**
 * Генерация HTML одной карточки недвижимости
 */
function nedv_generate_property_card()
{
    // Используем общий шаблон карточки
    static $offer_index = 0;
    $html = nedv_render_property_card(get_the_ID(), $offer_index);
    $offer_index++;
    return $html;
}

/**
 * Получение доступных опций для фильтров на основе текущих выбранных значений
 */
function nedv_get_filter_options()
{
    $property_type = sanitize_text_field($_POST['property_type'] ?? '');
    // Обработка массива rooms
    $rooms = [];
    if (isset($_POST['rooms'])) {
        if (is_array($_POST['rooms'])) {
            $rooms = array_map('sanitize_text_field', $_POST['rooms']);
            $rooms = array_filter($rooms); // Убираем пустые значения
        } else {
            $rooms_value = sanitize_text_field($_POST['rooms']);
            if (!empty($rooms_value)) {
                $rooms = [$rooms_value];
            }
        }
    }
    $area_from = intval(str_replace(' ', '', $_POST['area_from'] ?? '0'));
    $area_to = intval(str_replace(' ', '', $_POST['area_to'] ?? '0'));
    $finishing = sanitize_text_field($_POST['finishing'] ?? '');
    $price_from = intval(str_replace(' ', '', $_POST['price_from'] ?? '0'));
    $price_to = intval(str_replace(' ', '', $_POST['price_to'] ?? '0'));
    $search = sanitize_text_field($_POST['search'] ?? '');

    // Проверка nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'nedv_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    global $wpdb;

    $response = [
        'property_types' => [],
        'rooms' => [],
        'finishing' => [],
        'area_range' => ['min' => 0, 'max' => 0],
        'price_range' => ['min' => 0, 'max' => 0]
    ];

    // Базовые условия для фильтрации
    $base_where = ["p.post_type = 'property'", "p.post_status = 'publish'"];
    $base_params = [];

    // Применяем текущие фильтры для получения доступных опций
    if (!empty($property_type)) {
        $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr 
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
			WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
        $base_params[] = $property_type;
    }

    if (!empty($rooms) && is_array($rooms)) {
        if (count($rooms) === 1) {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'rooms' AND pm.meta_value = %s)";
            $base_params[] = $rooms[0];
        } else {
            $placeholders = implode(',', array_fill(0, count($rooms), '%s'));
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'rooms' AND pm.meta_value IN ($placeholders))";
            $base_params = array_merge($base_params, $rooms);
        }
    }

    if (!empty($finishing)) {
        $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
			WHERE pm.post_id = p.ID AND pm.meta_key = 'finishing' AND pm.meta_value = %s)";
        $base_params[] = $finishing;
    }

    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
            $base_params[] = $area_from;
            $base_params[] = $area_to;
        } elseif ($area_from > 0) {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) >= %d)";
            $base_params[] = $area_from;
        } else {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) <= %d)";
            $base_params[] = $area_to;
        }
    }

    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0 && $price_to > 0) {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
            $base_params[] = $price_from;
            $base_params[] = $price_to;
        } elseif ($price_from > 0) {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) >= %d)";
            $base_params[] = $price_from;
        } else {
            $base_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) <= %d)";
            $base_params[] = $price_to;
        }
    }

    if (!empty($search)) {
        $base_where[] = "(EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
			WHERE pm.post_id = p.ID AND pm.meta_key IN ('address', 'building', 'property_id') 
			AND pm.meta_value LIKE %s))";
        $base_params[] = '%' . $wpdb->esc_like($search) . '%';
    }

    // 1. Получаем доступные типы недвижимости (всегда, но с учетом других фильтров если выбраны)
    $property_types_where = ["tt.taxonomy = 'property_type'", "p.post_type = 'property'", "p.post_status = 'publish'"];
    $property_types_params = [];

    // Если выбраны другие фильтры (не property_type), применяем их
    if (!empty($rooms) && is_array($rooms)) {
        if (count($rooms) === 1) {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'rooms' AND pm.meta_value = %s)";
            $property_types_params[] = $rooms[0];
        } else {
            $placeholders = implode(',', array_fill(0, count($rooms), '%s'));
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'rooms' AND pm.meta_value IN ($placeholders))";
            $property_types_params = array_merge($property_types_params, $rooms);
        }
    }

    if (!empty($finishing)) {
        $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
			WHERE pm.post_id = p.ID AND pm.meta_key = 'finishing' AND pm.meta_value = %s)";
        $property_types_params[] = $finishing;
    }

    if ($area_from > 0 || $area_to > 0) {
        if ($area_from > 0 && $area_to > 0) {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
            $property_types_params[] = $area_from;
            $property_types_params[] = $area_to;
        } elseif ($area_from > 0) {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) >= %d)";
            $property_types_params[] = $area_from;
        } else {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'area' 
				AND CAST(pm.meta_value AS UNSIGNED) <= %d)";
            $property_types_params[] = $area_to;
        }
    }

    if ($price_from > 0 || $price_to > 0) {
        if ($price_from > 0 && $price_to > 0) {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
            $property_types_params[] = $price_from;
            $property_types_params[] = $price_to;
        } elseif ($price_from > 0) {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) >= %d)";
            $property_types_params[] = $price_from;
        } else {
            $property_types_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
				WHERE pm.post_id = p.ID AND pm.meta_key = 'price' 
				AND CAST(pm.meta_value AS UNSIGNED) <= %d)";
            $property_types_params[] = $price_to;
        }
    }

    if (!empty($search)) {
        $property_types_where[] = "(EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm 
			WHERE pm.post_id = p.ID AND pm.meta_key IN ('address', 'building', 'property_id') 
			AND pm.meta_value LIKE %s))";
        $property_types_params[] = '%' . $wpdb->esc_like($search) . '%';
    }

    $property_types_query = "SELECT DISTINCT t.name as type, t.slug as value 
		FROM {$wpdb->terms} t
		INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
		INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
		WHERE " . implode(' AND ', $property_types_where) . "
		ORDER BY t.name";

    if (!empty($property_types_params)) {
        $property_types_query = $wpdb->prepare($property_types_query, $property_types_params);
    }

    $property_types_db = $wpdb->get_results($property_types_query);
    $property_types = [];

    foreach ($property_types_db as $type) {
        $property_types[] = [
            'type' => $type->type,
            'value' => $type->value
        ];
    }

    // Применяем настройки сортировки и кастомных названий из ACF
    $sort_settings = nedv_get_property_type_sort_order_from_admin();

    if ($sort_settings && !empty($sort_settings['sort_order'])) {
        // Создаем массив для фильтрации - оставляем только те типы, которые есть в настройках
        $sort_order = $sort_settings['sort_order'];
        $filtered_property_types = [];
        $existing_slugs = array_column($property_types, 'value');

        // Сначала добавляем типы в порядке из настроек
        foreach ($sort_order as $slug) {
            $key = array_search($slug, $existing_slugs);
            if ($key !== false) {
                $filtered_property_types[] = $property_types[$key];
            }
        }

        // Затем добавляем типы, которых нет в настройках (в алфавитном порядке)
        foreach ($property_types as $type) {
            if (!in_array($type['value'], $sort_order)) {
                $filtered_property_types[] = $type;
            }
        }

        // Заменяем исходный массив отсортированным
        $property_types = $filtered_property_types;
    }

    // Применяем кастомные названия, если они заданы (независимо от сортировки)
    if ($sort_settings && !empty($sort_settings['custom_labels'])) {
        foreach ($property_types as &$type) {
            $slug = $type['value'];

            // Проверяем точное совпадение slug
            if (isset($sort_settings['custom_labels'][$slug])) {
                $type['type'] = $sort_settings['custom_labels'][$slug];
            } else {
                // Если точного совпадения нет, пробуем найти по частичному совпадению
                // (на случай если в ACF указан неправильный slug)
                foreach ($sort_settings['custom_labels'] as $label_slug => $label_text) {
                    // Проверяем, содержит ли один slug другой
                    if (strpos($slug, $label_slug) !== false || strpos($label_slug, $slug) !== false) {
                        // Используем более короткий slug как правильный
                        $correct_slug = strlen($slug) < strlen($label_slug) ? $slug : $label_slug;
                        // Если slug из property_types короче, значит он правильный
                        if ($slug === $correct_slug) {
                            $type['type'] = $label_text;
                            break;
                        }
                    }
                }
            }
        }
        unset($type); // Сбрасываем ссылку
    }

    // Присваиваем отсортированный массив
    $response['property_types'] = $property_types;

    // 2. Получаем доступные комнаты (если не выбраны rooms)
    if (empty($rooms)) {
        $rooms_where = [
            "pm.meta_key = 'rooms'",
            "pm.meta_value != ''",
            "CAST(pm.meta_value AS UNSIGNED) > 0",
            "p.post_type = 'property'",
            "p.post_status = 'publish'"
        ];
        $rooms_params = [];

        if (!empty($property_type)) {
            $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr 
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
				INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
				WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
            $rooms_params[] = $property_type;
        }

        if (!empty($finishing)) {
            $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID AND pm2.meta_key = 'finishing' AND pm2.meta_value = %s)";
            $rooms_params[] = $finishing;
        }

        if ($area_from > 0 || $area_to > 0) {
            if ($area_from > 0 && $area_to > 0) {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
                $rooms_params[] = $area_from;
                $rooms_params[] = $area_to;
            } elseif ($area_from > 0) {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) >= %d)";
                $rooms_params[] = $area_from;
            } else {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) <= %d)";
                $rooms_params[] = $area_to;
            }
        }

        if ($price_from > 0 || $price_to > 0) {
            if ($price_from > 0 && $price_to > 0) {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
                $rooms_params[] = $price_from;
                $rooms_params[] = $price_to;
            } elseif ($price_from > 0) {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) >= %d)";
                $rooms_params[] = $price_from;
            } else {
                $rooms_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) <= %d)";
                $rooms_params[] = $price_to;
            }
        }

        if (!empty($search)) {
            $rooms_where[] = "(EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID AND pm2.meta_key IN ('address', 'building', 'property_id') 
				AND pm2.meta_value LIKE %s))";
            $rooms_params[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $rooms_query = "SELECT DISTINCT CAST(pm.meta_value AS UNSIGNED) as room_num
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $rooms_where) . "
			ORDER BY room_num";

        if (!empty($rooms_params)) {
            $rooms_query = $wpdb->prepare($rooms_query, $rooms_params);
        }

        $rooms_db = $wpdb->get_results($rooms_query);
        foreach ($rooms_db as $room) {
            if ($room->room_num > 0) {
                $response['rooms'][] = [
                    'type' => $room->room_num . '-комнатная',
                    'value' => (string) $room->room_num
                ];
            }
        }
    }

    // 3. Получаем доступные типы отделки (если не выбраны finishing)
    if (empty($finishing)) {
        $finishing_labels = [
            'clean' => 'Чистовая',
            'euro' => 'Евро',
            'furnished' => 'Чистовая с мебелью',
            'standard' => 'Стандарт',
            'pre-clean' => 'Предчистовая',
            'unfinished' => 'Без отделки'
        ];

        $finishing_where = [
            "pm.meta_key = 'finishing'",
            "pm.meta_value != ''",
            "p.post_type = 'property'",
            "p.post_status = 'publish'"
        ];
        $finishing_params = [];

        if (!empty($property_type)) {
            $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr 
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
				INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
				WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
            $finishing_params[] = $property_type;
        }

        if (!empty($rooms) && is_array($rooms)) {
            if (count($rooms) === 1) {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'rooms' AND pm2.meta_value = %s)";
                $finishing_params[] = $rooms[0];
            } else {
                $placeholders = implode(',', array_fill(0, count($rooms), '%s'));
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'rooms' AND pm2.meta_value IN ($placeholders))";
                $finishing_params = array_merge($finishing_params, $rooms);
            }
        }

        if ($area_from > 0 || $area_to > 0) {
            if ($area_from > 0 && $area_to > 0) {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
                $finishing_params[] = $area_from;
                $finishing_params[] = $area_to;
            } elseif ($area_from > 0) {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) >= %d)";
                $finishing_params[] = $area_from;
            } else {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'area' 
					AND CAST(pm2.meta_value AS UNSIGNED) <= %d)";
                $finishing_params[] = $area_to;
            }
        }

        if ($price_from > 0 || $price_to > 0) {
            if ($price_from > 0 && $price_to > 0) {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) BETWEEN %d AND %d)";
                $finishing_params[] = $price_from;
                $finishing_params[] = $price_to;
            } elseif ($price_from > 0) {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) >= %d)";
                $finishing_params[] = $price_from;
            } else {
                $finishing_where[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
					WHERE pm2.post_id = p.ID AND pm2.meta_key = 'price' 
					AND CAST(pm2.meta_value AS UNSIGNED) <= %d)";
                $finishing_params[] = $price_to;
            }
        }

        if (!empty($search)) {
            $finishing_where[] = "(EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm2 
				WHERE pm2.post_id = p.ID AND pm2.meta_key IN ('address', 'building', 'property_id') 
				AND pm2.meta_value LIKE %s))";
            $finishing_params[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $finishing_query = "SELECT DISTINCT pm.meta_value as value
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $finishing_where) . "
			ORDER BY pm.meta_value";

        if (!empty($finishing_params)) {
            $finishing_query = $wpdb->prepare($finishing_query, $finishing_params);
        }

        $finishing_db = $wpdb->get_results($finishing_query);

        // Получаем порядок сортировки из ACF
        $sort_order = nedv_get_finishing_sort_order_from_admin();

        // Формируем массив с данными
        $finishing_temp = [];
        foreach ($finishing_db as $fin) {
            $value = sanitize_title($fin->value);
            $finishing_temp[] = [
                'type' => isset($finishing_labels[$value]) ? $finishing_labels[$value] : $value,
                'value' => $value
            ];
        }

        // Применяем сортировку из ACF, если она задана
        if (!empty($sort_order) && is_array($sort_order)) {
            usort($finishing_temp, function ($a, $b) use ($sort_order) {
                $pos_a = array_search($a['value'], $sort_order);
                $pos_b = array_search($b['value'], $sort_order);

                // Если оба найдены в sort_order, сортируем по позиции
                if ($pos_a !== false && $pos_b !== false) {
                    return $pos_a - $pos_b;
                }
                // Если только первый найден, он идет первым
                if ($pos_a !== false) {
                    return -1;
                }
                // Если только второй найден, он идет первым
                if ($pos_b !== false) {
                    return 1;
                }
                // Если оба не найдены, сохраняем исходный порядок (алфавитный)
                return strcmp($a['value'], $b['value']);
            });
        }

        // Присваиваем отсортированный массив
        $response['finishing'] = $finishing_temp;
    }

    // 4. Получаем диапазон площади
    $area_where = ["pm.meta_key = 'area'", "pm.meta_value != ''", "CAST(pm.meta_value AS UNSIGNED) > 0"];
    if (!empty($property_type)) {
        $area_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr 
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
			WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
        $area_query = $wpdb->prepare("
			SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $area_where) . "
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
		", $property_type);
    } else {
        $area_query = "
			SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_area, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_area
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $area_where) . "
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
		";
    }

    $area_result = $wpdb->get_row($area_query);
    if ($area_result) {
        $response['area_range'] = [
            'min' => intval($area_result->min_area),
            'max' => intval($area_result->max_area)
        ];
    }

    // 5. Получаем диапазон цены
    $price_where = ["pm.meta_key = 'price'", "pm.meta_value != ''", "CAST(pm.meta_value AS UNSIGNED) > 0"];
    if (!empty($property_type)) {
        $price_where[] = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr 
			INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
			INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
			WHERE tr.object_id = p.ID AND tt.taxonomy = 'property_type' AND t.slug = %s)";
        $price_query = $wpdb->prepare("
			SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $price_where) . "
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
		", $property_type);
    } else {
        $price_query = "
			SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) as min_price, MAX(CAST(pm.meta_value AS UNSIGNED)) as max_price
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE " . implode(' AND ', $price_where) . "
			AND p.post_type = 'property'
			AND p.post_status = 'publish'
		";
    }

    $price_result = $wpdb->get_row($price_query);
    if ($price_result) {
        $response['price_range'] = [
            'min' => intval($price_result->min_price),
            'max' => intval($price_result->max_price)
        ];
    }

    wp_send_json_success($response);
}
add_action('wp_ajax_nedv_get_filter_options', 'nedv_get_filter_options');
add_action('wp_ajax_nopriv_nedv_get_filter_options', 'nedv_get_filter_options');


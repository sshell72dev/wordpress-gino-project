<?php
/**
 * AJAX обработчики для фильтра квартир
 * Работает только с терминами из gorodskaya-nedvizhimost
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

// Подключаем зависимости с проверкой существования
$functions_file = get_template_directory() . '/template-nedv/filters/kvartiry-filter/kvartiry-filter-functions.php';
if (file_exists($functions_file)) {
    require_once $functions_file;
}

$card_template_file = get_template_directory() . '/template-nedv/inc/property-card-template.php';
if (file_exists($card_template_file)) {
    require_once $card_template_file;
}

/**
 * Получение данных фильтра через AJAX
 */
function nedv_kvartiry_ajax_get_filter_data()
{
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_kvartiry_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    $current_term = get_queried_object();
    $current_property_type = '';

    if ($current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
        $current_property_type = $current_term->slug;
        if ($current_property_type === 'gorodskaya-nedvizhimost') {
            $current_property_type = '';
        }
    }

    $url_params = [
        'property_type' => isset($request_data['property_type']) ? sanitize_text_field($request_data['property_type']) : $current_property_type,
    ];

    $filter_data = nedv_kvartiry_get_filter_data($url_params);

    wp_send_json_success($filter_data);
}

/**
 * Фильтрация объектов недвижимости
 */
function nedv_kvartiry_ajax_filter_properties()
{
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_kvartiry_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Получаем параметры фильтра
    $property_type = sanitize_text_field($request_data['property_type'] ?? '');

    // Обработка rooms - может быть строка с запятыми или массив
    $rooms = [];
    if (isset($request_data['rooms'])) {
        if (is_array($request_data['rooms'])) {
            $rooms = array_map('sanitize_text_field', $request_data['rooms']);
            $rooms = array_filter($rooms); // Убираем пустые значения
        } else {
            $rooms_value = sanitize_text_field($request_data['rooms']);
            if (!empty($rooms_value)) {
                // Если строка содержит запятые, разбиваем на массив
                if (strpos($rooms_value, ',') !== false) {
                    $rooms = array_map('trim', explode(',', $rooms_value));
                    $rooms = array_filter($rooms); // Убираем пустые значения
                } else {
                    $rooms = [$rooms_value];
                }
            }
        }
    }

    $finishing = sanitize_text_field($request_data['finishing'] ?? '');
    $area_min = intval(str_replace(' ', '', $request_data['area_min'] ?? '0'));
    $area_max = intval(str_replace(' ', '', $request_data['area_max'] ?? '0'));
    $price_min = intval(str_replace(' ', '', $request_data['price_min'] ?? '0'));
    $price_max = intval(str_replace(' ', '', $request_data['price_max'] ?? '0'));
    $search = sanitize_text_field($request_data['search'] ?? '');
    $per_page = intval($request_data['per_page'] ?? 12);
    $page = intval($request_data['page'] ?? 1);

    if ($per_page <= 0)
        $per_page = 12;
    if ($page <= 0)
        $page = 1;

    // Получаем родительский термин gorodskaya-nedvizhimost
    $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

    if (!$parent_term || is_wp_error($parent_term)) {
        wp_send_json_error(['message' => 'Родительский термин не найден']);
        return;
    }

    // Построение запроса
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'tax_query' => [
            [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $parent_term->term_id,
                'include_children' => true,
            ],
        ],
        'meta_query' => [],
    ];

    // Фильтр по типу недвижимости (дочерний термин)
    if (!empty($property_type)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type,
            'operator' => 'IN',
        ];
    }

    // Фильтр по комнатности
    if (!empty($rooms) && is_array($rooms)) {
        if (count($rooms) === 1) {
            // Одно значение - используем точное совпадение
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms[0],
                'compare' => '=',
            ];
        } else {
            // Несколько значений - используем IN
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms,
                'compare' => 'IN',
            ];
        }
    }

    // Фильтр по отделке
    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '=',
        ];
    }

    // Фильтр по площади
    if ($area_min > 0 || $area_max > 0) {
        $area_query = ['key' => 'area'];
        if ($area_min > 0 && $area_max > 0) {
            $area_query['value'] = [$area_min, $area_max];
            $area_query['compare'] = 'BETWEEN';
            $area_query['type'] = 'NUMERIC';
        } elseif ($area_min > 0) {
            $area_query['value'] = $area_min;
            $area_query['compare'] = '>=';
            $area_query['type'] = 'NUMERIC';
        } else {
            $area_query['value'] = $area_max;
            $area_query['compare'] = '<=';
            $area_query['type'] = 'NUMERIC';
        }
        $args['meta_query'][] = $area_query;
    }

    // Фильтр по цене
    if ($price_min > 0 || $price_max > 0) {
        $price_query = ['key' => 'price'];
        if ($price_min > 0 && $price_max > 0) {
            $price_query['value'] = [$price_min, $price_max];
            $price_query['compare'] = 'BETWEEN';
            $price_query['type'] = 'NUMERIC';
        } elseif ($price_min > 0) {
            $price_query['value'] = $price_min;
            $price_query['compare'] = '>=';
            $price_query['type'] = 'NUMERIC';
        } else {
            $price_query['value'] = $price_max;
            $price_query['compare'] = '<=';
            $price_query['type'] = 'NUMERIC';
        }
        $args['meta_query'][] = $price_query;
    }

    // Поиск по адресу, ЖК или ID
    if (!empty($search)) {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => 'address',
                'value' => $search,
                'compare' => 'LIKE',
            ],
            [
                'key' => 'building',
                'value' => $search,
                'compare' => 'LIKE',
            ],
            [
                'key' => 'property_id',
                'value' => $search,
                'compare' => 'LIKE',
            ],
        ];
    }

    // Выполняем запрос
    $query = new WP_Query($args);

    $html = '';
    if ($query->have_posts()) {
        $offer_index = 0;
        while ($query->have_posts()) {
            $query->the_post();
            $html .= nedv_render_property_card(get_the_ID(), $offer_index);
            $offer_index++;
        }
    } else {
        $html = '<div class="no-content"><p>По заданным критериям ничего не найдено.</p></div>';
    }
    wp_reset_postdata();

    wp_send_json_success([
        'html' => $html,
        'total' => $query->found_posts,
        'found_posts' => $query->found_posts, // Добавляем для совместимости
        'page' => $page,
        'per_page' => $per_page,
        'max_pages' => $query->max_num_pages,
    ]);
}

/**
 * Подсчет количества объектов
 */
function nedv_kvartiry_ajax_count_properties()
{
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_kvartiry_filter_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    // Используем те же параметры, что и для фильтрации
    $property_type = sanitize_text_field($request_data['property_type'] ?? '');

    // Обработка rooms - может быть строка с запятыми или массив
    $rooms = [];
    if (isset($request_data['rooms'])) {
        if (is_array($request_data['rooms'])) {
            $rooms = array_map('sanitize_text_field', $request_data['rooms']);
            $rooms = array_filter($rooms); // Убираем пустые значения
        } else {
            $rooms_value = sanitize_text_field($request_data['rooms']);
            if (!empty($rooms_value)) {
                // Если строка содержит запятые, разбиваем на массив
                if (strpos($rooms_value, ',') !== false) {
                    $rooms = array_map('trim', explode(',', $rooms_value));
                    $rooms = array_filter($rooms); // Убираем пустые значения
                } else {
                    $rooms = [$rooms_value];
                }
            }
        }
    }

    $finishing = sanitize_text_field($request_data['finishing'] ?? '');
    $area_min = intval(str_replace(' ', '', $request_data['area_min'] ?? '0'));
    $area_max = intval(str_replace(' ', '', $request_data['area_max'] ?? '0'));
    $price_min = intval(str_replace(' ', '', $request_data['price_min'] ?? '0'));
    $price_max = intval(str_replace(' ', '', $request_data['price_max'] ?? '0'));
    $search = sanitize_text_field($request_data['search'] ?? '');

    $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

    if (!$parent_term || is_wp_error($parent_term)) {
        wp_send_json_success(['count' => 0]);
        return;
    }

    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'tax_query' => [
            [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $parent_term->term_id,
                'include_children' => true,
            ],
        ],
        'meta_query' => [],
    ];

    if (!empty($property_type)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type,
        ];
    }

    // Фильтр по комнатности
    if (!empty($rooms) && is_array($rooms)) {
        if (count($rooms) === 1) {
            // Одно значение - используем точное совпадение
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms[0],
                'compare' => '=',
            ];
        } else {
            // Несколько значений - используем IN
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => $rooms,
                'compare' => 'IN',
            ];
        }
    }

    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '=',
        ];
    }

    if ($area_min > 0 || $area_max > 0) {
        $area_query = ['key' => 'area'];
        if ($area_min > 0 && $area_max > 0) {
            $area_query['value'] = [$area_min, $area_max];
            $area_query['compare'] = 'BETWEEN';
            $area_query['type'] = 'NUMERIC';
        } elseif ($area_min > 0) {
            $area_query['value'] = $area_min;
            $area_query['compare'] = '>=';
            $area_query['type'] = 'NUMERIC';
        } else {
            $area_query['value'] = $area_max;
            $area_query['compare'] = '<=';
            $area_query['type'] = 'NUMERIC';
        }
        $args['meta_query'][] = $area_query;
    }

    if ($price_min > 0 || $price_max > 0) {
        $price_query = ['key' => 'price'];
        if ($price_min > 0 && $price_max > 0) {
            $price_query['value'] = [$price_min, $price_max];
            $price_query['compare'] = 'BETWEEN';
            $price_query['type'] = 'NUMERIC';
        } elseif ($price_min > 0) {
            $price_query['value'] = $price_min;
            $price_query['compare'] = '>=';
            $price_query['type'] = 'NUMERIC';
        } else {
            $price_query['value'] = $price_max;
            $price_query['compare'] = '<=';
            $price_query['type'] = 'NUMERIC';
        }
        $args['meta_query'][] = $price_query;
    }

    if (!empty($search)) {
        $args['meta_query'][] = [
            'relation' => 'OR',
            [
                'key' => 'address',
                'value' => $search,
                'compare' => 'LIKE',
            ],
            [
                'key' => 'building',
                'value' => $search,
                'compare' => 'LIKE',
            ],
            [
                'key' => 'property_id',
                'value' => $search,
                'compare' => 'LIKE',
            ],
        ];
    }

    $query = new WP_Query($args);
    $count = $query->found_posts;
    wp_reset_postdata();

    wp_send_json_success(['count' => $count]);
}

// Регистрируем AJAX обработчики
add_action('wp_ajax_nedv_kvartiry_get_filter_data', 'nedv_kvartiry_ajax_get_filter_data');
add_action('wp_ajax_nopriv_nedv_kvartiry_get_filter_data', 'nedv_kvartiry_ajax_get_filter_data');

add_action('wp_ajax_nedv_kvartiry_filter_properties', 'nedv_kvartiry_ajax_filter_properties');
add_action('wp_ajax_nopriv_nedv_kvartiry_filter_properties', 'nedv_kvartiry_ajax_filter_properties');

add_action('wp_ajax_nedv_kvartiry_count_properties', 'nedv_kvartiry_ajax_count_properties');
add_action('wp_ajax_nopriv_nedv_kvartiry_count_properties', 'nedv_kvartiry_ajax_count_properties');


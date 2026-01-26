<?php
/**
 * Шаблон вывода объектов застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем ID застройщика
$developer_id = get_the_ID();

if (!$developer_id || $developer_id <= 0) {
    echo '<div class="no-properties"><p>Ошибка: ID застройщика не найден.</p></div>';
    return;
}

// Получаем параметры из URL
$paged = max(1, get_query_var('paged'));

// Получаем фильтры из GET (если нет - пустой массив для показа всех объектов)
$filters = [
    'finishing' => isset($_GET['finishing']) && $_GET['finishing'] !== 'all' ? sanitize_text_field($_GET['finishing']) : '',
    'rooms' => isset($_GET['rooms']) && $_GET['rooms'] !== 'all' ? sanitize_text_field($_GET['rooms']) : '',
    'area_from' => isset($_GET['area_from']) ? sanitize_text_field($_GET['area_from']) : '',
    'area_to' => isset($_GET['area_to']) ? sanitize_text_field($_GET['area_to']) : '',
    'price_from' => isset($_GET['price_from']) ? sanitize_text_field($_GET['price_from']) : '',
    'price_to' => isset($_GET['price_to']) ? sanitize_text_field($_GET['price_to']) : '',
    'delivery_date' => isset($_GET['delivery_date']) && $_GET['delivery_date'] !== 'all' ? sanitize_text_field($_GET['delivery_date']) : ''
];

// Вспомогательная функция для создания WP_Query (определяем ПЕРЕД использованием)
if (!function_exists('nedv_create_developer_query')) {
    function nedv_create_developer_query($developer_id, $filters, $posts_per_page, $paged)
    {
        $meta_query = [
            'relation' => 'AND',
            [
                'key' => 'property_developer',
                'value' => $developer_id,
                'compare' => '=',
                'type' => 'NUMERIC'
            ]
        ];

        // Применяем фильтры (копируем логику из functions.php)
        if (!empty($filters['finishing']) && $filters['finishing'] !== 'all') {
            $meta_query[] = [
                'key' => 'finishing',
                'value' => sanitize_text_field($filters['finishing']),
                'compare' => '='
            ];
        }

        if (!empty($filters['rooms']) && $filters['rooms'] !== 'all') {
            $rooms_value = sanitize_text_field($filters['rooms']);
            if ($rooms_value === '6+') {
                $meta_query[] = [
                    'key' => 'rooms',
                    'value' => 6,
                    'compare' => '>=',
                    'type' => 'NUMERIC'
                ];
            } else {
                $rooms_int = intval($rooms_value);
                if ($rooms_int >= 0) {
                    $meta_query[] = [
                        'key' => 'rooms',
                        'value' => $rooms_int,
                        'compare' => '=',
                        'type' => 'NUMERIC'
                    ];
                }
            }
        }

        if (!empty($filters['area_from']) || !empty($filters['area_to'])) {
            $area_query = ['key' => 'area', 'type' => 'NUMERIC'];
            $area_from = !empty($filters['area_from']) ? floatval($filters['area_from']) : null;
            $area_to = !empty($filters['area_to']) ? floatval($filters['area_to']) : null;
            if ($area_from !== null && $area_to !== null) {
                $area_query['compare'] = 'BETWEEN';
                $area_query['value'] = [$area_from, $area_to];
            } elseif ($area_from !== null) {
                $area_query['value'] = $area_from;
                $area_query['compare'] = '>=';
            } elseif ($area_to !== null) {
                $area_query['value'] = $area_to;
                $area_query['compare'] = '<=';
            }
            if (!empty($area_query['value'])) {
                $meta_query[] = $area_query;
            }
        }

        if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
            $price_query = ['key' => 'price', 'type' => 'NUMERIC'];
            $price_from = !empty($filters['price_from']) ? floatval(str_replace([' ', ','], '', $filters['price_from'])) : null;
            $price_to = !empty($filters['price_to']) ? floatval(str_replace([' ', ','], '', $filters['price_to'])) : null;
            if ($price_from !== null && $price_to !== null) {
                $price_query['compare'] = 'BETWEEN';
                $price_query['value'] = [$price_from, $price_to];
            } elseif ($price_from !== null) {
                $price_query['value'] = $price_from;
                $price_query['compare'] = '>=';
            } elseif ($price_to !== null) {
                $price_query['value'] = $price_to;
                $price_query['compare'] = '<=';
            }
            if (!empty($price_query['value'])) {
                $meta_query[] = $price_query;
            }
        }

        if (!empty($filters['delivery_date']) && $filters['delivery_date'] !== 'all') {
            $meta_query[] = [
                'key' => 'delivery',
                'value' => sanitize_text_field($filters['delivery_date']),
                'compare' => 'LIKE'
            ];
        }

        return new WP_Query([
            'post_type' => 'property',
            'posts_per_page' => $posts_per_page,
            'paged' => $paged,
            'meta_query' => $meta_query,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
    }
}

// Убеждаемся, что функции загружены из правильного файла
// Подключаем правильный файл функций ПЕРЕД загрузкой других файлов
$functions_file = get_template_directory() . '/template-nedv/filters/developer-filter/functions.php';
if (file_exists($functions_file)) {
    require_once $functions_file;
}

// Проверяем сигнатуру функции через reflection
if (function_exists('nedv_get_filtered_developer_properties')) {
    try {
        $reflection = new ReflectionFunction('nedv_get_filtered_developer_properties');
        $file_path = $reflection->getFileName();
        $params = $reflection->getParameters();

        // Если это старая версия из developer-filters (возвращает массив)
        if (strpos($file_path, 'developer-filters/functions.php') !== false || count($params) < 4) {
            // Используем правильную функцию напрямую, вызывая её из файла
            require_once $functions_file;
            // Пытаемся вызвать правильную версию
            $query = nedv_get_filtered_developer_properties($developer_id, $filters, 12, $paged);
            // Если все еще массив, создаем WP_Query вручную
            if (!($query instanceof WP_Query)) {
                $query = nedv_create_developer_query($developer_id, $filters, 12, $paged);
            }
        } else {
            // Используем правильную версию функции
            $query = nedv_get_filtered_developer_properties($developer_id, $filters, 12, $paged);
        }
    } catch (Exception $e) {
        // В случае ошибки reflection, создаем запрос вручную
        $query = nedv_create_developer_query($developer_id, $filters, 12, $paged);
    }
} else {
    // Если функция не найдена, создаем запрос вручную
    $query = nedv_create_developer_query($developer_id, $filters, 12, $paged);
}

// Вспомогательная функция для создания WP_Query
if (!function_exists('nedv_create_developer_query')) {
    function nedv_create_developer_query($developer_id, $filters, $posts_per_page, $paged)
    {
        $meta_query = [
            'relation' => 'AND',
            [
                'key' => 'property_developer',
                'value' => $developer_id,
                'compare' => '=',
                'type' => 'NUMERIC'
            ]
        ];

        // Применяем фильтры (копируем логику из functions.php)
        if (!empty($filters['finishing']) && $filters['finishing'] !== 'all') {
            $meta_query[] = [
                'key' => 'finishing',
                'value' => sanitize_text_field($filters['finishing']),
                'compare' => '='
            ];
        }

        if (!empty($filters['rooms']) && $filters['rooms'] !== 'all') {
            $rooms_value = sanitize_text_field($filters['rooms']);
            if ($rooms_value === '6+') {
                $meta_query[] = [
                    'key' => 'rooms',
                    'value' => 6,
                    'compare' => '>=',
                    'type' => 'NUMERIC'
                ];
            } else {
                $rooms_int = intval($rooms_value);
                if ($rooms_int >= 0) {
                    $meta_query[] = [
                        'key' => 'rooms',
                        'value' => $rooms_int,
                        'compare' => '=',
                        'type' => 'NUMERIC'
                    ];
                }
            }
        }

        if (!empty($filters['area_from']) || !empty($filters['area_to'])) {
            $area_query = ['key' => 'area', 'type' => 'NUMERIC'];
            $area_from = !empty($filters['area_from']) ? floatval($filters['area_from']) : null;
            $area_to = !empty($filters['area_to']) ? floatval($filters['area_to']) : null;
            if ($area_from !== null && $area_to !== null) {
                $area_query['compare'] = 'BETWEEN';
                $area_query['value'] = [$area_from, $area_to];
            } elseif ($area_from !== null) {
                $area_query['value'] = $area_from;
                $area_query['compare'] = '>=';
            } elseif ($area_to !== null) {
                $area_query['value'] = $area_to;
                $area_query['compare'] = '<=';
            }
            if (!empty($area_query['value'])) {
                $meta_query[] = $area_query;
            }
        }

        if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
            $price_query = ['key' => 'price', 'type' => 'NUMERIC'];
            $price_from = !empty($filters['price_from']) ? floatval(str_replace([' ', ','], '', $filters['price_from'])) : null;
            $price_to = !empty($filters['price_to']) ? floatval(str_replace([' ', ','], '', $filters['price_to'])) : null;
            if ($price_from !== null && $price_to !== null) {
                $price_query['compare'] = 'BETWEEN';
                $price_query['value'] = [$price_from, $price_to];
            } elseif ($price_from !== null) {
                $price_query['value'] = $price_from;
                $price_query['compare'] = '>=';
            } elseif ($price_to !== null) {
                $price_query['value'] = $price_to;
                $price_query['compare'] = '<=';
            }
            if (!empty($price_query['value'])) {
                $meta_query[] = $price_query;
            }
        }

        if (!empty($filters['delivery_date']) && $filters['delivery_date'] !== 'all') {
            $meta_query[] = [
                'key' => 'delivery',
                'value' => sanitize_text_field($filters['delivery_date']),
                'compare' => 'LIKE'
            ];
        }

        return new WP_Query([
            'post_type' => 'property',
            'posts_per_page' => $posts_per_page,
            'paged' => $paged,
            'meta_query' => $meta_query,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
    }
}

// Проверяем, что вернулся объект WP_Query
if (!is_object($query) || !($query instanceof WP_Query)) {
    $query_type = gettype($query);
    $query_class = is_object($query) ? get_class($query) : 'not an object';
    error_log('Developer Filter Error: query type=' . $query_type . ', class=' . $query_class);
    echo '<div class="no-properties"><p>Ошибка: Неверный тип данных запроса. Тип: ' . esc_html($query_type) . ', Класс: ' . esc_html($query_class) . '</p>';
    if (current_user_can('manage_options')) {
        echo '<p>Debug: developer_id=' . esc_html($developer_id) . ', filters=' . esc_html(print_r($filters, true)) . '</p>';
    }
    echo '</div>';
    return;
}
?>

<div class="developer-object-block">
    <div class="offers-row offers-table apartment-row" id="developer-properties-container">
        <?php if ($query->have_posts()): ?>
            <?php while ($query->have_posts()):
                $query->the_post();
                $property_id = get_the_ID();
                echo nedv_render_developer_property_card($property_id);
            endwhile; ?>
        <?php else: ?>
            <div class="no-properties">
                <p><?php esc_html_e('Объекты не найдены.', 'nedv'); ?></p>
                <p><?php esc_html_e('Попробуйте изменить параметры фильтра.', 'nedv'); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($query->found_posts > 12): ?>
        <div class="all load-more">
            <button type="button" class="btn btn-outline-blue load-more-btn" data-page="1"
                data-max-pages="<?php echo $query->max_num_pages; ?>">
                <?php esc_html_e('Показать еще', 'nedv'); ?>
            </button>
        </div>
    <?php endif; ?>
</div>

<?php wp_reset_postdata(); ?>
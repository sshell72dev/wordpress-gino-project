<?php
/**
 * AJAX обработчики для фильтра домов
 * 
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получение данных фильтра через AJAX
 */
function nedv_doma_ajax_get_filter_data()
{
    // Проверка nonce
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_doma_ajax_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    require_once get_template_directory() . '/template-nedv/filters/doma-filter/doma-filter-functions.php';

    // Определяем текущий термин из URL
    $current_term = get_queried_object();
    $current_property_type = '';

    if ($current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
        $current_property_type = $current_term->slug;
    }

    $url_params = [
        'property_type' => isset($request_data['property_type']) ? sanitize_text_field($request_data['property_type']) : $current_property_type,
    ];

    $filter_data = nedv_doma_get_filter_data($url_params);

    wp_send_json_success($filter_data);
}

/**
 * Фильтрация объектов недвижимости
 */
function nedv_doma_ajax_filter_properties()
{
    // Проверка nonce
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_doma_ajax_nonce')) {
        wp_send_json_error([
            'message' => 'Ошибка безопасности',
        ]);
        return;
    }

    // Получаем параметры фильтра
    $property_type = sanitize_text_field($request_data['property_type'] ?? '');
    $rooms = sanitize_text_field($request_data['rooms'] ?? '');
    $floors = sanitize_text_field($request_data['floors'] ?? '');
    $finishing = sanitize_text_field($request_data['finishing'] ?? '');
    $land_area_min = intval(str_replace(' ', '', $request_data['land_area_min'] ?? '0'));
    $land_area_max = intval(str_replace(' ', '', $request_data['land_area_max'] ?? '0'));
    $price_min = intval(str_replace(' ', '', $request_data['price_min'] ?? '0'));
    $price_max = intval(str_replace(' ', '', $request_data['price_max'] ?? '0'));
    $search = sanitize_text_field($request_data['search'] ?? '');
    $features = sanitize_text_field($request_data['features'] ?? '');
    $per_page = intval($request_data['per_page'] ?? 12);
    $page = intval($request_data['page'] ?? 1);

    if ($per_page <= 0)
        $per_page = 12;
    if ($page <= 0)
        $page = 1;

    // Логи отключены

    // Получаем родительский термин zagorodnaya-nedvizhimost
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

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
            // Базовая фильтрация по zagorodnaya-nedvizhimost
            [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $parent_term->term_id,
                'include_children' => true,
            ],
        ],
        'meta_query' => [],
    ];

    // Дополнительный фильтр по конкретному типу недвижимости, если указан
    if (!empty($property_type)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type,
            'operator' => 'IN',
        ];
    }

    // Фильтр по характеристикам (features)
    if (!empty($features)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_feature',
            'field' => 'slug',
            'terms' => $features,
        ];
    }

    // Фильтр по комнатам
    if (!empty($rooms)) {
        if ($rooms === '1') {
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => ['studio', '1'],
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
            ];
        }
    }

    // Фильтр по этажам
    if (!empty($floors)) {
        $args['meta_query'][] = [
            'key' => 'floors',
            'value' => intval($floors),
            'compare' => '=',
        ];
    }

    // Фильтр по отделке
    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '=',
        ];
    }

    // Фильтр по площади участка
    if ($land_area_min > 0 || $land_area_max > 0) {
        $land_query = [
            'key' => 'land_area',
            'type' => 'NUMERIC',
        ];
        if ($land_area_min > 0 && $land_area_max > 0) {
            $land_query['value'] = [$land_area_min, $land_area_max];
            $land_query['compare'] = 'BETWEEN';
        } elseif ($land_area_min > 0) {
            $land_query['value'] = $land_area_min;
            $land_query['compare'] = '>=';
        } elseif ($land_area_max > 0) {
            $land_query['value'] = $land_area_max;
            $land_query['compare'] = '<=';
        }
        $args['meta_query'][] = $land_query;
    }

    // Фильтр по цене
    if ($price_min > 0 || $price_max > 0) {
        $price_query = [
            'key' => 'price',
            'type' => 'NUMERIC',
        ];
        if ($price_min > 0 && $price_max > 0) {
            $price_query['value'] = [$price_min, $price_max];
            $price_query['compare'] = 'BETWEEN';
        } elseif ($price_min > 0) {
            $price_query['value'] = $price_min;
            $price_query['compare'] = '>=';
        } elseif ($price_max > 0) {
            $price_query['value'] = $price_max;
            $price_query['compare'] = '<=';
        }
        $args['meta_query'][] = $price_query;
    }

    // Поиск
    if (!empty($search)) {
        $args['s'] = $search;
    }

    // Если есть несколько meta_query, добавляем relation
    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    // Выполнение запроса
    $query = new WP_Query($args);

    $html = '';
    if ($query->have_posts()) {
        $offer_index = 0;
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();

            // Получаем данные для data-атрибутов
            $price = get_field('price') ? intval(get_field('price')) : 0;
            $area = get_field('area') ? intval(get_field('area')) : 0;
            $date = get_post_time('U', true);

            // Получаем галерею изображений
            $gallery = get_field('gallery', $post_id);
            if (!$gallery || !is_array($gallery)) {
                $gallery = array();
            }

            // Если есть миниатюра, добавляем её в начало галереи
            if (has_post_thumbnail($post_id)) {
                $thumbnail_id = get_post_thumbnail_id($post_id);
                array_unshift($gallery, $thumbnail_id);
            }

            // Если галерея пуста, используем миниатюру
            if (empty($gallery) && has_post_thumbnail($post_id)) {
                $gallery = array(get_post_thumbnail_id($post_id));
            }

            ob_start();
            ?>
            <div class="offer-item" data-price="<?php echo esc_attr($price); ?>" data-area="<?php echo esc_attr($area); ?>"
                data-date="<?php echo esc_attr($date); ?>">
                <div class="offer-image">
                    <?php if (!empty($gallery)): ?>
                        <div class="swiper offerSwiper offerSwiper-offer-<?php echo $offer_index; ?>">
                            <div class="swiper-wrapper">
                                <?php foreach ($gallery as $image_id):
                                    $image = wp_get_attachment_image_src($image_id, 'large');
                                    $thumb = wp_get_attachment_image_src($image_id, 'thumbnail');
                                    if ($image):
                                        ?>
                                        <div class="swiper-slide">
                                            <img src="<?php echo esc_url($image[0]); ?>" alt="">
                                        </div>
                                        <?php
                                    endif;
                                endforeach; ?>
                            </div>
                            <div class="swiper-btn">
                                <div class="swiper-button-prev swiper-button-prev-offer-<?php echo $offer_index; ?>"></div>
                                <div class="swiper-button-next swiper-button-next-offer-<?php echo $offer_index; ?>"></div>
                            </div>
                            <div class="swiper-pagination swiper-pagination-fraction">
                                <span class="swiper-pagination-current">1</span> / <span
                                    class="swiper-pagination-total"><?php echo count($gallery); ?></span>
                            </div>
                        </div>

                        <?php if (count($gallery) > 1): ?>
                            <div class="swiper offerSwiper2 offerSwiper2-offer-<?php echo $offer_index; ?>">
                                <div class="swiper-wrapper">
                                    <?php
                                    $thumb_count = 0;
                                    foreach ($gallery as $image_id):
                                        $thumb = wp_get_attachment_image_src($image_id, 'thumbnail');
                                        if ($thumb):
                                            $thumb_count++;
                                            ?>
                                            <div class="swiper-slide">
                                                <img src="<?php echo esc_url($thumb[0]); ?>" alt="">
                                                <?php if ($thumb_count === 4 && count($gallery) > 4): ?>
                                                    <div class="more-photos-overlay">Ещё фото</div>
                                                <?php endif; ?>
                                            </div>
                                            <?php
                                        endif;
                                    endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="offer-info flex">
                        <span class="offer-id">ID <?php echo $post_id; ?></span>
                    </div>
                </div>
                <div class="offer-content">
                    <span class="favorite-btn"></span>
                    <div class="offer-title">
                        <a href="<?php the_permalink(); ?>">
                            <span><?php the_title(); ?></span>
                        </a>
                        <p>Дом, <?php echo get_field('area') ? get_field('area') . ' м²' : ''; ?>,
                            <?php echo get_field('land_area') ? get_field('land_area') . ' сот.' : ''; ?>,
                            <?php echo get_field('property_type') ? get_field('property_type') : ''; ?>
                        </p>
                        <ul class="offer-tag unstyled">
                            <?php if (get_field('finishing')): ?>
                                <li><?php echo esc_html(get_field('finishing')); ?></li>
                            <?php endif; ?>
                            <?php if (get_field('furnished')): ?>
                                <li>С мебелью</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="offer-developer">
                        <ul class="offer-features unstyled">
                            <?php if (get_field('address')): ?>
                                <li class="feature place"><?php echo esc_html(get_field('address')); ?></li>
                            <?php endif; ?>
                            <?php if (get_field('distance_from_mkad')): ?>
                                <li class="feature distance">от МКАДА - <?php echo esc_html(get_field('distance_from_mkad')); ?> км</li>
                            <?php endif; ?>
                            <?php
                            $metro = get_field('metro');
                            if ($metro && is_array($metro) && !empty($metro)):
                                $metro_names = array();
                                foreach ($metro as $metro_item) {
                                    if (isset($metro_item['name']) && !empty($metro_item['name'])) {
                                        $metro_name = $metro_item['name'];
                                        if (isset($metro_item['walk']) && !empty($metro_item['walk'])) {
                                            $metro_name .= ' - ' . $metro_item['walk'];
                                        }
                                        $metro_names[] = $metro_name;
                                    }
                                }
                                if (!empty($metro_names)):
                                    foreach ($metro_names as $metro_name):
                                        ?>
                                        <li class="feature metro">
                                            <div class="metro-icons-container">
                                                <span class="metro-icon-wrapper">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="9" height="7" fill="none">
                                                        <path fill="#666666" fill-rule="evenodd"
                                                            d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
                                                            clip-rule="evenodd"></path>
                                                    </svg>
                                                </span>
                                            </div>
                                            <?php echo esc_html($metro_name); ?>
                                        </li>
                                        <?php
                                    endforeach;
                                endif;
                            elseif ($metro && is_string($metro) && !empty($metro)):
                                ?>
                                <li class="feature metro">
                                    <div class="metro-icons-container">
                                        <span class="metro-icon-wrapper">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="9" height="7" fill="none">
                                                <path fill="#666666" fill-rule="evenodd"
                                                    d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
                                                    clip-rule="evenodd"></path>
                                            </svg>
                                        </span>
                                    </div>
                                    <?php echo esc_html($metro); ?>
                                </li>
                            <?php endif; ?>
                        </ul>
                        <?php
                        $developer_id = get_field('developer');
                        if ($developer_id):
                            $developer = get_post($developer_id);
                            if ($developer):
                                ?>
                                <a href="<?php echo get_permalink($developer_id); ?>" class="offer-developer-block">
                                    <p>Застройщик <span><?php echo esc_html($developer->post_title); ?></span></p>
                                    <?php if (has_post_thumbnail($developer_id)): ?>
                                        <?php echo get_the_post_thumbnail($developer_id, 'thumbnail'); ?>
                                    <?php endif; ?>
                                </a>
                                <?php
                            endif;
                        endif;
                        ?>
                    </div>
                    <div class="offer-price flex">
                        <div class="price-block">
                            <?php if (get_field('old_price')): ?>
                                <span class="old-price"><?php echo number_format(get_field('old_price'), 0, ',', ' '); ?> ₽</span>
                            <?php endif; ?>
                            <?php if (get_field('price')): ?>
                                <span class="current-price"><?php echo number_format(get_field('price'), 0, ',', ' '); ?> ₽ <span
                                        class="analysis"></span></span>
                            <?php endif; ?>
                            <?php
                            $price_per_meter = 0;
                            if (get_field('price') && get_field('area')) {
                                $price_per_meter = intval(get_field('price')) / intval(get_field('area'));
                            }
                            ?>
                            <?php if ($price_per_meter > 0): ?>
                                <span class="price-meter"><?php echo number_format($price_per_meter, 0, ',', ' '); ?> ₽/м²</span>
                            <?php endif; ?>
                        </div>
                        <div class="offer-btn">
                            <a href="tel:+7 (999) 000 98 80" class="btn btn-outline-green">+7 (999) 000 98 80</a>
                            <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить
                                просмотр</button>
                            <a href="<?php the_permalink(); ?>" class="btn btn-outline-blue">Подробнее</a>
                        </div>
                    </div>
                    <div class="offer-descrition">
                        <p><?php the_excerpt(); ?></p>
                    </div>
                </div>
            </div>
            <?php
            $html .= ob_get_clean();
            $offer_index++;
        }
    } else {
        $html = '<div class="no-content"><p>По заданным критериям ничего не найдено.</p></div>';
    }
    wp_reset_postdata();

    wp_send_json_success([
        'html' => $html,
        'total' => $query->found_posts,
        'page' => $page,
        'per_page' => $per_page,
        'max_pages' => $query->max_num_pages,
    ]);
}

/**
 * Подсчет количества объектов
 */
function nedv_doma_ajax_count_properties()
{
    // Проверка nonce
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_doma_ajax_nonce')) {
        wp_send_json_error([
            'message' => 'Ошибка безопасности',
        ]);
        return;
    }

    // Получаем параметры фильтра
    $property_type = sanitize_text_field($request_data['property_type'] ?? '');
    $rooms = sanitize_text_field($request_data['rooms'] ?? '');
    $floors = sanitize_text_field($request_data['floors'] ?? '');
    $finishing = sanitize_text_field($request_data['finishing'] ?? '');
    $land_area_min = intval(str_replace(' ', '', $request_data['land_area_min'] ?? '0'));
    $land_area_max = intval(str_replace(' ', '', $request_data['land_area_max'] ?? '0'));
    $price_min = intval(str_replace(' ', '', $request_data['price_min'] ?? '0'));
    $price_max = intval(str_replace(' ', '', $request_data['price_max'] ?? '0'));
    $search = sanitize_text_field($request_data['search'] ?? '');

    // Получаем родительский термин zagorodnaya-nedvizhimost
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

    if (!$parent_term || is_wp_error($parent_term)) {
        wp_send_json_success(['total' => 0]);
        return;
    }

    // Построение запроса (только для подсчета)
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'tax_query' => [
            // Базовая фильтрация по zagorodnaya-nedvizhimost
            [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $parent_term->term_id,
                'include_children' => true,
            ],
        ],
        'meta_query' => [],
    ];

    // Дополнительный фильтр по конкретному типу недвижимости, если указан
    if (!empty($property_type)) {
        $args['tax_query'][] = [
            'taxonomy' => 'property_type',
            'field' => 'slug',
            'terms' => $property_type,
            'operator' => 'IN',
        ];
    }

    if (!empty($rooms)) {
        if ($rooms === '1') {
            $args['meta_query'][] = [
                'key' => 'rooms',
                'value' => ['studio', '1'],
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
            ];
        }
    }

    if (!empty($floors)) {
        $args['meta_query'][] = [
            'key' => 'floors',
            'value' => intval($floors),
            'compare' => '=',
        ];
    }

    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '=',
        ];
    }

    if ($land_area_min > 0 || $land_area_max > 0) {
        $land_query = [
            'key' => 'land_area',
            'type' => 'NUMERIC',
        ];
        if ($land_area_min > 0 && $land_area_max > 0) {
            $land_query['value'] = [$land_area_min, $land_area_max];
            $land_query['compare'] = 'BETWEEN';
        } elseif ($land_area_min > 0) {
            $land_query['value'] = $land_area_min;
            $land_query['compare'] = '>=';
        } elseif ($land_area_max > 0) {
            $land_query['value'] = $land_area_max;
            $land_query['compare'] = '<=';
        }
        $args['meta_query'][] = $land_query;
    }

    if ($price_min > 0 || $price_max > 0) {
        $price_query = [
            'key' => 'price',
            'type' => 'NUMERIC',
        ];
        if ($price_min > 0 && $price_max > 0) {
            $price_query['value'] = [$price_min, $price_max];
            $price_query['compare'] = 'BETWEEN';
        } elseif ($price_min > 0) {
            $price_query['value'] = $price_min;
            $price_query['compare'] = '>=';
        } elseif ($price_max > 0) {
            $price_query['value'] = $price_max;
            $price_query['compare'] = '<=';
        }
        $args['meta_query'][] = $price_query;
    }

    if (!empty($search)) {
        $args['s'] = $search;
    }

    if (count($args['meta_query']) > 1) {
        $args['meta_query']['relation'] = 'AND';
    }

    $query = new WP_Query($args);
    $total = $query->found_posts;
    wp_reset_postdata();

    wp_send_json_success([
        'total' => $total,
    ]);
}

// Регистрация AJAX обработчиков
add_action('wp_ajax_nedv_doma_get_filter_data', 'nedv_doma_ajax_get_filter_data');
add_action('wp_ajax_nopriv_nedv_doma_get_filter_data', 'nedv_doma_ajax_get_filter_data');

add_action('wp_ajax_nedv_doma_filter_properties', 'nedv_doma_ajax_filter_properties');
add_action('wp_ajax_nopriv_nedv_doma_filter_properties', 'nedv_doma_ajax_filter_properties');

add_action('wp_ajax_nedv_doma_count_properties', 'nedv_doma_ajax_count_properties');
add_action('wp_ajax_nopriv_nedv_doma_count_properties', 'nedv_doma_ajax_count_properties');

/**
 * Получение обновленных опций фильтров на основе текущих значений
 */
function nedv_doma_ajax_get_filter_options()
{
    // Проверка nonce
    $request_data = !empty($_POST) ? $_POST : $_REQUEST;

    if (!isset($request_data['nonce']) || !wp_verify_nonce($request_data['nonce'], 'nedv_doma_ajax_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    require_once get_template_directory() . '/template-nedv/filters/doma-filter/doma-filter-functions.php';

    // Получаем текущие значения фильтров
    $url_params = [
        'property_type' => isset($request_data['property_type']) ? sanitize_text_field($request_data['property_type']) : '',
        'rooms' => isset($request_data['rooms']) ? sanitize_text_field($request_data['rooms']) : '',
        'floors' => isset($request_data['floors']) ? sanitize_text_field($request_data['floors']) : '',
        'finishing' => isset($request_data['finishing']) ? sanitize_text_field($request_data['finishing']) : '',
        'land_area_min' => isset($request_data['land_area_min']) ? intval(str_replace(' ', '', $request_data['land_area_min'])) : '',
        'land_area_max' => isset($request_data['land_area_max']) ? intval(str_replace(' ', '', $request_data['land_area_max'])) : '',
        'price_min' => isset($request_data['price_min']) ? intval(str_replace(' ', '', $request_data['price_min'])) : '',
        'price_max' => isset($request_data['price_max']) ? intval(str_replace(' ', '', $request_data['price_max'])) : '',
        'search' => isset($request_data['search']) ? sanitize_text_field($request_data['search']) : '',
    ];

    // Получаем обновленные данные фильтра
    $filter_data = nedv_doma_get_filter_data($url_params);

    wp_send_json_success($filter_data);
}

add_action('wp_ajax_nedv_doma_get_filter_options', 'nedv_doma_ajax_get_filter_options');
add_action('wp_ajax_nopriv_nedv_doma_get_filter_options', 'nedv_doma_ajax_get_filter_options');


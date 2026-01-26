<?php
/**
 * Функции для модуля фильтрации объектов застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получает данные для фильтров застройщика
 *
 * @param int $developer_id ID застройщика
 * @return array Массив с данными для фильтров
 */
if (!function_exists('nedv_get_developer_filter_data')) {
    function nedv_get_developer_filter_data($developer_id)
    {
        if (!$developer_id || $developer_id <= 0) {
            // Возвращаем значения по умолчанию, если ID невалиден
            return [
                'finishing_options' => ['Под отделку', 'Евро', 'Стандарт', 'Чистовая с мебелью', 'Чистовая', 'Предчистовая', 'Без отделки'],
                'rooms_options' => [0, 1, 2, 3, 4, 5, 6],
                'area_min' => '0',
                'area_max' => '1000',
                'price_min' => '0',
                'price_max' => '1000000000',
                'delivery_options' => ['Сдан', '2024', '2025', '2026', '2027 и позднее'],
                'total_objects' => 0
            ];
        }

        // Получаем объекты застройщика для динамических данных
        $developer_properties = new WP_Query([
            'post_type' => 'property',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'property_developer',
                    'value' => $developer_id,
                    'compare' => '=',
                    'type' => 'NUMERIC'
                ]
            ],
            'post_status' => 'publish'
        ]);

        // Собираем уникальные значения для фильтров
        $finishing_options = [];
        $rooms_options = [];
        $area_min = $area_max = null;
        $price_min = $price_max = null;
        $delivery_options = [];

        if ($developer_properties->have_posts()) {
            while ($developer_properties->have_posts()) {
                $developer_properties->the_post();
                $property_id = get_the_ID();

                // Отделка
                $finishing = get_field('finishing', $property_id);
                if ($finishing && !in_array($finishing, $finishing_options)) {
                    $finishing_options[] = $finishing;
                }

                // Комнаты
                $rooms = get_field('rooms', $property_id);
                if ($rooms !== false && $rooms !== null && $rooms !== '' && !in_array($rooms, $rooms_options)) {
                    $rooms_options[] = $rooms;
                }

                // Площадь
                $area = get_field('area', $property_id);
                if ($area && is_numeric($area)) {
                    if ($area_min === null || $area < $area_min) {
                        $area_min = floatval($area);
                    }
                    if ($area_max === null || $area > $area_max) {
                        $area_max = floatval($area);
                    }
                }

                // Цена
                $price = get_field('price', $property_id);
                if ($price && is_numeric($price)) {
                    if ($price_min === null || $price < $price_min) {
                        $price_min = floatval($price);
                    }
                    if ($price_max === null || $price > $price_max) {
                        $price_max = floatval($price);
                    }
                }

                // Срок сдачи
                $delivery = get_field('delivery', $property_id);
                if ($delivery && !in_array($delivery, $delivery_options)) {
                    $delivery_options[] = $delivery;
                }
            }
            wp_reset_postdata();
        }

        // Сортируем массивы
        sort($finishing_options);
        sort($rooms_options);
        sort($delivery_options);

        // Форматируем цены для отображения (убираем пробелы для input)
        // Сохраняем числовые значения отдельно для форматирования в шаблоне
        $price_min_formatted = ($price_min && is_numeric($price_min)) ? strval(intval($price_min)) : '0';
        $price_max_formatted = ($price_max && is_numeric($price_max)) ? strval(intval($price_max)) : '1000000000';

        // Форматируем площади
        $area_min_formatted = ($area_min && is_numeric($area_min)) ? number_format((float) $area_min, 1, '.', '') : '0';
        $area_max_formatted = ($area_max && is_numeric($area_max)) ? number_format((float) $area_max, 1, '.', '') : '1000';

        // Подсчитываем общее количество объектов
        $total_objects = $developer_properties->found_posts;

        // Если нет данных, используем значения по умолчанию
        if (empty($finishing_options)) {
            $finishing_options = ['Под отделку', 'Евро', 'Стандарт', 'Чистовая с мебелью', 'Чистовая', 'Предчистовая', 'Без отделки'];
        }
        if (empty($rooms_options)) {
            $rooms_options = [0, 1, 2, 3, 4, 5, 6];
        }
        if (empty($delivery_options)) {
            $delivery_options = ['Сдан', '2024', '2025', '2026', '2027 и позднее'];
        }

        return [
            'finishing_options' => $finishing_options,
            'rooms_options' => $rooms_options,
            'area_min' => $area_min_formatted,
            'area_max' => $area_max_formatted,
            'price_min' => $price_min_formatted,
            'price_max' => $price_max_formatted,
            'delivery_options' => $delivery_options,
            'total_objects' => $total_objects
        ];
    }
} // end if !function_exists

/**
 * Получает отфильтрованные объекты застройщика
 *
 * @param int $developer_id ID застройщика
 * @param array $filters Массив фильтров
 * @param int $posts_per_page Количество постов на странице
 * @param int $paged Номер страницы
 * @return WP_Query Объект запроса
 */
if (!function_exists('nedv_get_filtered_developer_properties')) {
    function nedv_get_filtered_developer_properties($developer_id, $filters = [], $posts_per_page = 12, $paged = 1)
    {
        // Проверяем, что функция не была переопределена другой версией
        // Если была переопределена старая версия, которая возвращает массив, вызываем WP_Query напрямую

        // Убеждаемся, что WP_Query доступен
        if (!class_exists('WP_Query')) {
            error_log('Developer Filter Error: WP_Query class not found');
            // Создаем пустой объект с методами WP_Query для совместимости
            return new WP_Query(['post_type' => 'property', 'posts_per_page' => 0]);
        }

        if (!$developer_id || $developer_id <= 0) {
            return new WP_Query(['post_type' => 'property', 'posts_per_page' => 0]);
        }

        // Проверяем, что $filters это массив
        if (!is_array($filters)) {
            $filters = [];
        }

        // Проверяем числовые параметры
        $posts_per_page = absint($posts_per_page);
        $paged = absint($paged);
        if ($posts_per_page <= 0) {
            $posts_per_page = 12;
        }
        if ($paged <= 0) {
            $paged = 1;
        }

        // property_developer - это ACF post_object поле, которое хранит ID как число
        $meta_query = [
            'relation' => 'AND',
            [
                'key' => 'property_developer',
                'value' => $developer_id,
                'compare' => '=',
                'type' => 'NUMERIC'
            ]
        ];

        // Фильтр по отделке
        if (!empty($filters['finishing']) && $filters['finishing'] !== 'all') {
            $meta_query[] = [
                'key' => 'finishing',
                'value' => sanitize_text_field($filters['finishing']),
                'compare' => '='
            ];
        }

        // Фильтр по количеству комнат
        if (!empty($filters['rooms']) && $filters['rooms'] !== 'all') {
            $rooms_value = sanitize_text_field($filters['rooms']);
            // Обрабатываем "6+" как >= 6
            if ($rooms_value === '6+') {
                $meta_query[] = [
                    'key' => 'rooms',
                    'value' => 6,
                    'compare' => '>=',
                    'type' => 'NUMERIC'
                ];
            } else {
                $rooms_int = intval($rooms_value);
                if ($rooms_int === 0 || $rooms_int > 0) {
                    $meta_query[] = [
                        'key' => 'rooms',
                        'value' => $rooms_int,
                        'compare' => '=',
                        'type' => 'NUMERIC'
                    ];
                }
            }
        }

        // Фильтр по площади
        if (!empty($filters['area_from']) || !empty($filters['area_to'])) {
            $area_query = [
                'key' => 'area',
                'type' => 'NUMERIC'
            ];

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

        // Фильтр по цене
        if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
            $price_query = [
                'key' => 'price',
                'type' => 'NUMERIC'
            ];

            // Убираем пробелы и форматирование из цен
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

        // Фильтр по сроку сдачи
        if (!empty($filters['delivery_date']) && $filters['delivery_date'] !== 'all') {
            $delivery = sanitize_text_field($filters['delivery_date']);
            $meta_query[] = [
                'key' => 'delivery',
                'value' => $delivery,
                'compare' => 'LIKE'
            ];
        }

        $args = [
            'post_type' => 'property',
            'posts_per_page' => $posts_per_page,
            'paged' => $paged,
            'meta_query' => $meta_query,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        ];

        return new WP_Query($args);
    }
} // end if !function_exists nedv_get_filtered_developer_properties

/**
 * Генерирует HTML карточки объекта для застройщика
 *
 * @param object $property Объект поста
 * @return string HTML карточки
 */
if (!function_exists('nedv_render_developer_property_card')) {
    function nedv_render_developer_property_card($property)
    {
        $property_id = is_object($property) ? $property->ID : intval($property);
        if (!$property_id || $property_id <= 0) {
            return '';
        }
        $post_obj = get_post($property_id);
        if (!$post_obj) {
            return '';
        }

        // Получаем данные объекта
        $title = get_the_title($property_id);
        $price = get_field('price', $property_id) ?: 0;
        $old_price = get_field('old_price', $property_id);
        $area = get_field('area', $property_id) ?: 0;
        $floor = get_field('floor', $property_id);
        $address = get_field('address', $property_id);
        $delivery = get_field('delivery', $property_id);
        $building = get_field('building', $property_id);
        $complex = get_field('complex', $property_id);
        $gallery = get_field('gallery', $property_id);
        $metro = get_field('metro', $property_id);
        $rooms = get_field('rooms', $property_id);

        // Формируем URL комплекса
        $complex_url = '';
        if ($complex) {
            $complex_post = get_post($complex);
            if ($complex_post) {
                $complex_url = get_permalink($complex_post->ID);
            }
        }

        // Обрабатываем метро
        $metro_text = '';
        if ($metro && is_array($metro) && !empty($metro)) {
            $metro_names = [];
            foreach ($metro as $metro_item) {
                if (isset($metro_item['name'])) {
                    $metro_names[] = $metro_item['name'];
                }
            }
            $metro_text = !empty($metro_names) ? implode(', ', $metro_names) : '';
        }

        // Обрабатываем галерею
        $has_images = false;
        $gallery_array = [];
        if ($gallery && is_array($gallery) && !empty($gallery)) {
            $has_images = true;
            foreach ($gallery as $image) {
                $img_id = is_numeric($image) ? $image : ($image['ID'] ?? $image['id'] ?? 0);
                if ($img_id) {
                    $gallery_array[] = [
                        'url' => wp_get_attachment_image_url($img_id, 'large'),
                        'alt' => get_post_meta($img_id, '_wp_attachment_image_alt', true)
                    ];
                } elseif (is_array($image) && isset($image['url'])) {
                    $gallery_array[] = [
                        'url' => $image['url'],
                        'alt' => $image['alt'] ?? ''
                    ];
                }
            }
        } elseif (has_post_thumbnail($property_id)) {
            $has_images = true;
            $thumb_id = get_post_thumbnail_id($property_id);
            $gallery_array[] = [
                'url' => wp_get_attachment_image_url($thumb_id, 'large'),
                'alt' => get_post_meta($thumb_id, '_wp_attachment_image_alt', true)
            ];
        }

        // Если нет изображений, используем дефолтное
        if (empty($gallery_array)) {
            $gallery_array[] = [
                'url' => get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg',
                'alt' => $title
            ];
        }

        // Получаем типы квартир для offer-list (группируем по rooms)
        // Для этого нужно получить все объекты этого комплекса с разными типами
        $property_types = [];
        if ($complex) {
            $types_query = new WP_Query([
                'post_type' => 'property',
                'posts_per_page' => -1,
                'meta_query' => [
                    [
                        'key' => 'complex',
                        'value' => $complex,
                        'compare' => '='
                    ]
                ],
                'post_status' => 'publish'
            ]);

            if ($types_query->have_posts()) {
                while ($types_query->have_posts()) {
                    $types_query->the_post();
                    $type_id = get_the_ID();
                    $type_rooms = get_field('rooms', $type_id);
                    $type_area = get_field('area', $type_id);
                    $type_price = get_field('price', $type_id);

                    if ($type_area && $type_price) {
                        $rooms_label = ($type_rooms == 0) ? 'Студия' : $type_rooms . '-комн.';
                        $property_types[] = [
                            'rooms' => $type_rooms,
                            'label' => $rooms_label,
                            'area' => $type_area,
                            'price' => $type_price
                        ];
                    }
                }
                wp_reset_postdata();
            }
        }

        // Если нет типов, используем данные текущего объекта
        if (empty($property_types) && $area && $price) {
            $rooms_label = ($rooms == 0) ? 'Студия' : $rooms . '-комн.';
            $property_types[] = [
                'rooms' => $rooms,
                'label' => $rooms_label,
                'area' => $area,
                'price' => $price
            ];
        }

        // Убираем дубликаты и сортируем
        $unique_types = [];
        foreach ($property_types as $type) {
            $key = $type['rooms'] . '_' . $type['area'];
            if (!isset($unique_types[$key])) {
                $unique_types[$key] = $type;
            }
        }
        $property_types = array_values($unique_types);
        usort($property_types, function ($a, $b) {
            return $a['rooms'] <=> $b['rooms'] ?: $a['area'] <=> $b['area'];
        });

        ob_start();
        ?>
        <div class="offer-item">
            <div class="offer-image">
                <a href="<?php echo get_permalink($property_id); ?>">
                    <?php if ($has_images && count($gallery_array) > 1): ?>
                        <div class="swiper offerSwiper">
                            <div class="swiper-wrapper">
                                <?php foreach (array_slice($gallery_array, 0, 6) as $image): ?>
                                    <div class="swiper-slide">
                                        <img src="<?php echo esc_url($image['url']); ?>"
                                            alt="<?php echo esc_attr($image['alt'] ?: $title); ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="swiper-btn">
                                <div class="swiper-button-prev"></div>
                                <div class="swiper-button-next"></div>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                        <div class="swiper offerSwiper2">
                            <div class="swiper-wrapper">
                                <?php foreach (array_slice($gallery_array, 0, 6) as $image): ?>
                                    <div class="swiper-slide">
                                        <img src="<?php echo esc_url($image['url']); ?>"
                                            alt="<?php echo esc_attr($image['alt'] ?: $title); ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <img src="<?php echo esc_url($gallery_array[0]['url']); ?>"
                            alt="<?php echo esc_attr($gallery_array[0]['alt'] ?: $title); ?>">
                    <?php endif; ?>
                </a>
                <div class="offer-info flex">
                    <span class="favorite-btn" data-property-id="<?php echo $property_id; ?>"></span>
                </div>
            </div>
            <div class="offer-content">
                <div class="offer-title">
                    <span><?php echo esc_html($title); ?></span>
                    <?php if ($delivery): ?>
                        <p><?php echo esc_html($delivery); ?></p>
                    <?php endif; ?>
                </div>
                <div class="offer-developer">
                    <ul class="offer-features unstyled">
                        <?php if ($metro_text): ?>
                            <li class="feature metro"><?php echo esc_html($metro_text); ?></li>
                        <?php endif; ?>
                        <?php if ($address): ?>
                            <li class="feature place"><?php echo esc_html($address); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php if (!empty($property_types)): ?>
                    <div class="offer-list">
                        <ul class="unstyled">
                            <?php foreach ($property_types as $type): ?>
                                <li>
                                    <span><?php echo esc_html($type['label']); ?> от
                                        <?php echo number_format($type['area'], 1, '.', ''); ?> м²</span>
                                    <span>от <?php echo number_format($type['price'] / 1000000, 2, ',', ' '); ?> млн ₽</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <div class="offer-btn">
                    <a href="<?php echo get_permalink($property_id); ?>"
                        class="btn btn-outline-blue"><?php esc_html_e('Подробнее', 'nedv'); ?></a>
                </div>
            </div>
        </div>
        <?php
        $html = ob_get_clean();
        return $html;
    }
} // end if !function_exists nedv_render_developer_property_card


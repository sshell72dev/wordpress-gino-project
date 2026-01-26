<?php
/**
 * Функции для фильтров застройщика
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
function nedv_get_developer_filter_data($developer_id)
{
    // Получаем объекты застройщика для динамических данных
    $developer_properties = get_posts([
        'post_type' => 'property',
        'posts_per_page' => -1,
        'meta_query' => [
            [
                'key' => 'property_developer',
                'value' => $developer_id,
                'compare' => '='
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

    foreach ($developer_properties as $property) {
        // Отделка
        $finishing = get_field('finishing', $property->ID);

        if ($finishing && !in_array($finishing, $finishing_options)) {
            $finishing_options[] = $finishing;
        }

        // Комнаты
        $rooms = get_field('rooms', $property->ID);
        if ($rooms && !in_array($rooms, $rooms_options)) {
            $rooms_options[] = $rooms;
        }

        // Площадь
        $area = get_field('area', $property->ID);
        if ($area) {
            if ($area_min === null || $area < $area_min) {
                $area_min = $area;
            }
            if ($area_max === null || $area > $area_max) {
                $area_max = $area;
            }
        }

        // Цена
        $price = get_field('price', $property->ID);
        if ($price) {
            if ($price_min === null || $price < $price_min) {
                $price_min = $price;
            }
            if ($price_max === null || $price > $price_max) {
                $price_max = $price;
            }
        }

        // Срок сдачи
        $delivery = get_field('delivery', $property->ID);
        if ($delivery && !in_array($delivery, $delivery_options)) {
            $delivery_options[] = $delivery;
        }
    }

    // Сортируем массивы
    sort($finishing_options);
    sort($rooms_options);
    sort($delivery_options);

    // Форматируем цены для отображения
    $price_min_formatted = $price_min ? number_format($price_min, 0, ',', ' ') : '0';
    $price_max_formatted = $price_max ? number_format($price_max, 0, ',', ' ') : '1000000000';

    // Форматируем площади
    $area_min_formatted = $area_min ?: '0';
    $area_max_formatted = $area_max ?: '1000';

    // Подсчитываем общее количество объектов
    $total_objects = count($developer_properties);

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

/**
 * Получает отфильтрованные объекты застройщика
 *
 * @param int $developer_id ID застройщика
 * @param array $filters Массив фильтров
 * @return array Массив объектов
 */
function nedv_get_filtered_developer_properties($developer_id, $filters = [])
{
    $meta_query = [
        [
            'key' => 'property_developer',
            'value' => $developer_id,
            'compare' => '='
        ]
    ];

    // Фильтр по отделке
    if (!empty($filters['finishing'])) {
        $meta_query[] = [
            'key' => 'finishing',
            'value' => $filters['finishing'],
            'compare' => '='
        ];
    }

    // Фильтр по количеству комнат
    if (!empty($filters['rooms'])) {
        $meta_query[] = [
            'key' => 'rooms',
            'value' => $filters['rooms'],
            'compare' => '='
        ];
    }

    // Фильтр по площади
    if (!empty($filters['area_from']) || !empty($filters['area_to'])) {
        $area_query = [
            'key' => 'area',
            'type' => 'NUMERIC'
        ];

        if (!empty($filters['area_from'])) {
            $area_query['value'] = $filters['area_from'];
            $area_query['compare'] = '>=';
        }

        if (!empty($filters['area_to'])) {
            if (!empty($filters['area_from'])) {
                $area_query['compare'] = 'BETWEEN';
                $area_query['value'] = [$filters['area_from'], $filters['area_to']];
            } else {
                $area_query['value'] = $filters['area_to'];
                $area_query['compare'] = '<=';
            }
        }

        $meta_query[] = $area_query;
    }

    // Фильтр по цене
    if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
        $price_query = [
            'key' => 'price',
            'type' => 'NUMERIC'
        ];

        if (!empty($filters['price_from'])) {
            $price_query['value'] = $filters['price_from'];
            $price_query['compare'] = '>=';
        }

        if (!empty($filters['price_to'])) {
            if (!empty($filters['price_from'])) {
                $price_query['compare'] = 'BETWEEN';
                $price_query['value'] = [$filters['price_from'], $filters['price_to']];
            } else {
                $price_query['value'] = $filters['price_to'];
                $price_query['compare'] = '<=';
            }
        }

        $meta_query[] = $price_query;
    }

    // Фильтр по сроку сдачи
    if (!empty($filters['delivery_date'])) {
        $meta_query[] = [
            'key' => 'delivery',
            'value' => $filters['delivery_date'],
            'compare' => 'LIKE'
        ];
    }

    return get_posts([
        'post_type' => 'property',
        'posts_per_page' => -1,
        'meta_query' => $meta_query,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC'
    ]);
}

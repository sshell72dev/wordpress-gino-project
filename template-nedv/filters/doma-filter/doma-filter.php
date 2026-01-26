<?php
/**
 * Фильтр для страницы домов (doma.php)
 * Новая версия с нуля
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции фильтра
require_once get_template_directory() . '/template-nedv/filters/doma-filter/doma-filter-functions.php';

// Получаем параметры из URL
$current_term = get_queried_object();
$current_property_type = '';

// Определяем текущий тип недвижимости из URL
if ($current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
    $current_property_type = $current_term->slug;
}

// Если мы на странице родительского термина zagorodnaya-nedvizhimost — НЕ считаем это выбранным типом,
// иначе селект будет пытаться выбрать slug родителя, которого нет в списке дочерних типов.
if ($current_property_type === 'zagorodnaya-nedvizhimost') {
    $current_property_type = '';
}

$url_params = [
    'property_type' => isset($_GET['property_type']) ? sanitize_text_field($_GET['property_type']) : $current_property_type,
    'rooms' => isset($_GET['rooms']) ? sanitize_text_field($_GET['rooms']) : '',
    'floors' => isset($_GET['floors']) ? sanitize_text_field($_GET['floors']) : '',
    'land_area_min' => isset($_GET['land_area_min']) ? intval(str_replace(' ', '', $_GET['land_area_min'])) : '',
    'land_area_max' => isset($_GET['land_area_max']) ? intval(str_replace(' ', '', $_GET['land_area_max'])) : '',
    'finishing' => isset($_GET['finishing']) ? sanitize_text_field($_GET['finishing']) : '',
    'price_min' => isset($_GET['price_min']) ? intval(str_replace(' ', '', $_GET['price_min'])) : '',
    'price_max' => isset($_GET['price_max']) ? intval(str_replace(' ', '', $_GET['price_max'])) : '',
    'search' => isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '',
    'features' => isset($_GET['features']) ? sanitize_text_field($_GET['features']) : '',
];

// Если property_type не указан, используем текущий термин
if (empty($url_params['property_type']) && !empty($current_property_type)) {
    $url_params['property_type'] = $current_property_type;
}

// Получаем данные фильтрации
$filter_data = nedv_doma_get_filter_data($url_params);

// Если property_types пустой, получаем термины напрямую
if (empty($filter_data['property_types'])) {
    // Получаем родительский термин zagorodnaya-nedvizhimost
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

    if ($parent_term && !is_wp_error($parent_term)) {
        // Получаем все дочерние термины
        $child_terms = get_terms([
            'taxonomy' => 'property_type',
            'parent' => $parent_term->term_id,
            'hide_empty' => false,
        ]);

        if (!is_wp_error($child_terms) && !empty($child_terms)) {
            $filter_data['property_types'] = [];
            foreach ($child_terms as $term) {
                $filter_data['property_types'][] = [
                    'value' => $term->slug,
                    'label' => $term->name,
                    'count' => intval($term->count),
                ];
            }
        }
    }

    // Если все еще пусто, используем fallback - получаем все термины property_type
    if (empty($filter_data['property_types'])) {
        $all_terms = get_terms([
            'taxonomy' => 'property_type',
            'hide_empty' => false,
        ]);

        if (!is_wp_error($all_terms) && !empty($all_terms)) {
            $filter_data['property_types'] = [];
            foreach ($all_terms as $term) {
                // Пропускаем родительский термин zagorodnaya-nedvizhimost, берем только дочерние
                if ($term->parent > 0 || $term->slug !== 'zagorodnaya-nedvizhimost') {
                    $filter_data['property_types'][] = [
                        'value' => $term->slug,
                        'label' => $term->name,
                        'count' => intval($term->count),
                    ];
                }
            }
        }
    }
}

// Если rooms_options пустой, получаем данные напрямую из базы
if (empty($filter_data['rooms_options'])) {
    global $wpdb;

    // Получаем родительский термин
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

    if ($parent_term && !is_wp_error($parent_term)) {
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

        $rooms_query = "
            SELECT DISTINCT pm.meta_value AS room_value, COUNT(DISTINCT p.ID) AS count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'rooms'
				AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
			GROUP BY pm.meta_value
			ORDER BY
				CASE
					WHEN pm.meta_value = 'studio' OR pm.meta_value = '1' THEN 1
					WHEN pm.meta_value = 'free' OR pm.meta_value = '0' THEN 0
					ELSE CAST(pm.meta_value AS UNSIGNED)
				END
        ";

        $rooms_db = $wpdb->get_results($rooms_query);
        if ($rooms_db) {
            $filter_data['rooms_options'] = [];
            foreach ($rooms_db as $room) {
                $raw_value = $room->room_value;
                $count = intval($room->count);

                if ($raw_value === 'free' || $raw_value === '0') {
                    $filter_data['rooms_options'][] = [
                        'value' => 'free',
                        'label' => 'Свободная планировка',
                        'count' => $count,
                    ];
                    continue;
                }

                if ($raw_value === 'studio') {
                    $filter_data['rooms_options'][] = [
                        'value' => '1',
                        'label' => 'Студия',
                        'count' => $count,
                    ];
                    continue;
                }

                $room_value = intval($raw_value);
                if ($room_value > 0) {
                    $filter_data['rooms_options'][] = [
                        'value' => (string) $room_value,
                        'label' => sprintf('%d-комнатный', $room_value),
                        'count' => $count,
                    ];
                }
            }
        }
    }

    // Если все еще пусто, используем стандартные значения
    if (empty($filter_data['rooms_options'])) {
        $filter_data['rooms_options'] = [
            ['value' => '1', 'label' => '1-комнатный', 'count' => 0],
            ['value' => '2', 'label' => '2-комнатный', 'count' => 0],
            ['value' => '3', 'label' => '3-комнатный', 'count' => 0],
            ['value' => '4', 'label' => '4-комнатный', 'count' => 0],
            ['value' => 'free', 'label' => 'Свободная планировка', 'count' => 0],
        ];
    }
}

// Если floors_options пустой, получаем данные напрямую из базы
if (empty($filter_data['floors_options'])) {
    global $wpdb;

    // Получаем родительский термин
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

    if ($parent_term && !is_wp_error($parent_term)) {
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

        $floors_query = "
            SELECT DISTINCT pm.meta_value AS floor_value, COUNT(DISTINCT p.ID) AS count
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE " . implode(' AND ', $base_where) . "
            AND pm.meta_key = 'floors'
            AND pm.meta_value != ''
            AND pm.meta_value IS NOT NULL
            GROUP BY pm.meta_value
            ORDER BY CAST(pm.meta_value AS UNSIGNED)
        ";

        $floors_db = $wpdb->get_results($floors_query);
        if ($floors_db) {
            $filter_data['floors_options'] = [];
            foreach ($floors_db as $floor) {
                $floor_value = intval($floor->floor_value);
                if ($floor_value > 0) {
                    $filter_data['floors_options'][] = [
                        'value' => (string) $floor_value,
                        'label' => (string) $floor_value,
                        'count' => intval($floor->count),
                    ];
                }
            }
        }
    }

    // Если все еще пусто, используем стандартные значения
    if (empty($filter_data['floors_options'])) {
        $filter_data['floors_options'] = [
            ['value' => '1', 'label' => '1', 'count' => 0],
            ['value' => '2', 'label' => '2', 'count' => 0],
            ['value' => '3', 'label' => '3', 'count' => 0],
        ];
    }
}

// Если finishing_options пустой, получаем данные напрямую из базы
if (empty($filter_data['finishing_options'])) {
    global $wpdb;

    // Получаем родительский термин
    $parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

    if ($parent_term && !is_wp_error($parent_term)) {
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

            $filter_data['finishing_options'] = [];
            foreach ($finishing_db as $finishing) {
                $label = isset($finishing_labels[$finishing->finishing_value])
                    ? $finishing_labels[$finishing->finishing_value]
                    : $finishing->finishing_value;

                $filter_data['finishing_options'][] = [
                    'value' => $finishing->finishing_value,
                    'label' => $label,
                    'count' => intval($finishing->count),
                ];
            }
        }
    }

    // Если все еще пусто, используем стандартные значения
    if (empty($filter_data['finishing_options'])) {
        $filter_data['finishing_options'] = [
            ['value' => 'clean', 'label' => 'Чистовая', 'count' => 0],
            ['value' => 'euro', 'label' => 'Евро', 'count' => 0],
            ['value' => 'furnished', 'label' => 'Чистовая с мебелью', 'count' => 0],
            ['value' => 'standard', 'label' => 'Стандарт', 'count' => 0],
            ['value' => 'pre-clean', 'label' => 'Предчистовая', 'count' => 0],
            ['value' => 'unfinished', 'label' => 'Без отделки', 'count' => 0],
        ];
    }
}

// Если данных нет, создаем пустую структуру
if (empty($filter_data) || !is_array($filter_data)) {
    $filter_data = [
        'property_types' => [],
        'rooms_options' => [],
        'floors_options' => [],
        'finishing_options' => [],
        'land_area_range' => ['min' => 0, 'max' => 0],
        'price_range' => ['min' => 0, 'max' => 0],
    ];
}
?>

<form class="filters doma-filters" action="" method="">
    <div class="filter-blk filter1">
        <div class="custom-select-wrapper">
            <select name="property_type" id="doma-property_type">
                <?php
                // Определяем значение по умолчанию - текущий термин из URL
                $default_property_type = $url_params['property_type'] ?: $current_property_type;
                $default_label = empty($default_property_type) ? 'Все типы' : 'Дома';
                ?>
                <option value="" <?php selected($default_property_type, ''); ?>>Все типы</option>
                <?php

                // Находим метку для текущего термина
                foreach ($filter_data['property_types'] as $type):
                    if ($type['value'] === $default_property_type) {
                        $default_label = $type['label'];
                    }
                    ?>
                    <option value="<?php echo esc_attr($type['value']); ?>" <?php selected($default_property_type, $type['value']); ?>>
                        <?php echo esc_html($type['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php
                $selected_type = $default_label;
                // Если текущий термин не найден в списке, используем его название
                if ($default_property_type && $selected_type === 'Дома') {
                    $term = get_term_by('slug', $default_property_type, 'property_type');
                    if ($term && !is_wp_error($term)) {
                        $selected_type = $term->name;
                    }
                }
                echo esc_html($selected_type);
                ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo empty($default_property_type) ? 'selected' : ''; ?>"
                        data-value="">
                        Все типы
                    </div>
                    <?php foreach ($filter_data['property_types'] as $type): ?>
                        <div class="custom-option <?php echo $default_property_type === $type['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($type['value']); ?>">
                            <?php echo esc_html($type['label']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
        // Отладка (включается только для админа и только при ?doma_debug=1)
        $doma_debug = current_user_can('manage_options') && isset($_GET['doma_debug']);
        if ($doma_debug):
            ?>
            <div id="doma-debug-panel"
                style="margin-top:10px;padding:10px;border:1px dashed #999;background:#fff;font:12px/1.4 monospace;">
                <div><strong>Doma filter debug</strong> (enabled)</div>
                <div>current_term.slug: <?php echo esc_html($current_term->slug ?? ''); ?></div>
                <div>current_property_type: <?php echo esc_html($current_property_type); ?></div>
                <div>url_params[property_type]: <?php echo esc_html($url_params['property_type'] ?? ''); ?></div>
                <div>default_property_type: <?php echo esc_html($default_property_type); ?></div>
                <div>options count: <?php echo esc_html((string) count($filter_data['property_types'] ?? [])); ?></div>
                <div style="margin-top:6px;">options values:</div>
                <pre style="margin:6px 0 0;white-space:pre-wrap;"><?php
                $opts = [];
                foreach (($filter_data['property_types'] ?? []) as $t) {
                    $opts[] = ($t['value'] ?? '') . ' => ' . ($t['label'] ?? '');
                }
                echo esc_html(implode("\n", $opts));
                ?></pre>
                <div style="margin-top:6px;">JS:</div>
                <pre id="doma-debug-log" style="margin:6px 0 0;white-space:pre-wrap;"></pre>
            </div>
            <script>
                window.DOMA_FILTER_DEBUG = true;
            </script>
        <?php endif; ?>
    </div>

    <div class="filter-blk filter2">
        <div class="custom-select-wrapper">
            <select name="rooms" id="doma-rooms">
                <option value="">Комнатность</option>
                <?php foreach ($filter_data['rooms_options'] as $room): ?>
                    <option value="<?php echo esc_attr($room['value']); ?>" <?php selected($url_params['rooms'], $room['value']); ?>>
                        <?php echo esc_html($room['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php
                $selected_room = 'Комнатность';
                foreach ($filter_data['rooms_options'] as $room) {
                    if ($room['value'] === $url_params['rooms']) {
                        $selected_room = $room['label'];
                        break;
                    }
                }
                echo esc_html($selected_room);
                ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo empty($url_params['rooms']) ? 'selected' : ''; ?>"
                        data-value="">Комнатность</div>
                    <?php foreach ($filter_data['rooms_options'] as $room): ?>
                        <div class="custom-option <?php echo $url_params['rooms'] === $room['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($room['value']); ?>">
                            <?php echo esc_html($room['label']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter7">
        <div class="custom-select-wrapper">
            <select name="floors" id="doma-floors">
                <option value="">Этажей</option>
                <?php foreach ($filter_data['floors_options'] as $floor): ?>
                    <option value="<?php echo esc_attr($floor['value']); ?>" <?php selected($url_params['floors'], $floor['value']); ?>>
                        <?php echo esc_html($floor['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php
                $selected_floor = 'Этажей';
                foreach ($filter_data['floors_options'] as $floor) {
                    if ($floor['value'] === $url_params['floors']) {
                        $selected_floor = $floor['label'];
                        break;
                    }
                }
                echo esc_html($selected_floor);
                ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo empty($url_params['floors']) ? 'selected' : ''; ?>"
                        data-value="">Этажей</div>
                    <?php foreach ($filter_data['floors_options'] as $floor): ?>
                        <div class="custom-option <?php echo $url_params['floors'] === $floor['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($floor['value']); ?>">
                            <?php echo esc_html($floor['label']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter3 filter-form">
        <span>Участок, м²</span>
        <span>от</span>
        <input type="text" name="land_area_min" id="doma-land_area_min"
            placeholder="<?php echo esc_attr($filter_data['land_area_range']['min'] ?? '0'); ?>"
            value="<?php echo esc_attr($url_params['land_area_min']); ?>">
        <span>до</span>
        <input type="text" name="land_area_max" id="doma-land_area_max"
            placeholder="<?php echo esc_attr($filter_data['land_area_range']['max'] ?? '0'); ?>"
            value="<?php echo esc_attr($url_params['land_area_max']); ?>">
        <span>м²</span>
    </div>

    <div class="filter-blk filter4">
        <div class="custom-select-wrapper">
            <select name="finishing" id="doma-finishing">
                <option value="">С отделкой, Под отделку</option>
                <?php foreach ($filter_data['finishing_options'] as $finishing): ?>
                    <option value="<?php echo esc_attr($finishing['value']); ?>" <?php selected($url_params['finishing'], $finishing['value']); ?>>
                        <?php echo esc_html($finishing['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php
                $selected_finishing = 'С отделкой, Под отделку';
                foreach ($filter_data['finishing_options'] as $finishing) {
                    if ($finishing['value'] === $url_params['finishing']) {
                        $selected_finishing = $finishing['label'];
                        break;
                    }
                }
                echo esc_html($selected_finishing);
                ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo empty($url_params['finishing']) ? 'selected' : ''; ?>"
                        data-value="">С отделкой, Под отделку</div>
                    <?php foreach ($filter_data['finishing_options'] as $finishing): ?>
                        <div class="custom-option <?php echo $url_params['finishing'] === $finishing['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($finishing['value']); ?>">
                            <?php echo esc_html($finishing['label']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter5 filter-form">
        <span>Цена</span>
        <span>от</span>
        <input type="text" name="price_min" id="doma-price_min"
            placeholder="<?php echo esc_attr(isset($filter_data['price_range']['min']) ? number_format($filter_data['price_range']['min'], 0, '', ' ') : '0'); ?>"
            value="<?php echo esc_attr($url_params['price_min'] ? number_format($url_params['price_min'], 0, '', ' ') : ''); ?>">
        <span>до</span>
        <input type="text" name="price_max" id="doma-price_max"
            placeholder="<?php echo esc_attr(isset($filter_data['price_range']['max']) ? number_format($filter_data['price_range']['max'], 0, '', ' ') : '0'); ?>"
            value="<?php echo esc_attr($url_params['price_max'] ? number_format($url_params['price_max'], 0, '', ' ') : ''); ?>">
        <span>₽</span>
    </div>

    <div class="filter-blk filter6">
        <div class="search">
            <input type="text" name="search" id="doma-search" placeholder="Район, шоссе, поселок или ID"
                value="<?php echo esc_attr($url_params['search']); ?>">
            <button type="submit" class="btn"></button>
        </div>
    </div>

    <div class="filter-more 0">
        <span class="filtr-more-btn">Еще фильтры</span>
        <a href="#" class="filtr-view">Смотреть на карте</a>
        <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
        <button type="button" class="btn btn-blue filtr-btn-view">Показать 0 предложений</button>
    </div>
</form>

<div class="offer-list">
    <ul class="unstyled">
        <?php
        // Используем текущий тип недвижимости
        if (empty($current_property_type)) {
            $current_property_type = 'zagorodnaya-nedvizhimost';
        }

        // Получаем характеристики с подсчетом
        $features = nedv_doma_get_property_features_with_count($current_property_type);
        if (!is_array($features)) {
            $features = array();
        }

        // Получаем комнаты с подсчетом
        $rooms = nedv_doma_get_rooms_with_count($current_property_type);
        if (!is_array($rooms)) {
            $rooms = array();
        }

        // Объединяем характеристики и комнаты
        $all_offers = array_merge($features, $rooms);
        // Сортируем по количеству объектов (по убыванию)
        usort($all_offers, function ($a, $b) {
            return $b['count'] - $a['count'];
        });

        // Ограничиваем количество показываемых предложений
        $all_offers = array_slice($all_offers, 0, 6);
        foreach ($all_offers as $offer):
            $offer_url = isset($offer['url']) ? $offer['url'] : '#';
            $offer_name = esc_html($offer['name']);
            $offer_count = number_format($offer['count'], 0, '', ' ');
            ?>
            <li><a href="<?php echo esc_url($offer_url); ?>"><?php echo $offer_name; ?></a>
                <span><?php echo $offer_count; ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <button class="toggle-offers-btn"><img
            src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-select2.svg'); ?>"
            alt=""></button>
</div>

<?php
// Получаем общее количество объектов для счетчика
// Показываем общее количество объектов в zagorodnaya-nedvizhimost без учета фильтров
// JavaScript обновит это значение при изменении фильтров
$total_properties = 0;

// Получаем родительский термин zagorodnaya-nedvizhimost
$parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

if ($parent_term && !is_wp_error($parent_term)) {
    // Простой запрос для подсчета всех объектов в zagorodnaya-nedvizhimost
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'tax_query' => [
            [
                'taxonomy' => 'property_type',
                'field' => 'term_id',
                'terms' => $parent_term->term_id,
                'include_children' => true,
            ],
        ],
    ];

    $query = new WP_Query($args);
    $total_properties = $query->found_posts;
    wp_reset_postdata();
}
?>

<div class="filters flex apartment-filters">
    <div class="filter-item">
        <span><?php esc_html_e('Найдено предложений:', 'nedv'); ?></span>
        <span class="count"
            data-initial-count="<?php echo esc_attr($total_properties); ?>"><?php echo number_format($total_properties, 0, '', ' '); ?></span>
    </div>
    <div class="filter-btn-group">
        <button class="filter-btn filter-btn-table icon1 active"
            data-view="table"><?php esc_html_e('Плиткой', 'nedv'); ?></button>
        <button class="filter-btn filter-btn-list icon2"
            data-view="list"><?php esc_html_e('Списком', 'nedv'); ?></button>
        <button class="filter-btn icon3"><?php esc_html_e('Показать на карте', 'nedv'); ?></button>
    </div>
    <div class="sort-dropdown flex">
        <span data-original-text="<?php esc_attr_e('Сортировать по:', 'nedv'); ?>"
            style="cursor: default;"><?php esc_html_e('Сортировать по:', 'nedv'); ?></span>
        <div class="custom-select-wrapper">
            <select name="sorting" id="doma-sorting">
                <option value="default"><?php esc_html_e('Умолчанию', 'nedv'); ?></option>
                <option value="price_asc"><?php esc_html_e('По цене (сначала дешевле)', 'nedv'); ?></option>
                <option value="price_desc"><?php esc_html_e('По цене (сначала дороже)', 'nedv'); ?></option>
                <option value="area"><?php esc_html_e('По общей площади', 'nedv'); ?></option>
                <option value="newest"><?php esc_html_e('Сначала новые', 'nedv'); ?></option>
                <option value="oldest"><?php esc_html_e('Сначала старые', 'nedv'); ?></option>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php esc_html_e('Умолчанию', 'nedv'); ?></div>
                <div class="custom-options">
                    <div class="custom-option selected" data-value="default"><?php esc_html_e('Умолчанию', 'nedv'); ?>
                    </div>
                    <div class="custom-option" data-value="price_asc">
                        <?php esc_html_e('По цене (сначала дешевле)', 'nedv'); ?>
                    </div>
                    <div class="custom-option" data-value="price_desc">
                        <?php esc_html_e('По цене (сначала дороже)', 'nedv'); ?>
                    </div>
                    <div class="custom-option" data-value="area"><?php esc_html_e('По общей площади', 'nedv'); ?></div>
                    <div class="custom-option" data-value="newest"><?php esc_html_e('Сначала новые', 'nedv'); ?></div>
                    <div class="custom-option" data-value="oldest"><?php esc_html_e('Сначала старые', 'nedv'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
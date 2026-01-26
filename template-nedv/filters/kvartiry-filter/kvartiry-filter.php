<?php
/**
 * Фильтр для страницы квартир (kvartiry.php)
 * Работает только с терминами из gorodskaya-nedvizhimost
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции фильтра с проверкой существования
$functions_file = get_template_directory() . '/template-nedv/filters/kvartiry-filter/kvartiry-filter-functions.php';
if (file_exists($functions_file)) {
    require_once $functions_file;
} else {
    // Если файл не найден, возвращаем пустую структуру
    if (!function_exists('nedv_kvartiry_get_filter_data')) {
        function nedv_kvartiry_get_filter_data($url_params = [])
        {
            return [
                'property_types' => [],
                'rooms_options' => [],
                'finishing_options' => [],
                'area_range' => ['min' => 0, 'max' => 0],
                'price_range' => ['min' => 0, 'max' => 0],
            ];
        }
    }
}

// Получаем параметры из URL
$current_term = get_queried_object();
$current_property_type = '';

// Определяем текущий тип недвижимости из URL
if ($current_term && isset($current_term->slug) && $current_term->taxonomy === 'property_type') {
    $current_property_type = $current_term->slug;

    // Если это родительский термин gorodskaya-nedvizhimost, используем пустое значение
    if ($current_property_type === 'gorodskaya-nedvizhimost') {
        $current_property_type = '';
    }
}

// Обработка rooms как массива для множественного выбора
$rooms_param = isset($_GET['rooms']) ? $_GET['rooms'] : '';
$rooms_array = [];
if (is_array($rooms_param)) {
    $rooms_array = array_map('sanitize_text_field', $rooms_param);
} elseif (!empty($rooms_param)) {
    // Если передан как строка через запятую (например, "1,2,3")
    $rooms_array = array_map('trim', explode(',', sanitize_text_field($rooms_param)));
}

$url_params = [
    'property_type' => isset($_GET['property_type']) ? sanitize_text_field($_GET['property_type']) : $current_property_type,
    'rooms' => $rooms_array,
    'area_min' => isset($_GET['area_min']) ? intval(str_replace(' ', '', $_GET['area_min'])) : '',
    'area_max' => isset($_GET['area_max']) ? intval(str_replace(' ', '', $_GET['area_max'])) : '',
    'finishing' => isset($_GET['finishing']) ? sanitize_text_field($_GET['finishing']) : '',
    'price_min' => isset($_GET['price_min']) ? intval(str_replace(' ', '', $_GET['price_min'])) : '',
    'price_max' => isset($_GET['price_max']) ? intval(str_replace(' ', '', $_GET['price_max'])) : '',
    'search' => isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '',
];

// Если property_type не указан, используем текущий термин
if (empty($url_params['property_type']) && !empty($current_property_type)) {
    $url_params['property_type'] = $current_property_type;
}

// Получаем данные фильтрации
if (function_exists('nedv_kvartiry_get_filter_data')) {
    $filter_data = nedv_kvartiry_get_filter_data($url_params);
} else {
    $filter_data = [
        'property_types' => [],
        'rooms_options' => [],
        'finishing_options' => [],
        'area_range' => ['min' => 0, 'max' => 0],
        'price_range' => ['min' => 0, 'max' => 0],
    ];
}

// Если данных нет или property_types пустой, получаем термины напрямую
if (empty($filter_data['property_types'])) {
    // Получаем родительский термин gorodskaya-nedvizhimost
    $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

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
                // Пропускаем родительский термин gorodskaya-nedvizhimost, берем только дочерние
                if ($term->parent > 0 || $term->slug !== 'gorodskaya-nedvizhimost') {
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
    $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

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

        $rooms_db = $wpdb->get_results($rooms_query);
        if ($rooms_db) {
            $filter_data['rooms_options'] = [];
            foreach ($rooms_db as $room) {
                $room_label = $room->room_value;
                if (is_numeric($room->room_value)) {
                    $room_label = $room->room_value . '-комнатная';
                }
                $filter_data['rooms_options'][] = [
                    'value' => $room->room_value,
                    'label' => $room_label,
                    'count' => intval($room->count),
                ];
            }
        }
    }

    // Если все еще пусто, используем стандартные значения
    if (empty($filter_data['rooms_options'])) {
        $filter_data['rooms_options'] = [
            ['value' => '1', 'label' => '1-комнатная', 'count' => 0],
            ['value' => '2', 'label' => '2-комнатная', 'count' => 0],
            ['value' => '3', 'label' => '3-комнатная', 'count' => 0],
            ['value' => '4', 'label' => '4-комнатная', 'count' => 0],
            ['value' => 'studio', 'label' => 'Студия', 'count' => 0],
        ];
    }
}

// Если finishing_options пустой, получаем данные напрямую из базы
if (empty($filter_data['finishing_options'])) {
    global $wpdb;

    // Получаем родительский термин
    $parent_term = get_term_by('slug', 'gorodskaya-nedvizhimost', 'property_type');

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
        'finishing_options' => [],
        'area_range' => ['min' => 0, 'max' => 0],
        'price_range' => ['min' => 0, 'max' => 0],
    ];
}
?>

<form class="filters kvartiry-filters" action="" method="">
    <div class="filter-blk filter1">
        <div class="custom-select-wrapper">
            <select name="property_type" id="kvartiry-property_type">
                <option value="">Все</option>
                <?php
                // Определяем значение по умолчанию
                $default_property_type = $url_params['property_type'] ?: $current_property_type;
                $default_label = 'Все';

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
                <div class="custom-select__trigger"><?php echo esc_html($default_label); ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo empty($default_property_type) ? 'selected' : ''; ?>"
                        data-value="">Все</div>
                    <?php foreach ($filter_data['property_types'] as $type): ?>
                        <div class="custom-option <?php echo $default_property_type === $type['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($type['value']); ?>">
                            <?php echo esc_html($type['label']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter2">
        <div class="custom-select-wrapper custom-select-multiple" data-select-id="kvartiry-rooms">
            <select name="rooms[]" id="kvartiry-rooms" multiple style="display: none;">
                <?php foreach ($filter_data['rooms_options'] as $room): ?>
                    <option value="<?php echo esc_attr($room['value']); ?>" <?php echo in_array($room['value'], $url_params['rooms']) ? 'selected' : ''; ?>>
                        <?php echo esc_html($room['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger">Выберите...</div>
                <div class="custom-selected-tags" style="display: none;"></div>
                <div class="custom-options">
                    <?php foreach ($filter_data['rooms_options'] as $room): ?>
                        <div class="custom-option <?php echo in_array($room['value'], $url_params['rooms']) ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($room['value']); ?>">
                            <span class="custom-option-text"><?php echo esc_html($room['label']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter3 filter-form">
        <span>Площадь, м²</span>
        <span>от</span>
        <input type="text" name="area_min" id="kvartiry-area_min"
            value="<?php echo esc_attr($url_params['area_min']); ?>" inputmode="numeric">
        <span>до</span>
        <input type="text" name="area_max" id="kvartiry-area_max"
            value="<?php echo esc_attr($url_params['area_max']); ?>" inputmode="numeric">
        <span>м²</span>
    </div>

    <div class="filter-blk filter4">
        <div class="custom-select-wrapper">
            <select name="finishing" id="kvartiry-finishing">
                <option value="">Отделка</option>
                <?php foreach ($filter_data['finishing_options'] as $finishing): ?>
                    <option value="<?php echo esc_attr($finishing['value']); ?>" <?php selected($url_params['finishing'], $finishing['value']); ?>>
                        <?php echo esc_html($finishing['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger">Отделка</div>
                <div class="custom-options">
                    <div class="custom-option selected" data-value="">Отделка</div>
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
        <input type="text" name="price_min" id="kvartiry-price_min"
            value="<?php echo esc_attr($url_params['price_min']); ?>" inputmode="numeric">
        <span>до</span>
        <input type="text" name="price_max" id="kvartiry-price_max"
            value="<?php echo esc_attr($url_params['price_max']); ?>" inputmode="numeric">
        <span>₽</span>
    </div>

    <div class="filter-blk filter6">
        <div class="search">
            <input type="text" name="search" id="kvartiry-search" placeholder="Адрес, ЖК или ID"
                value="<?php echo esc_attr($url_params['search']); ?>">
            <button type="submit" class="btn"></button>
        </div>
    </div>
    <div class="filter-more ddd">
        <span class="filtr-more-btn">Еще фильтры</span>
        <a href="<?php echo home_url('/poisk-kvartir/'); ?>" class="filtr-view">Смотреть на карте</a>
        <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
        <button type="button" class="btn btn-blue filtr-btn-view">Показать предложения</button>
    </div>
</form>
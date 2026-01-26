<?php
/**
 * Фильтр недвижимости для главной страницы
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем динамические данные для фильтра из базы данных
function get_dynamic_filter_data()
{
    // Проверяем кэш
    $cache_key = 'home_filter_data';
    $cached_data = get_transient($cache_key);

    if ($cached_data !== false) {
        return $cached_data;
    }

    global $wpdb;

    // Получаем уникальные типы недвижимости из таксономии
    $property_types_query = "
        SELECT DISTINCT t.name as type, t.slug as value
        FROM {$wpdb->terms} t
        INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
        INNER JOIN {$wpdb->term_relationships} tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
        INNER JOIN {$wpdb->posts} p ON tr.object_id = p.ID
        WHERE tt.taxonomy = 'property_type'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        ORDER BY t.name
    ";

    $property_types_db = $wpdb->get_results($property_types_query);
    $property_types = [];

    if (!empty($property_types_db)) {
        foreach ($property_types_db as $type) {
            $property_types[] = [
                'type' => $type->type,
                'value' => $type->value // Уже slug из таксономии
            ];
        }
    } else {
        // Fallback значения
        $property_types = [
            ['type' => 'Квартиры', 'value' => 'kvartiry'],
            ['type' => 'Апартаменты', 'value' => 'apartamenty'],
            ['type' => 'Пентхаусы', 'value' => 'penthausy'],
            ['type' => 'Таунхаусы', 'value' => 'taunhausy'],
            ['type' => 'Особняки', 'value' => 'osobnyaki'],
            ['type' => 'Москва-Сити', 'value' => 'moscow-city'],
            ['type' => 'Жилые комплексы', 'value' => 'zhk']
        ];
    }

    // Получаем настройки сортировки и кастомных названий из админки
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

    // Получаем уникальные типы комнат из базы
    $rooms_query = "
        SELECT DISTINCT pm.meta_value as room_value
        FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        WHERE pm.meta_key = 'rooms'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        AND pm.meta_value != ''
        ORDER BY CAST(pm.meta_value AS UNSIGNED)
    ";

    $rooms_db = $wpdb->get_results($rooms_query);
    $room_types = [];

    if (!empty($rooms_db)) {
        foreach ($rooms_db as $room) {
            $room_num = intval($room->room_value);
            // Форматируем как "1-комнатная", "2-комнатная" и т.д.
            if ($room_num > 0) {
                $room_types[] = [
                    'type' => $room_num . '-комнатная',
                    'value' => (string) $room_num
                ];
            }
        }
    }

    // Если нет данных из БД, используем дефолтные значения
    if (empty($room_types)) {
        $room_types = [
            ['type' => '1-комнатная', 'value' => '1'],
            ['type' => '2-комнатная', 'value' => '2'],
            ['type' => '3-комнатная', 'value' => '3'],
            ['type' => '4-комнатная', 'value' => '4'],
            ['type' => '5-комнатная', 'value' => '5']
        ];
    }

    // Получаем типы отделки через универсальную функцию
    $finishing_types = nedv_get_finishing_types([
        'property_type_slug' => null, // Все типы недвижимости
        'include_count' => false,
        'use_fallback' => true,
        'output_key' => 'type',
        'sanitize_value' => true
    ]);

    // Получаем общее количество предложений
    $total_query = $wpdb->prepare("
        SELECT COUNT(*) as total
        FROM {$wpdb->posts} p
        WHERE p.post_type = 'property'
        AND p.post_status = 'publish'
    ");

    $total_result = $wpdb->get_var($total_query);
    $total_offers = $total_result ? number_format($total_result, 0, '.', ' ') : '5270';

    $result = [
        'property_types' => $property_types,
        'room_types' => $room_types,
        'finishing_types' => $finishing_types,
        'total_offers' => $total_offers
    ];

    // Сохраняем в кэш на 1 час
    set_transient($cache_key, $result, HOUR_IN_SECONDS);

    return $result;
}

// Функция для очистки кэша фильтра
function clear_home_filter_cache()
{
    delete_transient('home_filter_data');
}

// Добавляем возможность очистить кэш через URL параметр (для отладки)
if (isset($_GET['clear_filter_cache']) && current_user_can('manage_options')) {
    clear_home_filter_cache();
    echo '<div style="background: #d4edda; border: 3px solid #28a745; padding: 20px; margin: 20px; z-index: 99999; position: relative;">';
    echo '<h3 style="color: #155724;">✅ Кэш фильтра очищен!</h3>';
    echo '<p>Обновите страницу без параметра clear_filter_cache</p>';

    // Показываем отладочную информацию
    $sort_settings = nedv_get_property_type_sort_order_from_admin();
    echo '<div style="margin-top: 20px; padding: 10px; background: #f8f9fa; border: 1px solid #dee2e6;">';
    echo '<strong>Отладочная информация:</strong><br>';
    echo 'Настройки сортировки: ' . ($sort_settings ? 'Найдены' : 'Не найдены') . '<br>';
    if ($sort_settings) {
        echo 'Порядок сортировки: ' . implode(', ', $sort_settings['sort_order']) . '<br>';
        echo 'Кастомные названия: ' . count($sort_settings['custom_labels']) . ' шт.<br>';
        foreach ($sort_settings['custom_labels'] as $slug => $label) {
            echo "  - {$slug}: {$label}<br>";
        }
    }
    echo '</div>';
    echo '</div>';
}

// Очищаем кэш при сохранении недвижимости
add_action('save_post', function ($post_id) {
    if (get_post_type($post_id) === 'property') {
        clear_home_filter_cache();
    }
});

// Очищаем кэш при изменении настроек ACF (опции фильтров)
add_action('acf/save_post', function ($post_id) {
    if ($post_id === 'options') {
        clear_home_filter_cache();
    }
});

// Получаем динамические данные
$filter_data = get_dynamic_filter_data();
$property_types = $filter_data['property_types'];
$room_types = $filter_data['room_types'];
$finishing_types = $filter_data['finishing_types'];
$total_offers = $filter_data['total_offers'];

// Определяем значение по умолчанию для property_type
$default_property_type = '';
$default_property_type_label = 'Все';

// Проверяем URL параметры
if (isset($_GET['property_type']) && !empty($_GET['property_type'])) {
    $default_property_type = sanitize_text_field($_GET['property_type']);
    // Находим label для выбранного типа
    foreach ($property_types as $type) {
        if ($type['value'] === $default_property_type) {
            $default_property_type_label = $type['type'];
            break;
        }
    }
} else {
    // Если нет параметра в URL, проверяем текущий термин таксономии
    if (is_tax('property_type')) {
        $current_term = get_queried_object();
        if ($current_term && isset($current_term->slug)) {
            // Если это родительский термин "gorodskaya-nedvizhimost", устанавливаем "kvartiry" по умолчанию
            if ($current_term->slug === 'gorodskaya-nedvizhimost') {
                $default_property_type = 'kvartiry';
                $default_property_type_label = 'Квартиры';
            } else {
                // Для других терминов используем их slug
                $default_property_type = $current_term->slug;
                $default_property_type_label = $current_term->name;
            }
        }
    }
}

?>

<form class="filters" action="" method="" novalidate>
    <div class="filter-blk filter1">
        <div class="custom-select-wrapper">
            <select name="property_type" id="property_type">
                <option value="" <?php echo $default_property_type === '' ? 'selected' : ''; ?>>Все</option>
                <?php foreach ($property_types as $type): ?>
                    <option value="<?php echo esc_attr($type['value']); ?>" <?php echo $default_property_type === $type['value'] ? 'selected' : ''; ?>>
                        <?php echo esc_html($type['type']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger"><?php echo esc_html($default_property_type_label); ?></div>
                <div class="custom-options">
                    <div class="custom-option <?php echo $default_property_type === '' ? 'selected' : ''; ?>"
                        data-value="">Все</div>
                    <?php foreach ($property_types as $type): ?>
                        <div class="custom-option <?php echo $default_property_type === $type['value'] ? 'selected' : ''; ?>"
                            data-value="<?php echo esc_attr($type['value']); ?>">
                            <?php echo esc_html($type['type']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter2">
        <div class="custom-select-wrapper custom-select-multiple" data-select-id="rooms">
            <select name="rooms[]" id="rooms" multiple style="display: none;">
                <?php foreach ($room_types as $room): ?>
                    <option value="<?php echo esc_attr($room['value']); ?>"><?php echo esc_html($room['type']); ?></option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger">Выберите...</div>
                <div class="custom-selected-tags" style="display: none;"></div>
                <div class="custom-options">
                    <?php foreach ($room_types as $room): ?>
                        <div class="custom-option" data-value="<?php echo esc_attr($room['value']); ?>">
                            <span class="custom-option-text"><?php echo esc_html($room['type']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter3 filter-form">
        <span>Площадь, м²</span>
        <span>от</span> <input type="text" name="area_from" id="area_from" inputmode="numeric">
        <span>до</span><input type="text" name="area_to" id="area_to" inputmode="numeric">
        <span>м²</span>
    </div>

    <div class="filter-blk filter4">
        <div class="custom-select-wrapper">
            <select name="finishing" id="finishing">
                <option value="">Все</option>
                <?php foreach ($finishing_types as $finishing): ?>
                    <option value="<?php echo esc_attr($finishing['value']); ?>"><?php echo esc_html($finishing['type']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="custom-select">
                <div class="custom-select__trigger">Все</div>
                <div class="custom-options">
                    <div class="custom-option selected" data-value="">Все</div>
                    <?php foreach ($finishing_types as $finishing): ?>
                        <div class="custom-option" data-value="<?php echo esc_attr($finishing['value']); ?>">
                            <?php echo esc_html($finishing['type']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk filter5 filter-form">
        <span>Цена</span>
        <span>от</span> <input type="text" name="price_from" id="price_from" inputmode="numeric">
        <span>до</span><input type="text" name="price_to" id="price_to" inputmode="numeric">
        <span>₽</span>
    </div>

    <div class="filter-blk filter6">
        <div class="search">
            <input type="text" name="search" placeholder="Адрес, ЖК или ID">
            <button type="submit" class="btn"></button>
        </div>
    </div>

    <div class="filter-more 8">
        <span class="filtr-more-btn">Еще фильтры</span>
        <a href="<?php echo home_url('/poisk-kvartir/'); ?>" class="filtr-view">Смотреть на карте</a>
        <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
        <button type="submit" class="btn btn-blue filtr-btn-view">Показать <?php echo esc_html($total_offers); ?>
            предложений</button>
    </div>
</form>
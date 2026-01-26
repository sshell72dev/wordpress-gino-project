<?php
/**
 * Общие функции для работы с типами отделки (finishing)
 * 
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Получает стандартные метки для типов отделки
 * 
 * @return array Массив меток в формате ['value' => 'Label']
 */
function nedv_get_finishing_labels()
{
    return [
        'clean' => 'Чистовая',
        'euro' => 'Евро',
        'furnished' => 'Чистовая с мебелью',
        'clean-furnished' => 'Чистовая с мебелью',
        'standard' => 'Стандарт',
        'pre-clean' => 'Предчистовая',
        'unfinished' => 'Без отделки',
        'all' => 'С отделкой, Под отделку',
        'mixed' => 'С отделкой, Под отделку',
        'none' => 'Без отделки'
    ];
}

/**
 * Получает fallback значения для типов отделки
 * 
 * @return array Массив fallback значений
 */
function nedv_get_finishing_fallback()
{
    return [
        ['type' => 'С отделкой, Под отделку', 'value' => 'all'],
        ['type' => 'Евро', 'value' => 'euro'],
        ['type' => 'Стандарт', 'value' => 'standard'],
        ['type' => 'Чистовая с мебелью', 'value' => 'furnished'],
        ['type' => 'Чистовая', 'value' => 'clean'],
        ['type' => 'Предчистовая', 'value' => 'pre-clean'],
        ['type' => 'Без отделки', 'value' => 'unfinished']
    ];
}

/**
 * Получает порядок сортировки типов отделки из настроек ACF
 * 
 * @return array|null Массив значений в порядке сортировки или null, если не задано
 */
function nedv_get_finishing_sort_order_from_admin()
{
    // Проверяем, установлен ли ACF
    if (!function_exists('get_field')) {
        return null;
    }

    // Получаем порядок из опций ACF
    $sort_order_data = get_field('finishing_sort_order', 'option');

    if (empty($sort_order_data) || !is_array($sort_order_data)) {
        return null;
    }

    // Извлекаем только значения (value) в порядке, заданном в админке
    $sort_order = [];
    foreach ($sort_order_data as $item) {
        if (!empty($item['value'])) {
            $sort_order[] = $item['value'];
        }
    }

    return !empty($sort_order) ? $sort_order : null;
}

/**
 * Универсальная функция для получения типов отделки из базы данных
 * 
 * @param array $args {
 *     Параметры запроса:
 *     @type string|array $property_type_slug Тип недвижимости (slug) или массив slug'ов. Если null - все типы
 *     @type bool $include_count Включать ли количество записей (по умолчанию false)
 *     @type bool $use_fallback Использовать ли fallback значения если нет данных (по умолчанию false)
 *     @type string $output_key Ключ для названия в результате: 'type' или 'label' (по умолчанию 'label')
 *     @type bool $sanitize_value Применять ли sanitize_title к значениям (по умолчанию false)
 *     @type array $custom_labels Кастомные метки для переопределения стандартных
 *     @type array $sort_order Массив значений в нужном порядке для сортировки (например: ['euro', 'standard', 'clean']). Если не указан - сортировка по алфавиту
 * }
 * @return array Массив типов отделки в формате [['value' => '...', 'type'/'label' => '...', 'count' => ...]]
 */
function nedv_get_finishing_types($args = [])
{
    global $wpdb;

    // Параметры по умолчанию
    $defaults = [
        'property_type_slug' => null, // null = все типы, строка = один тип, массив = несколько типов
        'include_count' => false,
        'use_fallback' => false,
        'output_key' => 'label', // 'type' или 'label'
        'sanitize_value' => false,
        'custom_labels' => [],
        'sort_order' => null // null = сортировка по алфавиту, массив = кастомный порядок
    ];

    $args = wp_parse_args($args, $defaults);

    // Если sort_order не указан явно, пытаемся получить из админки
    if ($args['sort_order'] === null) {
        $admin_sort_order = nedv_get_finishing_sort_order_from_admin();
        if ($admin_sort_order !== null) {
            $args['sort_order'] = $admin_sort_order;
        }
    }

    // Получаем метки
    $labels = nedv_get_finishing_labels();
    if (!empty($args['custom_labels'])) {
        $labels = array_merge($labels, $args['custom_labels']);
    }

    // Строим SQL запрос
    $select = "SELECT DISTINCT pm.meta_value as value";
    if ($args['include_count']) {
        $select = "SELECT DISTINCT pm.meta_value as value, COUNT(*) as count";
    }

    $from = "FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID";

    $where = "WHERE pm.meta_key = 'finishing'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        AND pm.meta_value != ''";

    // Добавляем фильтрацию по типу недвижимости
    if ($args['property_type_slug'] !== null) {
        if (is_array($args['property_type_slug'])) {
            // Несколько типов через JOIN
            $from .= "
                INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
                INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id";

            // Экранируем значения для безопасности
            $escaped_slugs = array_map(function ($slug) use ($wpdb) {
                return $wpdb->prepare('%s', $slug);
            }, $args['property_type_slug']);
            $slugs_string = implode(',', $escaped_slugs);

            $where .= "
                AND tt.taxonomy = 'property_type'
                AND t.slug IN ($slugs_string)";
        } else {
            // Один тип через EXISTS (более эффективно для одного значения)
            $where .= $wpdb->prepare("
                AND EXISTS (
                    SELECT 1 
                    FROM {$wpdb->term_relationships} tr 
                    INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id 
                    INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id 
                    WHERE tr.object_id = p.ID 
                    AND tt.taxonomy = 'property_type' 
                    AND t.slug = %s
                )", $args['property_type_slug']);
        }
    }

    $order_by = "ORDER BY pm.meta_value";

    if ($args['include_count']) {
        $order_by = "GROUP BY pm.meta_value " . $order_by;
    }

    $query = "$select $from $where $order_by";

    // Выполняем запрос
    $results = $wpdb->get_results($query);

    $finishing_types = [];

    if (!empty($results)) {
        foreach ($results as $finishing) {
            $value = $args['sanitize_value'] ? sanitize_title($finishing->value) : $finishing->value;

            $item = [
                'value' => $value,
                $args['output_key'] => isset($labels[$value]) ? $labels[$value] : $value
            ];

            if ($args['include_count']) {
                $item['count'] = (int) $finishing->count;
            }

            $finishing_types[] = $item;
        }

        // Применяем кастомную сортировку, если указана
        if (!empty($args['sort_order']) && is_array($args['sort_order'])) {
            usort($finishing_types, function ($a, $b) use ($args) {
                $pos_a = array_search($a['value'], $args['sort_order']);
                $pos_b = array_search($b['value'], $args['sort_order']);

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
    } elseif ($args['use_fallback']) {
        // Используем fallback значения
        $fallback = nedv_get_finishing_fallback();

        // Применяем кастомную сортировку к fallback, если указана
        if (!empty($args['sort_order']) && is_array($args['sort_order'])) {
            usort($fallback, function ($a, $b) use ($args) {
                $pos_a = array_search($a['value'], $args['sort_order']);
                $pos_b = array_search($b['value'], $args['sort_order']);

                if ($pos_a !== false && $pos_b !== false) {
                    return $pos_a - $pos_b;
                }
                if ($pos_a !== false) {
                    return -1;
                }
                if ($pos_b !== false) {
                    return 1;
                }
                return 0;
            });
        }

        foreach ($fallback as $item) {
            $finishing_types[] = $item;
        }
    }

    return $finishing_types;
}

/**
 * Получает порядок сортировки и кастомные названия типов недвижимости из настроек ACF
 * 
 * @return array|null Массив в формате ['sort_order' => [...], 'custom_labels' => ['slug' => 'Label']] или null, если не задано
 */
function nedv_get_property_type_sort_order_from_admin()
{
    // Проверяем, установлен ли ACF
    if (!function_exists('get_field')) {
        return null;
    }

    // Получаем порядок из опций ACF
    $sort_order_data = get_field('property_type_sort_order', 'option');

    if (empty($sort_order_data) || !is_array($sort_order_data)) {
        return null;
    }

    // Извлекаем порядок сортировки (value) и кастомные названия (label)
    $sort_order = [];
    $custom_labels = [];

    foreach ($sort_order_data as $item) {
        if (!empty($item['value'])) {
            // value может быть slug (строка) или ID термина (число) в зависимости от return_format
            $slug = null;
            $term = null;

            if (is_numeric($item['value'])) {
                // Если это ID, получаем термин по ID
                $term = get_term((int) $item['value'], 'property_type');
                if ($term && !is_wp_error($term)) {
                    $slug = $term->slug;
                }
            } else {
                // Если это slug, пробуем найти термин по slug
                $slug = sanitize_title($item['value']);
                $term = get_term_by('slug', $slug, 'property_type');

                // Если не нашли по точному совпадению, пробуем найти по частичному совпадению
                if (!$term || is_wp_error($term)) {
                    // Пробуем найти термин, который содержит этот slug или наоборот
                    $all_terms = get_terms([
                        'taxonomy' => 'property_type',
                        'hide_empty' => false,
                    ]);

                    if (!is_wp_error($all_terms) && !empty($all_terms)) {
                        // Пробуем найти по окончанию slug (убираем префикс если есть)
                        $slug_without_prefix = preg_replace('/^[^-]+-/', '', $slug);
                        $slug_parts = explode('-', $slug);
                        $slug_last_parts = array_slice($slug_parts, -2); // Последние 2 части
                        $slug_last_combined = implode('-', $slug_last_parts);

                        // Сначала ищем точное совпадение
                        foreach ($all_terms as $t) {
                            if ($t->slug === $slug) {
                                $term = $t;
                                $slug = $t->slug;
                                break;
                            }
                        }

                        // Если не нашли, ищем по частичному совпадению
                        if (!$term || is_wp_error($term)) {
                            foreach ($all_terms as $t) {
                                // Совпадение по окончанию (без префикса) - приоритет
                                if ($t->slug === $slug_without_prefix) {
                                    $term = $t;
                                    $slug = $t->slug;
                                    break;
                                }
                            }
                        }

                        // Если все еще не нашли, ищем по последним частям
                        if (!$term || is_wp_error($term)) {
                            foreach ($all_terms as $t) {
                                // Совпадение по последним частям slug (например: zagorodnaya-nedvizhimost)
                                if ($t->slug === $slug_last_combined) {
                                    $term = $t;
                                    $slug = $t->slug;
                                    break;
                                }
                            }
                        }

                        // Если все еще не нашли, ищем по вхождению (более короткий slug обычно правильный)
                        if (!$term || is_wp_error($term)) {
                            foreach ($all_terms as $t) {
                                // Один slug содержит другой (для случаев типа taunhausy-zagorodnaya-nedvizhimost vs zagorodnaya-nedvizhimost)
                                // Приоритет: более короткий slug обычно правильный
                                if (strpos($slug, $t->slug) !== false && strlen($t->slug) > 10 && strlen($t->slug) < strlen($slug)) {
                                    $term = $t;
                                    $slug = $t->slug; // Используем более короткий (правильный) slug
                                    break;
                                }
                                // Обратная проверка: если slug из базы содержит slug из ACF
                                if (strpos($t->slug, $slug_without_prefix) !== false && strlen($slug_without_prefix) > 10) {
                                    $term = $t;
                                    $slug = $t->slug; // Используем slug из базы
                                    break;
                                }
                            }
                        }

                        // Последняя попытка: ищем по обратному вхождению (slug из базы содержит часть slug из ACF)
                        if (!$term || is_wp_error($term)) {
                            foreach ($all_terms as $t) {
                                // Если slug из базы содержит последние части slug из ACF
                                if (strpos($t->slug, $slug_last_combined) !== false && strlen($slug_last_combined) > 10) {
                                    $term = $t;
                                    $slug = $t->slug;
                                    break;
                                }
                            }
                        }
                    }
                } else {
                    // Если нашли, используем реальный slug из базы (на случай если был введен неправильный)
                    $slug = $term->slug;
                }
            }

            if (empty($slug) || !$term || is_wp_error($term)) {
                continue;
            }

            $sort_order[] = $slug;

            // Добавляем кастомное название только если оно явно задано пользователем (не пустое)
            // Важно: используем реальный slug из базы ($slug), а не из ACF ($item['value'])
            // $slug уже содержит правильный slug из базы данных после поиска термина
            if (!empty($item['label']) && trim($item['label']) !== '') {
                $custom_labels[$slug] = trim($item['label']);
            }
            // Если кастомное название не задано, не добавляем его в custom_labels
            // Будет использоваться стандартное название из таксономии
        }
    }

    if (empty($sort_order)) {
        return null;
    }

    return [
        'sort_order' => $sort_order,
        'custom_labels' => $custom_labels
    ];
}


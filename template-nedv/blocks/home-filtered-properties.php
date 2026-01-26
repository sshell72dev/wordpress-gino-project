<?php
/**
 * Блок вывода отфильтрованных свойств на главной странице
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем параметры фильтра из URL
$property_type = get_query_var('property_type') ?: '';
$rooms = get_query_var('rooms') ?: '';
$area_from = get_query_var('area_from') ?: '';
$area_to = get_query_var('area_to') ?: '';
$finishing = get_query_var('finishing') ?: '';
$price_from = get_query_var('price_from') ?: '';
$price_to = get_query_var('price_to') ?: '';
$search = get_query_var('search') ?: '';

// Если есть параметры фильтра, выводим результаты
if ($property_type || $rooms || $area_from || $area_to || $finishing || $price_from || $price_to || $search):
    // Строим запрос
    $args = [
        'post_type' => 'property',
        'posts_per_page' => 12,
        'post_status' => 'publish',
        'meta_query' => [],
        'no_found_rows' => false, // Включаем подсчет общего количества для found_posts
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false
    ];

    // Фильтр по типу недвижимости
    if (!empty($property_type)) {
        $args['meta_query'][] = [
            'key' => 'property_type',
            'value' => $property_type,
            'compare' => '='
        ];
    }

    // Фильтр по количеству комнат
    if (!empty($rooms)) {
        $args['meta_query'][] = [
            'key' => 'rooms',
            'value' => $rooms,
            'compare' => '='
        ];
    }

    // Фильтр по площади
    if (!empty($area_from) || !empty($area_to)) {
        if (!empty($area_from) && !empty($area_to)) {
            $args['meta_query'][] = [
                'key' => 'area',
                'value' => [$area_from, $area_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif (!empty($area_from)) {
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
    if (!empty($price_from) || !empty($price_to)) {
        if (!empty($price_from) && !empty($price_to)) {
            $args['meta_query'][] = [
                'key' => 'price',
                'value' => [$price_from, $price_to],
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            ];
        } elseif (!empty($price_from)) {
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
        $args['s'] = $search;
    }

    // Выполняем запрос
    $query = new WP_Query($args);
    ?>

    <section class="filtered-properties" id="filtered-properties-section">
        <div class="container">
            <div class="column-block">
                <h2>Результаты поиска</h2>

                <div class="filters flex">
                    <div class="filter-item">
                        <span><?php esc_html_e('Найдено предложений:', 'nedv'); ?></span>
                        <span class="count"
                            id="home-filter-count"><?php echo number_format($query->found_posts, 0, ',', ' '); ?></span>
                    </div>
                    <div class="filter-btn-group">
                        <button class="filter-btn filter-btn-table icon1 active"
                            data-view="grid"><?php esc_html_e('Плиткой', 'nedv'); ?></button>
                        <button class="filter-btn filter-btn-list icon2"
                            data-view="list"><?php esc_html_e('Списком', 'nedv'); ?></button>
                        <button class="filter-btn icon3"
                            data-action="map"><?php esc_html_e('Показать на карте', 'nedv'); ?></button>
                    </div>
                    <div class="sort-dropdown flex">
                        <span data-original-text="<?php esc_attr_e('Сортировать по:', 'nedv'); ?>"
                            style="cursor: default;"><?php esc_html_e('Сортировать по:', 'nedv'); ?></span>
                        <div class="custom-select-wrapper">
                            <select id="home-filter-sorting">
                                <option value="default"><?php esc_html_e('Умолчанию', 'nedv'); ?></option>
                                <option value="price_asc"><?php esc_html_e('По цене (сначала дешевле)', 'nedv'); ?></option>
                                <option value="price_desc"><?php esc_html_e('По цене (сначала дороже)', 'nedv'); ?></option>
                                <option value="area_desc"><?php esc_html_e('По общей площади', 'nedv'); ?></option>
                                <option value="newest"><?php esc_html_e('Сначала новые', 'nedv'); ?></option>
                                <option value="oldest"><?php esc_html_e('Сначала старые', 'nedv'); ?></option>
                            </select>
                            <div class="custom-select">
                                <div class="custom-select__trigger"><?php esc_html_e('Умолчанию', 'nedv'); ?></div>
                                <div class="custom-options">
                                    <div class="custom-option selected" data-value="default">
                                        <?php esc_html_e('Умолчанию', 'nedv'); ?>
                                    </div>
                                    <div class="custom-option" data-value="price_asc">
                                        <?php esc_html_e('По цене (сначала дешевле)', 'nedv'); ?>
                                    </div>
                                    <div class="custom-option" data-value="price_desc">
                                        <?php esc_html_e('По цене (сначала дороже)', 'nedv'); ?>
                                    </div>
                                    <div class="custom-option" data-value="area_desc">
                                        <?php esc_html_e('По общей площади', 'nedv'); ?>
                                    </div>
                                    <div class="custom-option" data-value="newest">
                                        <?php esc_html_e('Сначала новые', 'nedv'); ?>
                                    </div>
                                    <div class="custom-option" data-value="oldest">
                                        <?php esc_html_e('Сначала старые', 'nedv'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="offers-row offers-table apartment-row" id="home-filter-row">
                    <?php if ($query->have_posts()): ?>
                        <?php
                        $offer_index = 0;
                        while ($query->have_posts()):
                            $query->the_post();
                            echo nedv_render_property_card(get_the_ID(), $offer_index);
                            $offer_index++;
                        endwhile;
                        wp_reset_postdata();
                        ?>
                    <?php else: ?>
                        <div class="no-content">
                            <h2><?php esc_html_e('Объекты не найдены', 'nedv'); ?></h2>
                            <p><?php esc_html_e('Попробуйте изменить параметры фильтра.', 'nedv'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php
endif;
?>
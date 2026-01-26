<?php
/**
 * Расширенный блок "Специальные предложения" c фильтрами/сортировкой
 * Верстка и поведение соответствуют макету index.html (242-1391)
 *
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

$special_title = get_field('special_offers_title') ?: get_field('special_offers_title', 'option') ?: 'Специальные предложения';
$special_subtitle = get_field('special_offers_subtitle') ?: get_field('special_offers_subtitle', 'option') ?: '250 000 объектов жилой и коммерческой недвижимости по Москве';

// Получаем до 12 предложений (можно увеличить)
$offers = get_posts([
    'post_type' => 'property',
    'posts_per_page' => 12,
    'meta_query' => [
        [
            'key' => 'property_is_special',
            'value' => '1',
            'compare' => '='
        ]
    ],
    'post_status' => 'publish',
    'meta_key' => 'price',
    'orderby' => 'date',
    'order' => 'DESC',
]);
?>

<section class="special-offers spec">
    <div class="container">
        <div class="column-block">
            <div class="content">
                <h2 class="title"><?php echo esc_html($special_title); ?></h2>
                <p class="subtitle"><?php echo esc_html($special_subtitle); ?></p>
            </div>

            <div class="filters flex">
                <div class="filter-item">
                    <span><?php esc_html_e('Найдено предложений:', 'nedv'); ?></span>
                    <span class="count" id="so-adv-count">0</span>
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
                    <span><?php esc_html_e('Сортировать по:', 'nedv'); ?></span>
                    <select id="so-adv-sorting">
                        <option value="default"><?php esc_html_e('Умолчанию', 'nedv'); ?></option>
                        <option value="price_asc"><?php esc_html_e('По цене (сначала дешевле)', 'nedv'); ?></option>
                        <option value="price_desc"><?php esc_html_e('По цене (сначала дороже)', 'nedv'); ?></option>
                        <option value="area_desc"><?php esc_html_e('По общей площади', 'nedv'); ?></option>
                        <option value="newest"><?php esc_html_e('Сначала новые', 'nedv'); ?></option>
                        <option value="oldest"><?php esc_html_e('Сначала старые', 'nedv'); ?></option>
                    </select>
                </div>
            </div>

            <div class="offers-row offers-table" id="so-adv-row">
                <?php foreach ($offers as $post):
                    setup_postdata($post);
                    $price = get_field('price') ?: 0;
                    $old_price = get_field('old_price');
                    $area = get_field('area') ?: 0;
                    $floor = get_field('floor');
                    $delivery = get_field('delivery');
                    $building = get_field('building');
                    $complex = get_field('complex');
                    $complex_url = '';
                    if ($complex) {
                        $complex_post = get_post($complex);
                        if ($complex_post) {
                            $complex_url = get_permalink($complex_post->ID);
                        }
                    }
                    $address = get_field('address');
                    $excerpt = get_the_excerpt();
                    $published = get_the_date('U');
                    ?>
                    <div class="offer-item" data-price="<?php echo esc_attr((int) $price); ?>"
                        data-area="<?php echo esc_attr((float) $area); ?>"
                        data-date="<?php echo esc_attr((int) $published); ?>">
                        <div class="offer-image">
                            <div class="swiper offerSwiper">
                                <div class="swiper-wrapper">
                                    <?php
                                    $gallery = get_field('gallery');
                                    $has_gallery = $gallery && is_array($gallery) && count($gallery) > 0;

                                    // Главное изображение
                                    if (has_post_thumbnail()): ?>
                                        <div class="swiper-slide">
                                            <?php echo get_the_post_thumbnail(get_the_ID(), 'large'); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="swiper-slide">
                                            <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/property-default.jpg"
                                                alt="<?php the_title_attribute(); ?>">
                                        </div>
                                    <?php endif;

                                    // Галерея изображений
                                    if ($has_gallery):
                                        foreach ($gallery as $image): ?>
                                            <div class="swiper-slide">
                                                <img src="<?php echo esc_url($image['sizes']['large']); ?>"
                                                    alt="<?php echo esc_attr($image['alt']); ?>">
                                            </div>
                                        <?php endforeach;
                                    endif; ?>
                                </div>
                                <div class="swiper-btn">
                                    <div class="swiper-button-prev"></div>
                                    <div class="swiper-button-next"></div>
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                            <?php if ($has_gallery || has_post_thumbnail()): ?>
                                <div class="swiper offerSwiper2">
                                    <div class="swiper-wrapper">
                                        <?php if (has_post_thumbnail()): ?>
                                            <div class="swiper-slide">
                                                <?php echo get_the_post_thumbnail(get_the_ID(), 'thumbnail'); ?>
                                            </div>
                                        <?php endif;
                                        if ($has_gallery):
                                            foreach ($gallery as $image): ?>
                                                <div class="swiper-slide">
                                                    <img src="<?php echo esc_url($image['sizes']['thumbnail']); ?>"
                                                        alt="<?php echo esc_attr($image['alt']); ?>">
                                                </div>
                                            <?php endforeach;
                                        endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="offer-info flex">
                                <span class="offer-id">ID <?php echo get_the_ID(); ?></span>
                                <span class="favorite-btn"></span>
                            </div>
                        </div>
                        <div class="offer-content">
                            <div class="offer-title">
                                <a href="<?php the_permalink(); ?>">
                                    <span><?php echo esc_html(get_the_title()); ?></span>
                                </a>
                                <p><?php echo esc_html($delivery ?: ''); ?></p>
                                <ul class="offer-tag unstyled">
                                    <?php if (get_field('property_is_action')): ?>
                                        <li class="action"><?php esc_html_e('Акция', 'nedv'); ?></li>
                                    <?php endif;
                                    $finishing = get_field('finishing');
                                    if ($finishing):
                                        $finishing_labels = array(
                                            'clean' => 'Чистовая',
                                            'euro' => 'Евро',
                                            'furnished' => 'Чистовая с мебелью',
                                            'standard' => 'Стандарт'
                                        );
                                        $label = isset($finishing_labels[$finishing]) ? $finishing_labels[$finishing] : $finishing;
                                        echo '<li>' . esc_html($label) . '</li>';
                                    endif; ?>
                                </ul>
                            </div>
                            <div class="offer-developer">
                                <ul class="offer-features unstyled">
                                    <?php if ($building): ?>
                                        <li class="feature building">
                                            <?php if ($complex_url): ?>
                                                <a href="<?php echo esc_url($complex_url); ?>"><?php esc_html_e('ЖК', 'nedv'); ?>
                                                    «<?php echo esc_html($building); ?>»</a>
                                            <?php else: ?>
                                                <?php esc_html_e('ЖК', 'nedv'); ?>
                                                «<?php echo esc_html($building); ?>»
                                            <?php endif; ?>
                                        </li>
                                    <?php endif;
                                    if ($delivery): ?>
                                        <li class="feature delivery"><?php echo esc_html($delivery); ?></li>
                                    <?php endif;
                                    $metro = get_field('metro');
                                    if ($metro && is_array($metro)):
                                        $metro_name = $metro[0]['name'] ?? '';
                                        $metro_walk = $metro[0]['walk'] ?? '';
                                        if ($metro_name): ?>
                                            <li class="feature metro">
                                                <?php echo esc_html($metro_name); ?>
                                                <?php if ($metro_walk): ?> - <?php echo esc_html($metro_walk); ?><?php endif; ?>
                                            </li>
                                        <?php endif;
                                    endif;
                                    if ($address): ?>
                                        <li class="feature place"><?php echo esc_html($address); ?></li>
                                    <?php endif; ?>
                                </ul>
                                <?php
                                $developer = get_field('property_developer');
                                if ($developer):
                                    $dev_logo = get_field('developer_logo', $developer);
                                    $dev_name = get_the_title($developer);
                                    ?>
                                    <a href="<?php echo get_permalink($developer); ?>" class="offer-developer-block">
                                        <p><?php esc_html_e('Застройщик', 'nedv'); ?>
                                            <span><?php echo esc_html($dev_name); ?></span>
                                        </p>
                                        <?php if ($dev_logo): ?>
                                            <img src="<?php echo esc_url($dev_logo); ?>" alt="<?php echo esc_attr($dev_name); ?>">
                                        <?php endif; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="offer-price flex">
                                <div class="price-block">
                                    <?php if (!empty($old_price)): ?>
                                        <span class="old-price"><?php echo number_format((float) $old_price, 0, ',', ' '); ?>
                                            ₽</span>
                                    <?php endif; ?>
                                    <span class="current-price"><?php echo number_format((float) $price, 0, ',', ' '); ?> ₽
                                        <span class="analysis"></span></span>
                                    <?php if ($area && $price): ?>
                                        <span
                                            class="price-meter"><?php echo number_format(((float) $price / (float) $area), 0, ',', ' '); ?>
                                            ₽/м²</span>
                                    <?php endif; ?>
                                </div>
                                <div class="offer-btn">
                                    <a href="tel:<?php echo esc_attr(get_field('global_phone', 'option') ?: '+76776008808'); ?>"
                                        class="btn btn-outline-green"><?php echo esc_html(get_field('global_phone', 'option') ?: '+7 (677) 600-88-08'); ?></a>
                                   
                                    <a href="<?php the_permalink(); ?>"
                                        class="btn btn-blue"><?php esc_html_e('Подробнее', 'nedv'); ?></a>
                                </div>
                            </div>
                            <div class="offer-descrition">
                                <p><?php echo esc_html($excerpt); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach;
                wp_reset_postdata(); ?>
            </div>

            <div class="all load-more">
                <button class="btn btn-outline-blue load-more-btn"
                    id="so-adv-load"><?php esc_html_e('Показать еще', 'nedv'); ?></button>
            </div>
        </div>
    </div>
</section>
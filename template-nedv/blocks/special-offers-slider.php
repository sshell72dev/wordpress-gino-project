<?php
/**
 * Блок специальных предложений (слайдер)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$special_offers_title = get_field('special_offers_title') ?: 'Специальные предложения';
$special_offers_subtitle = get_field('special_offers_subtitle') ?: '250 000 объектов жилой и коммерческой недвижимости по Москве';

// Получаем специальные предложения из базы данных
$special_offers_args = array(
    'post_type' => 'property',
    'posts_per_page' => -1,
    'post_status' => 'publish',
    'meta_query' => array(
        'relation' => 'OR',
        array(
            'key' => 'property_is_special',
            'value' => 1,
            'compare' => '='
        ),
        array(
            'key' => 'property_is_action',
            'value' => 1,
            'compare' => '='
        )
    ),
    'orderby' => 'date',
    'order' => 'DESC'
);

$special_offers = new WP_Query($special_offers_args);
?>

<section class="special-offers">
    <div class="container">
        <div class="column-block">
            <div class="content">
                <h2 class="title"><?php echo esc_html($special_offers_title); ?></h2>
                <p class="subtitle"><?php echo esc_html($special_offers_subtitle); ?></p>
            </div>

            <div class="slider">
                <div class="swiper specialSwiper">
                    <div class="swiper-wrapper">
                        <?php if ($special_offers->have_posts()): ?>
                            <?php while ($special_offers->have_posts()):
                                $special_offers->the_post(); ?>
                                <?php
                                $offer_id = get_the_ID();

                                // Получаем данные объекта
                                $offer_price_raw = get_field('price', $offer_id) ?: '93000000';
                                $offer_old_price_raw = get_field('old_price', $offer_id) ?: '110000000';
                                $offer_area = get_field('area', $offer_id) ?: '74.91';
                                $offer_rooms = get_field('rooms', $offer_id) ?: '2';
                                $offer_floor = get_field('floor', $offer_id) ?: '4';
                                $offer_delivery = get_field('delivery', $offer_id) ?: 'Сдача корпуса 4 кв. 2025';
                                $offer_building = get_field('building', $offer_id) ?: 'ЖК «Лайн»';
                                $offer_address = get_field('address', $offer_id) ?: 'Парк Фонте, Новорижское шоссе 28км от МКАД';
                                $offer_description = get_field('description', $offer_id) ?: 'Продаются апартаменты общей площадью 74,91 м² с двумя спальнями и кухней-гостиной.';

                                // Обрабатываем поле metro (repeater)
                                $metro_data = get_field('metro', $offer_id);
                                $offer_metro = '';
                                if (!empty($metro_data) && is_array($metro_data)) {
                                    $metro_names = [];
                                    foreach ($metro_data as $metro_item) {
                                        if (isset($metro_item['name']) && isset($metro_item['walk_time'])) {
                                            $metro_names[] = $metro_item['name'] . ' - ' . $metro_item['walk_time'] . ' мин пешком';
                                        }
                                    }
                                    $offer_metro = !empty($metro_names) ? implode(', ', $metro_names) : 'Маяковская - 10 мин пешком';
                                } else {
                                    $offer_metro = 'Маяковская - 10 мин пешком';
                                }

                                // Форматируем цены
                                $offer_price = is_numeric($offer_price_raw) ? number_format($offer_price_raw, 0, ',', ' ') . ' ₽' : $offer_price_raw . ' ₽';
                                $offer_old_price = is_numeric($offer_old_price_raw) ? number_format($offer_old_price_raw, 0, ',', ' ') . ' ₽' : $offer_old_price_raw . ' ₽';

                                // Получаем застройщика
                                $offer_developer = get_field('property_developer', $offer_id);
                                $developer_name = '';
                                $developer_logo = '';
                                if ($offer_developer) {
                                    $developer_name = get_the_title($offer_developer);
                                    $developer_logo = get_field('developer_logo', $offer_developer);
                                }

                                // Получаем галерею изображений
                                $offer_gallery = get_field('gallery', $offer_id);
                                $offer_image = '';
                                if ($offer_gallery && is_array($offer_gallery) && !empty($offer_gallery)) {
                                    $offer_image = $offer_gallery[0]['url'];
                                } else {
                                    $offer_image = get_template_directory_uri() . '/template-nedv/assets/img/offer-image.jpg';
                                }

                                // Проверяем специальные предложения
                                $is_action = get_field('property_is_action', $offer_id);
                                $is_special = get_field('property_is_special', $offer_id);
                                ?>
                                <div class="swiper-slide">
                                    <div class="offer-item">
                                        <div class="offer-image">
                                            <a href="<?php echo get_permalink($offer_id); ?>">
                                                <div class="swiper offerSwiper">
                                                    <div class="swiper-wrapper">
                                                        <?php if ($offer_gallery && is_array($offer_gallery)): ?>
                                                            <?php foreach ($offer_gallery as $image): ?>
                                                                <div class="swiper-slide">
                                                                    <img src="<?php echo esc_url($image['url']); ?>"
                                                                        alt="<?php echo esc_attr($image['alt'] ?: get_the_title($offer_id)); ?>">
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <div class="swiper-slide">
                                                                <img src="<?php echo esc_url($offer_image); ?>"
                                                                    alt="<?php echo esc_attr(get_the_title($offer_id)); ?>">
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="swiper-btn">
                                                        <div class="swiper-button-prev"></div>
                                                        <div class="swiper-button-next"></div>
                                                    </div>
                                                    <div class="swiper-pagination"></div>
                                                </div>
                                            </a>
                                            <div class="offer-info flex">
                                                <span class="offer-id">ID <?php echo esc_html($offer_id); ?></span>
                                                <span class="favorite-btn"></span>
                                            </div>
                                        </div>

                                        <div class="offer-content">
                                            <div class="offer-title">
                                                <span><?php echo esc_html($offer_rooms); ?>-комн. апартаменты,
                                                    <?php echo esc_html($offer_area); ?> м²,
                                                    <?php echo esc_html($offer_floor); ?>/6 этаж</span>
                                                <p>Секция 1 | <?php echo esc_html($offer_delivery); ?></p>
                                                <ul class="offer-tag unstyled">
                                                    <?php if ($is_action): ?>
                                                        <li class="action">Акция</li>
                                                    <?php endif; ?>
                                                    <li>С отделкой</li>
                                                    <li>С мебелью</li>
                                                </ul>
                                            </div>

                                            <div class="offer-developer">
                                                <ul class="offer-features unstyled">
                                                    <li class="feature building"><?php echo esc_html($offer_building); ?></li>
                                                    <li class="feature delivery"><?php echo esc_html($offer_delivery); ?></li>
                                                    <li class="feature metro"><?php echo esc_html($offer_metro); ?></li>
                                                    <li class="feature place"><?php echo esc_html($offer_address); ?></li>
                                                </ul>

                                                <?php if ($offer_developer): ?>
                                                    <a href="<?php echo get_permalink($offer_developer); ?>"
                                                        class="offer-developer-block">
                                                        <p>Застройщик <span><?php echo esc_html($developer_name); ?></span></p>
                                                        <?php if ($developer_logo): ?>
                                                            <img src="<?php echo esc_url($developer_logo['url']); ?>"
                                                                alt="<?php echo esc_attr($developer_name); ?>">
                                                        <?php endif; ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>

                                            <div class="offer-price flex">
                                                <div class="price-block">
                                                    <?php if ($offer_old_price_raw): ?>
                                                        <span class="old-price"><?php echo esc_html($offer_old_price); ?></span>
                                                    <?php endif; ?>
                                                    <span class="current-price"><?php echo esc_html($offer_price); ?> <span
                                                            class="analysis"></span></span>
                                                </div>

                                                <div class="offer-btn">
                                                    <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677)
                                                        600-88-08</a>
                                                    <a href="<?php echo get_permalink($offer_id); ?>"
                                                        class="btn btn-blue">Подробнее</a>
                                                </div>
                                            </div>

                                            <div class="offer-descrition">
                                                <p><?php echo esc_html($offer_description); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                            <?php wp_reset_postdata(); ?>
                        <?php else: ?>
                            <!-- Fallback контент если нет специальных предложений -->
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <div class="swiper-slide">
                                    <div class="offer-item">
                                        <div class="offer-image">
                                            <a href="#">
                                                <div class="swiper offerSwiper">
                                                    <div class="swiper-wrapper">
                                                        <div class="swiper-slide">
                                                            <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/offer-image<?php echo $i; ?>.jpg"
                                                                alt="Апартаменты">
                                                        </div>
                                                    </div>
                                                    <div class="swiper-btn">
                                                        <div class="swiper-button-prev"></div>
                                                        <div class="swiper-button-next"></div>
                                                    </div>
                                                    <div class="swiper-pagination"></div>
                                                </div>
                                            </a>
                                            <div class="offer-info flex">
                                                <span class="offer-id">ID 1372<?php echo $i; ?></span>
                                                <span class="favorite-btn"></span>
                                            </div>
                                        </div>

                                        <div class="offer-content">
                                            <div class="offer-title">
                                                <span>2-комн. апартаменты, 74,91 м², 4/6 этаж</span>
                                                <p>Секция 1 | Сдача корпуса 4 кв. 2025</p>
                                                <ul class="offer-tag unstyled">
                                                    <li class="action">Акция</li>
                                                    <li>С отделкой</li>
                                                    <li>С мебелью</li>
                                                </ul>
                                            </div>

                                            <div class="offer-developer">
                                                <ul class="offer-features unstyled">
                                                    <li class="feature building">ЖК «Лайн»</li>
                                                    <li class="feature delivery">Сдача корпуса 4 кв. 2025</li>
                                                    <li class="feature metro">Маяковская - 10 мин пешком</li>
                                                    <li class="feature place">Парк Фонте, Новорижское шоссе 28км от МКАД</li>
                                                </ul>

                                                <a href="<?php echo home_url('/zastroyschiki/'); ?>"
                                                    class="offer-developer-block">
                                                    <p>Застройщик <span>VESNA</span></p>
                                                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/developer1.svg"
                                                        alt="VESNA">
                                                </a>
                                            </div>

                                            <div class="offer-price flex">
                                                <div class="price-block">
                                                    <span class="old-price">110 000 000 ₽</span>
                                                    <span class="current-price">93 000 000 ₽ <span
                                                            class="analysis"></span></span>
                                                </div>

                                                <div class="offer-btn">
                                                    <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677)
                                                        600-88-08</a>
                                                    <button class="btn btn-green btn-modal" data-modal="#modal1"
                                                        data-title="Назначить просмотр">Назначить просмотр</button>
                                                    <a href="#" class="btn btn-outline-blue">Подробнее</a>
                                                </div>
                                            </div>

                                            <div class="offer-descrition">
                                                <p>Продаются апартаменты общей площадью 74,91 м² с двумя спальнями и
                                                    кухней-гостиной. Компания VESNA представляет проект «Парк Фонте» в
                                                    исключительной локации, сочетающей природу и современную городскую
                                                    инфраструктуру.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="swiper-btn">
                    <div class="swiper-button-prev special-prev"></div>
                    <div class="swiper-button-next special-next"></div>
                </div>
            </div>
        </div>
    </div>
</section>
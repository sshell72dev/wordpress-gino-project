<?php
/**
 * Template Name: Отзывы
 * Страница отзывов клиентов
 *
 * @package nedv
 */

get_header(); ?>

<div class="breadcrumb-block">
    <div class="container">
        <ul class="breadcrumb unstyled">
            <li class="breadcrumb-item"><a href="<?php echo home_url(); ?>">Главная</a></li>
            <li class="breadcrumb-item active" aria-current="page">Отзывы</li>
        </ul>
    </div>
</div>

<main>
    <section class="review-page">
        <div class="container">
            <div class="column-block">
                <h1><?php echo get_field('page_title', 'option') ?: 'Отзывы клиентов'; ?></h1>

                <div class="tabs">
                    <ul class="flex tabsmenu unstyled">
                        <li class="active"><?php echo get_field('video_tab_title', 'option') ?: 'Видео отзывы'; ?></li>
                        <li><?php echo get_field('yandex_tab_title', 'option') ?: 'Отзывы Яндекс'; ?></li>
                    </ul>

                    <div class="tab-content">
                        <!-- Видео отзывы -->
                        <div class="active">
                            <?php
                            $video_reviews = get_field('video_reviews', 'option') ?: [];
                            if (!empty($video_reviews)):
                                ?>
                                    <div class="review-row">
                                        <?php foreach ($video_reviews as $review): ?>
                                                <?php
                                                $thumbnail = $review['thumbnail'] ?? null;
                                                $video_url = $review['video_url'] ?? '';
                                                $client_name = $review['client_name'] ?? '';
                                                $property = $review['property'] ?? '';

                                                if (empty($thumbnail) || empty($video_url))
                                                    continue;

                                                // Функция для конвертации YouTube URL в embed URL
                                                if (!function_exists('convert_youtube_url')) {
                                                    function convert_youtube_url($url)
                                                    {
                                                        if (empty($url))
                                                            return '';

                                                        if (strpos($url, 'embed') !== false) {
                                                            return $url . '?autoplay=1';
                                                        }

                                                        if (strpos($url, 'youtube.com/watch') !== false) {
                                                            parse_str(parse_url($url, PHP_URL_QUERY), $query);
                                                            if (isset($query['v'])) {
                                                                return 'https://www.youtube.com/embed/' . $query['v'] . '?autoplay=1';
                                                            }
                                                        }

                                                        if (strpos($url, 'youtu.be/') !== false) {
                                                            $video_id = substr(parse_url($url, PHP_URL_PATH), 1);
                                                            return 'https://www.youtube.com/embed/' . $video_id . '?autoplay=1';
                                                        }

                                                        return $url;
                                                    }
                                                }

                                                $embed_url = convert_youtube_url($video_url);
                                                ?>
                                                <div class="review-block">
                                                    <a class="play" data-fancybox="video-review" data-type="iframe"
                                                        href="<?php echo esc_url($embed_url); ?>">
                                                        <img src="<?php echo esc_url($thumbnail['sizes']['medium'] ?? $thumbnail['url']); ?>"
                                                            alt="<?php echo esc_attr($client_name); ?>">
                                                    </a>
                                                    <div class="review-info">
                                                        <?php if ($client_name): ?>
                                                                <span><?php echo esc_html($client_name); ?></span>
                                                        <?php endif; ?>
                                                        <?php if ($property): ?>
                                                                <p><?php echo esc_html($property); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                        <?php endforeach; ?>
                                    </div>
                            <?php else: ?>
                                    <!-- Fallback для случая, когда нет видео отзывов -->
                                    <div class="review-row">
                                        <div class="review-block">
                                            <a class="play" data-fancybox="video-review" data-type="iframe"
                                                href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review1.jpg"
                                                    alt="">
                                            </a>
                                            <div class="review-info">
                                                <span>Ирина Петрова</span>
                                                <p>Пентхаус Веспер Тверская</p>
                                            </div>
                                        </div>
                                        <div class="review-block">
                                            <a class="play" data-fancybox="video-review" data-type="iframe"
                                                href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review2.jpg"
                                                    alt="">
                                            </a>
                                            <div class="review-info">
                                                <span>Ирина Петрова</span>
                                                <p>Пентхаус Веспер Тверская</p>
                                            </div>
                                        </div>
                                        <div class="review-block">
                                            <a class="play" data-fancybox="video-review" data-type="iframe"
                                                href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review3.jpg"
                                                    alt="">
                                            </a>
                                            <div class="review-info">
                                                <span>Ирина Петрова</span>
                                                <p>Пентхаус Веспер Тверская</p>
                                            </div>
                                        </div>
                                    </div>
                            <?php endif; ?>

                            <div class="all">
                                <button class="btn btn-blue btn-modal" data-modal="#modal1"
                                    data-title="<?php echo esc_attr(get_field('expert_text', 'option') ?: 'Связаться с экспертом'); ?>">
                                    <?php echo esc_html(get_field('expert_text', 'option') ?: 'Связаться с экспертом'); ?>
                                </button>
                            </div>
                        </div>

                        <!-- Яндекс отзывы -->
                        <div>
                            <?php
                            $yandex_settings = get_field('yandex_settings', 'option') ?: [];
                            $company_name = $yandex_settings['company_name'] ?? 'Элитная недвижимость в Москве и МО';
                            $overall_rating = $yandex_settings['overall_rating'] ?? 5;
                            $platforms = $yandex_settings['platforms'] ?? [];
                            $detailed_reviews = $yandex_settings['detailed_reviews'] ?? [];
                            $slider_settings = $yandex_settings['slider_settings'] ?? [];
                            $slider_title = $slider_settings['slider_title'] ?? 'Элитная недвижимость в Москве и МО';
                            $slider_reviews_count = $slider_settings['slider_reviews_count'] ?? 22;
                            ?>

                            <div class="review-yandex">
                                <div class="review-slider">
                                    <div class="reviews-block">
                                        <div class="review-blk review-title">
                                            <h5><span><?php echo esc_html($company_name); ?></span></h5>
                                            <div class="rating" data-filled="<?php echo esc_attr($overall_rating); ?>"
                                                data-total="5">
                                                <ul class="circles"></ul>
                                            </div>
                                        </div>

                                        <?php if (!empty($platforms)): ?>
                                                <?php foreach ($platforms as $platform): ?>
                                                        <?php
                                                        $icon = $platform['icon'] ?? null;
                                                        $name = $platform['name'] ?? '';
                                                        $rating = $platform['rating'] ?? 0;
                                                        $reviews_count = $platform['reviews_count'] ?? 0;

                                                        if (empty($name))
                                                            continue;
                                                        ?>
                                                        <div class="review-blk">
                                                            <p>
                                                                <?php if ($icon): ?>
                                                                        <img src="<?php echo esc_url($icon['sizes']['thumbnail'] ?? $icon['url']); ?>"
                                                                            alt="<?php echo esc_attr($name); ?>">
                                                                <?php endif; ?>
                                                                <?php echo esc_html($name); ?>
                                                            </p>
                                                            <p><?php echo esc_html($rating); ?> из 5 <span>На основе
                                                                    <?php echo esc_html($reviews_count); ?> оценок</span></p>
                                                        </div>
                                                <?php endforeach; ?>
                                        <?php else: ?>
                                                <!-- Fallback для случая, когда нет настроек платформ -->
                                                <div class="review-blk">
                                                    <p>
                                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon1.svg"
                                                            alt="">
                                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon2.svg"
                                                            alt="">
                                                        Карты
                                                    </p>
                                                    <p>4.9 из 5 <span>На основе 26 оценок</span></p>
                                                </div>
                                                <div class="review-blk">
                                                    <p><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon3.svg"
                                                            alt=""> Отзовик</p>
                                                    <p>4.7 из 5 <span>На основе 10 оценок</span></p>
                                                </div>
                                                <div class="review-blk">
                                                    <p><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon4.svg"
                                                            alt=""> 2 ГИС</p>
                                                    <p>4.8 из 5 <span>На основе 16 оценок</span></p>
                                                </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Слайдер с детальными отзывами -->
                                    <?php if (!empty($detailed_reviews)): ?>
                                            <div class="swiper yandexSwiper">
                                                <div class="swiper-wrapper">
                                                    <?php
                                                    // Разбиваем отзывы на слайды (по 2 отзыва на слайд)
                                                    $reviews_chunks = array_chunk($detailed_reviews, 2);
                                                    foreach ($reviews_chunks as $chunk):
                                                        ?>
                                                            <div class="swiper-slide">
                                                                <div class="review-slide">
                                                                    <div class="review-slide-title">
                                                                        <p><span><?php echo esc_html($slider_title); ?></span></p>
                                                                        <span
                                                                            class="review-count"><?php echo esc_html($slider_reviews_count); ?>
                                                                            отзывов</span>
                                                                    </div>
                                                                    <div class="review-content">
                                                                        <?php foreach ($chunk as $review): ?>
                                                                                <?php
                                                                                $user_avatar = $review['user_avatar'] ?? null;
                                                                                $user_name = $review['user_name'] ?? '';
                                                                                $user_level = $review['user_level'] ?? '';
                                                                                $rating = $review['rating'] ?? 5;
                                                                                $review_date = $review['review_date'] ?? '';
                                                                                $review_text = $review['review_text'] ?? '';

                                                                                if (empty($user_name))
                                                                                    continue;
                                                                                ?>
                                                                                <div class="review-container">
                                                                                    <div class="review-user">
                                                                                        <?php if ($user_avatar): ?>
                                                                                                <img src="<?php echo esc_url($user_avatar['sizes']['thumbnail'] ?? $user_avatar['url']); ?>"
                                                                                                    alt="<?php echo esc_attr($user_name); ?>">
                                                                                        <?php else: ?>
                                                                                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/user-image.svg"
                                                                                                    alt="<?php echo esc_attr($user_name); ?>">
                                                                                        <?php endif; ?>
                                                                                        <div class="user-info">
                                                                                            <p><?php echo esc_html($user_name); ?></p>
                                                                                            <?php if ($user_level): ?>
                                                                                                    <span><?php echo esc_html($user_level); ?></span>
                                                                                            <?php endif; ?>
                                                                                        </div>
                                                                                    </div>
                                                                                    <div class="review-rating">
                                                                                        <div class="rating"
                                                                                            data-filled="<?php echo esc_attr($rating); ?>"
                                                                                            data-total="5">
                                                                                            <ul class="circles"></ul>
                                                                                        </div>
                                                                                        <?php if ($review_date): ?>
                                                                                                <span
                                                                                                    class="review-date"><?php echo esc_html($review_date); ?></span>
                                                                                        <?php endif; ?>
                                                                                    </div>
                                                                                    <div class="review-text">
                                                                                        <p><?php echo esc_html($review_text); ?></p>
                                                                                        <span>Еще</span>
                                                                                    </div>
                                                                                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-like.svg"
                                                                                        alt="">
                                                                                </div>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <div class="swiper-btn">
                                                <div class="swiper-button-prev yandex-prev"></div>
                                                <div class="swiper-button-next yandex-next"></div>
                                            </div>
                                    <?php else: ?>
                                            <!-- Fallback слайдер с детальными отзывами -->
                                            <div class="swiper yandexSwiper">
                                                <div class="swiper-wrapper">
                                                    <div class="swiper-slide">
                                                        <div class="review-slide">
                                                            <div class="review-slide-title">
                                                                <p><span><?php echo esc_html($slider_title); ?></span></p>
                                                                <span
                                                                    class="review-count"><?php echo esc_html($slider_reviews_count); ?>
                                                                    отзывов</span>
                                                            </div>
                                                            <div class="review-content">
                                                                <div class="review-container">
                                                                    <div class="review-user">
                                                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/user-image.svg"
                                                                            alt="">
                                                                        <div class="user-info">
                                                                            <p>Ирина Петрова</p>
                                                                            <span>Знаток 24 уровня</span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="review-rating">
                                                                        <div class="rating" data-filled="5" data-total="5">
                                                                            <ul class="circles"></ul>
                                                                        </div>
                                                                        <span class="review-date">4 января 2023</span>
                                                                    </div>
                                                                    <div class="review-text">
                                                                        <p>Пентхаус Веспер Тверская — это действительно
                                                                            впечатляющее место, где можно насладиться жизнью в
                                                                            самом сердце города, ощущая одновременно комфорт,
                                                                            роскошь и уединение.</p>
                                                                        <span>Еще</span>
                                                                    </div>
                                                                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-like.svg"
                                                                        alt="">
                                                                </div>
                                                                <div class="review-container">
                                                                    <div class="review-user">
                                                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/user-image.svg"
                                                                            alt="">
                                                                        <div class="user-info">
                                                                            <p>Ирина Петрова</p>
                                                                            <span>Знаток 24 уровня</span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="review-rating">
                                                                        <div class="rating" data-filled="5" data-total="5">
                                                                            <ul class="circles"></ul>
                                                                        </div>
                                                                        <span class="review-date">4 января 2023</span>
                                                                    </div>
                                                                    <div class="review-text">
                                                                        <p>Огромная площадь пентхауса позволяет гостям
                                                                            чувствовать себя свободно и комфортно. Из окон
                                                                            открывается потрясающий вид на город, который
                                                                            никогда не надоест даже самым искушённым
                                                                            путешественникам — особенно вечером, когда огни
                                                                            мегаполиса загораются один за другим, создавая
                                                                            волшебную атмосферу.</p>
                                                                        <span>Еще</span>
                                                                    </div>
                                                                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-like.svg"
                                                                        alt="">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="swiper-btn">
                                                <div class="swiper-button-prev yandex-prev"></div>
                                                <div class="swiper-button-next yandex-next"></div>
                                            </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php
    // Подключаем секцию консультации
    get_template_part('template-nedv/blocks/consultation');
    ?>
</main>

<?php get_footer(); ?>
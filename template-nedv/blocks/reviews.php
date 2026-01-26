<?php
/**
 * Блок отзывов
 * Повторяющийся блок для всех страниц
 * Использует ACF поля из страницы настроек отзывов
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF полей
$section_title = get_field('section_title', 'option') ?: 'Отзывы клиентов';
$video_tab_title = get_field('video_tab_title', 'option') ?: 'Видео отзывы';
$yandex_tab_title = get_field('yandex_tab_title', 'option') ?: 'Отзывы Яндекс';
$video_reviews = get_field('video_reviews', 'option') ?: [];
$yandex_settings = get_field('yandex_settings', 'option') ?: [];
$buttons = get_field('buttons', 'option') ?: [];

// Настройки кнопок
$expert_button_text = $buttons['expert_text'] ?? 'Связаться с экспертом';
$all_reviews_text = $buttons['all_reviews_text'] ?? 'Все отзывы';
$all_reviews_url = $buttons['all_reviews_url'] ?? '/otzyvy.html';
$yandex_all_url = $buttons['yandex_all_url'] ?? '#';

// Настройки Яндекс
$company_name = $yandex_settings['company_name'] ?? 'Элитная недвижимость в Москве и МО';
$overall_rating = $yandex_settings['overall_rating'] ?? 5;
$platforms = $yandex_settings['platforms'] ?? [];
$detailed_reviews = $yandex_settings['detailed_reviews'] ?? [];
$slider_settings = $yandex_settings['slider_settings'] ?? [];

// Настройки слайдера
$slider_title = $slider_settings['slider_title'] ?? 'Элитная недвижимость в Москве и МО';
$slider_reviews_count = $slider_settings['slider_reviews_count'] ?? 22;

// Функция для конвертации YouTube URL в embed URL
if (!function_exists('convert_youtube_url')) {
    function convert_youtube_url($url)
    {
        if (empty($url))
            return '';

        // Если уже embed URL
        if (strpos($url, 'embed') !== false) {
            return $url . '?autoplay=1';
        }

        // Если обычный YouTube URL
        if (strpos($url, 'youtube.com/watch') !== false) {
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            if (isset($query['v'])) {
                return 'https://www.youtube.com/embed/' . $query['v'] . '?autoplay=1';
            }
        }

        // Если короткий YouTube URL
        if (strpos($url, 'youtu.be/') !== false) {
            $video_id = substr(parse_url($url, PHP_URL_PATH), 1);
            return 'https://www.youtube.com/embed/' . $video_id . '?autoplay=1';
        }

        return $url;
    }
}

// Определяем, нужно ли добавлять класс 'light'
// Класс 'light' добавляется только для страниц doma и kvartiry
$reviews_class = 'reviews';
$is_doma_or_kvartiry = false;

// Проверяем через slug термина таксономии property_type
if (is_tax('property_type')) {
    $current_term = get_queried_object();
    if ($current_term && isset($current_term->slug)) {
        $term_slug = $current_term->slug;
        if ($term_slug === 'doma' || $term_slug === 'kvartiry') {
            $is_doma_or_kvartiry = true;
        } else {
            // Проверяем, является ли текущий термин дочерним для doma или kvartiry
            $doma_term = get_term_by('slug', 'doma', 'property_type');
            $kvartiry_term = get_term_by('slug', 'kvartiry', 'property_type');

            if ($doma_term && term_is_ancestor_of($doma_term->term_id, $current_term->term_id, 'property_type')) {
                $is_doma_or_kvartiry = true;
            }
            if ($kvartiry_term && term_is_ancestor_of($kvartiry_term->term_id, $current_term->term_id, 'property_type')) {
                $is_doma_or_kvartiry = true;
            }
        }
    }
}

// Проверяем через URL путь (для случаев, когда используется rewrite rule)
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
if (preg_match('#/(doma|kvartiry)(?:/|$)#', $request_uri)) {
    $is_doma_or_kvartiry = true;
}

if ($is_doma_or_kvartiry) {
    $reviews_class .= ' light';
}
?>

<!-- Блок отзывов -->
<section class="<?php echo esc_attr($reviews_class); ?>">
    <div class="container">
        <h2><?php echo esc_html($section_title); ?></h2>
        <div class="tabs">
            <ul class="flex tabsmenu unstyled">
                <li class="active"><?php echo esc_html($video_tab_title); ?></li>
                <li><?php echo esc_html($yandex_tab_title); ?></li>
            </ul>
            <div class="tab-content">
                <!-- Видео отзывы -->
                <div class="active">
                    <?php if (!empty($video_reviews)): ?>
                        <div class="swiper reviewsSwiper">
                            <div class="swiper-wrapper">
                                <?php foreach ($video_reviews as $review): ?>
                                    <?php
                                    $thumbnail = $review['thumbnail'] ?? null;
                                    $video_url = $review['video_url'] ?? '';
                                    $client_name = $review['client_name'] ?? '';
                                    $property = $review['property'] ?? '';

                                    if (empty($thumbnail) || empty($video_url))
                                        continue;

                                    $embed_url = convert_youtube_url($video_url);
                                    ?>
                                    <div class="swiper-slide">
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
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="swiper-btn">
                                <div class="swiper-button-prev"></div>
                                <div class="swiper-button-next"></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Fallback для случая, когда нет видео отзывов -->
                        <div class="swiper reviewsSwiper">
                            <div class="swiper-wrapper">
                                <div class="swiper-slide">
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
                                </div>
                                <div class="swiper-slide">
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
                                </div>
                                <div class="swiper-slide">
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
                            </div>
                            <div class="swiper-btn">
                                <div class="swiper-button-prev"></div>
                                <div class="swiper-button-next"></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="all">
                        <button class="btn btn-blue btn-modal" data-modal="#modal1"
                            data-title="<?php echo esc_attr($expert_button_text); ?>"><?php echo esc_html($expert_button_text); ?></button>
                        <a href="<?php echo esc_url($all_reviews_url); ?>"
                            class="btn btn-outline-green"><?php echo esc_html($all_reviews_text); ?></a>
                    </div>
                </div>
                <!-- Яндекс отзывы -->
                <div>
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
                                                        <p><?php echo $slider_title; ?></p>
                                                        <span
                                                            class="review-count"><?php echo esc_html($slider_reviews_count); ?>
                                                            отзыва</span>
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
                                                        отзыва</span>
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
                                                            <p>Пентхаус Веспер Тверская — это действительно впечатляющее
                                                                место, где можно насладиться жизнью в самом сердце города,
                                                                ощущая одновременно комфорт, роскошь и уединение.</p>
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
                                                            <p>Огромная площадь пентхауса позволяет гостям чувствовать себя
                                                                свободно и комфортно. Из окон открывается потрясающий вид на
                                                                город, который никогда не надоест даже самым искушённым
                                                                путешественникам — особенно вечером, когда огни мегаполиса
                                                                загораются один за другим, создавая волшебную атмосферу.</p>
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
                        <div class="all">
                            <a href="<?php echo esc_url($yandex_all_url); ?>"
                                class="btn btn-outline-blue"><?php echo esc_html($all_reviews_text); ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
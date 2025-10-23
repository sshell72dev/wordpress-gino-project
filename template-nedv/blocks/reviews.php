<?php
/**
 * Блок отзывов
 * Повторяющийся блок для всех страниц
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- Блок отзывов -->
<section class="reviews light">
    <div class="container">
        <h2>Отзывы клиентов</h2>
        <div class="tabs">
            <ul class="flex tabsmenu unstyled">
                <li class="active">Видео отзывы</li>
                <li>Отзывы Яндекс</li>
            </ul>
            <div class="tab-content">
                <div class="active">
                    <div class="swiper reviewsSwiper">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide">
                                <div class="review-block">
                                    <a class="play" data-fancybox="video-review" data-type="iframe" href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review1.jpg" alt="">
                                    </a>
                                    <div class="review-info">
                                        <span>Ирина Петрова</span>
                                        <p>Пентхаус Веспер Тверская</p>
                                    </div>
                                </div>
                            </div>
                            <div class="swiper-slide">
                                <div class="review-block">
                                    <a class="play" data-fancybox="video-review" data-type="iframe" href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review2.jpg" alt="">
                                    </a>
                                    <div class="review-info">
                                        <span>Ирина Петрова</span>
                                        <p>Пентхаус Веспер Тверская</p>
                                    </div>
                                </div>
                            </div>
                            <div class="swiper-slide">
                                <div class="review-block">
                                    <a class="play" data-fancybox="video-review" data-type="iframe" href="https://www.youtube.com/embed/0mh5d2a8wp0?autoplay=1">
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review3.jpg" alt="">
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
                    <div class="all">
                        <button class="btn btn-blue btn-modal" data-modal="#modal1" data-title="Связаться с экспертом">Связаться с экспертом</button>
                        <a href="otzyvy.html" class="btn btn-outline-green">Все отзывы</a>
                    </div>
                </div>
                <div>
                    <!-- Контент отзывов Яндекс -->
                    <div class="review-yandex">
                        <div class="review-slider">
                            <div class="reviews-block">
                                <div class="review-blk review-title">
                                    <h5><span>Элитная</span> недвижимость в Москве и МО</h5>
                                    <div class="rating" data-filled="5" data-total="5">
                                        <ul class="circles"></ul>
                                    </div>
                                </div>
                                <div class="review-blk">
                                    <p>
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon1.svg" alt="">
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon2.svg" alt="">
                                    Карты</p>
                                    <p>4.9 из 5 <span>На основе 26 оценок</span></p>
                                </div>
                                <div class="review-blk">
                                    <p><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon3.svg" alt=""> Отзовик</p>
                                    <p>4.7 из 5 <span>На основе 10 оценок</span></p>
                                </div>
                                <div class="review-blk">
                                    <p><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/review-icon4.svg" alt=""> 2 ГИС</p>
                                    <p>4.8 из 5 <span>На основе 16 оценок</span></p>
                                </div>
                            </div>
                        </div>
                        <div class="all">
                            <a href="#" class="btn btn-outline-blue">Все отзывы</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

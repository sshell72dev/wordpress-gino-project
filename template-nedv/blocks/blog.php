<?php
/**
 * Блок блога
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$blog_title = get_field('blog_title') ?: 'Блог';
$blog_button_text = get_field('blog_button_text') ?: 'Все статьи';
$blog_button_url = get_field('blog_button_url') ?: home_url('/blog/');

// Получаем последние статьи блога
$blog_posts_args = array(
    'post_type' => 'post',
    'posts_per_page' => 4,
    'post_status' => 'publish',
    'orderby' => 'date',
    'order' => 'DESC'
);

$blog_posts = new WP_Query($blog_posts_args);
?>

<section class="blog">
    <div class="container">
        <h2><?php echo esc_html($blog_title); ?></h2>

        <div class="swiper blogSwiper">
            <div class="swiper-wrapper">
                <?php if ($blog_posts->have_posts()): ?>
                    <?php while ($blog_posts->have_posts()):
                        $blog_posts->the_post(); ?>
                        <?php
                        $post_id = get_the_ID();
                        $post_title = get_the_title($post_id);
                        $post_excerpt = get_field('blog_excerpt', $post_id) ?: get_the_excerpt($post_id);
                        $post_image = get_field('blog_image', $post_id);
                        $post_date = get_the_date('d.m.Y', $post_id);

                        if (!$post_image) {
                            $image_number = ($post_id % 3) + 1;
                            $post_image = get_template_directory_uri() . "/template-nedv/assets/img/blog-image{$image_number}.jpg";
                        } else {
                            $post_image = $post_image['url'];
                        }
                        ?>
                        <div class="swiper-slide">
                            <a href="<?php echo get_permalink($post_id); ?>" class="blog-block">
                                <img src="<?php echo esc_url($post_image); ?>" alt="<?php echo esc_attr($post_title); ?>">
                                <div class="blog-info">
                                    <p class="blog-title"><?php echo esc_html($post_title); ?></p>
                                    <p class="blog-text"><?php echo esc_html($post_excerpt); ?></p>
                                    <span class="blog-date"><?php echo esc_html($post_date); ?></span>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                    <?php wp_reset_postdata(); ?>
                <?php else: ?>
                    <!-- Fallback контент если нет статей -->
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="swiper-slide">
                            <div class="blog-block">
                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/blog-image<?php echo $i; ?>.jpg"
                                    alt="Статья блога <?php echo $i; ?>">
                                <div class="blog-info">
                                    <p class="blog-title">Пентхаусы с видом на <span>Москву-реку</span></p>
                                    <p class="blog-text">Выполнена отделка с применением натуральных материалов, установлена
                                        качественная мебель из массива дерева, добавлены элементы декора в едином стиле,
                                        обеспечивающие уют и комфорт в интерьере.</p>
                                    <span class="blog-date">10.03.2024</span>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>

            <div class="swiper-btn">
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            </div>
        </div>

        <div class="all">
            <a href="<?php echo esc_url($blog_button_url); ?>"
                class="btn btn-outline-blue"><?php echo esc_html($blog_button_text); ?></a>
        </div>
    </div>
</section>
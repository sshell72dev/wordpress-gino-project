<?php
/**
 * Блок экспертов
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$experts_title = get_field('experts_title') ?: 'Наши эксперты';
$experts_subtitle = get_field('experts_subtitle') ?: '250 000 объектов жилой и коммерческой недвижимости по Москве';

// Получаем экспертов из базы данных
$experts_args = array(
    'post_type' => 'expert',
    'posts_per_page' => 5,
    'post_status' => 'publish',
    'orderby' => 'menu_order',
    'order' => 'ASC'
);

$experts = new WP_Query($experts_args);
?>

<section class="experts light">
    <div class="column-block">
        <div class="container">
            <div class="content">
                <h2 class="title"><?php echo esc_html($experts_title); ?></h2>
                <p class="subtitle"><?php echo esc_html($experts_subtitle); ?></p>
            </div>
        </div>

        <div class="swiper expertsSwiper">
            <div class="swiper-wrapper">
                <?php if ($experts->have_posts()): ?>
                    <?php while ($experts->have_posts()):
                        $experts->the_post(); ?>
                        <?php
                        $expert_id = get_the_ID();
                        $expert_name = get_the_title($expert_id);
                        $expert_position = get_field('expert_position', $expert_id) ?: 'Ведущий эксперт';
                        $expert_experience = get_field('expert_experience', $expert_id) ?: '10 лет';
                        $expert_image_raw = get_field('expert_image', $expert_id);
                        $expert_image = '';

                        if (!empty($expert_image_raw)) {
                            if (is_array($expert_image_raw)) {
                                $expert_image = $expert_image_raw['url'];
                            } else {
                                $expert_image = $expert_image_raw;
                            }
                        } else {
                            $image_number = ($expert_id % 5) + 1;
                            $expert_image = get_template_directory_uri() . "/template-nedv/assets/img/expert{$image_number}.jpg";
                        }
                        ?>
                        <div class="swiper-slide">
                            <div class="expert-block">
                                <img src="<?php echo esc_url($expert_image); ?>" alt="<?php echo esc_attr($expert_name); ?>">
                                <div class="expert-info">
                                    <p class="expert-name"><?php echo esc_html($expert_name); ?></p>
                                    <span class="expert-position"><?php echo esc_html($expert_position); ?></span>
                                    <p class="expert-experience">Опыт работы -
                                        <span><?php echo esc_html($expert_experience); ?></span>
                                    </p>
                                    <button type="button" class="btn btn-blue btn-modal" data-modal="#modal1"
                                        data-title="Связаться с экспертом">Связаться с экспертом</button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    <?php wp_reset_postdata(); ?>
                <?php else: ?>
                    <!-- Fallback контент если нет экспертов -->
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="swiper-slide">
                            <div class="expert-block">
                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/expert<?php echo $i; ?>.jpg"
                                    alt="Эксперт <?php echo $i; ?>">
                                <div class="expert-info">
                                    <p class="expert-name">Имя Фамилия</p>
                                    <span class="expert-position">Ведущий эксперт</span>
                                    <p class="expert-experience">Опыт работы - <span>10 лет</span></p>
                                    <button type="button" class="btn btn-blue btn-modal" data-modal="#modal1"
                                        data-title="Связаться с экспертом">Связаться с экспертом</button>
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
    </div>
</section>
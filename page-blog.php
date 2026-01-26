<?php
/**
 * Template Name: Блог
 * 
 * Страница блога с динамическим контентом
 */

get_header(); ?>

<div class="breadcrumb-block">
    <div class="container">
        <?php get_template_part('template-nedv/blocks/breadcrumbs'); ?>
    </div>
</div>

<main>
    <section class="blog-page">
        <div class="container">
            <div class="column-block">
                <div class="blog-title">
                    <h1><?php echo esc_html(get_field('blog_title') ?: 'Блог'); ?></h1>
                    <p><?php echo esc_html(get_field('blog_subtitle') ?: 'Полезные статьи о недвижимости и новости компании'); ?>
                    </p>
                </div>

                <div class="blog-container">
                    <?php
                    // Получаем статьи блога
                    $blog_posts = get_posts([
                        'post_type' => 'post',
                        'posts_per_page' => 9,
                        'post_status' => 'publish',
                        'orderby' => 'date',
                        'order' => 'DESC'
                    ]);

                    if ($blog_posts):
                        foreach ($blog_posts as $post):
                            setup_postdata($post);

                            // Получаем данные статьи
                            $post_title = get_the_title();
                            $post_excerpt = get_the_excerpt() ?: get_field('blog_excerpt') ?: 'Выполнена отделка с применением натуральных материалов, установлена качественная мебель из массива дерева, добавлены элементы декора в едином стиле, обеспечивающие уют и комфорт в интерьере.';
                            $post_image = get_field('blog_image') ?: get_the_post_thumbnail_url(get_the_ID(), 'large');

                            // Если нет изображения, используем заглушку
                            if (!$post_image) {
                                $image_number = (get_the_ID() % 3) + 1;
                                $post_image = get_template_directory_uri() . "/template-nedv/assets/img/blog-image{$image_number}.jpg";
                            }
                            ?>
                            <a href="<?php echo get_permalink(); ?>" class="blog-block">
                                <img src="<?php echo esc_url($post_image); ?>" alt="<?php echo esc_attr($post_title); ?>">
                                <div class="blog-info">
                                    <p class="blog-title"><?php echo esc_html($post_title); ?></p>
                                    <p class="blog-text"><?php echo esc_html($post_excerpt); ?></p>
                                    <span>Читать статью</span>
                                </div>
                            </a>
                            <?php
                        endforeach;
                        wp_reset_postdata();
                    else:
                        // Если нет статей, показываем заглушки
                        $blog_images = [
                            'blog-image1.jpg',
                            'blog-image2.jpg',
                            'blog-image3.jpg'
                        ];

                        $blog_titles = [
                            'Пентхаусы с видом на <span>Москву-реку</span>',
                            'Современные тенденции в <span>дизайне интерьеров</span>',
                            'Инвестиции в <span>элитную недвижимость</span>'
                        ];

                        $blog_texts = [
                            'Выполнена отделка с применением натуральных материалов, установлена качественная мебель из массива дерева, добавлены элементы декора в едином стиле, обеспечивающие уют и комфорт в интерьере.',
                            'В современном оформлении помещений дизайнеры все чаще используют природные оттенки, натуральные материалы и минималистичные формы, создавая гармоничное и функциональное пространство.',
                            'Элитная недвижимость остается одним из самых надежных способов инвестирования, обеспечивая стабильный доход и сохранность капитала в долгосрочной перспективе.'
                        ];

                        // Получаем все статьи для создания ссылок
                        $all_posts = get_posts([
                            'post_type' => 'post',
                            'posts_per_page' => -1,
                            'post_status' => 'publish',
                            'orderby' => 'date',
                            'order' => 'DESC'
                        ]);

                        for ($i = 0; $i < 9; $i++):
                            $image_index = $i % 3;
                            $title_index = $i % 3;
                            $text_index = $i % 3;

                            // Используем реальную статью, если она есть, иначе заглушку
                            $article_url = '#';
                            if (!empty($all_posts) && isset($all_posts[$i])) {
                                $article_url = get_permalink($all_posts[$i]->ID);
                            } elseif (!empty($all_posts) && isset($all_posts[$image_index])) {
                                // Если статей меньше 9, используем циклический индекс
                                $article_url = get_permalink($all_posts[$image_index]->ID);
                            }
                            ?>
                            <a href="<?php echo esc_url($article_url); ?>" class="blog-block">
                                <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/<?php echo esc_attr($blog_images[$image_index]); ?>"
                                    alt="Статья блога">
                                <div class="blog-info">
                                    <p class="blog-title"><?php echo $blog_titles[$title_index]; ?></p>
                                    <p class="blog-text"><?php echo esc_html($blog_texts[$text_index]); ?></p>
                                    <span>Читать статью</span>
                                </div>
                            </a>
                            <?php
                        endfor;
                    endif;
                    ?>
                </div>
            </div>
        </div>
    </section>

    <?php get_template_part('template-nedv/blocks/consultation'); ?>
</main>

<?php get_footer(); ?>
<?php
/**
 * Template Name: Статья блога
 * 
 * Шаблон для отдельной статьи блога
 */

get_header(); ?>

<div class="breadcrumb-block">
    <div class="container">
        <?php get_template_part('template-nedv/blocks/breadcrumbs'); ?>
    </div>
</div>

<main>
    <section class="blog-article-page">
        <div class="container">
            <div class="column-block">
                <article class="blog-article">
                    <div class="article-header">
                        <h1><?php the_title(); ?></h1>

                        <div class="article-meta">
                            <span class="article-date"><?php echo get_the_date('d.m.Y'); ?></span>

                            <?php
                            $blog_category = get_field('blog_category');
                            if ($blog_category):
                                $categories = [
                                    'news' => 'Новости',
                                    'tips' => 'Советы',
                                    'market' => 'Рынок недвижимости',
                                    'investment' => 'Инвестиции',
                                    'design' => 'Дизайн и интерьер',
                                    'legal' => 'Правовые вопросы'
                                ];

                                if (isset($categories[$blog_category])):
                                    ?>
                                    <span class="article-category"><?php echo esc_html($categories[$blog_category]); ?></span>
                                    <?php
                                endif;
                            endif;
                            ?>
                        </div>
                    </div>

                    <?php if (has_post_thumbnail() || get_field('blog_image')): ?>
                        <div class="article-image">
                            <?php
                            $featured_image = get_field('blog_image') ?: get_the_post_thumbnail_url(get_the_ID(), 'large');
                            if ($featured_image):
                                ?>
                                <img src="<?php echo esc_url($featured_image); ?>"
                                    alt="<?php echo esc_attr(get_the_title()); ?>">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="article-content">
                        <?php the_content(); ?>
                    </div>

                    <?php if (get_field('blog_featured')): ?>
                        <div class="article-featured">
                            <p><strong>⭐ Рекомендуемая статья</strong></p>
                        </div>
                    <?php endif; ?>

                    <div class="article-navigation">
                        <?php
                        $prev_post = get_previous_post();
                        $next_post = get_next_post();
                        ?>

                        <div class="nav-links">
                            <?php if ($prev_post): ?>
                                <div class="nav-previous">
                                    <a href="<?php echo get_permalink($prev_post->ID); ?>" class="nav-link">
                                        <span class="nav-arrow">←</span>
                                        <div class="nav-content">
                                            <span class="nav-label">Предыдущая статья</span>
                                            <span class="nav-title"><?php echo esc_html($prev_post->post_title); ?></span>
                                        </div>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if ($next_post): ?>
                                <div class="nav-next">
                                    <a href="<?php echo get_permalink($next_post->ID); ?>" class="nav-link">
                                        <div class="nav-content">
                                            <span class="nav-label">Следующая статья</span>
                                            <span class="nav-title"><?php echo esc_html($next_post->post_title); ?></span>
                                        </div>
                                        <span class="nav-arrow">→</span>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <!-- Похожие статьи -->
                <section class="related-articles">
                    <h2>Похожие статьи</h2>
                    <div class="blog-container">
                        <?php
                        // Получаем похожие статьи по категории
                        $current_category = get_field('blog_category');
                        $related_posts = get_posts([
                            'post_type' => 'post',
                            'posts_per_page' => 3,
                            'post_status' => 'publish',
                            'post__not_in' => [get_the_ID()],
                            'meta_query' => [
                                [
                                    'key' => 'blog_category',
                                    'value' => $current_category,
                                    'compare' => '='
                                ]
                            ],
                            'orderby' => 'date',
                            'order' => 'DESC'
                        ]);

                        if (empty($related_posts)) {
                            // Если нет статей той же категории, показываем последние
                            $related_posts = get_posts([
                                'post_type' => 'post',
                                'posts_per_page' => 3,
                                'post_status' => 'publish',
                                'post__not_in' => [get_the_ID()],
                                'orderby' => 'date',
                                'order' => 'DESC'
                            ]);
                        }

                        if ($related_posts):
                            foreach ($related_posts as $post):
                                setup_postdata($post);

                                $post_title = get_the_title();
                                $post_excerpt = get_field('blog_excerpt') ?: get_the_excerpt();
                                $post_image = get_field('blog_image') ?: get_the_post_thumbnail_url(get_the_ID(), 'large');

                                if (!$post_image) {
                                    $image_number = (get_the_ID() % 3) + 1;
                                    $post_image = get_template_directory_uri() . "/template-nedv/assets/img/blog-image{$image_number}.jpg";
                                }
                                ?>
                                <div class="blog-block">
                                    <img src="<?php echo esc_url($post_image); ?>" alt="<?php echo esc_attr($post_title); ?>">
                                    <div class="blog-info">
                                        <p class="blog-title"><?php echo esc_html($post_title); ?></p>
                                        <p class="blog-text"><?php echo esc_html($post_excerpt); ?></p>
                                        <a href="<?php echo get_permalink(); ?>">Читать статью</a>
                                    </div>
                                </div>
                                <?php
                            endforeach;
                            wp_reset_postdata();
                        endif;
                        ?>
                    </div>
                </section>
            </div>
        </div>
    </section>

    <?php get_template_part('template-nedv/blocks/consultation'); ?>
</main>

<?php get_footer(); ?>
<?php
/**
 * Template Name: Главная страница
 * 
 * Главная страница сайта с использованием всего функционала
 */

get_header(); ?>

<main>
    <!-- Hero секция с фильтром -->
    <section class="hero">
        <div class="container">
            <div class="column-block">
                <div class="content">
                    <?php
                    $hero_title = get_field('hero_title') ?: 'Продажа элитной недвижимости';
                    $hero_subtitle = get_field('hero_subtitle') ?: '250 000';
                    ?>
                    <h1 class="title"><?php echo esc_html($hero_title); ?></h1>
                    <p class="subtitle"><span><?php echo esc_html($hero_subtitle); ?></span>объектов жилой и
                        коммерческой недвижимости по Москве</p>
                </div>

                <!-- Фильтр недвижимости -->
                <?php get_template_part('template-nedv/filters/home-filter/home-filter'); ?>

                <!-- Быстрый поиск -->
                <div class="tags">
                    <span>Быстрый поиск:</span>
                    <div class="tags-blk">
                        <ul class="unstyled flex">
                            <?php
                            $quick_search_tags = get_field('quick_search_tags');
                            if ($quick_search_tags && is_array($quick_search_tags)):
                                foreach ($quick_search_tags as $tag):
                                    $tag_text = !empty($tag['tag_text']) ? $tag['tag_text'] : '';
                                    $filter_type = !empty($tag['filter_type']) ? $tag['filter_type'] : 'search';
                                    $filter_value = !empty($tag['filter_value']) ? $tag['filter_value'] : $tag_text;

                                    if (empty($tag_text))
                                        continue;
                                    ?>
                                    <li class="quick-search-tag" data-filter-type="<?php echo esc_attr($filter_type); ?>"
                                        data-filter-value="<?php echo esc_attr($filter_value); ?>"
                                        data-filter-field="<?php echo esc_attr($filter_type === 'property_type' ? 'property_type' : ($filter_type === 'rooms' ? 'rooms' : ($filter_type === 'finishing' ? 'finishing' : 'search'))); ?>"
                                        role="button" tabindex="0">
                                        <?php echo esc_html($tag_text); ?>
                                    </li>
                                    <?php
                                endforeach;
                            else:
                                // Fallback теги (только для отображения, без функциональности)
                                $default_tags = ['Москва сити', 'Исторические дома', 'Квартиры с террасами', 'Для большой семьи', 'Новостройки', 'С камином', 'Клубные дома', 'Студии'];
                                foreach ($default_tags as $tag):
                                    ?>
                                    <li><?php echo esc_html($tag); ?></li>
                                    <?php
                                endforeach;
                            endif;
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Результаты фильтра (если есть параметры) -->
    <?php get_template_part('template-nedv/blocks/home-filtered-properties'); ?>

    <!-- Преимущества и типы недвижимости -->
    <?php get_template_part('template-nedv/blocks/offer-benefits'); ?>

    <!-- Специальные предложения -->
    <?php get_template_part('template-nedv/blocks/special-offers'); ?>

    <!-- Консультация -->
    <?php get_template_part('template-nedv/blocks/consultation'); ?>

    <!-- О компании -->
    <?php get_template_part('template-nedv/blocks/company'); ?>

    <!-- Специальные предложения (слайдер) -->
    <?php get_template_part('template-nedv/blocks/special-offers-slider'); ?>

    <!-- Преимущества работы -->
    <?php get_template_part('template-nedv/blocks/benefits'); ?>

    <!-- Консультация -->
    <?php get_template_part('template-nedv/blocks/consultation'); ?>

    <!-- Отзывы -->
    <?php get_template_part('template-nedv/blocks/reviews'); ?>

    <!-- Эксперты -->
    <?php get_template_part('template-nedv/blocks/experts'); ?>

    <!-- Блог -->
    <?php get_template_part('template-nedv/blocks/blog'); ?>

    <!-- Финальная консультация -->
    <?php get_template_part('template-nedv/blocks/consultation'); ?>
</main>

<?php get_footer(); ?>
<?php
/**
 * Single Template for Developer Post Type
 * 
 * @package nedv
 */

get_header();

// Отладочная информация
if (current_user_can('manage_options')) {
    echo '<!-- DEBUG: Using single-developer.php template for post_type: ' . get_post_type() . ' -->';
}

// Подключаем блок хлебных крошек
get_template_part('template-nedv/blocks/breadcrumbs');
?>

<div class="light">
    <section class="developer-page-title">
        <div class="container">
            <div class="developer-info flex">
                <div class="developer-info__title">
                    <?php
                    // Получаем данные застройщика
                    $developer_logo = get_field('developer_logo');
                    $founded_year = get_field('developer_founded_year') ?: '2006';
                    $houses_completed = get_field('developer_houses_completed') ?: '1';
                    $total_objects = get_field('developer_total_objects') ?: '1';
                    $objects_under_construction = get_field('developer_objects_under_construction') ?: '0';
                    $contact_button_text = get_field('developer_contact_button_text') ?: 'Контакты застройщика';
                    $website = get_field('website');
                    $phone = get_field('phone');

                    // Получаем количество объектов застройщика
                    $developer_properties_count = get_posts([
                        'post_type' => 'property',
                        'posts_per_page' => -1,
                        'meta_query' => [
                            [
                                'key' => 'property_developer',
                                'value' => get_the_ID(),
                                'compare' => '='
                            ]
                        ],
                        'fields' => 'ids'
                    ]);
                    $total_objects = count($developer_properties_count) ?: $total_objects;
                    ?>

                    <h1><?php the_title(); ?></h1>
                    <p><span><?php echo esc_html($total_objects); ?></span> объектов жилой и коммерческой недвижимости
                        по Москве</p>

                    <?php if ($website || $phone): ?>
                        <div class="developer-contacts" style="display: none;">
                            <?php if ($website): ?>
                                <a href="<?php echo esc_url($website); ?>" target="_blank" rel="noopener"
                                    class="developer-website">
                                    <?php echo esc_html($website); ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($phone): ?>
                                <span class="developer-phone"><?php echo esc_html($phone); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-blue developer-btn"
                        onclick="toggleDeveloperContacts(this)"><?php echo esc_html($contact_button_text); ?></button>
                </div>

                <ul class="developer-info__content unstyled">
                    <li>Год основания <span><?php echo esc_html($founded_year); ?></span></li>
                    <li>Дома сдано <span><?php echo esc_html($houses_completed); ?></span></li>
                    <li>Объектов всего <span><?php echo esc_html($total_objects); ?></span></li>
                    <li>Объектов строится <span><?php echo esc_html($objects_under_construction); ?></span></li>
                </ul>
            </div>
        </div>
    </section>
</div>

<main>
    <section class="developer-page-info">
        <div class="container">
            <div class="developer-description">
                <?php if ($developer_logo): ?>
                    <img src="<?php echo esc_url($developer_logo['url']); ?>"
                        alt="<?php echo esc_attr($developer_logo['alt'] ?: get_the_title()); ?>">
                <?php endif; ?>

                <?php
                $description = get_field('developer_description');
                if ($description) {
                    echo '<p>' . esc_html($description) . '</p>';
                } else {
                    // Fallback описание
                    echo '<p>«' . esc_html(get_the_title()) . '» занимается реализацией девелоперских проектов с сегменте элитной недвижимости Москвы. Компания полностью контролирует процесс создания объекта на всех этапах, начиная от разработки концепции и выбора места, завершая этапом продаж.</p>';
                }
                ?>
            </div>
        </div>
    </section>

    <section class="developer-objects">
        <div class="container">
            <div class="objects">
                <div class="column-block">
                    <div class="content">
                        <?php
                        $objects_title = get_field('developer_objects_title') ?: 'Объекты застройщика';
                        $objects_subtitle = get_field('developer_objects_subtitle') ?: '250 000 объектов жилой и коммерческой недвижимости по Москве';
                        ?>
                        <h2 class="title"><?php echo esc_html($objects_title); ?></h2>
                        <p class="subtitle"><?php echo esc_html($objects_subtitle); ?></p>
                    </div>

                    <?php
                    // Подключаем фильтры для объектов застройщика
                    get_template_part('template-nedv/blocks/developer-filters');
                    ?>

                    <?php
                    // Выводим объекты застройщика
                    get_template_part('template-nedv/blocks/developer-objects');
                    ?>
                </div>
            </div>
        </div>
    </section>

    <section class="object-map light">
        <div class="container">
            <div class="column-block">
                <div class="content">
                    <?php
                    $map_title = get_field('developer_map_title') ?: 'Объекты на карте';
                    $map_description = get_field('developer_map_description') ?: 'Тут вы можете найти необходимый объект застройщика на карте или через строку поиска';
                    ?>
                    <h2 class="title"><?php echo esc_html($map_title); ?></h2>
                    <p><?php echo esc_html($map_description); ?></p>
                </div>

                <div class="map-section">
                    <div class="search-container">
                        <div class="search-wrapper">
                            <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/search2.svg"
                                alt="">
                            <input type="text" class="search-input" placeholder="Найти нужный объект или адрес"
                                id="searchInput">
                            <button class="btn btn-blue search-btn" onclick="searchObjects()">Найти</button>
                        </div>
                    </div>

                    <div class="map-container">
                        <div id="mapDiv"></div>
                        <div class="results-info">Найдено объектов: <span id="objectCount">0</span></div>
                        <div class="map-controls">
                            <button class="map-control-btn" onclick="zoomIn()" title="Приблизить">+</button>
                            <button class="map-control-btn" onclick="zoomOut()" title="Отдалить">−</button>
                            <button class="map-control-btn" onclick="resetView()"
                                title="Показать все объекты">⌂</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php
    // Подключаем блок консультации
    get_template_part('template-nedv/blocks/consultation');
    ?>
</main>

<script>
    function toggleDeveloperContacts(button) {
        const contacts = document.querySelector('.developer-contacts');
        if (contacts) {
            // Показываем контакты
            contacts.style.display = 'block';
            // Скрываем кнопку
            button.style.display = 'none';
        }
    }
</script>

<?php get_footer(); ?>
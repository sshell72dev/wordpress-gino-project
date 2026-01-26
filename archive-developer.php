<?php
/**
 * Archive Template for Developer Post Type
 * 
 * @package nedv
 */

get_header();

// Подключаем блок хлебных крошек
get_template_part('template-nedv/blocks/breadcrumbs');
?>

<main>
    <section class="developers">
        <div class="container">
            <div class="flex developers-flex">
                <div class="content">
                    <h1>Застройщики</h1>
                    <p><span>250 000</span> объектов жилой и коммерческой недвижимости по Москве</p>
                </div>

                <form method="" action="" class="developer-search">
                    <input type="text" placeholder="Имя застройщика, номер или ID">
                    <button type="submit" class="btn btn-outline-blue">Найти</button>
                </form>
            </div>

            <div class="developers-block">
                <?php
                // Функция для склонения слов
                if (!function_exists('nedv_decline_word')) {
                    function nedv_decline_word($number, $forms)
                    {
                        $number = abs(intval($number));
                        $cases = [2, 0, 1, 1, 1, 2];
                        return $forms[($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)]];
                    }
                }

                // Получаем всех застройщиков
                $developers = get_posts([
                    'post_type' => 'developer',
                    'posts_per_page' => -1,
                    'post_status' => 'publish'
                ]);

                if (empty($developers)) {
                    // Если нет застройщиков, показываем заглушку
                    $developers = [
                        (object) [
                            'ID' => 0,
                            'post_title' => 'Застройщик Vesna Development (Весна Девелопмент)',
                            'meta' => [
                                'developer_founded_year' => '2006',
                                'developer_houses_completed' => '1',
                                'developer_objects_under_construction' => '0',
                                'developer_total_objects' => '17'
                            ]
                        ],
                        (object) [
                            'ID' => 0,
                            'post_title' => 'Застройщик ОЗ РТИ',
                            'meta' => [
                                'developer_founded_year' => '1962',
                                'developer_houses_completed' => '1',
                                'developer_objects_under_construction' => '0',
                                'developer_total_objects' => '17'
                            ]
                        ],
                        (object) [
                            'ID' => 0,
                            'post_title' => 'Застройщик Восток Девелопмент',
                            'meta' => [
                                'developer_founded_year' => '1994',
                                'developer_houses_completed' => '2',
                                'developer_objects_under_construction' => '1',
                                'developer_total_objects' => '17'
                            ]
                        ],
                        (object) [
                            'ID' => 0,
                            'post_title' => 'Застройщик ЛидЭстейт',
                            'meta' => [
                                'developer_founded_year' => '2016',
                                'developer_houses_completed' => '1',
                                'developer_objects_under_construction' => '0',
                                'developer_total_objects' => '23'
                            ]
                        ],
                        (object) [
                            'ID' => 0,
                            'post_title' => 'Застройщик KR Properties',
                            'meta' => [
                                'developer_founded_year' => '2000',
                                'developer_houses_completed' => '9',
                                'developer_objects_under_construction' => '2',
                                'developer_total_objects' => '314'
                            ]
                        ],
                        (object) [
                            'ID' => 0,
                            'post_title' => 'ЛСР Недвижимость-Москва',
                            'meta' => [
                                'developer_founded_year' => '1993',
                                'developer_houses_completed' => '7',
                                'developer_objects_under_construction' => '5',
                                'developer_total_objects' => '420'
                            ]
                        ]
                    ];
                }

                foreach ($developers as $developer):
                    $founded_year = $developer->ID > 0 ? get_field('developer_founded_year', $developer->ID) : $developer->meta['developer_founded_year'];
                    $houses_completed = $developer->ID > 0 ? get_field('developer_houses_completed', $developer->ID) : $developer->meta['developer_houses_completed'];
                    $objects_under_construction = $developer->ID > 0 ? get_field('developer_objects_under_construction', $developer->ID) : $developer->meta['developer_objects_under_construction'];
                    $total_objects = $developer->ID > 0 ? get_field('developer_total_objects', $developer->ID) : $developer->meta['developer_total_objects'];
                    $logo = $developer->ID > 0 ? get_field('developer_logo', $developer->ID) : null;

                    // Устанавливаем значения по умолчанию = 1 (если пустое или 0)
                    $houses_completed = intval($houses_completed);
                    $houses_completed = ($houses_completed > 0) ? $houses_completed : 1;

                    $objects_under_construction = intval($objects_under_construction);
                    $objects_under_construction = ($objects_under_construction > 0) ? $objects_under_construction : 1;

                    $total_objects = intval($total_objects);
                    $total_objects = ($total_objects > 0) ? $total_objects : 1;

                    // Получаем реальное количество объектов застройщика
                    if ($developer->ID > 0) {
                        $developer_properties_count = get_posts([
                            'post_type' => 'property',
                            'posts_per_page' => -1,
                            'meta_query' => [
                                [
                                    'key' => 'property_developer',
                                    'value' => $developer->ID,
                                    'compare' => '='
                                ]
                            ],
                            'fields' => 'ids'
                        ]);
                        $real_count = count($developer_properties_count);
                        $total_objects = ($real_count > 0) ? $real_count : $total_objects;
                    }

                    // Формируем ссылки
                    $developer_url = $developer->ID > 0 ? get_permalink($developer->ID) : '#';
                    $zhk_base_url = home_url('/zhk/');
                    $completed_houses_url = $developer->ID > 0 ? add_query_arg('developer', $developer->ID, $zhk_base_url) : '#';
                    $under_construction_url = $developer->ID > 0 ? add_query_arg('developer', $developer->ID, $zhk_base_url) : '#';
                    ?>
                    <div class="developers-blk">
                        <div class="developer-logo">
                            <?php if ($developer->ID > 0): ?>
                                <a href="<?php echo get_permalink($developer->ID); ?>">
                                    <?php if ($logo): ?>
                                        <img src="<?php echo esc_url($logo['url']); ?>"
                                            alt="<?php echo esc_attr($logo['alt'] ?: $developer->post_title); ?>">
                                    <?php else: ?>
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/developer1.svg"
                                            alt="<?php echo esc_attr($developer->post_title); ?>">
                                    <?php endif; ?>
                                </a>
                            <?php else: ?>
                                <a href="#">
                                    <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/developer1.svg"
                                        alt="<?php echo esc_attr($developer->post_title); ?>">
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="developer-title">
                            <?php if ($developer->ID > 0): ?>
                                <a
                                    href="<?php echo get_permalink($developer->ID); ?>"><?php echo esc_html($developer->post_title); ?></a>
                            <?php else: ?>
                                <a href="#"><?php echo esc_html($developer->post_title); ?></a>
                            <?php endif; ?>
                            <span>Год основания: <?php echo esc_html($founded_year); ?></span>
                        </div>

                        <ul class="unstyled">
                            <li>Сдано <a
                                    href="<?php echo esc_url($completed_houses_url); ?>"><?php echo esc_html($houses_completed . ' ' . nedv_decline_word($houses_completed, ['дом в ЖК', 'дома в ЖК', 'домов в ЖК'])); ?></a>
                            </li>
                            <li>Строится <a
                                    href="<?php echo esc_url($under_construction_url); ?>"><?php echo esc_html($objects_under_construction . ' ' . nedv_decline_word($objects_under_construction, ['дом', 'дома', 'домов'])); ?></a>
                            </li>
                            <li><a href="<?php echo esc_url($developer_url); ?>"
                                    class="developer-offer"><?php echo esc_html($total_objects . ' ' . nedv_decline_word($total_objects, ['предложение', 'предложения', 'предложений'])); ?></a>
                            </li>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php
    // Подключаем блок консультации
    get_template_part('template-nedv/blocks/consultation');
    ?>

    <?php
    // Подключаем блок специальных предложений
    get_template_part('template-nedv/blocks/special-offers');
    ?>
</main>

<?php get_footer(); ?>
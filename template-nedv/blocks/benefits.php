<?php
/**
 * Блок преимуществ работы
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$benefits_title = get_field('benefits_title') ?: 'Преимущества работы с нами';
$benefits_subtitle = get_field('benefits_subtitle') ?: 'Более 26 лет компания предоставляет агентские и консалтинговые услуги на рынке недвижимости России. В настоящее время в группу компаний входят два офиса в Москве и Санкт-Петербурге';

$benefits_items = get_field('benefits_items') ?: [
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-benefit1.svg',
        'title' => 'Сопровождаем сделки с объектами недвижимости'
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-benefit2.svg',
        'title' => 'Оказывая агентские и консалтинговые услуги'
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-benefit3.svg',
        'title' => 'Профессиональные специалисты в недвижимости'
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-benefit4.svg',
        'title' => 'Лучшие ценовые предложения на рынке'
    ]
];
?>

<section class="benefits light">
    <div class="container">
        <div class="column-block">
            <div class="content">
                <h2 class="title"><?php echo esc_html($benefits_title); ?></h2>
                <p class="subtitle"><?php echo esc_html($benefits_subtitle); ?></p>
            </div>

            <div class="benefits-block flex">
                <?php foreach ($benefits_items as $benefit): ?>
                    <div class="benblk">
                        <img src="<?php echo esc_url($benefit['icon']); ?>"
                            alt="<?php echo esc_attr($benefit['title']); ?>">
                        <span><?php echo esc_html($benefit['title']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
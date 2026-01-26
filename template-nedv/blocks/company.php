<?php
/**
 * Блок "О компании"
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$company_title = get_field('company_title') ?: 'О компании';
$company_description = get_field('company_description') ?: 'Более 26 лет компания предоставляет агентские и консалтинговые услуги на рынке недвижимости России. В настоящее время в группу компаний входят два офиса в Москве и Санкт-Петербурге, подразделение по управлению коммерческой недвижимостью по России и PARUS Real Estate – центр международного бизнеса группы в Дубае. NF Group сопровождает сделки с объектами недвижимости, оказывая агентские и консалтинговые услуги частным и корпоративным инвесторам, арендаторам, девелоперам и другим.';

$company_image = get_field('company_image') ?: get_template_directory_uri() . '/template-nedv/assets/img/company.jpg';

$company_stats = get_field('company_stats') ?: [
    [
        'number' => '26',
        'suffix' => '+',
        'description' => 'лет на рынке недвижимости'
    ],
    [
        'number' => '250000',
        'suffix' => '+',
        'description' => 'объектов жилой и коммерческой недвижимости'
    ]
];

$company_button_text = get_field('company_button_text') ?: 'Подробнее';
$company_button_url = get_field('company_button_url') ?: home_url('/about/');

$partners = get_field('partners') ?: [
    ['logo' => get_template_directory_uri() . '/template-nedv/assets/img/partner1.svg'],
    ['logo' => get_template_directory_uri() . '/template-nedv/assets/img/partner2.svg'],
    ['logo' => get_template_directory_uri() . '/template-nedv/assets/img/partner3.svg'],
    ['logo' => get_template_directory_uri() . '/template-nedv/assets/img/partner4.svg'],
    ['logo' => get_template_directory_uri() . '/template-nedv/assets/img/partner5.svg']
];
?>

<section class="company light">
    <div class="container">
        <h2><?php echo esc_html($company_title); ?></h2>

        <div class="company-block">
            <div class="company-image">
                <img src="<?php echo esc_url($company_image); ?>" alt="<?php echo esc_attr($company_title); ?>">
            </div>

            <div class="company-info">
                <p><?php echo esc_html($company_description); ?></p>

                <div class="numbers">
                    <?php foreach ($company_stats as $stat): ?>
                        <div class="numbers__item">
                            <p class="numbers-value">
                                <span class="numbers-digit" data-target="<?php echo esc_attr($stat['number']); ?>"
                                    style="opacity: 1;"><?php echo esc_html($stat['number']); ?></span>
                                <?php echo esc_html($stat['suffix']); ?>
                            </p>
                            <p class="numbers-description"><?php echo esc_html($stat['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <a href="<?php echo esc_url($company_button_url); ?>"
                    class="btn btn-blue"><?php echo esc_html($company_button_text); ?></a>
            </div>
        </div>

        <?php if ($partners): ?>
            <div class="partners">
                <div class="swiper partnersSwiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($partners as $partner): ?>
                            <div class="swiper-slide">
                                <img src="<?php echo esc_url($partner['logo']); ?>" alt="Партнер">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
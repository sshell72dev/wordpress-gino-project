<?php
/**
 * Блок преимуществ и типов недвижимости
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$benefits_title = get_field('benefits_title') ?: 'Преимущества работы с нами';
$benefits_subtitle = get_field('benefits_subtitle') ?: 'Более 26 лет компания предоставляет агентские и консалтинговые услуги на рынке недвижимости России';

$benefits_from_acf = get_field('benefits');
$benefits_default = [
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-offer1.svg',
        'title' => 'Лучшее ценовое предложение',
        'description' => ''
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-offer2.svg',
        'title' => 'Более 25000 объектов',
        'description' => 'в базе'
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-offer3.svg',
        'title' => 'Бесплатная консультация специалиста',
        'description' => ''
    ],
    [
        'icon' => get_template_directory_uri() . '/template-nedv/assets/img/icon-offer4.svg',
        'title' => 'Специальные предложения и скидки',
        'description' => ''
    ]
];

// Если есть данные из ACF, используем их с fallback для изображений
if ($benefits_from_acf && is_array($benefits_from_acf)) {
    $benefits = $benefits_from_acf;
    // Добавляем fallback иконки если они не указаны
    foreach ($benefits as $index => $benefit) {
        if (empty($benefit['icon'])) {
            $icon_number = ($index % 4) + 1;
            $benefits[$index]['icon'] = get_template_directory_uri() . "/template-nedv/assets/img/icon-offer{$icon_number}.svg";
        }
    }
} else {
    // Используем значения по умолчанию
    $benefits = $benefits_default;
}

$property_cards = get_field('property_cards') ?: [
    [
        'image' => get_template_directory_uri() . '/template-nedv/assets/img/real-estate1.jpg',
        'title' => 'Городская',
        'subtitle' => 'недвижимость',
        'count' => '3150 предложений',
        'link' => home_url('/kvartiry/')
    ],
    [
        'image' => get_template_directory_uri() . '/template-nedv/assets/img/real-estate2.jpg',
        'title' => 'Загородная',
        'subtitle' => 'недвижимость',
        'count' => '5300 предложений',
        'link' => home_url('/doma/')
    ]
];

// Обрабатываем изображения карточек недвижимости
foreach ($property_cards as $index => $card) {
    if (empty($card['image'])) {
        $image_number = $index + 1;
        $property_cards[$index]['image'] = get_template_directory_uri() . "/template-nedv/assets/img/real-estate{$image_number}.jpg";
    }
}
?>

<section class="padd offer-benefits">
    <div class="container">
        <div class="benefits-block flex">
            <?php foreach ($benefits as $benefit): ?>
                <div class="benblk">
                    <img src="<?php echo esc_url($benefit['icon']); ?>" alt="<?php echo esc_attr($benefit['title']); ?>">
                    <p><?php echo esc_html($benefit['title']); ?>
                        <?php if ($benefit['description']): ?>
                            <span><?php echo esc_html($benefit['description']); ?></span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="property">
            <?php foreach ($property_cards as $card): ?>
                <a href="<?php echo esc_url($card['link']); ?>" class="property-card">
                    <img src="<?php echo esc_url($card['image']); ?>"
                        alt="<?php echo esc_attr($card['title'] . ' ' . $card['subtitle']); ?>">
                    <div class="property-info">
                        <span class="property-counter"><?php echo esc_html($card['count']); ?></span>
                        <p class="property-title"><?php echo esc_html($card['title']); ?>
                            <span><?php echo esc_html($card['subtitle']); ?></span>
                        </p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
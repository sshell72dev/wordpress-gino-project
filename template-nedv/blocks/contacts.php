<?php
/**
 * Блок контактной информации
 * Повторяющийся блок для страниц контактов
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$contact_title = get_field('contact_title', 'option') ?: 'Контакты';
$contact_subtitle = get_field('contact_subtitle', 'option') ?: '250 000 объектов жилой и коммерческой недвижимости по Москве';
$contact_address = get_field('global_address', 'option') ?: 'ул. Арбатская 1, г. Подольск';
$contact_email = get_field('global_email', 'option') ?: 'rent@haus.ru';
$contact_phone = get_field('global_phone', 'option') ?: '+7 (999) 000 98 80';
$contact_schedule = get_field('global_schedule', 'option') ?: 'Ежедневно с 9:00 до 21:00';
$social_links = get_field('global_social', 'option') ?: [];
?>

<section class="contact-page">
    <div class="container">
        <div class="contacts-section">
            <div class="contacts-info">
                <h1><?php echo esc_html($contact_title); ?></h1>
                <p><?php echo esc_html($contact_subtitle); ?></p>

                <ul class="contact-item unstyled">
                    <li>Адрес: <?php echo esc_html($contact_address); ?></li>
                    <li>Почта: <a
                            href="mailto:<?php echo esc_attr($contact_email); ?>"><?php echo esc_html($contact_email); ?></a>
                    </li>
                    <li>Телефон: <a
                            href="tel:<?php echo esc_attr(str_replace([' ', '(', ')', '-'], '', $contact_phone)); ?>"><?php echo esc_html($contact_phone); ?></a>
                    </li>
                    <li>График работы: <?php echo esc_html($contact_schedule); ?></li>
                </ul>

                <?php if (!empty($social_links)): ?>
                    <ul class="unstyled social">
                        <?php foreach ($social_links as $social): ?>
                            <li>
                                <a href="<?php echo esc_url($social['url']); ?>" target="_blank" rel="noopener">
                                    <?php if ($social['name'] === 'WhatsApp'): ?>
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-whatsapp.svg"
                                            alt="whatsapp">
                                    <?php elseif ($social['name'] === 'Telegram'): ?>
                                        <img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-telegram.svg"
                                            alt="telegram">
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="map">
                <?php
                $map_iframe = get_field('contact_map_iframe', 'option');
                if ($map_iframe) {
                    echo $map_iframe;
                } else {
                    // Дефолтная карта Яндекс
                    echo '<iframe src="https://yandex.ru/map-widget/v1/-/CHG8MQZS?embed=1&mode=search"></iframe>';
                }
                ?>
            </div>
        </div>
    </div>
</section>
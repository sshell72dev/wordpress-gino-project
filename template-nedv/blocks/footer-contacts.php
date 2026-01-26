<?php
/**
 * Блок контактов в футере
 * Использует ACF поля для вывода контактной информации
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF (options page)
$footer_contacts = get_field('footer_contacts', 'option');
$footer_navigation = get_field('footer_navigation', 'option');
$footer_bottom = get_field('footer_bottom', 'option');

// Значения по умолчанию
$address = !empty($footer_contacts['address']) ? $footer_contacts['address'] : __('ул. Арбатская 1, г. Подольск', 'nedv');
$email = !empty($footer_contacts['email']) ? $footer_contacts['email'] : 'rent@haus.ru';
$phone = !empty($footer_contacts['phone']) ? $footer_contacts['phone'] : '+7 (999) 000 98 80';
$schedule_text = !empty($footer_contacts['schedule_text']) ? $footer_contacts['schedule_text'] : __('Ежедневно', 'nedv');
$schedule_time = !empty($footer_contacts['schedule_time']) ? $footer_contacts['schedule_time'] : __('с 9:00 до 21:00', 'nedv');
$map_url = !empty($footer_contacts['map_url']) ? $footer_contacts['map_url'] : 'https://yandex.ru/map-widget/v1/-/CHG8MQZS?embed=1&mode=search';

// Навигация
$description = !empty($footer_navigation['description']) ? $footer_navigation['description'] : __('Продажа элитной недвижимости в Москве и МО', 'nedv');
$social_networks = !empty($footer_navigation['social_networks']) ? $footer_navigation['social_networks'] : [];

// Социальные сети по умолчанию
$default_social = [
    ['type' => 'whatsapp', 'url' => '#'],
    ['type' => 'telegram', 'url' => '#']
];

if (empty($social_networks)) {
    $social_networks = $default_social;
}

// Нижняя часть
$privacy_link = !empty($footer_bottom['privacy_link']) ? $footer_bottom['privacy_link'] : '#';
$map_link = !empty($footer_bottom['map_link']) ? $footer_bottom['map_link'] : '#';
$catalog_link = !empty($footer_bottom['catalog_link']) ? $footer_bottom['catalog_link'] : '#';
?>

<?php
// Скрываем секцию контактов на странице Контакты
if (!is_page_template('page-contacts.php') && !is_page('contacts') && !is_page('контакты')):
    ?>
    <div class="contacts-section">
        <div class="contacts-info">
            <h2><?php esc_html_e('Контакты', 'nedv'); ?></h2>
            <ul class="contact-item unstyled">
                <li><?php echo esc_html__('Адрес:', 'nedv') . ' ' . esc_html($address); ?></li>
                <li><?php echo esc_html__('Почта:', 'nedv') . ' '; ?><a
                        href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></li>
                <li><?php echo esc_html__('Телефон:', 'nedv') . ' '; ?><a
                        href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
                </li>
                <li><?php echo esc_html($schedule_text); ?>
                    <span><?php echo esc_html($schedule_time); ?></span>
                </li>
            </ul>
        </div>
        <div class="map">
            <?php if (!empty($map_url)): ?>
                <iframe src="<?php echo esc_url($map_url); ?>"></iframe>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="navigation">
    <div class="navigation-info">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="logo flex">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/logo.svg'); ?>"
                alt="<?php bloginfo('name'); ?>">
            <span><?php bloginfo('description'); ?></span>
        </a>
        <p><?php echo esc_html($description); ?></p>
        <ul class="unstyled flex social">
            <?php if (!empty($social_networks)): ?>
                <?php foreach ($social_networks as $social): ?>
                    <?php
                    // Обрабатываем как массив или объект
                    $social_type = '';
                    $social_url = '#';
                    $social_text = '';

                    if (is_array($social)) {
                        $social_type = !empty($social['type']) ? $social['type'] : 'whatsapp';
                        $social_url = !empty($social['url']) ? $social['url'] : '#';
                        $social_text = !empty($social['text']) ? $social['text'] : '';
                    } elseif (is_object($social)) {
                        $social_type = !empty($social->type) ? $social->type : 'whatsapp';
                        $social_url = !empty($social->url) ? $social->url : '#';
                        $social_text = !empty($social->text) ? $social->text : '';
                    }

                    // Определяем иконку по типу
                    $icon_file = 'icon-' . $social_type . '.svg';
                    $icon_path = get_template_directory_uri() . '/template-nedv/assets/img/' . $icon_file;
                    $icon_alt = ucfirst($social_type);

                    // Проверяем существование иконки
                    $icon_full_path = get_template_directory() . '/template-nedv/assets/img/' . $icon_file;
                    if (!file_exists($icon_full_path)) {
                        // Пробуем альтернативные варианты названий
                        $alt_icons = [
                            'whatsapp' => ['icon-whatsapp.svg'],
                            'telegram' => ['icon-telegram.svg'],
                        ];

                        $found = false;
                        if (isset($alt_icons[$social_type])) {
                            foreach ($alt_icons[$social_type] as $alt_icon) {
                                if (file_exists(get_template_directory() . '/template-nedv/assets/img/' . $alt_icon)) {
                                    $icon_file = $alt_icon;
                                    $icon_path = get_template_directory_uri() . '/template-nedv/assets/img/' . $icon_file;
                                    $found = true;
                                    break;
                                }
                            }
                        }

                        if (!$found) {
                            // Если иконка не найдена, не выводим пункт или используем fallback
                            continue;
                        }
                    }
                    ?>
                    <li>
                        <a href="<?php echo esc_url($social_url); ?>" <?php echo !empty($social_text) ? 'title="' . esc_attr($social_text) . '"' : ''; ?>>
                            <img src="<?php echo esc_url($icon_path); ?>" alt="<?php echo esc_attr($icon_alt); ?>">
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Fallback для социальных сетей, если не заполнены -->
                <li><a href="#"><img
                            src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-whatsapp.svg'); ?>"
                            alt="whatsapp"></a></li>
                <li><a href="#"><img
                            src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-telegram.svg'); ?>"
                            alt="telegram"></a></li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="nav-row">
        <?php
        // Подключаем функцию для вывода меню
        if (!function_exists('nedv_render_footer_menu')) {
            require_once get_template_directory() . '/template-nedv/inc/footer-menu-walker.php';
        }

        // Выводим меню с заголовками
        nedv_render_footer_menu('footer-urban', __('Городская', 'nedv'));
        nedv_render_footer_menu('footer-suburban', __('Загородная', 'nedv'));
        nedv_render_footer_menu('footer-client', __('Для клиента', 'nedv'));
        nedv_render_footer_menu('footer-info-1', __('Инфо', 'nedv'));
        nedv_render_footer_menu('footer-info-2', __('Инфо', 'nedv'));
        ?>
    </div>
</div>

<div class="footer">
    <div class="container">
        <div class="footer-block">
            <span>© <?php echo esc_html(date('Y')); ?> <?php bloginfo('name'); ?>.
                <?php esc_html_e('Все права защищены.', 'nedv'); ?></span>
            <a href="<?php echo esc_url($privacy_link); ?>"
                class="politics"><?php esc_html_e('Политика конфиденциальности', 'nedv'); ?></a>
            <ul class="footer-links unstyled flex">
                <li>
                    <a href="<?php echo esc_url($map_link); ?>">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-map.svg'); ?>"
                            alt="">
                        <?php esc_html_e('Поиск по карте', 'nedv'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo esc_url($catalog_link); ?>">
                        <img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-catalog.svg'); ?>"
                            alt="">
                        <?php esc_html_e('Каталог застройщиков', 'nedv'); ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>
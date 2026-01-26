<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package nedv
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>

	<header>
		<div class="header-block flex">
			<?php
			// Глобальные контакты из ACF Options (футер-настройки, единый источник)
			$footer_contacts_global = get_field('footer_contacts', 'option');
			$top_phone = !empty($footer_contacts_global['phone']) ? $footer_contacts_global['phone'] : '+7 (677) 600-88-08';
			$top_phone_href = preg_replace('/[^0-9+]/', '', $top_phone);
			$top_schedule_text = !empty($footer_contacts_global['schedule_text']) ? $footer_contacts_global['schedule_text'] : __('Работаем', 'nedv');
			$top_schedule_time = !empty($footer_contacts_global['schedule_time']) ? $footer_contacts_global['schedule_time'] : __('с 9:00 до 21:00', 'nedv');
			?>
			<button class="btn menu-toggle"><?php esc_html_e('Меню', 'nedv'); ?></button>
			<a href="<?php echo esc_url(home_url('/')); ?>" class="logo flex">
				<?php if (has_custom_logo()) {
					the_custom_logo();
				} else { ?>
					<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/logo.svg'); ?>"
						alt="<?php bloginfo('name'); ?>">
				<?php } ?>
				<span><?php bloginfo('description'); ?></span>
			</a>
			<div class="contact-info">
				<a href="tel:<?php echo esc_attr($top_phone_href); ?>"><?php echo esc_html($top_phone); ?></a>
				<span><?php echo esc_html($top_schedule_text . ' ' . $top_schedule_time); ?></span>
			</div>
			<a href="/favorites/" class="favorites flex"></a>
			<button class="btn btn-outline-blue btn-call btn-modal" data-modal="#modal1"
				data-title="<?php esc_attr_e('Заказать звонок', 'nedv'); ?>"><?php esc_html_e('Заказать звонок', 'nedv'); ?></button>
			<nav>
				<?php
				wp_nav_menu([
					'theme_location' => 'menu-1',
					'menu_class' => 'nav unstyled flex',
					'container' => false,
				]);
				?>
			</nav>
		</div>
		<div class="mobile-menu" id="mobileMenu">
			<div class="container">
				<div class="mobile-flex">
					<div class="search">
						<form action="<?php echo esc_url(home_url('/')); ?>">
							<input type="text" name="s" placeholder="<?php esc_attr_e('Адрес, ЖК или ID', 'nedv'); ?>">
							<button type="submit" class="btn"></button>
						</form>
					</div>
					<div class="mobile-menu-content">
						<div class="menu-section">
							<a href="<?php echo esc_url(home_url('/tip/gorodskaya-nedvizhimost/')); ?>">
								<span><img
										src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-title1.svg'); ?>"
										alt="<?php esc_attr_e('Городская', 'nedv'); ?>">
									<?php esc_html_e('Городская', 'nedv'); ?></span>
							</a>
							<?php
							wp_nav_menu([
								'theme_location' => 'menu-city',
								'menu_class' => 'unstyled',
								'container' => false,
							]);
							?>
						</div>
						<div class="menu-section">
							<a href="<?php echo esc_url(home_url('/tip/zagorodnaya-nedvizhimost/')); ?>">
								<span><img
										src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-title2.svg'); ?>"
										alt="<?php esc_attr_e('Загородная', 'nedv'); ?>">
									<?php esc_html_e('Загородная', 'nedv'); ?></span>
							</a>
							<?php
							wp_nav_menu([
								'theme_location' => 'menu-suburban',
								'menu_class' => 'unstyled',
								'container' => false,
							]);
							?>
						</div>
						<div class="menu-section">
							<span><img
									src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-title3.svg'); ?>"
									alt="<?php esc_attr_e('Инфо', 'nedv'); ?>">
								<?php esc_html_e('Инфо', 'nedv'); ?></span>
							<?php
							wp_nav_menu([
								'theme_location' => 'menu-info',
								'menu_class' => 'unstyled',
								'container' => false,
							]);
							?>
						</div>
						<div class="menu-buttons">
							<a href="<?php echo esc_url(get_field('map_search_url', 'option') ?: '#'); ?>"
								class="menu-button"><img
									src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-map.svg'); ?>"
									alt="<?php esc_attr_e('Поиск по карте', 'nedv'); ?>">
								<?php esc_html_e('Поиск по карте', 'nedv'); ?></a>
							<a href="<?php echo esc_url(get_post_type_archive_link('developer') ?: home_url('/zastroyschiki/')); ?>"
								class="menu-button"><img
									src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-catalog.svg'); ?>"
									alt="<?php esc_attr_e('Каталог застройщиков', 'nedv'); ?>">
								<?php esc_html_e('Каталог застройщиков', 'nedv'); ?></a>
						</div>
					</div>
					<div class="mobile-menu-consult">
						<div class="mobile-menu-consult-content">
							<span><?php esc_html_e('Не знаете что выбрать?', 'nedv'); ?></span>
							<p><?php esc_html_e('Введите контактную информацию и наш менеджер свяжется с вами.', 'nedv'); ?>
							</p>
							<button class="btn btn-white btn-modal"
								data-modal="#modal1"><?php esc_html_e('Консультация', 'nedv'); ?></button>
						</div>
					</div>
				</div>
			</div>
			<div class="mobile-menu-contacts">
				<div class="container">
					<div class="flex">
						<div class="mobile-menu-contacts-block">
							<?php
							$footer_contacts = get_field('footer_contacts', 'option');
							$addr = !empty($footer_contacts['address']) ? $footer_contacts['address'] : __('ул. Арбатская 1, г. Подольск', 'nedv');

							// Формируем ссылку для построения маршрута
							$route_url = !empty($footer_contacts['route_url']) ? $footer_contacts['route_url'] : '';

							// Если ссылка не указана в ACF, генерируем автоматически на основе адреса
							if (empty($route_url) || $route_url === '#') {
								// Кодируем адрес для URL
								$encoded_address = urlencode($addr);
								// Создаем ссылку на Яндекс.Карты для построения маршрута
								$route_url = 'https://yandex.ru/maps/?rtext=~' . $encoded_address;
							}

							$email = !empty($footer_contacts['email']) ? $footer_contacts['email'] : 'rent@haus.ru';
							$phone = !empty($footer_contacts['phone']) ? $footer_contacts['phone'] : '+7 (999) 000 98 80';
							$schedule_text = !empty($footer_contacts['schedule_text']) ? $footer_contacts['schedule_text'] : __('Ежедневно', 'nedv');
							$schedule_time = !empty($footer_contacts['schedule_time']) ? $footer_contacts['schedule_time'] : __('с 9:00 до 21:00', 'nedv');
							?>
							<p><?php echo esc_html($addr); ?></p>
							<a href="<?php echo esc_url($route_url); ?>" class="route" target="_blank"
								rel="noopener noreferrer"><img
									src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-route.svg'); ?>"
									alt=""> <?php esc_html_e('Построить маршрут', 'nedv'); ?></a>
						</div>
						<div class="mobile-menu-contacts-block">
							<a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
							<span><?php esc_html_e('Вопросы и предложения', 'nedv'); ?></span>
						</div>
						<div class="mobile-menu-contacts-block">
							<?php $phone_href = preg_replace('/[^0-9+]/', '', $phone); ?>
							<a href="tel:<?php echo esc_attr($phone_href); ?>"><?php echo esc_html($phone); ?></a>
							<span><?php echo esc_html($schedule_text . ' ' . $schedule_time); ?></span>
						</div>
						<div class="mobile-menu-contacts-block mobile-social">
							<?php
							// Соцсети для хедера из футер-настроек (универсальные опции сайта)
							$footer_navigation = get_field('footer_navigation', 'option');
							$social_networks = !empty($footer_navigation['social_networks']) ? $footer_navigation['social_networks'] : [];
							// Оставляем только whatsapp и telegram для хедера
							$header_social = [];
							foreach ($social_networks as $social_item) {
								$type = is_array($social_item) ? ($social_item['type'] ?? '') : ($social_item->type ?? '');
								$url = is_array($social_item) ? ($social_item['url'] ?? '#') : ($social_item->url ?? '#');
								if (in_array($type, ['whatsapp', 'telegram'], true)) {
									$header_social[$type] = $url;
								}
							}
							?>
							<ul class="unstyled flex social">
								<li><a href="<?php echo esc_url($header_social['whatsapp'] ?? '#'); ?>"><img
											src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-whatsapp.svg'); ?>"
											alt="whatsapp"></a></li>
								<li><a href="<?php echo esc_url($header_social['telegram'] ?? '#'); ?>"><img
											src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-telegram.svg'); ?>"
											alt="telegram"></a></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
	</header>
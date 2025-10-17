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
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header>
	<div class="header-block flex">
		<button class="btn menu-toggle"><?php esc_html_e( 'Меню', 'nedv' ); ?></button>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo flex">
			<?php if ( has_custom_logo() ) { the_custom_logo(); } else { ?>
				<img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/logo.svg' ); ?>" alt="<?php bloginfo( 'name' ); ?>">
			<?php } ?>
			<span><?php bloginfo( 'description' ); ?></span>
		</a>
		<div class="contact-info">
			<a href="tel:+76776008808">+7 (677) 600-88-08</a>
			<span><?php esc_html_e( 'Работаем с 9:00 до 21:00', 'nedv' ); ?></span>
		</div>
		<a href="#favorites" class="favorites flex"></a>
		<button class="btn btn-outline-blue btn-call btn-modal" data-modal="#modal1" data-title="<?php esc_attr_e( 'Заказать звонок', 'nedv' ); ?>"><?php esc_html_e( 'Заказать звонок', 'nedv' ); ?></button>
		<nav>
			<?php
			wp_nav_menu([
				'theme_location' => 'menu-1',
				'menu_class'     => 'nav unstyled flex',
				'container'      => false,
			]);
			?>
		</nav>
	</div>
	<div class="mobile-menu" id="mobileMenu">
		<div class="container">
			<div class="mobile-flex">
				<div class="search">
					<form action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<input type="text" name="s" placeholder="<?php esc_attr_e( 'Адрес, ЖК или ID', 'nedv' ); ?>">
						<button type="submit" class="btn"></button>
					</form>
				</div>
				<div class="mobile-menu-content">
					<div class="menu-section">
						<span><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-title1.svg' ); ?>" alt="<?php esc_attr_e( 'Городская', 'nedv' ); ?>"> <?php esc_html_e( 'Городская', 'nedv' ); ?></span>
						<?php
							wp_nav_menu([
								'theme_location' => 'menu-city',
								'menu_class'     => 'unstyled',
								'container'      => false,
							]);
						?>
					</div>
					<div class="menu-section">
						<span><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-title2.svg' ); ?>" alt="<?php esc_attr_e( 'Загородная', 'nedv' ); ?>"> <?php esc_html_e( 'Загородная', 'nedv' ); ?></span>
						<?php
							wp_nav_menu([
								'theme_location' => 'menu-suburban',
								'menu_class'     => 'unstyled',
								'container'      => false,
							]);
						?>
					</div>
					<div class="menu-section">
						<span><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-title3.svg' ); ?>" alt="<?php esc_attr_e( 'Инфо', 'nedv' ); ?>"> <?php esc_html_e( 'Инфо', 'nedv' ); ?></span>
						<?php
							wp_nav_menu([
								'theme_location' => 'menu-info',
								'menu_class'     => 'unstyled',
								'container'      => false,
							]);
						?>
					</div>
					<div class="menu-buttons">
						<a href="#" class="menu-button"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-map.svg' ); ?>" alt="<?php esc_attr_e( 'Поиск по карте', 'nedv' ); ?>"> <?php esc_html_e( 'Поиск по карте', 'nedv' ); ?></a>
						<a href="#" class="menu-button"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-catalog.svg' ); ?>" alt="<?php esc_attr_e( 'Каталог застройщиков', 'nedv' ); ?>"> <?php esc_html_e( 'Каталог застройщиков', 'nedv' ); ?></a>
					</div>
				</div>
				<div class="mobile-menu-consult">
					<div class="mobile-menu-consult-content">
						<span><?php esc_html_e( 'Не знаете что выбрать?', 'nedv' ); ?></span>
						<p><?php esc_html_e( 'Введите контактную информацию и наш менеджер свяжется с вами.', 'nedv' ); ?></p>
						<button class="btn btn-white btn-modal" data-modal="#modal1"><?php esc_html_e( 'Консультация', 'nedv' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<div class="mobile-menu-contacts">
			<div class="container">
				<div class="flex">
					<div class="mobile-menu-contacts-block">
						<p><?php esc_html_e( 'ул. Арбатская 1, г. Подольск', 'nedv' ); ?></p>
						<a href="#" class="route"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-route.svg' ); ?>" alt=""> <?php esc_html_e( 'Построить маршрут', 'nedv' ); ?></a>
					</div>
					<div class="mobile-menu-contacts-block">
						<a href="mailto:pent@haus.ru">pent@haus.ru</a>
						<span><?php esc_html_e( 'Вопросы и предложения', 'nedv' ); ?></span>
					</div>
					<div class="mobile-menu-contacts-block">
						<a href="tel:+79990009880">+7 (999) 000 98 80</a>
						<span><?php esc_html_e( 'Ежедневно с 9:00 до 21:00', 'nedv' ); ?></span>
					</div>
					<div class="mobile-menu-contacts-block mobile-social">
						<ul class="unstyled flex social">
							<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-whatsapp.svg' ); ?>" alt="whatsapp"></a></li>
							<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-telegram.svg' ); ?>" alt="telegram"></a></li>
						</ul>
					</div>
				</div>
			</div>
		</div>
	</div>
</header>

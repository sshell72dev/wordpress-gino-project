<?php
/**
 * The template for displaying the footer
 *
 * @package nedv
 */
?>

<footer>
	<div class="container">
		<div class="contacts-section">
			<div class="contacts-info">
				<h2><?php esc_html_e( 'Контакты', 'nedv' ); ?></h2>
				<ul class="contact-item unstyled">
					<li><?php esc_html_e( 'Адрес: ул. Арбатская 1, г. Подольск', 'nedv' ); ?></li>
					<li><?php esc_html_e( 'Почта:', 'nedv' ); ?> <a href="mailto:rent@haus.ru">rent@haus.ru</a></li>
					<li><?php esc_html_e( 'Телефон:', 'nedv' ); ?> <a href="tel:+79990009880">+7 (999) 000 98 80</a></li>
					<li><?php esc_html_e( 'График работы: Ежедневно', 'nedv' ); ?> <span><?php esc_html_e( 'с 9:00 до 21:00', 'nedv' ); ?></span></li>
				</ul>
			</div>
			<div class="map">
				<iframe src="https://yandex.ru/map-widget/v1/-/CHG8MQZS?embed=1&mode=search"></iframe>
			</div>
		</div>
		<div class="navigation">
			<div class="navigation-info">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo flex">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/logo.svg' ); ?>" alt="<?php bloginfo( 'name' ); ?>">
					<span><?php bloginfo( 'description' ); ?></span>
				</a>
				<p><?php esc_html_e( 'Продажа элитной недвижимости в Москве и МО', 'nedv' ); ?></p>
				<ul class="unstyled flex social">
					<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-whatsapp.svg' ); ?>" alt="whatsapp"></a></li>
					<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-telegram.svg' ); ?>" alt="telegram"></a></li>
				</ul>
			</div>
			<div class="nav-row">
				<div class="nav-column">
					<h3><?php esc_html_e( 'Городская', 'nedv' ); ?></h3>
					<ul class="nav-links unstyled">
						<li><a href="#"><?php esc_html_e( 'Квартиры', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Апартаменты', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пентхаусы', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Таунхаусы', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Особняки', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Жилые комплексы', 'nedv' ); ?></a></li>
					</ul>
				</div>
				<div class="nav-column">
					<h3><?php esc_html_e( 'Загородная', 'nedv' ); ?></h3>
					<ul class="nav-links unstyled">
						<li><a href="#"><?php esc_html_e( 'Дома и коттеджи', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Таунхаусы', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Коттеджные поселки', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Усадьбы', 'nedv' ); ?></a></li>
					</ul>
				</div>
				<div class="nav-column">
					<h3><?php esc_html_e( 'Для клиента', 'nedv' ); ?></h3>
					<ul class="nav-links unstyled">
						<li><a href="#"><?php esc_html_e( 'О нас', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Блог', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Отзывы', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Преимущества', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Карта сайта', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Публичная оферта', 'nedv' ); ?></a></li>
					</ul>
				</div>
				<div class="nav-column">
					<h3><?php esc_html_e( 'Инфо', 'nedv' ); ?></h3>
					<ul class="nav-links unstyled">
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
					</ul>
				</div>
				<div class="nav-column">
					<h3><?php esc_html_e( 'Инфо', 'nedv' ); ?></h3>
					<ul class="nav-links unstyled">
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
						<li><a href="#"><?php esc_html_e( 'Пункт меню', 'nedv' ); ?></a></li>
					</ul>
				</div>
			</div>
		</div>
	</div>
	<div class="footer">
		<div class="container">
			<div class="footer-block">
				<span>© <?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'Все права защищены.', 'nedv' ); ?></span>
				<a href="#" class="politics"><?php esc_html_e( 'Политика конфиденциальности', 'nedv' ); ?></a>
				<ul class="footer-links unstyled flex">
					<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-map.svg' ); ?>" alt=""> <?php esc_html_e( 'Поиск по карте', 'nedv' ); ?></a></li>
					<li><a href="#"><img src="<?php echo esc_url( get_template_directory_uri() . '/template-nedv/assets/img/icon-catalog.svg' ); ?>" alt=""> <?php esc_html_e( 'Каталог застройщиков', 'nedv' ); ?></a></li>
				</ul>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>



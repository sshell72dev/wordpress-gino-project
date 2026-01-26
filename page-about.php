<?php
/**
 * Template Name: About Page
 *
 * Static About page template adapted from template-nedv/about.html
 */

get_header();
?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item"><a
					href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Главная', 'nedv'); ?></a></li>
			<li class="breadcrumb-item active" aria-current="page"><?php esc_html_e('О компании', 'nedv'); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="company about-page">
		<div class="container">
			<div class="flex about-block">
				<div class="column-block about-column">
					<div class="content">
						<h1><?php esc_html_e('О компании', 'nedv'); ?></h1>
						<p><?php esc_html_e('Элитная недвижимость в Москве и МО', 'nedv'); ?></p>
					</div>
					<div class="company-info">
						<p><?php esc_html_e('Более 26 лет компания предоставляет агентские и консалтинговые услуги на рынке недвижимости России. В настоящее время в группу компаний входят два офиса в Москве и Санкт-Петербурге, подразделение по управлению коммерческой недвижимостью по России и PARUS Real Estate – центр международного бизнеса группы в Дубае. NF Group сопровождает сделки с объектами недвижимости, оказывая агентские и консалтинговые услуги частным и корпоративным инвесторам, арендаторам, девелоперам и другим.', 'nedv'); ?>
						</p>
						<div class="numbers">
							<div class="numbers__item">
								<p class="numbers-value">
									<span class="numbers-digit" data-target="26" style="opacity: 1;">26</span>
									+
								</p>
								<p class="numbers-description">
									<?php esc_html_e('лет на рынке недвижимости', 'nedv'); ?>
								</p>
							</div>
							<div class="numbers__item">
								<p class="numbers-value">
									<span class="numbers-digit" data-target="250000" style="opacity: 1;">250000</span>
									+
								</p>
								<p class="numbers-description">
									<?php esc_html_e('объектов жилой и коммерческой недвижимости', 'nedv'); ?>
								</p>
							</div>
						</div>
					</div>
				</div>
				<div class="benefits-block flex">
					<div class="benblk">
						<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-offer1.svg'); ?>"
							alt="<?php esc_attr_e('Лучшее ценовое предложение', 'nedv'); ?>">
						<p><?php esc_html_e('Лучшее ценовое предложение', 'nedv'); ?></p>
					</div>
					<div class="benblk">
						<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-offer2.svg'); ?>"
							alt="<?php esc_attr_e('Более 25000 объектов в базе', 'nedv'); ?>">
						<p><?php esc_html_e('Более 25000 объектов', 'nedv'); ?>
							<span><?php esc_html_e('в базе', 'nedv'); ?></span>
						</p>
					</div>
					<div class="benblk">
						<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-offer3.svg'); ?>"
							alt="<?php esc_attr_e('Бесплатная консультация специалиста', 'nedv'); ?>">
						<p><?php esc_html_e('Бесплатная консультация специалиста', 'nedv'); ?></p>
					</div>
					<div class="benblk">
						<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/icon-offer4.svg'); ?>"
							alt="<?php esc_attr_e('Специальные предложения и скидки', 'nedv'); ?>">
						<p><?php esc_html_e('Специальные предложения и скидки', 'nedv'); ?></p>
					</div>
				</div>
			</div>
			<div class="about-image">
				<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/company2.jpg'); ?>"
					alt="">
			</div>
		</div>
	</section>

	<section class="experts light">
		<div class="column-block">
			<div class="container">
				<div class="content">
					<h2 class="title"><?php esc_html_e('Наши эксперты', 'nedv'); ?></h2>
					<p class="subtitle">
						<?php esc_html_e('250 000 объектов жилой и коммерческой недвижимости по Москве', 'nedv'); ?>
					</p>
				</div>
			</div>
			<div class="swiper expertsSwiper">
				<div class="swiper-wrapper">
					<div class="swiper-slide">
						<div class="expert-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/expert1.jpg'); ?>"
								alt="">
							<div class="expert-info">
								<p class="expert-name"><?php esc_html_e('Имя Фамилия', 'nedv'); ?></p>
								<span class="expert-position"><?php esc_html_e('Ведущий эксперт', 'nedv'); ?></span>
								<p class="expert-experience"><?php esc_html_e('Опыт работы -', 'nedv'); ?> <span>10
										<?php esc_html_e('лет', 'nedv'); ?></span></p>
								<button class="btn btn-blue btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Связаться с экспертом', 'nedv'); ?>"><?php esc_html_e('Связаться с экспертом', 'nedv'); ?></button>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="expert-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/expert2.jpg'); ?>"
								alt="">
							<div class="expert-info">
								<p class="expert-name"><?php esc_html_e('Имя Фамилия', 'nedv'); ?></p>
								<span class="expert-position"><?php esc_html_e('Ведущий эксперт', 'nedv'); ?></span>
								<p class="expert-experience"><?php esc_html_e('Опыт работы -', 'nedv'); ?> <span>10
										<?php esc_html_e('лет', 'nedv'); ?></span></p>
								<button class="btn btn-blue btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Связаться с экспертом', 'nedv'); ?>"><?php esc_html_e('Связаться с экспертом', 'nedv'); ?></button>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="expert-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/expert3.jpg'); ?>"
								alt="">
							<div class="expert-info">
								<p class="expert-name"><?php esc_html_e('Имя Фамилия', 'nedv'); ?></p>
								<span class="expert-position"><?php esc_html_e('Ведущий эксперт', 'nedv'); ?></span>
								<p class="expert-experience"><?php esc_html_e('Опыт работы -', 'nedv'); ?> <span>10
										<?php esc_html_e('лет', 'nedv'); ?></span></p>
								<button class="btn btn-blue btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Связаться с экспертом', 'nedv'); ?>"><?php esc_html_e('Связаться с экспертом', 'nedv'); ?></button>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="expert-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/expert4.jpg'); ?>"
								alt="">
							<div class="expert-info">
								<p class="expert-name"><?php esc_html_e('Имя Фамилия', 'nedv'); ?></p>
								<span class="expert-position"><?php esc_html_e('Ведущий эксперт', 'nedv'); ?></span>
								<p class="expert-experience"><?php esc_html_e('Опыт работы -', 'nedv'); ?> <span>10
										<?php esc_html_e('лет', 'nedv'); ?></span></p>
								<button class="btn btn-blue btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Связаться с экспертом', 'nedv'); ?>"><?php esc_html_e('Связаться с экспертом', 'nedv'); ?></button>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="expert-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/expert5.jpg'); ?>"
								alt="">
							<div class="expert-info">
								<p class="expert-name"><?php esc_html_e('Имя Фамилия', 'nedv'); ?></p>
								<span class="expert-position"><?php esc_html_e('Ведущий эксперт', 'nedv'); ?></span>
								<p class="expert-experience"><?php esc_html_e('Опыт работы -', 'nedv'); ?> <span>10
										<?php esc_html_e('лет', 'nedv'); ?></span></p>
								<button class="btn btn-blue btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Связаться с экспертом', 'nedv'); ?>"><?php esc_html_e('Связаться с экспертом', 'nedv'); ?></button>
							</div>
						</div>
					</div>
				</div>
				<div class="swiper-btn">
					<div class="swiper-button-prev"></div>
					<div class="swiper-button-next"></div>
				</div>
			</div>
		</div>
	</section>

	<section class="blog">
		<div class="container">
			<h2><?php esc_html_e('Блог', 'nedv'); ?></h2>
			<div class="swiper blogSwiper">
				<div class="swiper-wrapper">
					<div class="swiper-slide">
						<div class="blog-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/blog-image1.jpg'); ?>"
								alt="">
							<div class="blog-info">
								<p class="blog-title"><?php esc_html_e('Пентхаусы с видом на', 'nedv'); ?>
									<span><?php esc_html_e('Москву-реку', 'nedv'); ?></span>
								</p>
								<p class="blog-text">
									<?php esc_html_e('Выполнена отделка с применением натуральных материалов, установлена качественная мебель из массива дерева, добавлены элементы декора в едином стиле, обеспечивающие уют и комфорт в интерьере.', 'nedv'); ?>
								</p>
								<span class="blog-date">10.03.2024</span>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="blog-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/blog-image2.jpg'); ?>"
								alt="">
							<div class="blog-info">
								<p class="blog-title"><?php esc_html_e('Пентхаусы с видом на', 'nedv'); ?>
									<span><?php esc_html_e('Москву-реку', 'nedv'); ?></span>
								</p>
								<p class="blog-text">
									<?php esc_html_e('В современном оформлении помещений дизайнеры все чаще используют природные оттенки, натуральные материалы и минималистичные формы, создавая гармоничное и функциональное пространство.', 'nedv'); ?>
								</p>
								<span class="blog-date">10.03.2024</span>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="blog-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/blog-image3.jpg'); ?>"
								alt="">
							<div class="blog-info">
								<p class="blog-title"><?php esc_html_e('Пентхаусы с видом на', 'nedv'); ?>
									<span><?php esc_html_e('Москву-реку', 'nedv'); ?></span>
								</p>
								<p class="blog-text">
									<?php esc_html_e('Выполнена отделка с применением натуральных материалов, установлена качественная мебель из массива дерева, добавлены элементы декора в едином стиле, обеспечивающие уют и комфорт в интерьере.', 'nedv'); ?>
								</p>
								<span class="blog-date">10.03.2024</span>
							</div>
						</div>
					</div>
					<div class="swiper-slide">
						<div class="blog-block">
							<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/blog-image4.jpg'); ?>"
								alt="">
							<div class="blog-info">
								<p class="blog-title"><?php esc_html_e('Пентхаусы с видом на', 'nedv'); ?>
									<span><?php esc_html_e('Москву-реку', 'nedv'); ?></span>
								</p>
								<p class="blog-text">
									<?php esc_html_e('В современном оформлении помещений дизайнеры все чаще используют природные оттенки, натуральные материалы и минималистичные формы, создавая гармоничное и функциональное пространство.', 'nedv'); ?>
								</p>
								<span class="blog-date">10.03.2024</span>
							</div>
						</div>
					</div>
				</div>
				<div class="swiper-btn">
					<div class="swiper-button-prev"></div>
					<div class="swiper-button-next"></div>
				</div>
			</div>
			<div class="all">
				<a href="/blog/" class="btn btn-outline-blue"><?php esc_html_e('Все статьи', 'nedv'); ?></a>
			</div>
		</div>
	</section>

	<section class="consultation blue">
		<div class="container">
			<div class="sta flex">
				<div class="content">
					<h2 class="title"><?php esc_html_e('Получите консультацию', 'nedv'); ?></h2>
					<p class="subtitle">
						<?php esc_html_e('Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv'); ?>
					</p>
				</div>
				<div class="form-container">
					<form action="" class="forms needs-validation">
						<div class="form-group">
							<input type="tel" class="phone" placeholder="<?php esc_attr_e('Номер телефона', 'nedv'); ?>"
								required>
							<button type="submit"
								class="btn btn-green"><?php esc_html_e('Заказать звонок', 'nedv'); ?></button>
						</div>
						<label class="checks">
							<input class="checkbox" type="checkbox" checked name="checkbox-test">
							<span class="checkbox-custom"></span>
							<span class="label"><?php esc_html_e('Я даю согласие на обработку моих', 'nedv'); ?> <a
									href="#"><?php esc_html_e('персональных данных', 'nedv'); ?></a></span>
						</label>
					</form>
				</div>
			</div>
		</div>
	</section>
</main>

<!-- Modals -->
<div id="modal1" class="modal hidden">
	<div class="modal-content sta">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php esc_html_e('Заголовок', 'nedv'); ?></h2>
		<p><?php esc_html_e('Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv'); ?>
		</p>
		<form action="" class="forms needs-validation">
			<div class="form-group">
				<input type="tel" class="phone" placeholder="<?php esc_attr_e('Ваш телефон', 'nedv'); ?>" required>
				<button type="submit" class="btn btn-green"><?php esc_html_e('Заказать звонок', 'nedv'); ?></button>
			</div>
			<label class="checks">
				<input class="checkbox" type="checkbox" checked name="checkbox-test">
				<span class="checkbox-custom"></span>
				<span class="label"><?php esc_html_e('Я даю согласие на обработку моих', 'nedv'); ?> <a
						href="#"><?php esc_html_e('персональных данных', 'nedv'); ?></a></span>
			</label>
		</form>
	</div>
</div>
<div id="sent-modal" class="modal hidden">
	<div class="modal-content">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php esc_html_e('Спасибо', 'nedv'); ?></h2>
		<p><?php esc_html_e('Мы получили вашу заявку и ответим Вам в течении 15 минут', 'nedv'); ?></p>
	</div>
</div>

<?php
get_footer();
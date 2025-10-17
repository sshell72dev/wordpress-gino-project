<?php
/**
 * Template for displaying single property
 */

get_header(); ?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item"><a href="<?php echo home_url(); ?>"><?php esc_html_e( 'Главная', 'nedv' ); ?></a></li>
			<?php
			$property_types = get_the_terms( get_the_ID(), 'property_type' );
			if ( $property_types && ! is_wp_error( $property_types ) ) {
				$property_type = $property_types[0];
				echo '<li class="breadcrumb-item"><a href="' . get_term_link( $property_type ) . '">' . esc_html( $property_type->name ) . '</a></li>';
			}
			?>
			<li class="breadcrumb-item active" aria-current="page"><?php the_title(); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="card-page">
		<div class="container">	
			<div class="card-block">
				<div class="card-left">
					<div class="card-title">
						<h1><?php the_title(); ?></h1>
						<div class="card-title-map">
							<span><?php echo esc_html( get_field( 'address' ) ); ?></span>
							<a href="#map"><?php esc_html_e( 'Смотреть на карте', 'nedv' ); ?></a>
						</div>
						<?php
						$metro_stations = get_field( 'metro' );
						if ( $metro_stations ) :
						?>
						<ul class="card-metro unstyled">
							<?php foreach ( $metro_stations as $station ) : ?>
								<li>
									<span class="feature metro"><?php echo esc_html( $station['name'] ); ?></span> 
									<span class="walk"><?php echo esc_html( $station['walk_time'] ); ?> <?php esc_html_e( 'мин.', 'nedv' ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php endif; ?>
					</div>	
					
					<div class="card-image">
						<?php
						$gallery = get_field( 'gallery' );
						if ( $gallery ) :
						?>
						<!-- Основной слайдер -->
						<div class="main-swiper">
							<div class="swiper-wrapper">
								<?php foreach ( $gallery as $image ) : ?>
									<div class="swiper-slide">
										<img src="<?php echo esc_url( $image['sizes']['large'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>">
									</div>
								<?php endforeach; ?>
							</div>
							<div class="swiper-button-next"></div>
							<div class="swiper-button-prev"></div>
							<!-- Кнопка полноэкранного режима -->
							<button class="fullscreen-btn"></button>
							<!-- Счетчик слайдов -->
							<div class="slide-counter">
								<span class="current-slide"></span>/<span class="total-slides"></span>
							</div>
							<?php
							$floor_plan = get_field( 'floor_plan' );
							if ( $floor_plan ) :
							?>
							<!-- План -->
							<a class="plan btn" data-fancybox="plan" href="<?php echo esc_url( $floor_plan['url'] ); ?>">
								<img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/floor-plan.svg" alt=""> <?php esc_html_e( 'Смотреть планировку', 'nedv' ); ?>
							</a>
							<?php endif; ?>
						</div>
						<!-- Миниатюры -->
						<div class="thumbnail-swiper">
							<div class="swiper-wrapper">
								<?php foreach ( $gallery as $image ) : ?>
									<div class="swiper-slide">
										<img src="<?php echo esc_url( $image['sizes']['thumbnail'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>">
									</div>
								<?php endforeach; ?>
							</div>
						</div>
						<?php endif; ?>
					</div>
					
					<div class="card-description">
						<ul class="unstyled">
							<?php if ( get_field( 'area' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon1.svg" alt=""><?php esc_html_e( 'Площадь:', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'area' ) ); ?> м²</span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'living_area' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon2.svg" alt=""><?php esc_html_e( 'Жилая площадь:', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'living_area' ) ); ?> м²</span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'floor' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon3.svg" alt=""><?php esc_html_e( 'Этаж:', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'floor' ) ); ?></span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'ceiling_height' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon4.svg" alt=""><?php esc_html_e( 'Высота потолка:', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'ceiling_height' ) ); ?> м</span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'finishing' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon5.svg" alt=""><?php esc_html_e( 'Отделка', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'finishing' ) ); ?></span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'year_built' ) ) : ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon6.svg" alt=""><?php esc_html_e( 'Год сдачи', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'year_built' ) ); ?></span></li>
							<?php endif; ?>
						</ul>
					</div>
				</div>
				
				<div class="card-right">
					<div class="flex card-right-flex">
						<div class="card-id-info">
							<span class="card-id">ID <?php echo get_the_ID(); ?></span>	
							<div class="card-price">
								<?php if ( get_field( 'price' ) ) : ?>
									<p><?php echo number_format( get_field( 'price' ), 0, ',', ' ' ); ?> ₽</p>
									<?php if ( get_field( 'area' ) && get_field( 'price' ) ) : ?>
										<span><?php echo number_format( get_field( 'price' ) / get_field( 'area' ), 0, ',', ' ' ); ?> ₽/м²</span>
									<?php endif; ?>
								<?php endif; ?>
							</div>	
						</div>
						<div class="card-info">
							<a href="#" class="share"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/share.svg" alt=""></a>
							<span class="favorite-btn"></span>
							<a href="#" class="compare"><?php esc_html_e( 'Сравнить', 'nedv' ); ?></a>
						</div>
					</div>
					
					<ul class="offer-features unstyled">
						<?php
						$complex = get_field( 'complex' );
						if ( $complex ) :
							$complex_post = get_post( $complex );
							if ( $complex_post ) :
						?>
							<li class="feature building"><?php echo esc_html( $complex_post->post_title ); ?></li>
							<?php if ( get_field( 'delivery_term', $complex ) ) : ?>
								<li class="feature delivery"><?php esc_html_e( 'Сдача корпуса', 'nedv' ); ?> <?php echo esc_html( get_field( 'delivery_term', $complex ) ); ?></li>
							<?php endif; ?>
						<?php endif; endif; ?>
						
						<?php if ( get_field( 'address' ) ) : ?>
							<li class="feature place"><?php echo esc_html( get_field( 'address' ) ); ?></li>
						<?php endif; ?>
					</ul>
					
					<div class="offer-list">
						<ul class="unstyled">
							<?php if ( get_field( 'rooms' ) ) : ?>
								<li><span><?php esc_html_e( 'Комнат', 'nedv' ); ?></span> <span><?php echo esc_html( get_field( 'rooms' ) ); ?></span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'finishing' ) ) : ?>
								<li><span><?php esc_html_e( 'Отделка', 'nedv' ); ?></span> <span><?php echo esc_html( get_field( 'finishing' ) ); ?></span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'area' ) ) : ?>
								<li><span><?php esc_html_e( 'Площадь', 'nedv' ); ?></span> <span><?php echo esc_html( get_field( 'area' ) ); ?> м²</span></li>
							<?php endif; ?>
							
							<?php if ( get_field( 'year_built' ) ) : ?>
								<li><span><?php esc_html_e( 'Год постройки', 'nedv' ); ?></span> <span><?php echo esc_html( get_field( 'year_built' ) ); ?></span></li>
							<?php endif; ?>
						</ul>
						<span class="offer-list-more"><?php esc_html_e( 'Все характеристики', 'nedv' ); ?></span>
					</div>
					
					<div class="navigation-info">
						<ul class="unstyled flex social">
							<li><a href="#"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-whatsapp.svg" alt="whatsapp"></a></li>
							<li><a href="#"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-telegram.svg" alt="telegram"></a></li>
						</ul>
					</div>
					
					<div class="card-btn">
						<button class="btn btn-green btn-modal" data-modal="#modal1" data-title="<?php esc_attr_e( 'Получить консультацию', 'nedv' ); ?>"><?php esc_html_e( 'Получить консультацию', 'nedv' ); ?></button>
						<?php
						$phone = get_field( 'global_phone', 'option' );
						if ( $phone ) :
						?>
							<a href="tel:<?php echo esc_attr( $phone ); ?>" class="btn btn-outline-blue"><?php echo esc_html( $phone ); ?></a>
						<?php endif; ?>
					</div>
					
					<?php
					$complex = get_field( 'complex' );
					if ( $complex ) :
						$complex_post = get_post( $complex );
						if ( $complex_post ) :
							$developer_id = get_field( 'developer', $complex );
							if ( $developer_id ) :
								$developer_post = get_post( $developer_id );
								if ( $developer_post ) :
					?>
					<div class="card-developer">
						<div class="flex">
							<div>
								<p><?php esc_html_e( 'Застройщик', 'nedv' ); ?></p>
								<span><?php echo esc_html( $developer_post->post_title ); ?></span>
							</div>
							<?php
							$developer_logo = get_field( 'logo', $developer_id );
							if ( $developer_logo ) :
							?>
								<img src="<?php echo esc_url( $developer_logo['url'] ); ?>" alt="<?php echo esc_attr( $developer_logo['alt'] ); ?>">
							<?php endif; ?>
						</div>								
						<ul class="unstyled">
							<li> <?php esc_html_e( 'Объектов всего', 'nedv' ); ?> <span><?php echo wp_count_posts( 'property' )->publish; ?></span></li>
							<li><?php esc_html_e( 'Дома сдано', 'nedv' ); ?> <span><?php echo wp_count_posts( 'complex' )->publish; ?></span></li>
						</ul>
					</div>
					<?php endif; endif; endif; endif; ?>
				</div>
			</div>
			
			<div class="tabs">
				<ul class="flex tabsmenu unstyled">
					<li class="active"><?php esc_html_e( 'О квартире', 'nedv' ); ?></li>
					<li><?php esc_html_e( 'О ЖК', 'nedv' ); ?></li>
					<li><?php esc_html_e( 'Характеристики', 'nedv' ); ?></li>
				</ul>
				<div class="tab-content">
					<div class="active">
						<div class="card-content sm-cont">
							<h3><?php esc_html_e( 'Описание о квартире', 'nedv' ); ?></h3>
							<?php
							$description = get_field( 'description' );
							if ( $description ) {
								echo wp_kses_post( $description );
							} else {
								the_content();
							}
							?>
						</div>
					</div>
					<div>
						<div class="card-content sm-cont">
							<h3><?php esc_html_e( 'Описание о доме', 'nedv' ); ?></h3>
							<?php
							$complex_description = get_field( 'complex_description' );
							if ( $complex_description ) {
								echo wp_kses_post( $complex_description );
							} else {
								esc_html_e( 'Описание ЖК не указано.', 'nedv' );
							}
							?>
						</div>
					</div>
					<div>
						<div class="card-content">
							<h3><?php esc_html_e( 'Характеристики', 'nedv' ); ?></h3>
							<ul class="unstyled list-descript2">
								<?php if ( get_field( 'rooms' ) ) : ?>
									<li><?php esc_html_e( 'Комнат', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'rooms' ) ); ?></span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'area' ) ) : ?>
									<li><?php esc_html_e( 'Общая площадь', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'area' ) ); ?></span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'living_area' ) ) : ?>
									<li><?php esc_html_e( 'Жилая площадь', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'living_area' ) ); ?></span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'ceiling_height' ) ) : ?>
									<li><?php esc_html_e( 'Высота потолков', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'ceiling_height' ) ); ?> м</span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'finishing' ) ) : ?>
									<li><?php esc_html_e( 'Отделка', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'finishing' ) ); ?></span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'year_built' ) ) : ?>
									<li><?php esc_html_e( 'Год постройки', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'year_built' ) ); ?></span></li>
								<?php endif; ?>
								
								<?php if ( get_field( 'floor' ) ) : ?>
									<li><?php esc_html_e( 'Этаж', 'nedv' ); ?> <span><?php echo esc_html( get_field( 'floor' ) ); ?></span></li>
								<?php endif; ?>
							</ul>
						</div>
					</div>
				</div>
			</div>		
		</div>
	</section>
	
	<?php if ( get_field( 'map_iframe' ) ) : ?>
	<section class="object-map light" id="map">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h2 class="title"><?php esc_html_e( 'Расположение на карте', 'nedv' ); ?></h2>
					<p><?php echo esc_html( get_field( 'address' ) ); ?></p>
				</div>
				<div class="map-section">
					<div class="map-container">
						<?php echo wp_kses_post( get_field( 'map_iframe' ) ); ?>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>
	
	<section class="consultation blue">
		<div class="container">
			<div class="sta flex">
				<div class="content">
					<h2 class="title"><?php esc_html_e( 'Записаться на просмотр', 'nedv' ); ?></h2>
					<p class="subtitle"><?php esc_html_e( 'Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv' ); ?></p>
				</div>
				<div class="form-container">
					<form action="" class="forms needs-validation">
						<div class="form-group">
							<input type="tel" class="phone" placeholder="<?php esc_attr_e( 'Номер телефона', 'nedv' ); ?>" required="">
							<button type="submit" class="btn btn-green"><?php esc_html_e( 'Заказать звонок', 'nedv' ); ?></button>
						</div>
						<label class="checks">
							<input class="checkbox" type="checkbox" checked="" name="checkbox-test">
							<span class="checkbox-custom"></span>
							<span class="label"><?php esc_html_e( 'Я даю согласие на обработку моих', 'nedv' ); ?> <a href="#"><?php esc_html_e( 'персональных данных', 'nedv' ); ?></a></span>
						</label>
					</form>
				</div>
			</div>
		</div>
	</section>
	
	<?php
	// Получаем похожие объекты
	$args = array(
		'post_type' => 'property',
		'posts_per_page' => 6,
		'post__not_in' => array( get_the_ID() ),
		'meta_query' => array(
			array(
				'key' => 'price',
				'value' => get_field( 'price' ),
				'compare' => 'BETWEEN',
				'type' => 'NUMERIC'
			)
		)
	);
	
	$similar_properties = new WP_Query( $args );
	
	if ( $similar_properties->have_posts() ) :
	?>
	<section class="special-offers light">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h2 class="title"><?php esc_html_e( 'Похожие предложения', 'nedv' ); ?></h2>
					<p class="subtitle"><?php echo $similar_properties->found_posts; ?> <?php esc_html_e( 'объектов жилой и коммерческой недвижимости по Москве', 'nedv' ); ?></p>
				</div>
				<div class="slider">
					<div class="swiper specialSwiper">
						<div class="swiper-wrapper">
							<?php while ( $similar_properties->have_posts() ) : $similar_properties->the_post(); ?>
								<div class="swiper-slide">
									<div class="offer-item">
										<div class="offer-image">
											<?php
											$gallery = get_field( 'gallery' );
											if ( $gallery ) :
											?>
											<div class="swiper offerSwiper">
												<div class="swiper-wrapper">
													<?php foreach ( array_slice( $gallery, 0, 6 ) as $image ) : ?>
														<div class="swiper-slide">
															<img src="<?php echo esc_url( $image['sizes']['medium'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>">
														</div>
													<?php endforeach; ?>
												</div>
												<div class="swiper-btn">
													<div class="swiper-button-prev"></div>
													<div class="swiper-button-next"></div>
												</div>
												<div class="swiper-pagination"></div>
											</div>
											<?php endif; ?>
											<div class="offer-info flex">
												<span class="offer-id">ID <?php echo get_the_ID(); ?></span>
												<span class="favorite-btn"></span>
											</div>
										</div>
										<div class="offer-content">
											<div class="offer-title">
												<span><?php the_title(); ?></span>
												<?php if ( get_field( 'address' ) ) : ?>
													<p><?php echo esc_html( get_field( 'address' ) ); ?></p>
												<?php endif; ?>
												<ul class="offer-tag unstyled">
													<?php if ( get_field( 'finishing' ) ) : ?>
														<li><?php echo esc_html( get_field( 'finishing' ) ); ?></li>
													<?php endif; ?>
												</ul>
											</div>
											<div class="offer-price flex">
												<div class="price-block">
													<?php if ( get_field( 'price' ) ) : ?>
														<span class="current-price"><?php echo number_format( get_field( 'price' ), 0, ',', ' ' ); ?> ₽</span>
													<?php endif; ?>
												</div>
												<div class="offer-btn">
													<?php
													$phone = get_field( 'global_phone', 'option' );
													if ( $phone ) :
													?>
														<a href="tel:<?php echo esc_attr( $phone ); ?>" class="btn btn-outline-green"><?php echo esc_html( $phone ); ?></a>
													<?php endif; ?>
													<a href="<?php the_permalink(); ?>" class="btn btn-blue"><?php esc_html_e( 'Подробнее', 'nedv' ); ?></a>
												</div>
											</div>
										</div>
									</div>
								</div>
							<?php endwhile; ?>
						</div>
					</div>
					<div class="swiper-btn">
						<div class="swiper-button-prev special-prev"></div>
						<div class="swiper-button-next special-next"></div>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php
	endif;
	wp_reset_postdata();
	?>
	
	<section class="mortgage-calculator">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h2 class="title"><?php esc_html_e( 'Ипотека', 'nedv' ); ?></h2>
					<p><?php esc_html_e( '250 000 объектов жилой и коммерческой недвижимости по Москве', 'nedv' ); ?></p>
				</div>				
				<div class="calculator-content">
					<div class="parameters-block">
						<div class="parameters">
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e( 'Стоимость недвижимости', 'nedv' ); ?></span>
									<div class="parameter-value"><span id="property-value"><?php echo get_field( 'price' ) ? number_format( get_field( 'price' ), 0, ',', ' ' ) : '32 000 000'; ?></span> <span>₽</span></div>
								</div>
								<div class="range-container">
									<div class="range-track" id="property-track"></div>
									<input type="range" class="range-input" id="property-slider" min="1000000" max="100000000" value="<?php echo get_field( 'price' ) ?: '32000000'; ?>" step="100000">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e( 'Ставка', 'nedv' ); ?></span>
									<div class="parameter-value"><span id="rate-value">4,5</span><span>%</span></div>
								</div>
								<div class="range-container">
									<div class="range-track" id="rate-track"></div>
									<input type="range" class="range-input" id="rate-slider" min="3" max="20" value="4.5" step="0.1">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e( 'Первоначальный взнос', 'nedv' ); ?></span>
								</div>
								<div class="parameter-header">
									<div class="parameter-value"><span id="initial-value">4 900 000</span> <span>₽</span></div>
								</div>
								<div class="range-container">
									<div class="range-track" id="initial-track"></div>
									<input type="range" class="range-input" id="initial-slider" min="10" max="90" value="15" step="1">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e( 'Срок', 'nedv' ); ?></span>
									<div class="parameter-value"><span id="term-value">25</span> <span><?php esc_html_e( 'лет', 'nedv' ); ?></span></div>
								</div>
								<div class="range-container">
									<div class="range-track" id="term-track"></div>
									<input type="range" class="range-input" id="term-slider" min="1" max="30" value="25" step="1">
								</div>
							</div>
						</div>
						<div class="payment-info">
							<div class="payment-row">
								<span class="payment-label"><?php esc_html_e( 'Ежемесячный платёж', 'nedv' ); ?></span>
								<div class="payment-value highlight"><span id="monthly-payment">152 000</span> <span>₽</span></div>
							</div>
							<div class="payment-row">
								<span class="payment-label"><?php esc_html_e( 'Необходимый доход', 'nedv' ); ?></span>
								<div class="payment-value"><span id="required-income">265 500</span> <span>₽</span></div>
							</div>
						</div>
						<div class="action-buttons">
							<button class="btn btn-green"><?php esc_html_e( 'Подать заявку онлайн', 'nedv' ); ?></button>
							<button class="btn"><?php esc_html_e( 'Узнать подробнее', 'nedv' ); ?></button>
						</div>
					</div>
					<div class="banks-section">
						<span class="banks-title"><?php esc_html_e( 'Один запрос в 7 банков', 'nedv' ); ?></span>
						<div class="bank-list">
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank1.svg" alt="ВТБ"></div>
								<span class="bank-name">ВТБ</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank2.svg" alt="ПСБ"></div>
								<span class="bank-name">ПСБ</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank3.svg" alt="Совкомбанк"></div>
								<span class="bank-name">Совкомбанк</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank4.svg" alt="УБРиР"></div>
								<span class="bank-name">УБРиР</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank5.svg" alt="Банк ДОМ.РФ"></div>
								<span class="bank-name">Банк ДОМ.РФ</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank6.svg" alt="Уралсиб"></div>
								<span class="bank-name">Уралсиб</span>
							</div>
							<div class="bank-item">
								<div class="bank-logo"><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/bank7.svg" alt="МКБ"></div>
								<span class="bank-name">МКБ</span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>

<!-- Модальное окно 1 -->
<div id="modal1" class="modal hidden">
	<div class="modal-content sta">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php esc_html_e( 'Заголовок', 'nedv' ); ?></h2>
		<p><?php esc_html_e( 'Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv' ); ?></p>
		<form action="" class="forms needs-validation">
			<div class="form-group">
				<input type="tel" class="phone" placeholder="<?php esc_attr_e( 'Ваш телефон', 'nedv' ); ?>" required>
				<button type="submit" class="btn btn-green"><?php esc_html_e( 'Заказать звонок', 'nedv' ); ?></button>
			</div>
			<label class="checks">
				<input class="checkbox" type="checkbox" checked="" name="checkbox-test">
				<span class="checkbox-custom"></span>
				<span class="label"><?php esc_html_e( 'Я даю согласие на обработку моих', 'nedv' ); ?> <a href="#"><?php esc_html_e( 'персональных данных', 'nedv' ); ?></a></span>
			</label>
		</form>
	</div>
</div>

<!-- Модальное окно - сообщение отправлено -->
<div id="sent-modal" class="modal hidden">
	<div class="modal-content">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php esc_html_e( 'Спасибо', 'nedv' ); ?></h2>
		<p><?php esc_html_e( 'Мы получили вашу заявку и ответим Вам в течении 15 минут', 'nedv' ); ?></p>
	</div>
</div>

<?php get_footer(); ?>

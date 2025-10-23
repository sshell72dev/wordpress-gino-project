<?php
/**
 * Template for doma property type
 *
 * @package nedv
 */

get_header();
?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Главная', 'nedv' ); ?></a></li>
			<li class="breadcrumb-item active" aria-current="page"><?php single_term_title(); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="apartments-page">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h1 class="title"><?php single_term_title(); ?></h1>
					<p class="subtitle">В каталоге более <span><?php echo wp_count_posts('property')->publish; ?></span> объектов загородной недвижимости.</p>
				</div>
				
				<form class="filters doma-filters" action="" method="">
					<div class="filter-blk filter1">
						<select name="property_type" id="property_type">
							<option value="">Тип недвижимости</option>
						</select>
					</div>
					<div class="filter-blk filter2">
						<select name="rooms" id="rooms">
							<option value="">Комнатность</option>
						</select>
					</div>
					<div class="filter-blk filter7">
						<select name="floors" id="floors">
							<option value="">Этажей</option>
						</select>
					</div>
					<div class="filter-blk filter3 filter-form">
						<span>Участок, м²</span>
						<span>от</span> <input type="text" name="land_area_min" id="land_area_min">
						<span>до</span><input type="text" name="land_area_max" id="land_area_max">
						<span>м²</span>
					</div>
					<div class="filter-blk filter4">
						<select name="finishing" id="finishing">
							<option value="">Отделка</option>
						</select>
					</div>
					<div class="filter-blk filter5 filter-form">
						<span>Цена</span>
						<span>от</span> <input type="text" name="price_min" id="price_min">
						<span>до</span><input type="text" name="price_max" id="price_max">
						<span>₽</span>
					</div>
					<div class="filter-blk filter6">
						<div class="search">
							<input type="text" name="search" id="search" placeholder="Район, шоссе, поселок или ID">
							<button type="submit" class="btn"></button>
						</div>
					</div>
					<div class="filter-more">
						<span class="filtr-more-btn">Еще фильтры</span>
						<a href="#" class="filtr-view">Смотреть на карте</a>
						<button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
						<button class="btn btn-blue filtr-btn-view">Показать предложения</button>
					</div>
				</form>
				
				<div class="filters flex apartment-filters">
					<div class="filter-item">
						<span>Найдено предложений:</span>
						<span class="count"><?php echo wp_count_posts('property')->publish; ?></span>
					</div>
					<div class="filter-btn-group">
						<button class="filter-btn filter-btn-table icon1 active">Плиткой</button>
						<button class="filter-btn filter-btn-list icon2">Списком</button>
						<button class="filter-btn icon3">Показать на карте</button>
					</div>
					<div class="sort-dropdown flex">
						<span>Сортировать по:</span>
						<select name="" id="sorting">					
							<option value="Умолчанию">Умолчанию</option>
							<option value="По цене (сначала дешевле)">По цене (сначала дешевле)</option>
							<option value="По цене (сначала дороже)">По цене (сначала дороже)</option>
							<option value="По общей площади">По общей площади</option>
							<option value="Сначала новые">Сначала новые</option>
							<option value="Сначала старые">Сначала старые</option>
						</select>
					</div>
				</div>
				
				<div class="offers-row offers-table apartment-row">
					<?php if ( have_posts() ) : ?>
						<?php while ( have_posts() ) : the_post(); ?>
							<div class="offer-item">
								<a href="<?php the_permalink(); ?>">
									<div class="offer-image">
										<div class="swiper offerSwiper">
											<div class="swiper-wrapper">
												<?php if ( has_post_thumbnail() ) : ?>
													<div class="swiper-slide">
														<?php the_post_thumbnail( 'medium' ); ?>
													</div>
												<?php endif; ?>
											</div>
											<div class="swiper-btn">
												<div class="swiper-button-prev"></div>
												<div class="swiper-button-next"></div>
											</div>
											<div class="swiper-pagination"></div>
										</div>
										<div class="offer-info flex">
											<span class="offer-id">ID <?php the_ID(); ?></span>
											<span class="favorite-btn"></span>
										</div>
									</div>
								</a>
								<div class="offer-content">
									<div class="offer-title">
										<a href="<?php the_permalink(); ?>"><span><?php the_title(); ?></span></a>
										<p>Дом, <?php echo get_field('area') ? get_field('area') . ' м²' : ''; ?>, <?php echo get_field('land_area') ? get_field('land_area') . ' сот.' : ''; ?>, <?php echo get_field('property_type') ? get_field('property_type') : ''; ?></p>
										<ul class="offer-tag unstyled">
											<?php if ( get_field('finishing') ) : ?>
												<li><?php echo get_field('finishing'); ?></li>
											<?php endif; ?>
											<?php if ( get_field('furnished') ) : ?>
												<li>С мебелью</li>
											<?php endif; ?>
										</ul>
									</div>
									<div class="offer-developer">
										<ul class="offer-features unstyled">
											<li class="feature place"><?php echo get_field('address') ? get_field('address') : ''; ?></li>
											<?php if ( get_field('distance_from_mkad') ) : ?>
												<li class="feature distance">от МКАДА - <?php echo get_field('distance_from_mkad'); ?> км</li>
											<?php endif; ?>
											<?php if ( get_field('metro') ) : ?>
												<li class="feature metro"><?php echo get_field('metro'); ?></li>
											<?php endif; ?>
										</ul>
										<?php 
										$developer_id = get_field('developer');
										if ( $developer_id ) : 
											$developer = get_post($developer_id);
											if ( $developer ) :
										?>
											<a href="<?php echo get_permalink($developer_id); ?>" class="offer-developer-block">
												<p>Застройщик <span><?php echo $developer->post_title; ?></span></p>
												<?php if ( has_post_thumbnail($developer_id) ) : ?>
													<?php echo get_the_post_thumbnail($developer_id, 'thumbnail'); ?>
												<?php endif; ?>
											</a>
										<?php 
											endif;
										endif; 
										?>
									</div>
									<div class="offer-price flex">
										<div class="price-block">
											<?php if ( get_field('old_price') ) : ?>
												<span class="old-price"><?php echo number_format( get_field('old_price'), 0, ',', ' ' ); ?> ₽</span>
											<?php endif; ?>
											<?php if ( get_field('price') ) : ?>
												<span class="current-price"><?php echo number_format( get_field('price'), 0, ',', ' ' ); ?> ₽</span>
											<?php endif; ?>
											<span class="price-meter"></span>
										</div>
										<div class="offer-btn">
											<a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
											<button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить просмотр</button>
											<a href="<?php the_permalink(); ?>" class="btn btn-outline-blue">Подробнее</a>
										</div>
									</div>
									<div class="offer-description">
										<p><?php the_excerpt(); ?></p>
									</div>
								</div>
							</div>
						<?php endwhile; ?>
					<?php else : ?>
						<div class="no-content">
							<h1><?php single_term_title(); ?></h1>
							<p><?php esc_html_e( 'В данном разделе пока нет домов и коттеджей.', 'nedv' ); ?></p>
						</div>
					<?php endif; ?>
				</div>
				
				<?php if ( have_posts() ) : ?>
					<div class="all load-more">
						<button class="btn btn-outline-blue load-more-btn">Показать еще</button>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();

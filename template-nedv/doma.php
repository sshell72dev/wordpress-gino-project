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
			<li class="breadcrumb-item"><a
					href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Главная', 'nedv'); ?></a></li>
			<li class="breadcrumb-item active" aria-current="page"><?php single_term_title(); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="apartments-page ddd">
		<div class="container">
			<div class="column-block">
				<div class="content">
					<h1 class="title"><?php single_term_title(); ?></h1>
					<?php
					// Получаем количество объектов в zagorodnaya-nedvizhimost
					$total_properties_subtitle = 0;
					$parent_term = get_term_by('slug', 'zagorodnaya-nedvizhimost', 'property_type');

					if ($parent_term && !is_wp_error($parent_term)) {
						$args = [
							'post_type' => 'property',
							'post_status' => 'publish',
							'posts_per_page' => 1,
							'tax_query' => [
								[
									'taxonomy' => 'property_type',
									'field' => 'term_id',
									'terms' => $parent_term->term_id,
									'include_children' => true,
								],
							],
						];

						$query = new WP_Query($args);
						$total_properties_subtitle = $query->found_posts;
						wp_reset_postdata();
					}
					?>
					<p class="subtitle">В каталоге более <span
							class="subtitle-count"><?php echo number_format($total_properties_subtitle, 0, '', ' '); ?></span>
						объектов загородной недвижимости.</p>
				</div>

				<?php
				// Подключаем фильтр домов
				get_template_part('template-nedv/filters/doma-filter/doma-filter');
				?>

				<div class="offers-row offers-table apartment-row">
					<?php if (have_posts()): ?>
						<?php
						$offer_index = 0;
						while (have_posts()):
							the_post();
							$post_id = get_the_ID();

							// Получаем данные для data-атрибутов
							$price = get_field('price') ? intval(get_field('price')) : 0;
							$area = get_field('area') ? intval(get_field('area')) : 0;
							$date = get_post_time('U', true);

							// Получаем галерею изображений
							$gallery = get_field('gallery', $post_id);
							if (!$gallery || !is_array($gallery)) {
								$gallery = array();
							}

							// Если есть миниатюра, добавляем её в начало галереи
							if (has_post_thumbnail($post_id)) {
								$thumbnail_id = get_post_thumbnail_id($post_id);
								array_unshift($gallery, $thumbnail_id);
							}

							// Если галерея пуста, используем миниатюру
							if (empty($gallery) && has_post_thumbnail($post_id)) {
								$gallery = array(get_post_thumbnail_id($post_id));
							}
							?>
							<div class="offer-item" data-price="<?php echo esc_attr($price); ?>"
								data-area="<?php echo esc_attr($area); ?>" data-date="<?php echo esc_attr($date); ?>">
								<div class="offer-image">
									<?php if (!empty($gallery)): ?>
										<div class="swiper offerSwiper offerSwiper-offer-<?php echo $offer_index; ?>">
											<div class="swiper-wrapper">
												<?php foreach ($gallery as $image_id):
													$image = wp_get_attachment_image_src($image_id, 'large');
													if ($image):
														?>
														<div class="swiper-slide">
															<img src="<?php echo esc_url($image[0]); ?>" alt="">
														</div>
														<?php
													endif;
												endforeach; ?>
											</div>
											<div class="swiper-btn">
												<div
													class="swiper-button-prev swiper-button-prev-offer-<?php echo $offer_index; ?>">
												</div>
												<div
													class="swiper-button-next swiper-button-next-offer-<?php echo $offer_index; ?>">
												</div>
											</div>
											<div class="swiper-pagination swiper-pagination-fraction">
												<span class="swiper-pagination-current">1</span> / <span
													class="swiper-pagination-total"><?php echo count($gallery); ?></span>
											</div>
										</div>

										<?php if (count($gallery) > 1): ?>
											<div class="swiper offerSwiper2 offerSwiper2-offer-<?php echo $offer_index; ?>">
												<div class="swiper-wrapper">
													<?php
													$thumb_count = 0;
													foreach ($gallery as $image_id):
														$thumb = wp_get_attachment_image_src($image_id, 'thumbnail');
														if ($thumb):
															$thumb_count++;
															?>
															<div class="swiper-slide">
																<img src="<?php echo esc_url($thumb[0]); ?>" alt="">
																<?php if ($thumb_count === 4 && count($gallery) > 4): ?>
																	<div class="more-photos-overlay">Ещё фото</div>
																<?php endif; ?>
															</div>
															<?php
														endif;
													endforeach; ?>
												</div>
											</div>
										<?php endif; ?>
									<?php endif; ?>

									<div class="offer-info flex">
										<span class="offer-id">ID <?php echo $post_id; ?></span>
									</div>
								</div>
								<div class="offer-content">
									<span class="favorite-btn"></span>
									<div class="offer-title">
										<a href="<?php the_permalink(); ?>">
											<span><?php the_title(); ?></span>
										</a>
										<p>Дом, <?php echo get_field('area') ? get_field('area') . ' м²' : ''; ?>,
											<?php echo get_field('land_area') ? get_field('land_area') . ' сот.' : ''; ?>,
											<?php echo get_field('property_type') ? get_field('property_type') : ''; ?>
										</p>
										<ul class="offer-tag unstyled">
											<?php if (get_field('finishing')): ?>
												<li><?php echo esc_html(get_field('finishing')); ?></li>
											<?php endif; ?>
											<?php if (get_field('furnished')): ?>
												<li>С мебелью</li>
											<?php endif; ?>
										</ul>
									</div>
									<div class="offer-developer">
										<ul class="offer-features unstyled">
											<?php if (get_field('address')): ?>
												<li class="feature place"><?php echo esc_html(get_field('address')); ?></li>
											<?php endif; ?>
											<?php if (get_field('distance_from_mkad')): ?>
												<li class="feature distance">от МКАДА -
													<?php echo esc_html(get_field('distance_from_mkad')); ?> км
												</li>
											<?php endif; ?>
											<?php
											$metro = get_field('metro');
											if ($metro && is_array($metro) && !empty($metro)):
												$metro_names = array();
												foreach ($metro as $metro_item) {
													if (isset($metro_item['name']) && !empty($metro_item['name'])) {
														$metro_name = $metro_item['name'];
														if (isset($metro_item['walk']) && !empty($metro_item['walk'])) {
															$metro_name .= ' - ' . $metro_item['walk'];
														}
														$metro_names[] = $metro_name;
													}
												}
												if (!empty($metro_names)):
													foreach ($metro_names as $metro_name):
														?>
														<li class="feature metro">
															<div class="metro-icons-container">
																<span class="metro-icon-wrapper">
																	<svg xmlns="http://www.w3.org/2000/svg" width="9" height="7"
																		fill="none">
																		<path fill="#666666" fill-rule="evenodd"
																			d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
																			clip-rule="evenodd"></path>
																	</svg>
																</span>
															</div>
															<?php echo esc_html($metro_name); ?>
														</li>
														<?php
													endforeach;
												endif;
											elseif ($metro && is_string($metro) && !empty($metro)):
												?>
												<li class="feature metro">
													<div class="metro-icons-container">
														<span class="metro-icon-wrapper">
															<svg xmlns="http://www.w3.org/2000/svg" width="9" height="7"
																fill="none">
																<path fill="#666666" fill-rule="evenodd"
																	d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
																	clip-rule="evenodd"></path>
															</svg>
														</span>
													</div>
													<?php echo esc_html($metro); ?>
												</li>
											<?php endif; ?>
										</ul>
										<?php
										$developer_id = get_field('developer');
										if ($developer_id):
											$developer = get_post($developer_id);
											if ($developer):
												?>
												<a href="<?php echo get_permalink($developer_id); ?>" class="offer-developer-block">
													<p>Застройщик <span><?php echo esc_html($developer->post_title); ?></span></p>
													<?php if (has_post_thumbnail($developer_id)): ?>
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
											<?php if (get_field('old_price')): ?>
												<span
													class="old-price"><?php echo number_format(get_field('old_price'), 0, ',', ' '); ?>
													₽</span>
											<?php endif; ?>
											<?php if (get_field('price')): ?>
												<span
													class="current-price"><?php echo number_format(get_field('price'), 0, ',', ' '); ?>
													₽ <span class="analysis"></span></span>
											<?php endif; ?>
											<?php
											$price_per_meter = 0;
											if (get_field('price') && get_field('area')) {
												$price_per_meter = intval(get_field('price')) / intval(get_field('area'));
											}
											?>
											<?php if ($price_per_meter > 0): ?>
												<span
													class="price-meter"><?php echo number_format($price_per_meter, 0, ',', ' '); ?>
													₽/м²</span>
											<?php endif; ?>
										</div>
										<div class="offer-btn">
											<a href="tel:+7 (999) 000 98 80" class="btn btn-outline-green">+7 (999) 000 98
												80</a>
											<button class="btn btn-green btn-modal" data-modal="#modal1"
												data-title="Назначить просмотр">Назначить просмотр</button>
											<a href="<?php the_permalink(); ?>" class="btn btn-outline-blue">Подробнее</a>
										</div>
									</div>
									<div class="offer-descrition">
										<p><?php the_excerpt(); ?></p>
									</div>
								</div>
							</div>
							<?php
							$offer_index++;
						endwhile; ?>
					<?php else: ?>
						<div class="no-content">
							<h1><?php single_term_title(); ?></h1>
							<p><?php esc_html_e('В данном разделе пока нет домов и коттеджей.', 'nedv'); ?></p>
						</div>
					<?php endif; ?>
				</div>

				<?php if (have_posts()): ?>
					<div class="all load-more">
						<button class="btn btn-outline-blue load-more-btn">Показать еще</button>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php
	// Подключаем блок консультации
	get_template_part('template-nedv/blocks/consultation');
	?>

	<?php
	// Подключаем блок отзывов
	get_template_part('template-nedv/blocks/reviews');
	?>
</main>

<?php
get_footer();

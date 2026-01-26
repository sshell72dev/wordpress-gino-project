<?php
/**
 * Template for displaying single complex
 * 
 * @package nedv
 */

get_header(); ?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item">
				<a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Главная', 'nedv'); ?></a>
			</li>
			<li class="breadcrumb-item">
				<a href="<?php echo esc_url(home_url('/zhk/')); ?>"><?php esc_html_e('Жилые комплексы', 'nedv'); ?></a>
			</li>
			<li class="breadcrumb-item active" aria-current="page"><?php the_title(); ?></li>
		</ul>
	</div>
</div>

<main>
	<section class="card-page">
		<div class="container">
			<?php
			// Сохраняем ID комплекса для использования после цикла
			$current_complex_id = 0;
			$current_properties_count = 0;

			if (have_posts()):
				while (have_posts()):
					the_post();
					$complex_id = get_the_ID();
					$current_complex_id = $complex_id;

					// Получаем данные комплекса
					$address = get_field('address');
					$delivery_term = get_field('delivery_term');
					$complex_developer_id = get_field('developer');
					$gallery = get_field('gallery');

					// Получаем данные застройщика
					$dev_name = '';
					$dev_logo = '';
					$dev_url = '';
					if ($complex_developer_id) {
						$dev_post = get_post($complex_developer_id);
						if ($dev_post) {
							$dev_name = $dev_post->post_title;
							$dev_logo = get_field('logo', $complex_developer_id);
							$dev_url = get_permalink($complex_developer_id);
						}
					}

					// Подсчитываем количество объектов в комплексе
					$properties_count = 0;
					if ($complex_id) {
						$properties_query = new WP_Query([
							'post_type' => 'property',
							'posts_per_page' => -1,
							'post_status' => 'publish',
							'meta_query' => [
								[
									'key' => 'complex',
									'value' => $complex_id,
									'compare' => '='
								]
							],
							'fields' => 'ids'
						]);
						$properties_count = $properties_query->found_posts;
						$current_properties_count = $properties_count;
						wp_reset_postdata();
					}
					?>

					<div class="card-block">
						<div class="card-left">
							<div class="card-title">
								<h1><?php the_title(); ?></h1>
								<div class="card-title-map">
									<?php if ($address): ?>
										<span><?php echo esc_html($address); ?></span>
									<?php endif; ?>
								</div>
								<ul class="card-metro unstyled">
									<?php if ($delivery_term): ?>
										<li>
											<span class="feature delivery"><?php echo esc_html($delivery_term); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($properties_count > 0): ?>
										<li>
											<span
												class="feature building"><?php echo esc_html(sprintf(__('%d объектов', 'nedv'), $properties_count)); ?></span>
										</li>
									<?php endif; ?>
								</ul>
							</div>

							<div class="card-image">
								<?php
								// Нормализуем данные галереи
								if ($gallery && is_array($gallery)) {
									$normalized_gallery = array();
									foreach ($gallery as $item) {
										if (is_numeric($item)) {
											$image_array = array(
												'ID' => $item,
												'id' => $item,
												'url' => wp_get_attachment_image_url($item, 'full'),
												'sizes' => array(
													'large' => wp_get_attachment_image_url($item, 'large'),
													'thumbnail' => wp_get_attachment_image_url($item, 'thumbnail'),
												),
												'alt' => get_post_meta($item, '_wp_attachment_image_alt', true),
											);
											$normalized_gallery[] = $image_array;
										} elseif (is_array($item) && isset($item['ID'])) {
											$normalized_gallery[] = $item;
										} elseif (is_array($item) && isset($item['id'])) {
											$item['ID'] = $item['id'];
											$normalized_gallery[] = $item;
										}
									}
									$gallery = $normalized_gallery;
								}

								// Если галерея пуста, пробуем получить featured image
								if (empty($gallery) || !is_array($gallery) || count($gallery) === 0) {
									$featured_image_id = get_post_thumbnail_id();
									if ($featured_image_id) {
										$gallery = array(
											[
												'ID' => $featured_image_id,
												'id' => $featured_image_id,
												'url' => wp_get_attachment_image_url($featured_image_id, 'full'),
												'sizes' => array(
													'large' => wp_get_attachment_image_url($featured_image_id, 'large'),
													'thumbnail' => wp_get_attachment_image_url($featured_image_id, 'thumbnail'),
												),
												'alt' => get_post_meta($featured_image_id, '_wp_attachment_image_alt', true),
											]
										);
									}
								}

								if ($gallery && is_array($gallery) && count($gallery) > 0):
									?>
									<!-- Основной слайдер -->
									<div class="main-swiper">
										<div class="swiper-wrapper">
											<?php foreach ($gallery as $image):
												$image_url = '';
												$image_alt = '';

												if (isset($image['ID']) || isset($image['id'])) {
													$img_id = isset($image['ID']) ? $image['ID'] : $image['id'];
													$image_url = wp_get_attachment_image_url($img_id, 'large');
													$image_alt = get_post_meta($img_id, '_wp_attachment_image_alt', true);
												} elseif (isset($image['url'])) {
													$image_url = $image['url'];
													$image_alt = isset($image['alt']) ? $image['alt'] : '';
												} elseif (isset($image['sizes']['large'])) {
													$image_url = $image['sizes']['large'];
													$image_alt = isset($image['alt']) ? $image['alt'] : '';
												}

												if ($image_url):
													?>
													<div class="swiper-slide">
														<img src="<?php echo esc_url($image_url); ?>"
															alt="<?php echo esc_attr($image_alt ?: get_the_title()); ?>">
													</div>
												<?php endif;
											endforeach; ?>
										</div>
										<div class="swiper-button-prev"></div>
										<div class="swiper-button-next"></div>
										<div class="swiper-pagination"></div>
									</div>

									<!-- Миниатюры -->
									<?php if (count($gallery) > 1): ?>
										<div class="thumbs-swiper">
											<div class="swiper-wrapper">
												<?php foreach ($gallery as $image):
													$thumb_url = '';

													if (isset($image['ID']) || isset($image['id'])) {
														$img_id = isset($image['ID']) ? $image['ID'] : $image['id'];
														$thumb_url = wp_get_attachment_image_url($img_id, 'thumbnail');
													} elseif (isset($image['sizes']['thumbnail'])) {
														$thumb_url = $image['sizes']['thumbnail'];
													} elseif (isset($image['url'])) {
														$thumb_url = $image['url'];
													}

													if ($thumb_url):
														?>
														<div class="swiper-slide">
															<img src="<?php echo esc_url($thumb_url); ?>" alt="">
														</div>
													<?php endif;
												endforeach; ?>
											</div>
										</div>
									<?php endif; ?>
								<?php else: ?>
									<div class="main-swiper">
										<div class="swiper-wrapper">
											<div class="swiper-slide">
												<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg'); ?>"
													alt="<?php the_title_attribute(); ?>">
											</div>
										</div>
									</div>
								<?php endif; ?>
							</div>

							<div class="offer-list-more">
								<ul class="unstyled list-descript2">
									<?php if ($address): ?>
										<li><?php esc_html_e('Адрес', 'nedv'); ?>
											<span><?php echo esc_html($address); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($delivery_term): ?>
										<li><?php esc_html_e('Срок сдачи', 'nedv'); ?>
											<span><?php echo esc_html($delivery_term); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($properties_count > 0): ?>
										<li><?php esc_html_e('Объектов в комплексе', 'nedv'); ?>
											<span><?php echo esc_html($properties_count); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($dev_name): ?>
										<li><?php esc_html_e('Застройщик', 'nedv'); ?>
											<span>
												<?php if ($dev_url): ?>
													<a href="<?php echo esc_url($dev_url); ?>"><?php echo esc_html($dev_name); ?></a>
												<?php else: ?>
													<?php echo esc_html($dev_name); ?>
												<?php endif; ?>
											</span>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						</div>

						<div class="card-right">
							<div class="flex card-right-flex">
								<div class="card-id-info">
									<span class="card-id">ID <?php echo get_the_ID(); ?></span>
									<?php if ($properties_count > 0): ?>
										<div class="card-price">
											<p><?php echo esc_html($properties_count); ?> 			<?php esc_html_e('объектов', 'nedv'); ?>
											</p>
										</div>
									<?php endif; ?>
								</div>
								<div class="card-info">
									<a href="#" class="share" data-complex-id="<?php echo get_the_ID(); ?>"><img
											src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/share.svg"
											alt=""></a>
									<span class="favorite-btn" data-complex-id="<?php echo get_the_ID(); ?>"></span>
								</div>
							</div>

							<?php if ($dev_name): ?>
								<div class="card-developer">
									<div class="flex">
										<div>
											<p><?php esc_html_e('Застройщик', 'nedv'); ?></p>
											<?php if ($dev_url): ?>
												<a href="<?php echo esc_url($dev_url); ?>">
													<span><?php echo esc_html($dev_name); ?></span>
												</a>
											<?php else: ?>
												<span><?php echo esc_html($dev_name); ?></span>
											<?php endif; ?>
										</div>
										<?php if ($dev_logo): ?>
											<?php
											$logo_url = is_array($dev_logo) ? ($dev_logo['url'] ?? '') : $dev_logo;
											if ($logo_url): ?>
												<?php if ($dev_url): ?>
													<a href="<?php echo esc_url($dev_url); ?>">
														<img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($dev_name); ?>">
													</a>
												<?php else: ?>
													<img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($dev_name); ?>">
												<?php endif; ?>
											<?php endif; ?>
										<?php endif; ?>
									</div>
									<?php
									// Получаем количество объектов и комплексов застройщика
									if ($complex_developer_id) {
										// Объекты застройщика
										$developer_properties_query = new WP_Query([
											'post_type' => 'property',
											'posts_per_page' => -1,
											'post_status' => 'publish',
											'meta_query' => [
												[
													'key' => 'property_developer',
													'value' => $complex_developer_id,
													'compare' => '='
												]
											],
											'fields' => 'ids'
										]);
										$developer_properties_count = $developer_properties_query->found_posts;
										wp_reset_postdata();

										// Комплексы застройщика
										$developer_complexes_query = new WP_Query([
											'post_type' => 'complex',
											'posts_per_page' => -1,
											'post_status' => 'publish',
											'meta_query' => [
												[
													'key' => 'developer',
													'value' => $complex_developer_id,
													'compare' => '='
												]
											],
											'fields' => 'ids'
										]);
										$developer_complexes_count = $developer_complexes_query->found_posts;
										wp_reset_postdata();

										// Формируем URL для фильтрации
										$kvartiry_term = get_term_by('slug', 'kvartiry', 'property_type');
										if ($kvartiry_term && !is_wp_error($kvartiry_term)) {
											$properties_archive_url = get_term_link($kvartiry_term);
										} else {
											$properties_archive_url = get_post_type_archive_link('property') ?: home_url('/kvartiry/');
										}
										$properties_url = add_query_arg('developer', $complex_developer_id, $properties_archive_url);

										$complexes_archive_url = get_post_type_archive_link('complex');
										if (!$complexes_archive_url) {
											$zhk_page = get_page_by_path('zhk');
											if ($zhk_page) {
												$complexes_archive_url = get_permalink($zhk_page->ID);
											} else {
												$complexes_archive_url = home_url('/zhk/');
											}
										}
										$complexes_url = add_query_arg('developer', $complex_developer_id, $complexes_archive_url);
										?>
										<ul class="unstyled">
											<li>
												<?php esc_html_e('Объектов всего', 'nedv'); ?>
												<a href="<?php echo esc_url($properties_url); ?>">
													<span><?php echo esc_html($developer_properties_count); ?></span>
												</a>
											</li>
											<li>
												<?php esc_html_e('ЖК всего', 'nedv'); ?>
												<a href="<?php echo esc_url($complexes_url); ?>">
													<span><?php echo esc_html($developer_complexes_count); ?></span>
												</a>
											</li>
										</ul>
									<?php } ?>
								</div>
							<?php endif; ?>

							<div class="card-btn">
								<button class="btn btn-green btn-modal" data-modal="#modal1"
									data-title="<?php esc_attr_e('Получить консультацию', 'nedv'); ?>"><?php esc_html_e('Получить консультацию', 'nedv'); ?></button>
								<?php
								$phone = get_field('global_phone', 'option');
								if ($phone):
									?>
									<a href="tel:<?php echo esc_attr($phone); ?>"
										class="btn btn-outline-blue"><?php echo esc_html($phone); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<div class="card-tabs">
						<ul class="tabs unstyled">
							<li class="active"><?php esc_html_e('Описание', 'nedv'); ?></li>
							<?php if ($properties_count > 0): ?>
								<li><?php esc_html_e('Объекты в комплексе', 'nedv'); ?></li>
							<?php endif; ?>
						</ul>
						<div class="tab-content">
							<div class="active">
								<div class="card-content sm-cont">
									<h3><?php esc_html_e('Описание жилого комплекса', 'nedv'); ?></h3>
									<?php
									$content = get_the_content();
									if ($content) {
										echo wp_kses_post(wpautop($content));
									} else {
										esc_html_e('Описание комплекса не указано.', 'nedv');
									}
									?>
								</div>
							</div>
							<?php if ($properties_count > 0): ?>
								<div>
									<div class="card-content">
										<h3><?php esc_html_e('Объекты в комплексе', 'nedv'); ?></h3>
										<?php
										$properties_list = new WP_Query([
											'post_type' => 'property',
											'posts_per_page' => 12,
											'post_status' => 'publish',
											'meta_query' => [
												[
													'key' => 'complex',
													'value' => $complex_id,
													'compare' => '='
												]
											]
										]);

										if ($properties_list->have_posts()):
											?>
											<div class="offers-row offers-table apartment-row">
												<?php while ($properties_list->have_posts()):
													$properties_list->the_post();
													$price = get_field('price') ?: 0;
													$area = get_field('area') ?: 0;
													$floor = get_field('floor');
													$address = get_field('address');
													$delivery = get_field('delivery');
													?>
													<div class="offer-item">
														<div class="offer-image">
															<a href="<?php the_permalink(); ?>">
																<?php if (has_post_thumbnail()): ?>
																	<?php the_post_thumbnail('large'); ?>
																<?php else: ?>
																	<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg'); ?>"
																		alt="<?php the_title_attribute(); ?>">
																<?php endif; ?>
															</a>
															<div class="offer-info flex">
																<span class="offer-id">ID <?php the_ID(); ?></span>
																<span class="favorite-btn"
																	data-property-id="<?php echo get_the_ID(); ?>"></span>
															</div>
														</div>
														<div class="offer-content">
															<div class="offer-title">
																<a href="<?php the_permalink(); ?>">
																	<span><?php the_title(); ?></span>
																</a>
																<?php if ($delivery): ?>
																	<p><?php echo esc_html($delivery); ?></p>
																<?php endif; ?>
															</div>
															<div class="offer-developer">
																<ul class="offer-features unstyled">
																	<?php if ($address): ?>
																		<li class="feature place"><?php echo esc_html($address); ?></li>
																	<?php endif; ?>
																</ul>
															</div>
															<div class="offer-price flex">
																<div class="price-block">
																	<span
																		class="current-price"><?php echo number_format((float) $price, 0, ',', ' '); ?>
																		₽</span>
																	<?php if ($area && $price): ?>
																		<span
																			class="price-meter"><?php echo number_format(((float) $price / (float) $area), 0, ',', ' '); ?>
																			₽/м²</span>
																	<?php endif; ?>
																</div>
																<div class="offer-btn">
																	<a href="<?php the_permalink(); ?>"
																		class="btn btn-blue"><?php esc_html_e('Подробнее', 'nedv'); ?></a>
																</div>
															</div>
														</div>
													</div>
												<?php endwhile; ?>
											</div>

											<?php if ($properties_list->found_posts > 12): ?>
												<div class="all">
													<a href="<?php echo esc_url(add_query_arg('complex', $complex_id, home_url('/kvartiry/'))); ?>"
														class="btn btn-outline-blue">
														<?php esc_html_e('Показать все объекты комплекса', 'nedv'); ?>
													</a>
												</div>
											<?php endif; ?>
										<?php endif;
										wp_reset_postdata();
										?>
									</div>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endwhile; ?>
			<?php endif; ?>
		</div>
	</section>

	<?php
	// Выводим объекты комплекса перед блоком консультации
	if ($current_complex_id > 0 && $current_properties_count > 0):
		$properties_list = new WP_Query([
			'post_type' => 'property',
			'posts_per_page' => 12,
			'post_status' => 'publish',
			'meta_query' => [
				[
					'key' => 'complex',
					'value' => $current_complex_id,
					'compare' => '='
				]
			]
		]);

		if ($properties_list->have_posts()):
			?>
			<section class="special-offers light">
				<div class="container">
					<div class="column-block">
						<div class="content">
							<h2 class="title"><?php esc_html_e('Объекты в комплексе', 'nedv'); ?></h2>
							<p class="subtitle">
								<?php echo esc_html($properties_list->found_posts); ?>
								<?php esc_html_e('объектов в жилом комплексе', 'nedv'); ?>
							</p>
						</div>
						<div class="offers-row offers-table apartment-row">
							<?php while ($properties_list->have_posts()):
								$properties_list->the_post();
								$price = get_field('price') ?: 0;
								$old_price = get_field('old_price');
								$area = get_field('area') ?: 0;
								$floor = get_field('floor');
								$address = get_field('address');
								$delivery = get_field('delivery');
								$building = get_field('building');
								$complex_field = get_field('complex');
								$complex_url = '';
								if ($complex_field) {
									$complex_post = get_post($complex_field);
									if ($complex_post) {
										$complex_url = get_permalink($complex_post->ID);
									}
								}
								$gallery = get_field('gallery');
								?>
								<div class="offer-item">
									<div class="offer-image">
										<a href="<?php the_permalink(); ?>">
											<?php if ($gallery && is_array($gallery) && !empty($gallery)): ?>
												<div class="swiper offerSwiper">
													<div class="swiper-wrapper">
														<?php
														$gallery_slice = array_slice($gallery, 0, 6);
														foreach ($gallery_slice as $image):
															$img_id = is_numeric($image) ? $image : ($image['ID'] ?? $image['id'] ?? 0);
															if ($img_id):
																$img_url = wp_get_attachment_image_url($img_id, 'large');
																$img_alt = get_post_meta($img_id, '_wp_attachment_image_alt', true);
																?>
																<div class="swiper-slide">
																	<img src="<?php echo esc_url($img_url); ?>"
																		alt="<?php echo esc_attr($img_alt ?: get_the_title()); ?>">
																</div>
															<?php elseif (is_array($image) && isset($image['url'])): ?>
																<div class="swiper-slide">
																	<img src="<?php echo esc_url($image['url']); ?>"
																		alt="<?php echo esc_attr($image['alt'] ?? get_the_title()); ?>">
																</div>
															<?php endif;
														endforeach; ?>
													</div>
													<div class="swiper-btn">
														<div class="swiper-button-prev"></div>
														<div class="swiper-button-next"></div>
													</div>
													<div class="swiper-pagination"></div>
												</div>
											<?php elseif (has_post_thumbnail()): ?>
												<?php the_post_thumbnail('large'); ?>
											<?php else: ?>
												<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg'); ?>"
													alt="<?php the_title_attribute(); ?>">
											<?php endif; ?>
										</a>
										<div class="offer-info flex">
											<span class="offer-id">ID <?php the_ID(); ?></span>
											<span class="favorite-btn" data-property-id="<?php echo get_the_ID(); ?>"></span>
										</div>
									</div>
									<div class="offer-content">
										<div class="offer-title">
											<a href="<?php the_permalink(); ?>">
												<span><?php the_title(); ?></span>
											</a>
											<?php if ($delivery): ?>
												<p><?php echo esc_html($delivery); ?></p>
											<?php endif; ?>
											<ul class="offer-tag unstyled">
												<?php if (get_field('property_is_action')): ?>
													<li class="action"><?php esc_html_e('Акция', 'nedv'); ?></li>
												<?php endif; ?>
											</ul>
										</div>
										<div class="offer-developer">
											<ul class="offer-features unstyled">
												<?php if ($building): ?>
													<li class="feature building">
														<?php if ($complex_url): ?>
															<a
																href="<?php echo esc_url($complex_url); ?>"><?php echo 'ЖК «' . esc_html($building) . '»'; ?></a>
														<?php else: ?>
															<?php echo 'ЖК «' . esc_html($building) . '»'; ?>
														<?php endif; ?>
													</li>
												<?php endif; ?>
												<?php if ($delivery): ?>
													<li class="feature delivery"><?php echo esc_html($delivery); ?></li>
												<?php endif; ?>
												<?php if ($address): ?>
													<li class="feature place"><?php echo esc_html($address); ?></li>
												<?php endif; ?>
											</ul>
										</div>
										<div class="offer-price flex">
											<div class="price-block">
												<?php if (!empty($old_price)): ?>
													<span
														class="old-price"><?php echo number_format((float) $old_price, 0, ',', ' '); ?>
														₽</span>
												<?php endif; ?>
												<span
													class="current-price"><?php echo number_format((float) $price, 0, ',', ' '); ?>
													₽</span>
												<?php if ($area && $price): ?>
													<span
														class="price-meter"><?php echo number_format(((float) $price / (float) $area), 0, ',', ' '); ?>
														₽/м²</span>
												<?php endif; ?>
											</div>
											<div class="offer-btn">
												<a href="<?php the_permalink(); ?>" class="btn btn-blue">
													<?php esc_html_e('Подробнее', 'nedv'); ?>
												</a>
											</div>
										</div>
									</div>
								</div>
							<?php endwhile; ?>
						</div>

						<?php if ($properties_list->found_posts > 12): ?>
							<div class="all">
								<a href="<?php echo esc_url(add_query_arg('complex', $current_complex_id, home_url('/kvartiry/'))); ?>"
									class="btn btn-outline-blue">
									<?php esc_html_e('Показать все объекты комплекса', 'nedv'); ?>
								</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php endif;
		wp_reset_postdata();
	endif;
	?>

	<?php
	// Подключаем блок консультации внизу страницы
	get_template_part('template-nedv/blocks/consultation');
	?>
</main>

<?php get_footer();

<?php
/**
 * Template for displaying single property
 */

get_header(); ?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item"><a href="<?php echo home_url(); ?>"><?php esc_html_e('Главная', 'nedv'); ?></a>
			</li>
			<?php
			$property_types = get_the_terms(get_the_ID(), 'property_type');
			if ($property_types && !is_wp_error($property_types)) {
				$property_type = $property_types[0];
				echo '<li class="breadcrumb-item"><a href="' . get_term_link($property_type) . '">' . esc_html($property_type->name) . '</a></li>';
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
						<h1>Продается <?php
						the_title();
						$complex = get_field('complex');
						if ($complex) {
							$complex_post = get_post($complex);
							if ($complex_post) {
								echo ', ' . esc_html($complex_post->post_title);
							}
						}
						?></h1>
						<div class="card-title-map">
							<span><?php echo esc_html(get_field('address')); ?></span>
							<a href="#map"><?php esc_html_e('Смотреть на карте', 'nedv'); ?></a>
						</div>
						<?php
						$metro_stations = get_field('metro');
						if ($metro_stations):
							?>
							<ul class="card-metro unstyled">
								<?php foreach ($metro_stations as $station): ?>
									<li>
										<span class="feature metro"><?php echo esc_html($station['name']); ?></span>
										<span class="walk"><?php echo esc_html($station['walk_time']); ?>
											<?php esc_html_e('мин.', 'nedv'); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>

					<div class="card-image">
						<?php
						$gallery = get_field('gallery');

						// Если галерея пуста, пробуем получить featured image
						if (empty($gallery) || !is_array($gallery) || count($gallery) === 0) {
							$featured_image_id = get_post_thumbnail_id();
							if ($featured_image_id) {
								$gallery = array($featured_image_id);
							}
						}

						// Нормализуем данные галереи: если это массив ID, конвертируем в массивы изображений
						if ($gallery && is_array($gallery)) {
							$normalized_gallery = array();
							foreach ($gallery as $item) {
								if (is_numeric($item)) {
									// Это ID изображения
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
									// Уже массив изображения
									$normalized_gallery[] = $item;
								} elseif (is_array($item) && isset($item['id'])) {
									// Массив с 'id' вместо 'ID'
									$item['ID'] = $item['id'];
									$normalized_gallery[] = $item;
								}
							}
							$gallery = $normalized_gallery;
						}

						if ($gallery && is_array($gallery) && count($gallery) > 0):
							?>
							<!-- Основной слайдер -->
							<div class="main-swiper">
								<div class="swiper-wrapper">
									<?php foreach ($gallery as $image):
										// Получаем URL изображения
										$image_url = '';
										$image_alt = '';

										if (isset($image['sizes']['large']) && !empty($image['sizes']['large'])) {
											$image_url = $image['sizes']['large'];
										} elseif (isset($image['url']) && !empty($image['url'])) {
											$image_url = $image['url'];
										} elseif (isset($image['ID'])) {
											$image_url = wp_get_attachment_image_url($image['ID'], 'large');
										} elseif (isset($image['id'])) {
											$image_url = wp_get_attachment_image_url($image['id'], 'large');
										}

										if (isset($image['alt'])) {
											$image_alt = $image['alt'];
										} elseif (isset($image['ID'])) {
											$image_alt = get_post_meta($image['ID'], '_wp_attachment_image_alt', true);
										} elseif (isset($image['id'])) {
											$image_alt = get_post_meta($image['id'], '_wp_attachment_image_alt', true);
										}

										if (!empty($image_url)):
											?>
											<div class="swiper-slide">
												<img src="<?php echo esc_url($image_url); ?>"
													alt="<?php echo esc_attr($image_alt); ?>">
											</div>
											<?php
										endif;
									endforeach; ?>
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
								$floor_plan = get_field('floor_plan');
								if ($floor_plan):
									// Нормализуем floor_plan
									if (is_numeric($floor_plan)) {
										$floor_plan_url = wp_get_attachment_image_url($floor_plan, 'full');
									} elseif (is_array($floor_plan) && isset($floor_plan['url'])) {
										$floor_plan_url = $floor_plan['url'];
									} elseif (is_array($floor_plan) && isset($floor_plan['ID'])) {
										$floor_plan_url = wp_get_attachment_image_url($floor_plan['ID'], 'full');
									} else {
										$floor_plan_url = '';
									}

									if (!empty($floor_plan_url)):
										?>
										<!-- План -->
										<a class="plan btn" data-fancybox="plan" href="<?php echo esc_url($floor_plan_url); ?>">
											<img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/floor-plan.svg"
												alt=""> <?php esc_html_e('Смотреть планировку', 'nedv'); ?>
										</a>
										<?php
									endif;
								endif;
								?>
							</div>
							<!-- Миниатюры -->
							<?php if (count($gallery) > 1): ?>
								<div class="thumbnail-swiper">
									<div class="swiper-wrapper">
										<?php foreach ($gallery as $image):
											// Получаем URL миниатюры
											$thumb_url = '';
											$thumb_alt = '';

											if (isset($image['sizes']['thumbnail']) && !empty($image['sizes']['thumbnail'])) {
												$thumb_url = $image['sizes']['thumbnail'];
											} elseif (isset($image['ID'])) {
												$thumb_url = wp_get_attachment_image_url($image['ID'], 'thumbnail');
											} elseif (isset($image['id'])) {
												$thumb_url = wp_get_attachment_image_url($image['id'], 'thumbnail');
											} elseif (isset($image['url']) && !empty($image['url'])) {
												$thumb_url = $image['url'];
											}

											if (isset($image['alt'])) {
												$thumb_alt = $image['alt'];
											} elseif (isset($image['ID'])) {
												$thumb_alt = get_post_meta($image['ID'], '_wp_attachment_image_alt', true);
											} elseif (isset($image['id'])) {
												$thumb_alt = get_post_meta($image['id'], '_wp_attachment_image_alt', true);
											}

											if (!empty($thumb_url)):
												?>
												<div class="swiper-slide">
													<img src="<?php echo esc_url($thumb_url); ?>"
														alt="<?php echo esc_attr($thumb_alt); ?>">
												</div>
												<?php
											endif;
										endforeach; ?>
									</div>
								</div>
							<?php endif; ?>
						<?php else: ?>
							<!-- Fallback: показываем featured image или placeholder -->
							<?php
							$featured_image = get_the_post_thumbnail(get_the_ID(), 'large');
							if ($featured_image):
								echo $featured_image;
							else:
								?>
								<img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/property-default.jpg"
									alt="<?php the_title_attribute(); ?>">
							<?php endif; ?>
						<?php endif; ?>
					</div>

					<div class="card-description">
						<ul class="unstyled">
							<?php if (get_field('area')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon1.svg"
										alt=""><?php esc_html_e('Площадь:', 'nedv'); ?>
									<span><?php echo esc_html(get_field('area')); ?> м²</span>
								</li>
							<?php endif; ?>

							<?php if (get_field('living_area')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon2.svg"
										alt=""><?php esc_html_e('Жилая площадь:', 'nedv'); ?>
									<span><?php echo esc_html(get_field('living_area')); ?> м²</span>
								</li>
							<?php endif; ?>

							<?php if (get_field('floor')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon3.svg"
										alt=""><?php esc_html_e('Этаж:', 'nedv'); ?>
									<span><?php echo esc_html(get_field('floor')); ?></span>
								</li>
							<?php endif; ?>

							<?php if (get_field('ceiling_height')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon4.svg"
										alt=""><?php esc_html_e('Высота потолка:', 'nedv'); ?>
									<span><?php echo esc_html(get_field('ceiling_height')); ?> м</span>
								</li>
							<?php endif; ?>

							<?php if (get_field('finishing')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon5.svg"
										alt=""><?php esc_html_e('Отделка', 'nedv'); ?>
									<span><?php echo esc_html(get_field('finishing')); ?></span>
								</li>
							<?php endif; ?>

							<?php if (get_field('year_built')): ?>
								<li><img src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/card-icon6.svg"
										alt=""><?php esc_html_e('Год сдачи', 'nedv'); ?>
									<span><?php echo esc_html(get_field('year_built')); ?></span>
								</li>
							<?php endif; ?>
						</ul>
					</div>
				</div>

				<div class="card-right">
					<div class="flex card-right-flex">
						<div class="card-id-info">
							<span class="card-id">ID <?php echo get_the_ID(); ?></span>
							<div class="card-price">
								<?php if (get_field('price')): ?>
									<p><?php echo number_format(get_field('price'), 0, ',', ' '); ?> ₽</p>
									<?php if (get_field('area') && get_field('price')): ?>
										<span><?php echo number_format(get_field('price') / get_field('area'), 0, ',', ' '); ?>
											₽/м²</span>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>
						<div class="card-info">
							<a href="#" class="share"><img
									src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/share.svg"
									alt=""></a>
							<span class="favorite-btn" data-property-id="<?php echo get_the_ID(); ?>"></span>
							<a href="/compare/" class="compare"
								data-property-id="<?php echo get_the_ID(); ?>"><?php esc_html_e('Сравнить', 'nedv'); ?></a>
						</div>
					</div>

					<ul class="offer-features unstyled">
						<?php
						$complex = get_field('complex');
						if ($complex):
							$complex_post = get_post($complex);
							if ($complex_post):
								$complex_url = get_permalink($complex_post->ID);
								?>
								<li class="feature building">
									<?php if ($complex_url): ?>
										<a
											href="<?php echo esc_url($complex_url); ?>"><?php echo esc_html($complex_post->post_title); ?></a>
									<?php else: ?>
										<?php echo esc_html($complex_post->post_title); ?>
									<?php endif; ?>
								</li>
								<?php if (get_field('delivery_term', $complex)): ?>
									<li class="feature delivery"><?php esc_html_e('Сдача корпуса', 'nedv'); ?>
										<?php echo esc_html(get_field('delivery_term', $complex)); ?>
									</li>
								<?php endif; ?>
							<?php endif; endif; ?>

						<?php
						// Выводим первую станцию метро
						$metro_stations = get_field('metro');
						if ($metro_stations && is_array($metro_stations) && !empty($metro_stations)):
							$first_station = $metro_stations[0];
							if (!empty($first_station['name'])):
								// Собираем все названия станций через запятую
								$station_names = array();
								foreach ($metro_stations as $station) {
									if (!empty($station['name'])) {
										$station_names[] = esc_html($station['name']);
									}
								}
								if (!empty($station_names)):
									?>
									<li class="feature metro"><?php echo implode(', ', $station_names); ?></li>
									<?php
								endif;
							endif;
						endif;
						?>

						<?php if (get_field('address')): ?>
							<li class="feature place"><?php echo esc_html(get_field('address')); ?></li>
						<?php endif; ?>
					</ul>

					<div class="offer-list">
						<ul class="unstyled">
							<?php if (get_field('rooms')): ?>
								<li><span><?php esc_html_e('Комнат', 'nedv'); ?></span>
									<span><?php echo esc_html(get_field('rooms')); ?></span>
								</li>
							<?php endif; ?>

							<?php if (get_field('finishing')): ?>
								<li><span><?php esc_html_e('Отделка', 'nedv'); ?></span>
									<span><?php echo esc_html(get_field('finishing')); ?></span>
								</li>
							<?php endif; ?>

							<?php if (get_field('area')): ?>
								<li><span><?php esc_html_e('Площадь', 'nedv'); ?></span>
									<span><?php echo esc_html(get_field('area')); ?> м²</span>
								</li>
							<?php endif; ?>

							<?php if (get_field('year_built')): ?>
								<li><span><?php esc_html_e('Год постройки', 'nedv'); ?></span>
									<span><?php echo esc_html(get_field('year_built')); ?></span>
								</li>
							<?php endif; ?>
						</ul>
						<span class="offer-list-more"><?php esc_html_e('Все характеристики', 'nedv'); ?></span>
					</div>

					<div class="navigation-info">
						<?php
						// Соцсети из общих настроек (как в хедере/футере)
						$footer_navigation = get_field('footer_navigation', 'option');
						$social_networks = !empty($footer_navigation['social_networks']) ? $footer_navigation['social_networks'] : [];
						?>
						<ul class="unstyled flex social">
							<?php if (!empty($social_networks)): ?>
								<?php foreach ($social_networks as $social):
									$type = is_array($social) ? ($social['type'] ?? '') : ($social->type ?? '');
									$url = is_array($social) ? ($social['url'] ?? '#') : ($social->url ?? '#');
									$icon = is_array($social) ? ($social['icon'] ?? null) : ($social->icon ?? null);
									$icon_url = '';
									if (is_array($icon) && !empty($icon['url'])) {
										$icon_url = $icon['url'];
									} else {
										$default_file = 'icon-' . $type . '.svg';
										$default_path = get_template_directory() . '/template-nedv/assets/img/' . $default_file;
										if (file_exists($default_path)) {
											$icon_url = get_template_directory_uri() . '/template-nedv/assets/img/' . $default_file;
										}
									}
									if (!$icon_url && $type === 'whatsapp') {
										$icon_url = get_template_directory_uri() . '/template-nedv/assets/img/icon-whatsapp.svg';
									}
									if (!$icon_url && $type === 'telegram') {
										$icon_url = get_template_directory_uri() . '/template-nedv/assets/img/icon-telegram.svg';
									}
									if (!$icon_url) {
										continue;
									}
									?>
									<li>
										<a href="<?php echo esc_url($url); ?>">
											<img src="<?php echo esc_url($icon_url); ?>" alt="<?php echo esc_attr($type); ?>">
										</a>
									</li>
								<?php endforeach; ?>
							<?php else: ?>
								<li><a href="#"><img
											src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-whatsapp.svg"
											alt="whatsapp"></a></li>
								<li><a href="#"><img
											src="<?php echo get_template_directory_uri(); ?>/template-nedv/assets/img/icon-telegram.svg"
											alt="telegram"></a></li>
							<?php endif; ?>
						</ul>
					</div>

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

					<?php
					$complex = get_field('complex');
					if ($complex):
						$complex_post = get_post($complex);
						if ($complex_post):
							$developer_id = get_field('developer', $complex);
							if ($developer_id):
								$developer_post = get_post($developer_id);
								if ($developer_post):
									// Получаем количество объектов данного застройщика
									$developer_properties_count = get_posts([
										'post_type' => 'property',
										'posts_per_page' => -1,
										'post_status' => 'publish',
										'meta_query' => [
											[
												'key' => 'property_developer',
												'value' => $developer_id,
												'compare' => '='
											]
										],
										'fields' => 'ids'
									]);
									$properties_count = count($developer_properties_count);

									// Получаем количество комплексов данного застройщика
									$developer_complexes_count = get_posts([
										'post_type' => 'complex',
										'posts_per_page' => -1,
										'post_status' => 'publish',
										'meta_query' => [
											[
												'key' => 'developer',
												'value' => $developer_id,
												'compare' => '='
											]
										],
										'fields' => 'ids'
									]);
									$complexes_count = count($developer_complexes_count);

									// URL для фильтрации по застройщику
									// Для объектов: пытаемся найти термин таксономии property_type со slug 'kvartiry'
									$kvartiry_term = get_term_by('slug', 'kvartiry', 'property_type');
									if ($kvartiry_term && !is_wp_error($kvartiry_term)) {
										$properties_archive_url = get_term_link($kvartiry_term);
									} else {
										// Если термин не найден, используем архив типа поста
										$properties_archive_url = get_post_type_archive_link('property');
										if (!$properties_archive_url) {
											// Последний fallback
											$properties_archive_url = home_url('/kvartiry/');
										}
									}
									$properties_url = add_query_arg('developer', $developer_id, $properties_archive_url);

									// Для комплексов: используем архив типа поста complex
									$complexes_archive_url = get_post_type_archive_link('complex');
									if (!$complexes_archive_url) {
										// Fallback: ищем страницу со slug 'zhk'
										$zhk_page = get_page_by_path('zhk');
										if ($zhk_page) {
											$complexes_archive_url = get_permalink($zhk_page->ID);
										} else {
											// Последний fallback
											$complexes_archive_url = home_url('/zhk/');
										}
									}
									$complexes_url = add_query_arg('developer', $developer_id, $complexes_archive_url);
									?>
									<div class="card-developer">
										<div class="flex">
											<div>
												<p><?php esc_html_e('Застройщик', 'nedv'); ?></p>
												<a href="<?php echo esc_url(get_permalink($developer_id)); ?>">
													<span><?php echo esc_html($developer_post->post_title); ?></span>
												</a>
											</div>
											<?php
											$developer_logo = get_field('developer_logo', $developer_id);
											if ($developer_logo):
												?>
												<a href="<?php echo esc_url(get_permalink($developer_id)); ?>">
													<img src="<?php echo esc_url($developer_logo['url']); ?>"
														alt="<?php echo esc_attr($developer_logo['alt']); ?>">
												</a>
											<?php endif; ?>
										</div>
										<ul class="unstyled">
											<li>
												<?php esc_html_e('Объектов всего', 'nedv'); ?>
												<a href="<?php echo esc_url(get_permalink($developer_id)); ?>">
													<span><?php echo esc_html($properties_count); ?></span>
												</a>
											</li>
											<li>
												<?php esc_html_e('Сданные объекты', 'nedv'); ?>
												<a href="<?php echo esc_url($complexes_url); ?>">
													<span><?php echo esc_html($complexes_count); ?></span>
												</a>
											</li>
										</ul>
									</div>
								<?php endif; endif; endif; endif; ?>
				</div>
			</div>

			<div class="tabs">
				<ul class="flex tabsmenu unstyled">
					<li class="active"><?php esc_html_e('О квартире', 'nedv'); ?></li>
					<li><?php esc_html_e('О ЖК', 'nedv'); ?></li>
					<li><?php esc_html_e('Характеристики', 'nedv'); ?></li>
				</ul>
				<div class="tab-content">
					<div class="active">
						<div class="card-content sm-cont">
							<h3><?php esc_html_e('Описание о квартире', 'nedv'); ?></h3>
							<?php
							$description = get_field('description');
							if ($description) {
								echo wp_kses_post($description);
							} else {
								the_content();
							}
							?>
						</div>
					</div>
					<div>
						<div class="card-content sm-cont">
							<h3><?php esc_html_e('Описание о доме', 'nedv'); ?></h3>
							<?php
							$complex = get_field('complex');
							if ($complex):
								// Получаем характеристики ЖК
								$parking = get_field('parking', $complex);
								$lifts = get_field('lifts', $complex);
								$year_built = get_field('year_built', $complex);
								$house_type = get_field('house_type', $complex);
								$complex_description = get_field('complex_description');
								?>
								<ul class="unstyled list-descript">
									<?php if ($parking): ?>
										<li class="parking"><?php esc_html_e('Парковка:', 'nedv'); ?>
											<span><?php echo esc_html($parking); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($lifts): ?>
										<li class="lift"><?php esc_html_e('Количество лифтов:', 'nedv'); ?>
											<span><?php echo esc_html($lifts); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($year_built): ?>
										<li class="year"><?php esc_html_e('Год постройки:', 'nedv'); ?>
											<span><?php echo esc_html($year_built); ?></span>
										</li>
									<?php endif; ?>
									<?php if ($house_type): ?>
										<li class="types"><?php esc_html_e('Тип дома:', 'nedv'); ?>
											<span><?php echo esc_html($house_type); ?></span>
										</li>
									<?php endif; ?>
								</ul>
								<?php if ($complex_description): ?>
									<p><?php echo wp_kses_post($complex_description); ?></p>
								<?php else: ?>
									<p><?php esc_html_e('Описание ЖК не указано.', 'nedv'); ?></p>
								<?php endif; ?>
							<?php else: ?>
								<p><?php esc_html_e('Описание ЖК не указано.', 'nedv'); ?></p>
							<?php endif; ?>
						</div>
					</div>
					<div>
						<div class="card-content">
							<h3><?php esc_html_e('Характеристики', 'nedv'); ?></h3>
							<ul class="unstyled list-descript2">
								<?php if (get_field('rooms')): ?>
									<li><?php esc_html_e('Комнат', 'nedv'); ?>
										<span><?php echo esc_html(get_field('rooms')); ?></span>
									</li>
								<?php endif; ?>

								<?php if (get_field('area')): ?>
									<li><?php esc_html_e('Общая площадь', 'nedv'); ?>
										<span><?php echo esc_html(get_field('area')); ?></span>
									</li>
								<?php endif; ?>

								<?php if (get_field('living_area')): ?>
									<li><?php esc_html_e('Жилая площадь', 'nedv'); ?>
										<span><?php echo esc_html(get_field('living_area')); ?></span>
									</li>
								<?php endif; ?>

								<?php if (get_field('ceiling_height')): ?>
									<li><?php esc_html_e('Высота потолков', 'nedv'); ?>
										<span><?php echo esc_html(get_field('ceiling_height')); ?> м</span>
									</li>
								<?php endif; ?>

								<?php if (get_field('finishing')): ?>
									<li><?php esc_html_e('Отделка', 'nedv'); ?>
										<span><?php echo esc_html(get_field('finishing')); ?></span>
									</li>
								<?php endif; ?>

								<?php if (get_field('year_built')): ?>
									<li><?php esc_html_e('Год постройки', 'nedv'); ?>
										<span><?php echo esc_html(get_field('year_built')); ?></span>
									</li>
								<?php endif; ?>

								<?php if (get_field('floor')): ?>
									<li><?php esc_html_e('Этаж', 'nedv'); ?>
										<span><?php echo esc_html(get_field('floor')); ?></span>
									</li>
								<?php endif; ?>

								<?php
								$harakteristiki = get_field('harakteristiki');
								if ($harakteristiki):
									foreach ($harakteristiki as $hk):
										?>
										<li><?php echo esc_html($hk['name']); ?>
											<span><?php echo esc_html($hk['text']); ?></span>
										</li>
										<?php
									endforeach;
								endif;
								?>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<?php
	// Подключаем модуль карты объекта (с геокодированием адреса)
	if (get_field('address') || get_field('coordinates') || get_field('latitude') || get_field('longitude') || get_field('map_iframe')):
		get_template_part('template-nedv/inc/property-map/property-map');
	endif;
	?>

	<section class="consultation blue">
		<div class="container">
			<div class="sta flex">
				<div class="content">
					<h2 class="title"><?php esc_html_e('Записаться на просмотр', 'nedv'); ?></h2>
					<p class="subtitle">
						<?php esc_html_e('Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv'); ?>
					</p>
				</div>
				<div class="form-container">
					<form action="" class="forms needs-validation">
						<div class="form-group">
							<input type="tel" class="phone" placeholder="<?php esc_attr_e('Номер телефона', 'nedv'); ?>"
								required="">
							<button type="submit"
								class="btn btn-green"><?php esc_html_e('Заказать звонок', 'nedv'); ?></button>
						</div>
						<!-- Hidden context fields -->
						<input type="hidden" name="property_id" value="<?php echo esc_attr(get_the_ID()); ?>">
						<input type="hidden" name="property_title" value="<?php echo esc_attr(get_the_title()); ?>">
						<input type="hidden" name="page_url" value="<?php echo esc_url(get_permalink()); ?>">
						<input type="hidden" name="source" value="single-property">
						<input type="hidden" name="request_title"
							value="<?php echo esc_attr__('Заказать звонок', 'nedv'); ?>">
						<!-- Hidden mortgage calculator fields -->
						<input type="hidden" name="mortgage_property_price" value="">
						<input type="hidden" name="mortgage_rate" value="">
						<input type="hidden" name="mortgage_initial_percent" value="">
						<input type="hidden" name="mortgage_initial_amount" value="">
						<input type="hidden" name="mortgage_term_years" value="">
						<input type="hidden" name="mortgage_monthly_payment" value="">
						<input type="hidden" name="mortgage_required_income" value="">
						<label class="checks">
							<input class="checkbox" type="checkbox" checked="" name="checkbox-test">
							<span class="checkbox-custom"></span>
							<span class="label"><?php esc_html_e('Я даю согласие на обработку моих', 'nedv'); ?> <a
									href="#"><?php esc_html_e('персональных данных', 'nedv'); ?></a></span>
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
		'post__not_in' => array(get_the_ID()),
		'meta_query' => array(
			array(
				'key' => 'price',
				'value' => get_field('price'),
				'compare' => 'BETWEEN',
				'type' => 'NUMERIC'
			)
		)
	);

	$similar_properties = new WP_Query($args);

	if ($similar_properties->have_posts()):
		?>
		<section class="special-offers light">
			<div class="container">
				<div class="column-block">
					<div class="content">
						<h2 class="title"><?php esc_html_e('Похожие предложения', 'nedv'); ?></h2>
						<p class="subtitle"><?php echo $similar_properties->found_posts; ?>
							<?php esc_html_e('объектов жилой и коммерческой недвижимости по Москве', 'nedv'); ?>
						</p>
					</div>
					<div class="slider">
						<div class="swiper specialSwiper">
							<div class="swiper-wrapper">
								<?php while ($similar_properties->have_posts()):
									$similar_properties->the_post(); ?>
									<div class="swiper-slide">
										<div class="offer-item">
											<div class="offer-image">
												<a href="<?php the_permalink(); ?>">
													<?php
													$gallery = get_field('gallery');
													if ($gallery):
														?>
														<div class="swiper offerSwiper">
															<div class="swiper-wrapper">
																<?php foreach (array_slice($gallery, 0, 6) as $image): ?>
																	<div class="swiper-slide">
																		<img src="<?php echo esc_url($image['sizes']['medium']); ?>"
																			alt="<?php echo esc_attr($image['alt']); ?>">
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
												</a>
												<div class="offer-info flex">
													<span class="offer-id">ID <?php echo get_the_ID(); ?></span>
													<span class="favorite-btn"></span>
												</div>
											</div>
											<div class="offer-content">
												<div class="offer-title">
													<span><?php the_title(); ?></span>
													<?php if (get_field('address')): ?>
														<p><?php echo esc_html(get_field('address')); ?></p>
													<?php endif; ?>
													<ul class="offer-tag unstyled">
														<?php if (get_field('finishing')): ?>
															<li><?php echo esc_html(get_field('finishing')); ?></li>
														<?php endif; ?>
													</ul>
												</div>
												<div class="offer-price flex">
													<div class="price-block">
														<?php if (get_field('price')): ?>
															<span
																class="current-price"><?php echo number_format(get_field('price'), 0, ',', ' '); ?>
																₽</span>
														<?php endif; ?>
													</div>
													<div class="offer-btn">
														<?php
														$phone = get_field('global_phone', 'option');
														if ($phone):
															?>
															<a href="tel:<?php echo esc_attr($phone); ?>"
																class="btn btn-outline-green"><?php echo esc_html($phone); ?></a>
														<?php endif; ?>
														<a href="<?php the_permalink(); ?>"
															class="btn btn-blue"><?php esc_html_e('Подробнее', 'nedv'); ?></a>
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
					<h2 class="title"><?php esc_html_e('Ипотека', 'nedv'); ?></h2>
					<p><?php esc_html_e('250 000 объектов жилой и коммерческой недвижимости по Москве', 'nedv'); ?>
					</p>
				</div>
				<div class="calculator-content">
					<div class="parameters-block">
						<div class="parameters">
							<div class="parameter">
								<div class="parameter-header">
									<span
										class="parameter-label"><?php esc_html_e('Стоимость недвижимости', 'nedv'); ?></span>
									<div class="parameter-value"><span
											id="property-value"><?php echo get_field('price') ? number_format(get_field('price'), 0, ',', ' ') : '32 000 000'; ?></span>
										<span>₽</span>
									</div>
								</div>
								<div class="range-container">
									<div class="range-track" id="property-track"></div>
									<input type="range" class="range-input" id="property-slider" min="1000000"
										max="100000000" value="<?php echo get_field('price') ?: '32000000'; ?>"
										step="100000">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e('Ставка', 'nedv'); ?></span>
									<div class="parameter-value"><span id="rate-value">4,5</span><span>%</span></div>
								</div>
								<div class="range-container">
									<div class="range-track" id="rate-track"></div>
									<input type="range" class="range-input" id="rate-slider" min="3" max="20"
										value="4.5" step="0.1">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span
										class="parameter-label"><?php esc_html_e('Первоначальный взнос', 'nedv'); ?></span>
								</div>
								<div class="parameter-header">
									<div class="parameter-value"><span id="initial-value">4 900 000</span>
										<span>₽</span>
									</div>
								</div>
								<div class="range-container">
									<div class="range-track" id="initial-track"></div>
									<input type="range" class="range-input" id="initial-slider" min="10" max="90"
										value="15" step="1">
								</div>
							</div>
							<div class="parameter">
								<div class="parameter-header">
									<span class="parameter-label"><?php esc_html_e('Срок', 'nedv'); ?></span>
									<div class="parameter-value"><span id="term-value">25</span>
										<span><?php esc_html_e('лет', 'nedv'); ?></span>
									</div>
								</div>
								<div class="range-container">
									<div class="range-track" id="term-track"></div>
									<input type="range" class="range-input" id="term-slider" min="1" max="30" value="25"
										step="1">
								</div>
							</div>
						</div>
						<div class="payment-info">
							<div class="payment-row">
								<span class="payment-label"><?php esc_html_e('Ежемесячный платёж', 'nedv'); ?></span>
								<div class="payment-value highlight"><span id="monthly-payment">152 000</span>
									<span>₽</span>
								</div>
							</div>
							<div class="payment-row">
								<span class="payment-label"><?php esc_html_e('Необходимый доход', 'nedv'); ?></span>
								<div class="payment-value"><span id="required-income">265 500</span> <span>₽</span>
								</div>
							</div>
						</div>
						<div class="action-buttons">
							<button class="btn btn-green btn-modal" data-modal="#modal1"
								data-title="<?php echo esc_attr__('Подать заявку онлайн', 'nedv'); ?>"
								data-property-id="<?php echo esc_attr(get_the_ID()); ?>"
								data-property-title="<?php echo esc_attr(get_the_title()); ?>"><?php esc_html_e('Подать заявку онлайн', 'nedv'); ?></button>
							<button class="btn btn-modal" data-modal="#modal1"
								data-title="<?php echo esc_attr__('Узнать подробнее об объекте', 'nedv'); ?>"
								data-property-id="<?php echo esc_attr(get_the_ID()); ?>"
								data-property-title="<?php echo esc_attr(get_the_title()); ?>"><?php esc_html_e('Узнать подробнее', 'nedv'); ?></button>
						</div>
					</div>
					<div class="banks-section">
						<span class="banks-title"><?php esc_html_e('Один запрос в 7 банков', 'nedv'); ?></span>
						<div class="bank-list">
							<?php
							// Получаем банки из ACF настроек
							$banks = get_field('banks', 'option');

							// Если банки не заполнены, используем значения по умолчанию
							if (empty($banks) || !is_array($banks)) {
								// Значения по умолчанию - 7 банков
								$default_banks = [];
								for ($i = 1; $i <= 7; $i++) {
									$default_banks[] = [
										'name' => sprintf(__('Банк %d', 'nedv'), $i),
										'logo' => null
									];
								}
								$banks = $default_banks;
							}

							// Выводим банки
							$bank_index = 1;
							foreach ($banks as $bank):
								// Получаем название банка
								$bank_name = !empty($bank['name']) ? $bank['name'] : sprintf(__('Банк %d', 'nedv'), $bank_index);

								// Получаем логотип банка
								$bank_logo = '';
								if (!empty($bank['logo'])) {
									// Если это массив (ACF image field)
									if (is_array($bank['logo']) && !empty($bank['logo']['url'])) {
										$bank_logo = $bank['logo']['url'];
									} elseif (is_numeric($bank['logo'])) {
										// Если это ID изображения
										$bank_logo = wp_get_attachment_image_url($bank['logo'], 'full');
									} elseif (is_string($bank['logo'])) {
										// Если это URL
										$bank_logo = $bank['logo'];
									}
								}
								?>
								<div class="bank-item">
									<?php if (!empty($bank_logo)): ?>
										<div class="bank-logo">
											<img src="<?php echo esc_url($bank_logo); ?>"
												alt="<?php echo esc_attr($bank_name); ?>">
										</div>
									<?php endif; ?>
									<span class="bank-name"><?php echo esc_html($bank_name); ?></span>
								</div>
								<?php
								$bank_index++;
							endforeach;
							?>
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
		<h2 class="modal-title"><?php esc_html_e('Заголовок', 'nedv'); ?></h2>
		<p><?php esc_html_e('Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.', 'nedv'); ?>
		</p>
		<form action="" class="forms needs-validation">
			<div class="form-group">
				<input type="tel" class="phone" placeholder="<?php esc_attr_e('Ваш телефон', 'nedv'); ?>" required>
				<button type="submit" class="btn btn-green"><?php esc_html_e('Заказать звонок', 'nedv'); ?></button>
			</div>
			<!-- Hidden context fields -->
			<input type="hidden" name="property_id" value="<?php echo esc_attr(get_the_ID()); ?>">
			<input type="hidden" name="property_title" value="<?php echo esc_attr(get_the_title()); ?>">
			<input type="hidden" name="page_url" value="<?php echo esc_url(get_permalink()); ?>">
			<input type="hidden" name="source" value="single-property-modal">
			<input type="hidden" name="request_title"
				value="<?php echo esc_attr__('Заявка с карточки объекта', 'nedv'); ?>">
			<!-- Hidden mortgage calculator fields -->
			<input type="hidden" name="mortgage_property_price" value="">
			<input type="hidden" name="mortgage_rate" value="">
			<input type="hidden" name="mortgage_initial_percent" value="">
			<input type="hidden" name="mortgage_initial_amount" value="">
			<input type="hidden" name="mortgage_term_years" value="">
			<input type="hidden" name="mortgage_monthly_payment" value="">
			<input type="hidden" name="mortgage_required_income" value="">
			<label class="checks">
				<input class="checkbox" type="checkbox" checked="" name="checkbox-test">
				<span class="checkbox-custom"></span>
				<span class="label"><?php esc_html_e('Я даю согласие на обработку моих', 'nedv'); ?> <a
						href="#"><?php esc_html_e('персональных данных', 'nedv'); ?></a></span>
			</label>
		</form>
	</div>
</div>

<!-- Модальное окно - сообщение отправлено -->
<div id="sent-modal" class="modal hidden">
	<div class="modal-content">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php esc_html_e('Спасибо', 'nedv'); ?></h2>
		<p><?php esc_html_e('Мы получили вашу заявку и ответим Вам в течении 15 минут', 'nedv'); ?></p>
	</div>
</div>

<?php get_footer(); ?>
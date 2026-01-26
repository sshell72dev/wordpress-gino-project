<?php
/**
 * Archive Template for Complex Post Type
 * 
 * @package nedv
 */

get_header();

// Получаем параметр developer из URL
$developer_id = isset($_GET['developer']) ? intval($_GET['developer']) : 0;
$developer_name = '';
$developer_logo = '';
if ($developer_id) {
	$developer_post = get_post($developer_id);
	if ($developer_post) {
		$developer_name = $developer_post->post_title;
		$developer_logo = get_field('logo', $developer_id);
	}
}

// Подсчитываем общее количество комплексов
global $wp_query;
$total_complexes = 0;
if (isset($wp_query->found_posts)) {
	$total_complexes = $wp_query->found_posts;
}
?>

<div class="breadcrumb-block">
	<div class="container">
		<ul class="breadcrumb unstyled">
			<li class="breadcrumb-item">
				<a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Главная', 'nedv'); ?></a>
			</li>
			<li class="breadcrumb-item active" aria-current="page">
				<?php
				if ($developer_name) {
					echo esc_html(sprintf(__('ЖК от %s', 'nedv'), $developer_name));
				} else {
					post_type_archive_title();
				}
				?>
			</li>
		</ul>
		<div class="flex card-title" style="justify-content: space-between; align-items: center;">
			<h1>
				<?php
				if ($developer_name) {
					echo esc_html(sprintf(__('ЖК от %s', 'nedv'), $developer_name));
				} else {
					post_type_archive_title();
				}
				?>
			</h1>
			<?php if ($total_complexes > 0): ?>
				<p><?php echo esc_html(sprintf(__('Найдено комплексов: %d', 'nedv'), $total_complexes)); ?></p>
			<?php endif; ?>
		</div>
	</div>
</div>

<main class="archive-complex">
	<div class="container">
		<?php
		if (have_posts()): ?>
			<div class="offers-row offers-table apartment-row">
				<?php while (have_posts()):
					the_post();
					$complex_id = get_the_ID();

					// Получаем данные комплекса
					$address = get_field('address');
					$delivery_term = get_field('delivery_term');
					$complex_developer_id = get_field('developer');
					$gallery = get_field('gallery');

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
						wp_reset_postdata();
					}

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

					// Получаем изображение для слайдера
					$has_images = false;
					$first_image = '';
					if ($gallery && is_array($gallery) && !empty($gallery)) {
						$has_images = true;
						$first_img = $gallery[0];
						if (is_numeric($first_img)) {
							$first_image = wp_get_attachment_image_url($first_img, 'large');
						} elseif (is_array($first_img)) {
							$first_image = $first_img['url'] ?? ($first_img['sizes']['large'] ?? '');
						}
					} elseif (has_post_thumbnail()) {
						$has_images = true;
						$first_image = get_the_post_thumbnail_url($complex_id, 'large');
					}
					?>
					<div class="offer-item">
						<div class="offer-image">
							<a href="<?php the_permalink(); ?>">
								<?php if ($has_images): ?>
									<div class="swiper offerSwiper">
										<div class="swiper-wrapper">
											<?php if ($gallery && is_array($gallery)): ?>
												<?php foreach ($gallery as $img):
													$img_id = is_numeric($img) ? $img : ($img['ID'] ?? $img['id'] ?? 0);
													if ($img_id): ?>
														<div class="swiper-slide">
															<?php echo wp_get_attachment_image($img_id, 'large'); ?>
														</div>
													<?php elseif (is_array($img) && isset($img['url'])): ?>
														<div class="swiper-slide">
															<img src="<?php echo esc_url($img['url']); ?>"
																alt="<?php echo esc_attr($img['alt'] ?? ''); ?>">
														</div>
													<?php endif;
												endforeach; ?>
											<?php elseif (has_post_thumbnail()): ?>
												<div class="swiper-slide">
													<?php the_post_thumbnail('large'); ?>
												</div>
											<?php endif; ?>
										</div>
										<div class="swiper-btn">
											<div class="swiper-button-prev"></div>
											<div class="swiper-button-next"></div>
										</div>
										<div class="swiper-pagination"></div>
									</div>
								<?php else: ?>
									<img src="<?php echo esc_url(get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg'); ?>"
										alt="<?php the_title_attribute(); ?>">
								<?php endif; ?>
							</a>
							<div class="offer-info flex">
								<span class="offer-id">ID <?php echo get_the_ID(); ?></span>
								<span class="favorite-btn" data-complex-id="<?php echo get_the_ID(); ?>"></span>
							</div>
						</div>

						<div class="offer-content">
							<div class="offer-title">
								<a href="<?php the_permalink(); ?>">
									<span><?php the_title(); ?></span>
								</a>
								<?php if (get_the_excerpt()): ?>
									<p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 20)); ?></p>
								<?php endif; ?>
								<?php if ($properties_count > 0): ?>
									<p style="margin-top: 5px; font-size: 0.9em; color: #666;">
										<?php echo esc_html(sprintf(__('%d объектов в комплексе', 'nedv'), $properties_count)); ?>
									</p>
								<?php endif; ?>
							</div>

							<div class="offer-developer">
								<ul class="offer-features unstyled">
									<?php if ($delivery_term): ?>
										<li class="feature delivery"><?php echo esc_html($delivery_term); ?></li>
									<?php endif; ?>
									<?php if ($address): ?>
										<li class="feature place"><?php echo esc_html($address); ?></li>
									<?php endif; ?>
								</ul>
								<?php if ($dev_name): ?>
									<a href="<?php echo esc_url($dev_url ?: '#'); ?>" class="offer-developer-block">
										<p><?php esc_html_e('Застройщик', 'nedv'); ?>
											<span><?php echo esc_html($dev_name); ?></span>
										</p>
										<?php if ($dev_logo): ?>
											<?php
											$logo_url = is_array($dev_logo) ? ($dev_logo['url'] ?? '') : $dev_logo;
											if ($logo_url): ?>
												<img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($dev_name); ?>">
											<?php endif; ?>
										<?php endif; ?>
									</a>
								<?php endif; ?>
							</div>

							<div class="offer-btn" style="margin-top: 15px;">
								<a href="<?php the_permalink(); ?>" class="btn btn-blue">
									<?php esc_html_e('Подробнее', 'nedv'); ?>
								</a>
							</div>
						</div>
					</div>
				<?php endwhile; ?>
			</div>

			<div class="pagination">
				<?php
				// Формируем базовый URL с сохранением параметров
				$paged = max(1, get_query_var('paged'));
				$base_url = home_url('/zhk/');

				// Сохраняем параметр developer если он есть
				if ($developer_id) {
					$base_url = add_query_arg('developer', $developer_id, $base_url);
				}

				$big = 999999999;
				$pagination_links = paginate_links([
					'base' => str_replace($big, '%#%', esc_url(add_query_arg('paged', $big, $base_url))),
					'format' => '?paged=%#%',
					'current' => $paged,
					'total' => $wp_query->max_num_pages,
					'prev_text' => '<span class="pagination-arrow">←</span>',
					'next_text' => '<span class="pagination-arrow">→</span>',
					'type' => 'list',
					'end_size' => 1,
					'mid_size' => 2,
				]);

				if ($pagination_links) {
					// WordPress возвращает <ul>, оборачиваем в nav
					echo '<nav class="pagination-nav">' . $pagination_links . '</nav>';
				}
				?>
			</div>
		<?php else: ?>
			<div class="container">
				<p><?php esc_html_e('Комплексы не найдены.', 'nedv'); ?></p>
				<?php if ($developer_id): ?>
					<p><a
							href="<?php echo esc_url(home_url('/zhk/')); ?>"><?php esc_html_e('Посмотреть все комплексы', 'nedv'); ?></a>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php get_footer();


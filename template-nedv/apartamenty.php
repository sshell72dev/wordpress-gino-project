<?php
/**
 * Template for apartamenty property type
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
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<h1><?php single_term_title(); ?></h1>
			
			<div class="properties-grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'property-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="property-image">
								<?php the_post_thumbnail( 'medium' ); ?>
							</div>
						<?php endif; ?>
						
						<div class="property-content">
							<h2 class="property-title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h2>
							
							<?php if ( get_field( 'price' ) ) : ?>
								<div class="property-price">
									<?php echo number_format( get_field( 'price' ), 0, ',', ' ' ); ?> ₽
								</div>
							<?php endif; ?>
							
							<?php if ( get_field( 'area' ) ) : ?>
								<div class="property-area">
									<?php echo get_field( 'area' ); ?> м²
								</div>
							<?php endif; ?>
							
							<?php if ( get_field( 'bedrooms' ) ) : ?>
								<div class="property-bedrooms">
									<?php echo get_field( 'bedrooms' ); ?> <?php esc_html_e( 'спален', 'nedv' ); ?>
								</div>
							<?php endif; ?>
							
							<?php if ( get_field( 'floor' ) ) : ?>
								<div class="property-floor">
									<?php echo get_field( 'floor' ); ?> <?php esc_html_e( 'этаж', 'nedv' ); ?>
								</div>
							<?php endif; ?>
							
							<?php if ( get_field( 'address' ) ) : ?>
								<div class="property-address">
									<?php echo get_field( 'address' ); ?>
								</div>
							<?php endif; ?>
							
							<div class="property-excerpt">
								<?php the_excerpt(); ?>
							</div>
							
							<a href="<?php the_permalink(); ?>" class="btn btn-blue">
								<?php esc_html_e( 'Подробнее', 'nedv' ); ?>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
			
			<?php
			// Пагинация
			the_posts_pagination( [
				'prev_text' => __( 'Предыдущая', 'nedv' ),
				'next_text' => __( 'Следующая', 'nedv' ),
			] );
			?>
			
		<?php else : ?>
			<div class="no-content">
				<h1><?php single_term_title(); ?></h1>
				<p><?php esc_html_e( 'В данном разделе пока нет апартаментов.', 'nedv' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();

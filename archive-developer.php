<?php
get_header();
?>

<div class="breadcrumb-block">
	<div class="container">
		<h1><?php post_type_archive_title(); ?></h1>
	</div>
</div>

<main class="archive-developer">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="card">
						<a href="<?php the_permalink(); ?>" class="card-link">
							<?php if ( function_exists('get_field') && $logo = get_field('logo') ) : ?>
								<img src="<?php echo esc_url( $logo['sizes']['medium'] ?? $logo['url'] ); ?>" alt="<?php echo esc_attr( $logo['alt'] ); ?>">
							<?php endif; ?>
							<h2 class="card-title"><?php the_title(); ?></h2>
							<div class="card-excerpt"><?php the_excerpt(); ?></div>
						</a>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<p><?php esc_html_e( 'Нет застройщиков.', 'nedv' ); ?></p>
		<?php endif; ?>
	</div>
</main>

<?php get_footer();


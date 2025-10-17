<?php
get_header();
?>

<div class="breadcrumb-block">
	<div class="container">
		<h1><?php post_type_archive_title(); ?></h1>
	</div>
</div>

<main class="archive-expert">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="card expert-card">
						<a href="<?php the_permalink(); ?>" class="card-link">
							<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium' ); } ?>
							<h2 class="card-title"><?php the_title(); ?></h2>
							<?php if ( function_exists('get_field') && $pos = get_field('position') ) : ?>
								<p class="position"><?php echo esc_html( $pos ); ?></p>
							<?php endif; ?>
						</a>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<p><?php esc_html_e( 'Нет экспертов.', 'nedv' ); ?></p>
		<?php endif; ?>
	</div>
</main>

<?php get_footer();


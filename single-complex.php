<?php
get_header();
?>

<main class="single-complex">
	<div class="container">
		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<article>
				<h1><?php the_title(); ?></h1>
				<div class="meta">
					<?php echo get_the_term_list( get_the_ID(), 'location', '<span class="tag">', ', ', '</span>' ); ?>
				</div>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="featured-image"><?php the_post_thumbnail( 'large' ); ?></div>
				<?php endif; ?>
				<div class="content"><?php the_content(); ?></div>
			</article>
			<nav class="post-nav">
				<?php previous_post_link( '<span class="prev">%link</span>' ); ?>
				<?php next_post_link( '<span class="next">%link</span>' ); ?>
			</nav>
		<?php endwhile; endif; ?>
	</div>
</main>

<?php
get_footer();


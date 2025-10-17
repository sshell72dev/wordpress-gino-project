<?php
get_header();
?>

<main class="single-review">
	<div class="container">
		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<article>
				<h1><?php the_title(); ?></h1>
				<div class="meta">
					<?php if ( function_exists('get_field') && $author = get_field('author_name') ) : ?>
						<span class="author"><?php echo esc_html( $author ); ?></span>
					<?php endif; ?>
					<?php if ( function_exists('get_field') && $date = get_field('review_date') ) : ?>
						<span class="date"><?php echo esc_html( mysql2date( 'd.m.Y', $date ) ); ?></span>
					<?php endif; ?>
					<?php if ( function_exists('get_field') && $rating = get_field('rating') ) : ?>
						<span class="rating"><?php echo str_repeat('★', (int) $rating ); ?></span>
					<?php endif; ?>
				</div>
				<div class="content"><?php the_content(); ?></div>
			</article>
		<?php endwhile; endif; ?>
	</div>
</main>

<?php get_footer();


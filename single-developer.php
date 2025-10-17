<?php
get_header();
?>

<main class="single-developer">
	<div class="container">
		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<article>
				<h1><?php the_title(); ?></h1>
				<div class="meta">
					<?php if ( function_exists('get_field') && $website = get_field('website') ) : ?>
						<a class="website" href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $website ); ?></a>
					<?php endif; ?>
					<?php if ( function_exists('get_field') && $phone = get_field('phone') ) : ?>
						<span class="phone"><?php echo esc_html( $phone ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( function_exists('get_field') && $logo = get_field('logo') ) : ?>
					<div class="logo"><img src="<?php echo esc_url( $logo['sizes']['large'] ?? $logo['url'] ); ?>" alt="<?php echo esc_attr( $logo['alt'] ); ?>"></div>
				<?php endif; ?>
				<div class="content"><?php the_content(); ?></div>
			</article>
		<?php endwhile; endif; ?>
	</div>
</main>

<?php get_footer();


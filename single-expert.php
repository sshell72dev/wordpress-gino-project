<?php
get_header();
?>

<main class="single-expert">
	<div class="container">
		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<article>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="featured-image"><?php the_post_thumbnail( 'large' ); ?></div>
				<?php endif; ?>
				<div class="meta">
					<?php if ( function_exists('get_field') && $pos = get_field('position') ) : ?>
						<span class="position"><?php echo esc_html( $pos ); ?></span>
					<?php endif; ?>
					<?php if ( function_exists('get_field') && $exp = get_field('experience_years') ) : ?>
						<span class="experience"><?php echo esc_html( $exp ); ?> <?php esc_html_e( 'лет опыта', 'nedv' ); ?></span>
					<?php endif; ?>
				</div>
				<div class="content"><?php the_content(); ?></div>
				<?php if ( function_exists('get_field') && $contacts = get_field('contacts') ) : ?>
					<ul class="contacts">
						<?php if ( ! empty( $contacts['phone'] ) ) : ?><li><?php echo esc_html( $contacts['phone'] ); ?></li><?php endif; ?>
						<?php if ( ! empty( $contacts['email'] ) ) : ?><li><a href="mailto:<?php echo esc_attr( $contacts['email'] ); ?>"><?php echo esc_html( $contacts['email'] ); ?></a></li><?php endif; ?>
					</ul>
				<?php endif; ?>
			</article>
		<?php endwhile; endif; ?>
	</div>
</main>

<?php get_footer();


<?php
/**
 * Template Name: Catalog
 */
get_header();

// Collect filter values
$type      = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : '';
$segment   = isset( $_GET['segment'] ) ? sanitize_text_field( wp_unslash( $_GET['segment'] ) ) : '';
$location  = isset( $_GET['location'] ) ? sanitize_text_field( wp_unslash( $_GET['location'] ) ) : '';
$feature   = isset( $_GET['feature'] ) ? (array) $_GET['feature'] : [];

// Build tax query
$tax_query = [ 'relation' => 'AND' ];
if ( $type ) {
	$tax_query[] = [ 'taxonomy' => 'property_type', 'field' => 'slug', 'terms' => $type ];
}
if ( $segment ) {
	$tax_query[] = [ 'taxonomy' => 'property_segment', 'field' => 'slug', 'terms' => $segment ];
}
if ( $location ) {
	$tax_query[] = [ 'taxonomy' => 'location', 'field' => 'slug', 'terms' => $location ];
}
if ( ! empty( $feature ) ) {
	$tax_query[] = [ 'taxonomy' => 'property_feature', 'field' => 'slug', 'terms' => array_map( 'sanitize_text_field', $feature ) ];
}

$query_args = [
	'post_type'      => 'property',
	'posts_per_page' => 12,
	'paged'          => max( 1, (int) get_query_var( 'paged' ) ),
];
if ( count( $tax_query ) > 1 ) {
	$query_args['tax_query'] = $tax_query;
}
$catalog_q = new WP_Query( $query_args );
?>

<div class="breadcrumb-block">
	<div class="container">
		<h1><?php the_title(); ?></h1>
	</div>
</div>

<main class="catalog-page">
	<div class="container">
		<form class="filters" method="get">
			<div class="filter-row">
				<label>
					<span><?php esc_html_e( 'Тип', 'nedv' ); ?></span>
					<select name="type">
						<option value=""><?php esc_html_e( 'Все', 'nedv' ); ?></option>
						<?php foreach ( get_terms( [ 'taxonomy' => 'property_type', 'hide_empty' => false ] ) as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $type, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Сегмент', 'nedv' ); ?></span>
					<select name="segment">
						<option value=""><?php esc_html_e( 'Все', 'nedv' ); ?></option>
						<?php foreach ( get_terms( [ 'taxonomy' => 'property_segment', 'hide_empty' => false ] ) as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $segment, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Локация', 'nedv' ); ?></span>
					<select name="location">
						<option value=""><?php esc_html_e( 'Все', 'nedv' ); ?></option>
						<?php foreach ( get_terms( [ 'taxonomy' => 'location', 'hide_empty' => false ] ) as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $location, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<div class="filter-row">
				<span><?php esc_html_e( 'Характеристики', 'nedv' ); ?></span>
				<div class="chips">
					<?php foreach ( get_terms( [ 'taxonomy' => 'property_feature', 'hide_empty' => false ] ) as $term ) :
						$checked = in_array( $term->slug, $feature, true );
					?>
						<label class="chip">
							<input type="checkbox" name="feature[]" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( $checked ); ?>>
							<span><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="filter-actions">
				<button class="btn btn-blue" type="submit"><?php esc_html_e( 'Показать', 'nedv' ); ?></button>
				<a class="btn btn-outline-blue" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Сбросить', 'nedv' ); ?></a>
			</div>
		</form>

		<?php if ( $catalog_q->have_posts() ) : ?>
			<div class="grid">
				<?php while ( $catalog_q->have_posts() ) : $catalog_q->the_post(); ?>
					<article class="card">
						<a href="<?php the_permalink(); ?>" class="card-link">
							<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'medium' ); } ?>
							<h2 class="card-title"><?php the_title(); ?></h2>
							<div class="card-excerpt"><?php the_excerpt(); ?></div>
						</a>
						<div class="card-meta">
							<?php
								echo get_the_term_list( get_the_ID(), 'property_type', '<span class="tag">', ', ', '</span>' );
								echo get_the_term_list( get_the_ID(), 'location', '<span class="tag">', ', ', '</span>' );
							?>
						</div>
					</article>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
			<div class="pagination">
				<?php
					$big = 999999999;
					echo paginate_links( [
						'base'    => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
						'format'  => '?paged=%#%',
						'current' => max( 1, get_query_var( 'paged' ) ),
						'total'   => $catalog_q->max_num_pages,
					] );
				?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'Ничего не найдено.', 'nedv' ); ?></p>
		<?php endif; ?>
	</div>
</main>

<?php get_footer();


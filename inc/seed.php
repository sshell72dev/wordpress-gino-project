<?php
// Admin tool to auto-fill demo content (terms, posts, media)

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_management_page(
		__( 'Заполнение контента', 'nedv' ),
		__( 'Заполнение контента', 'nedv' ),
		'manage_options',
		'nedv-seed',
		'nedv_seed_admin_page'
	);
} );

function nedv_seed_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$action_url = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Автозаполнение контента', 'nedv' ); ?></h1>
		<p><?php esc_html_e( 'Создаст таксономии, застройщиков, ЖК и объекты с тестовыми данными и изображениями из темы.', 'nedv' ); ?></p>
		<form method="post" action="<?php echo esc_url( $action_url ); ?>">
			<?php wp_nonce_field( 'nedv_seed_run', 'nedv_seed_nonce' ); ?>
			<input type="hidden" name="action" value="nedv_run_seeder" />
			<p><button class="button button-primary" type="submit"><?php esc_html_e( 'Заполнить контент', 'nedv' ); ?></button></p>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_nedv_run_seeder', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Forbidden' );
	}
	check_admin_referer( 'nedv_seed_run', 'nedv_seed_nonce' );

	$result = nedv_seed_content();
	$redirect = add_query_arg( [ 'page' => 'nedv-seed', 'nedv_seed' => $result ? '1' : '0' ], admin_url( 'tools.php' ) );
	wp_safe_redirect( $redirect );
	exit;
} );

// Main seeding routine
function nedv_seed_content() {
	// Create terms
	$types = [ 'kvartiry' => 'Квартиры', 'apartamenty' => 'Апартаменты', 'penthausy' => 'Пентхаусы', 'taunhausy' => 'Таунхаусы', 'osobnyaki' => 'Особняки', 'doma' => 'Дома' ];
	foreach ( $types as $slug => $name ) {
		wp_insert_term( $name, 'property_type', [ 'slug' => $slug ] );
	}
	$segments = [ 'city' => 'Городская', 'suburb' => 'Загородная' ];
	foreach ( $segments as $slug => $name ) {
		wp_insert_term( $name, 'property_segment', [ 'slug' => $slug ] );
	}
	$features = [ 'parking' => 'Паркинг', 'lift' => 'Лифт', 'security' => 'Охрана' ];
	foreach ( $features as $slug => $name ) {
		wp_insert_term( $name, 'property_feature', [ 'slug' => $slug ] );
	}
	// Locations (hierarchy example)
	$moscow = wp_insert_term( 'Москва', 'location', [ 'slug' => 'moskva' ] );
	$tsao_parent = is_wp_error( $moscow ) ? 0 : (int) $moscow['term_id'];
	wp_insert_term( 'ЦАО', 'location', [ 'slug' => 'cao', 'parent' => $tsao_parent ] );

	// Developers
	$dev_ids = [];
	$dev_data = [
		[ 'title' => 'СтройИнвест', 'logo' => 'partner1.svg', 'website' => 'https://example.com', 'phone' => '+7 (495) 000-00-01' ],
		[ 'title' => 'ГородСтрой', 'logo' => 'partner2.svg', 'website' => 'https://example.com', 'phone' => '+7 (495) 000-00-02' ],
	];
	foreach ( $dev_data as $d ) {
		$dev_id = wp_insert_post( [ 'post_type' => 'developer', 'post_title' => $d['title'], 'post_status' => 'publish' ] );
		if ( $dev_id ) {
			$attach_id = nedv_seed_attach_image( 'template-nedv/assets/img/' . $d['logo'] );
			if ( function_exists( 'update_field' ) ) {
				if ( $attach_id ) update_field( 'logo', $attach_id, $dev_id );
				update_field( 'website', $d['website'], $dev_id );
				update_field( 'phone', $d['phone'], $dev_id );
			}
			$dev_ids[] = $dev_id;
		}
	}

	// Complexes
	$complex_ids = [];
	$complex_images = [ 'offer-image.jpg', 'offer-image2.jpg', 'offer-image3.jpg' ];
	for ( $i = 1; $i <= 3; $i++ ) {
		$cid = wp_insert_post( [ 'post_type' => 'complex', 'post_title' => 'ЖК Пример ' . $i, 'post_status' => 'publish', 'post_content' => 'Описание жилого комплекса №' . $i ] );
		if ( $cid ) {
			$img = $complex_images[ ( $i - 1 ) % count( $complex_images ) ];
			$thumb_id = nedv_seed_attach_image( 'template-nedv/assets/img/' . $img );
			if ( $thumb_id ) set_post_thumbnail( $cid, $thumb_id );
			if ( function_exists( 'update_field' ) ) {
				if ( ! empty( $dev_ids ) ) update_field( 'developer', $dev_ids[ array_rand( $dev_ids ) ], $cid );
				update_field( 'delivery_term', 'IV кв. 2026', $cid );
				update_field( 'address', 'г. Москва, ул. Примерная, д. ' . (10 + $i), $cid );
			}
			wp_set_object_terms( $cid, [ 'moskva' ], 'location' );
			$complex_ids[] = $cid;
		}
	}

	// Properties
	$prop_images = [ 'object1.jpg', 'object2.jpg', 'object3.jpg', 'object4.jpg' ];
	for ( $i = 1; $i <= 8; $i++ ) {
		$pid = wp_insert_post( [ 'post_type' => 'property', 'post_title' => 'Объект №' . $i, 'post_status' => 'publish', 'post_content' => 'Элитная недвижимость. Пример описания для объекта №' . $i ] );
		if ( $pid ) {
			$img = $prop_images[ ( $i - 1 ) % count( $prop_images ) ];
			$thumb_id = nedv_seed_attach_image( 'template-nedv/assets/img/' . $img );
			if ( $thumb_id ) set_post_thumbnail( $pid, $thumb_id );
			if ( function_exists( 'update_field' ) ) {
				update_field( 'price', rand( 20, 150 ) * 1000000, $pid );
				update_field( 'area', rand( 35, 240 ), $pid );
				update_field( 'bedrooms', rand( 1, 5 ), $pid );
				update_field( 'floor', rand( 1, 30 ), $pid );
				update_field( 'address', 'г. Москва, пр-т Примерный, д. ' . ( 20 + $i ), $pid );
			}
			// Terms
			$ptype_keys = array_keys( $types );
			wp_set_object_terms( $pid, [ $ptype_keys[ array_rand( $ptype_keys ) ] ], 'property_type' );
			wp_set_object_terms( $pid, [ array_rand( $segments ) ? 'suburb' : 'city' ], 'property_segment' );
			wp_set_object_terms( $pid, [ 'moskva' ], 'location' );
			wp_set_object_terms( $pid, array_rand( $features ) ? [ 'parking' ] : [ 'lift' ], 'property_feature' );
		}
	}

	return true;
}

// Copy an image from theme assets into media library and return attachment ID
function nedv_seed_attach_image( $relative_path ) {
	$path = strpos( $relative_path, '/' ) === 0 ? $relative_path : get_template_directory() . '/' . ltrim( $relative_path, '/' );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	$contents = file_get_contents( $path );
	if ( false === $contents ) {
		return 0;
	}
	$filename = basename( $path );
	$upload = wp_upload_bits( $filename, null, $contents );
	if ( $upload['error'] ) {
		return 0;
	}
	$filetype = wp_check_filetype( $upload['file'], null );
	$attachment = [
		'post_mime_type' => $filetype['type'],
		'post_title'     => sanitize_file_name( $filename ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	];
	$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	wp_update_attachment_metadata( $attach_id, $attach_data );
	return (int) $attach_id;
}



<?php
// ACF PRO integration: options page and field groups

add_action( 'init', function () {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page( [
			'page_title' => __( 'Настройки сайта', 'nedv' ),
			'menu_title' => __( 'Настройки сайта', 'nedv' ),
			'menu_slug'  => 'nedv-site-settings',
			'capability' => 'manage_options',
			'position'   => 59,
			'icon_url'   => 'dashicons-admin-generic',
		] );
	}

} );
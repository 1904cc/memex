<?php
/**
 * Memex Theme Customizer
 *
 * @package memex
 */

/**
 * Refresh the site title in the Customizer preview without reloading the page.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function memex_customize_register( $wp_customize ) {
	if ( ! isset( $wp_customize->selective_refresh ) ) {
		return;
	}

	$wp_customize->get_setting( 'blogname' )->transport = 'postMessage';

	// The title is only displayed on the front page. Elsewhere, .site-title is the backlink icon.
	$wp_customize->selective_refresh->add_partial(
		'blogname',
		array(
			'selector'        => '.site-title-frontpage',
			'render_callback' => 'memex_customize_partial_blogname',
		)
	);
}
add_action( 'customize_register', 'memex_customize_register' );

/**
 * Render the site title for the selective refresh partial.
 *
 * @return void
 */
function memex_customize_partial_blogname() {
	bloginfo( 'name' );
}

<?php
/**
 * Optional query changes. This file is not loaded by default.
 *
 * @package memex
 */

/**
 * Sort category archives in alphabetical order.
 *
 * @param WP_Query $query The query, passed by reference.
 */
function memex_category_order( $query ) {
	if ( $query->is_main_query() && $query->is_category() && ! is_admin() ) {
		$query->set( 'orderby', 'name' );
		$query->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'memex_category_order' );

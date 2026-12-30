<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package memex
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function memex_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	return $classes;
}
add_filter( 'body_class', 'memex_body_classes' );

/**
 * Add a pingback url auto-discovery header for singularly identifiable articles.
 */
function memex_pingback_header() {
	if ( is_singular() && pings_open() ) {
		echo '<link rel="pingback" href="', esc_url( get_bloginfo( 'pingback_url' ) ), '">';
	}
}
add_action( 'wp_head', 'memex_pingback_header' );

/**
 * Output a list of items
 * Input:
 * - posts
 * - a title
 *
 * Note: output markup should be identical to :
 * template-parts/archive.php
 */
function memex_item_list( $memex_item_list, $memex_list_name ) {

	if ( $memex_item_list->have_posts() ) : ?>
	
	<div class="bloc-item-list">
	<h2><?php echo $memex_list_name; ?></h2>
			<ul class="ul-horiz-img grid">
				
		<?php
		while ( $memex_item_list->have_posts() ) :
			$memex_item_list->the_post();
			?>
				<li class="post item">
					<a href="<?php the_permalink(); ?>">
						<h3 class="entry-title"><?php the_title(); ?></h3>
							<?php

							// echo memex_date( get_the_ID(),
							// ' (', // opening tag
							// ')' // closing tag
							// );

							?>
					</a>
				</li>
			<?php
	  endwhile;
		?>
	</ul>
			
	</div><!-- .bloc-operators -->
		<?php
		wp_reset_postdata();
	endif;
}

/**
 * Get the event date of a post.
 *
 * Event dates are managed by the Minimalistic Event Manager (MEM) plugin.
 *
 * @link https://github.com/ms-studio/minimalistic-event-manager
 *
 * @param int $id Post ID.
 * @return array|false Date information from mem_date_processing(),
 *                     or false if MEM is inactive or the post has no event date.
 */
function memex_get_event_date( $id ) {

	if ( ! function_exists( 'mem_date_processing' ) ) {
		return false;
	}

	$mem_date = mem_date_processing(
		get_post_meta( $id, '_mem_start_date', true ),
		get_post_meta( $id, '_mem_end_date', true )
	);

	return empty( $mem_date['start-iso'] ) ? false : $mem_date;
}

/**
 * Get the event date as HTML, with one command.
 *
 * @param int    $id    Post ID.
 * @param string $open  Opening tag, e.g. '<div class="date">'.
 * @param string $close Closing tag, e.g. '</div>'.
 * @param bool   $link  Whether to link to the archive of that year.
 * @return string Escaped HTML, empty if there is no event date.
 */
function memex_date( $id, $open = '', $close = '', $link = false ) {

	$mem_date = memex_get_event_date( $id );

	if ( ! $mem_date ) {
		return '';
	}

	// Note: "date-year" may be a range containing markup, e.g. 2012<span class="ndash">–</span>2013.
	$date = trim( $mem_date['date-basic'] . ' ' . $mem_date['date-year'] );

	if ( $link ) {
		$date = '<a href="' . esc_url( home_url( '/' . $mem_date['start-year'] . '/' ) ) . '">' . $date . '</a>';
	}

	return wp_kses_post( $open . $date . $close );
}

/**
 * Remember the current page as target of the contextual backlink, for 24 hours.
 *
 * Must be called before any output, i.e. before get_header().
 * See docs/backlink.md.
 */
function memex_set_backlink() {

	if ( headers_sent() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	setcookie(
		'memexbacklink',
		esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ),
		array(
			'expires'  => time() + DAY_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
}

/**
 * Get the URL of the contextual backlink.
 *
 * @return string Escaped URL: the page stored in the cookie, or the front page.
 */
function memex_contextual_backlink() {

	$home = home_url( '/' );

	if ( empty( $_COOKIE['memexbacklink'] ) ) {
		return esc_url( $home );
	}

	// Cookies can be tampered with: only accept URLs of this site.
	$link = wp_validate_redirect( esc_url_raw( wp_unslash( $_COOKIE['memexbacklink'] ) ), $home );

	return esc_url( $link ? $link : $home );
}

/**
 * Print the contextual backlink, in the shape of a close button.
 */
function memex_show_backlink() {
	?>
	<nav class="site-title site-title-link h1" aria-label="<?php esc_attr_e( 'Back', 'memex' ); ?>"><a href="<?php echo esc_url( memex_contextual_backlink() ); ?>" aria-label="<?php esc_attr_e( 'Close', 'memex' ); ?>"><svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
		<g transform="translate(6 6)" fill="none" stroke="#000" stroke-width="2" stroke-linecap="square">
			<path d="M0.5,0.5 L19.0607112,19.0607112"></path>
			<path d="M0,19.5607112 L18.5607112,1"></path>
		</g>
	</svg></a></nav>
	<?php
}

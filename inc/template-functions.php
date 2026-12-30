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

function memex_contextual_backlink() {

	// Retrieve COOKIE to check if a backlink is defined.

	// Else: default backlink:

	if ( ! isset( $_COOKIE['memexbacklink'] ) ) {

		$link = esc_url( home_url( '/' ) );

	} else {

		// echo "The cookie is set.";

		$link = $_COOKIE['memexbacklink'];

	}

	return $link;
}

function memex_show_backlink() {

	$memex_contextual_backlink = memex_contextual_backlink();

	?>
	<nav class="site-title site-title-link h1"><a href="<?php echo $memex_contextual_backlink; ?>" rel="home"><svg width="32px" height="32px" viewBox="0 0 32 32" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
		<title>Close</title>
		<desc>Close icon.</desc>
		<defs></defs>
		<g id="close" stroke="none" stroke-width="1" fill="none" fill-rule="evenodd" stroke-linecap="square">
			<g id="Group" transform="translate(6.000000, 6.000000)" stroke="#000000" stroke-width="2">
				<path d="M0.5,0.5 L19.0607112,19.0607112" id="Line"></path>
				<path d="M0,19.5607112 L18.5607112,1" id="Line-Copy"></path>
			</g>
		</g>
	</svg></a></nav>
	<?php
}
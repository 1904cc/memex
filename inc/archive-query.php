<?php
/**
 * Queries and output for lists of posts, sorted by event date.
 *
 * @package memex
 */

/**
 * Get all posts of a year, sorted by date.
 *
 * Considers both the publication date and the event date: posts with an event
 * date are listed in the year of the event, all others in the year of publication.
 *
 * Used in date.php. The result can be displayed with memex_echo_news().
 *
 * @param int|string $current_year Year, four digits.
 * @return array[] List of items, see memex_create_news().
 */
function memex_archive_query( $current_year ) {

	$current_year = (int) $current_year;
	$transient    = memex_news_transient( 'memex_agenda_' . $current_year );

	if ( is_user_logged_in() ) {
		delete_transient( $transient );
	}

	$news_array = get_transient( $transient );

	if ( $news_array ) {
		return $news_array;
	}

	$event_date_active = function_exists( 'mem_date_processing' );

	/*
	 * First query: posts published this year, WITHOUT event date.
	 * The result is cached for all visitors: never include private posts.
	 */
	$args = array(
		'posts_per_page' => -1,
		'post_type'      => 'any',
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		'year'           => $current_year,
	);

	if ( $event_date_active ) {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_mem_start_date',
				'compare' => 'NOT EXISTS',
			),
		);
	}

	$news_array = memex_query_news( $args );

	// Second query: posts WITH an event date in this year.
	if ( $event_date_active ) {
		$news_array = array_merge(
			$news_array,
			memex_query_news(
				array(
					'posts_per_page' => -1,
					'post_type'      => 'any',
					'post_status'    => 'publish',
					'no_found_rows'  => true,
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						'relation' => 'AND',
						array(
							'key'     => '_mem_start_date',
							'value'   => (string) $current_year,
							'compare' => '>=',
						),
						array(
							'key'     => '_mem_start_date',
							'value'   => $current_year . '-12-32',
							'compare' => '<=',
						),
					),
				)
			)
		);
	}

	usort( $news_array, 'memex_news_array_sort' );

	// Do not cache empty years: the first event added to a year must be visible at once.
	if ( $news_array ) {
		set_transient( $transient, $news_array, 6 * HOUR_IN_SECONDS );
	}

	return $news_array;
}

/**
 * Get all posts of a category, sorted by date.
 *
 * The result can be displayed with memex_echo_news().
 *
 * @param int $category_id Category ID.
 * @return array[] List of items, see memex_create_news().
 */
function memex_cat_query( $category_id ) {

	$transient = memex_news_transient( 'memex_cat_' . $category_id );

	if ( is_user_logged_in() ) {
		delete_transient( $transient );
	}

	$news_array = get_transient( $transient );

	if ( false === $news_array ) {

		$news_array = memex_query_news(
			array(
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'no_found_rows'  => true,
				'cat'            => $category_id,
			)
		);

		usort( $news_array, 'memex_news_array_sort' );

		set_transient( $transient, $news_array, 6 * HOUR_IN_SECONDS );
	}

	return $news_array;
}

/**
 * Get the name of a transient for a list of items.
 *
 * Lists differ depending on whether the MEM plugin is active, so they are
 * cached separately. Otherwise, activating MEM would have no visible effect
 * until the cache expires.
 *
 * @param string $name Base name.
 * @return string
 */
function memex_news_transient( $name ) {
	return function_exists( 'mem_date_processing' ) ? $name : $name . '_no_mem';
}

/**
 * Run a query and turn each post into an item.
 *
 * @param array $args WP_Query arguments.
 * @return array[] List of items, see memex_create_news().
 */
function memex_query_news( $args ) {

	$news_array = array();
	$query      = new WP_Query( $args );

	while ( $query->have_posts() ) {
		$query->the_post();
		$news_array[] = memex_create_news();
	}

	wp_reset_postdata();

	// If the main query is empty, wp_reset_postdata() leaves the last post of this query in place.
	if ( empty( $GLOBALS['wp_query']->post ) ) {
		$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	return $news_array;
}

/**
 * Get the year of the current yearly archive.
 *
 * Relies on the request, as get_the_date() needs a published post in that year.
 *
 * @param WP_Query|null $query Optional. Defaults to the main query.
 * @return int
 */
function memex_get_archive_year( $query = null ) {

	$query = $query ? $query : $GLOBALS['wp_query'];
	$year  = (int) $query->get( 'year' );

	// Alternative form of the request: ?m=1984.
	return $year ? $year : (int) substr( (string) $query->get( 'm' ), 0, 4 );
}

/**
 * Display yearly archives that only contain events.
 *
 * By default, WordPress returns a 404 error if no post was published that year.
 *
 * @param bool     $preempt Whether to skip the default 404 handling.
 * @param WP_Query $query   The main query.
 * @return bool
 */
function memex_allow_event_year( $preempt, $query ) {

	if ( $preempt || $query->posts || ! $query->is_year() || $query->is_paged() || $query->is_feed() ) {
		return $preempt;
	}

	return (bool) memex_archive_query( memex_get_archive_year( $query ) );
}
add_filter( 'pre_handle_404', 'memex_allow_event_year', 10, 2 );

/**
 * Set the document title of yearly archives, even if no post was published that year.
 *
 * @param array $title Parts of the document title.
 * @return array
 */
function memex_event_year_title( $title ) {

	if ( is_year() && ! have_posts() ) {
		$title['title'] = (string) memex_get_archive_year();
	}

	return $title;
}
add_filter( 'document_title_parts', 'memex_event_year_title' );

/**
 * Helper function to sort items by "start-date-iso".
 *
 * @param array $a First item.
 * @param array $b Second item.
 * @return int
 */
function memex_news_array_sort( $a, $b ) {
	return strcmp( $a['start-date-iso'], $b['start-date-iso'] );
}

/**
 * Create an array of information about the current post.
 *
 * Uses the event date if there is one, the publication date otherwise.
 *
 * @return array
 */
function memex_create_news() {

	$current_post_id = get_the_ID();

	// Images: gallery_init() is an optional function, provided by a child theme or plugin.
	$img_url_custom = '';
	$img_url_large  = '';

	if ( function_exists( 'gallery_init' ) ) {

		$img_info = gallery_init( 'medium' );

		if ( ! empty( $img_info ) ) {
			$img_url_custom = $img_info[0]['url-custom'];
			$img_url_large  = $img_info[0]['url-large'];
		}
	}

	// Content.
	$memex_content = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		'the_content',
		get_the_content(
			sprintf(
				/* translators: %s: post title. */
				__( 'Continue reading %s', 'memex' ),
				the_title( '<span class="screen-reader-text">', '</span>', false )
			)
		)
	);

	// Remove hyperlinks, to avoid nested hyperlinks.
	if ( function_exists( 'memex_disable_hyperlinks' ) ) {
		$memex_content = memex_disable_hyperlinks( $memex_content );
	}

	// Date: event date or publication date?
	$mem_date = memex_get_event_date( $current_post_id );

	if ( $mem_date ) {

		$dates = array(
			'date-string'     => $mem_date['date'],
			'date-short'      => $mem_date['date-short'],
			'date-num'        => $mem_date['date-num'],
			'date-year'       => $mem_date['start-year'],
			'start-date-iso'  => $mem_date['start-iso'], // 2013-03-11T06:35.
			'end-date-iso'    => $mem_date['end-iso'],
			'start-date-unix' => $mem_date['start-unix'],
			'end-date-unix'   => $mem_date['end-unix'],
		);

	} else {

		$start_date_iso = get_the_date( 'Y-m-d\\TH:i' );
		$unix_start     = strtotime( $start_date_iso );

		$dates = array(
			'date-string'     => get_the_date( 'l j F Y' ), // Mercredi 5 juin 2013.
			'date-short'      => get_the_date( 'F Y' ),
			'date-num'        => get_the_date( 'd.m.Y' ),
			'date-year'       => get_the_date( 'Y' ),
			'start-date-iso'  => $start_date_iso,
			'end-date-iso'    => $start_date_iso,
			'start-date-unix' => $unix_start,
			'end-date-unix'   => $unix_start,
		);
	}

	return array_merge(
		array(
			'id'         => $current_post_id,
			'class'      => get_post_class( '', $current_post_id ),
			'permalink'  => get_permalink(), // For scheduled posts, this has the form /?p=191.
			'slug'       => get_post_field( 'post_name', $current_post_id ),
			'title'      => get_the_title(),
			'content'    => $memex_content,
			'url-custom' => $img_url_custom,
			'url-large'  => $img_url_large,
			'date-pub'   => get_the_date( 'l j F Y' ),
			'has-event'  => (bool) $mem_date,
		),
		$dates
	);
}

/**
 * Display an item as part of a grid.
 *
 * @param array  $item    Item created by memex_create_news().
 * @param string $context Where the item is displayed, e.g. 'archive' or 'sub-page'.
 */
function memex_echo_news( $item, $context ) {

	$item_class  = implode( ' ', $item['class'] );
	$item_class .= empty( $item['url-custom'] ) ? ' no-img' : ' has-img';

	// The permalink of scheduled posts (future date) is not a pretty one: build it from the slug.
	if ( 'sub-page' !== $context && 'future' === get_post_status( $item['id'] ) ) {
		$news_url = home_url( '/' . $item['slug'] . '/' );
	} else {
		$news_url = $item['permalink'];
	}
	?>
	<article class="news-item item <?php echo esc_attr( $item_class ); ?>">
		<header class="entry-header">
			<a class="news-item-link entry-header" href="<?php echo esc_url( $news_url ); ?>">
				<h2 class="entry-title">
					<?php
					echo wp_kses_post( $item['title'] );

					if ( $item['has-event'] ) {
						echo '<span class="event-date">' . wp_kses_post( $item['date-num'] ) . '</span>';
					}
					?>
				</h2>
			</a>
		</header><!-- .entry-header -->
	</article><!-- .news-item -->
	<?php
}

/**
 * Replace the "more" link of posts with a simple text, as the whole grid item is a link.
 *
 * @return string
 */
function memex_read_more_link() {
	return '<div class="read-more">' . esc_html__( 'Read more', 'memex' ) . '</div>';
}
add_filter( 'the_content_more_link', 'memex_read_more_link' );

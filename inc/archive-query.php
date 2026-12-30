<?php

/*
 * memex_archive_query
 *********************
 *
 * Permet de construire une archive par date, qui prend aussi bien en compte
 * les dates de publication que les dates d'événement.
 *
 * Cette fonction est utilisée sur:
 * - la page Agenda (cf page-templates/agenda.php)
 * - les pages archive par année (cf date.php)
 * - la navigation Previous/Next
 *
 * Le résultat peut être généré avec memex_echo_news()
 *
*/


function memex_archive_query( $current_year ) {

	if ( is_user_logged_in() ) {
		delete_transient( 'memex_agenda_' . $current_year );
	}

	if ( false === ( $news_array = get_transient( 'memex_agenda_' . $current_year ) ) ) {

			$exclude_id = array();

			$no_date_query = new WP_Query(
				array(
					'posts_per_page' => -1,
					'post_type' => 'any',
					'post__not_in' => $exclude_id,
					'year' => $current_year,

					'meta_query' => array(
						array(
							'key' => '_mem_start_date',
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);

		if ( $no_date_query->have_posts() ) :
			while ( $no_date_query->have_posts() ) :
				$no_date_query->the_post();

					  $exclude_id[] = get_the_ID();
					  $news_array[] = memex_create_news();

				endwhile;
				endif;

			// Second query: look for posts WITH Event Date = current year

			$has_date_query = new WP_Query(
				array(
					'posts_per_page' => -1,
					'post_type' => 'any',
					'post__not_in' => $exclude_id,
					'meta_query' => array(
						'relation' => 'AND',
						array(
							'key' => '_mem_start_date',
							'value' => $current_year,
							'compare' => '>=',
						),
						array(
							'key' => '_mem_start_date',
							'value' => $current_year . '-12-32',
							'compare' => '<=',
						),
					),
				)
			);

		if ( $has_date_query->have_posts() ) :
			while ( $has_date_query->have_posts() ) :
				$has_date_query->the_post();

						   $exclude_id[] = get_the_ID();

						   $news_array[] = memex_create_news();

			 endwhile;
					endif;

				// END of second query

				// SORT everything (by "start-date-iso")
		if ( ! empty( $news_array ) ) {
			usort( $news_array, 'memex_news_array_sort' );
		}

				set_transient( 'memex_agenda_' . $current_year, $news_array, 6 * HOUR_IN_SECONDS );
				// * HOUR_IN_SECONDS

	} // end of get_transient test

			// return the result

			return $news_array;
}


/*
 * memex_cat_query
 *********************
 *
 * Permet de construire une archive par catégorie.
 * La catégorie est sélectionné via un champ ACF.
 *
 * Le résultat sera généré avec memex_echo_news()
 *
*/

function memex_cat_query( $category_id ) {

	if ( is_user_logged_in() ) {

		delete_transient( 'memex_cat_' . $category_id );

	}

	if ( false === ( $news_array = get_transient( 'memex_cat_' . $category_id ) ) ) {

			$exclude_id = array();
			$news_array = array();

			$no_date_query = new WP_Query(
				array(
					'posts_per_page' => -1,
					'post__not_in' => $exclude_id,
					'cat' => $category_id,
				)
			);

		if ( $no_date_query->have_posts() ) :
			while ( $no_date_query->have_posts() ) :
				$no_date_query->the_post();

					  $exclude_id[] = get_the_ID();
					  $news_array[] = memex_create_news();

				endwhile;
				endif;

				// SORT everything (by "start-date-iso")
		if ( ! empty( $news_array ) ) {
			usort( $news_array, 'memex_news_array_sort' );
		}

				 set_transient( 'memex_cat_' . $category_id, $news_array, 6 * HOUR_IN_SECONDS );
				// * HOUR_IN_SECONDS

	} // end of get_transient test

			// return the result

			return $news_array;
}

/**
 * Helper function to sort items by "start-date-iso"
 */
function memex_news_array_sort( $a, $b ) {
	return $a['start-date-iso'] > $b['start-date-iso'];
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



function memex_echo_news( $item, $context ) {

				$item_header_class = '';

				$item_header_class = join( ' ', $item['class'] );

	if ( empty( $item['url-custom'] ) ) {
		$item_header_class .= ' no-img';
	} else {
		$item_header_class .= ' has-img';
	}

				echo '<article class="news-item item ' . $item_header_class . '">';

					// Note: $item["permalink"]; ne fonctionne pas bien pour les articles planifiés (date future)

	if ( $context == 'sub-page' ) {

		$news_url = $item['permalink'];

	} else {

		$news_url = get_home_url() . '/' . $item['slug'] . '/';

	}

				echo '<header class="entry-header">';

				echo '<a class="news-item-link entry-header" href="' . $news_url . '">';

				echo '<h2 class="entry-title">';

				echo $item['title'];

				echo '';

	// if ( $context != 'archive' ) {

						// Inutile d'afficher les dates sur les archives par année? En fait, si! C'est seulement inutile si on n'a que l'année!

	if ( $item['has-event'] == true ) {

		echo '<span class="event-date">';
		echo $item['date-num'];
		echo '</span>';

	} // end testing for Pub-Date

	// }

	?>
					 </h2>
					 </a><!-- news-item-title -->
				 </header><!-- .entry-header -->
			 </article><!-- news-item -->
 
	<?php
}


function memex_read_more_link() {
	return '<div class="read-more">Lire la suite</div>';
	// return '';
}
add_filter( 'the_content_more_link', 'memex_read_more_link' );



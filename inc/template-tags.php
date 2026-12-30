<?php
/**
 * Custom template tags for this theme
 *
 * Eventually, some of the functionality here could be replaced by core features.
 *
 * @package memex
 */

if ( ! function_exists( 'memex_posted_on' ) ) :
	/**
	 * Prints HTML with meta information for the current post-date/time and author.
	 */
	function memex_posted_on() {
		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
		}

		$time_string = sprintf(
			$time_string,
			esc_attr( get_the_date( 'c' ) ),
			esc_html( get_the_date() ),
			esc_attr( get_the_modified_date( 'c' ) ),
			esc_html( get_the_modified_date() )
		);

		$posted_on = sprintf(
			/* translators: %s: post date. */
			esc_html_x( 'Posted on %s', 'post date', 'memex' ),
			'<a href="' . esc_url( get_permalink() ) . '" rel="bookmark">' . $time_string . '</a>'
		);

		$byline = sprintf(
			/* translators: %s: post author. */
			esc_html_x( 'by %s', 'post author', 'memex' ),
			'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
		);

		echo '<span class="posted-on">' . $posted_on . '</span><span class="byline"> ' . $byline . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
endif;

if ( ! function_exists( 'memex_related_posts' ) ) :
	/**
	 * Returns random posts from the given categories, without the current post.
	 *
	 * With several categories, posts that share all of them come first.
	 *
	 * @param int[] $category_ids Category IDs.
	 * @param int   $number       Maximum number of posts.
	 * @return WP_Post[] Related posts.
	 */
	function memex_related_posts( $category_ids, $number = 4 ) {
		$args = array(
			'numberposts' => $number,
			'exclude'     => array( get_the_ID() ),
			'orderby'     => 'rand',
		);

		$related = array();

		if ( count( $category_ids ) > 1 ) {
			$related = get_posts( array_merge( $args, array( 'category__and' => $category_ids ) ) );
		}

		$missing = $number - count( $related );

		if ( $missing > 0 ) {
			$args['numberposts'] = $missing;
			$args['exclude']     = array_merge( $args['exclude'], wp_list_pluck( $related, 'ID' ) );
			$args['category']    = implode( ',', $category_ids );

			$related = array_merge( $related, get_posts( $args ) );
		}

		return $related;
	}
endif;

if ( ! function_exists( 'memex_entry_footer' ) ) :
	/**
	 * Prints HTML with meta information for the categories, tags and comments.
	 */
	function memex_entry_footer() {

		// Note: the labels "Category" and "Tag" come from WordPress itself, with its translations.

		/* translators: used between list items, there is a space after the comma */
		$separator = esc_html_x( ', ', 'list item separator', 'memex' );

		$categories = get_the_terms( get_the_ID(), 'category' );

		if ( $categories && ! is_wp_error( $categories ) ) {
			$labels = get_taxonomy_labels( get_taxonomy( 'category' ) );
			$links  = array();

			foreach ( $categories as $category ) {
				$links[] = '<a href="' . esc_url( get_term_link( $category ) ) . '">' . esc_html( $category->name ) . '</a>';
			}

			printf(
				'<h3 class="cat-links">%1$s: %2$s</h3>',
				esc_html( count( $categories ) > 1 ? $labels->name : $labels->singular_name ),
				implode( $separator, $links ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);

			// One list of related posts, however many categories there are.
			$related = memex_related_posts( wp_list_pluck( $categories, 'term_id' ), count( $categories ) > 1 ? 5 : 4 );

			if ( $related ) {
				echo '<ul class="footer-list">';

				foreach ( $related as $related_post ) {
					echo '<li><a href="' . esc_url( get_permalink( $related_post ) ) . '">' . wp_kses_post( get_the_title( $related_post ) ) . '</a></li>';
				}

				echo '</ul>';
			}
		}

		$tags = get_the_terms( get_the_ID(), 'post_tag' );

		if ( $tags && ! is_wp_error( $tags ) ) {
			$labels = get_taxonomy_labels( get_taxonomy( 'post_tag' ) );

			echo '<div class="tags-links">';
			echo '<span class="tags-label">' . esc_html( count( $tags ) > 1 ? $labels->name : $labels->singular_name ) . ':</span> ';
			echo wp_kses_post( get_the_tag_list( '', $separator ) );
			echo '</div>';
		}

		if ( ! is_single() && ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
			echo '<span class="comments-link">';
			comments_popup_link(
				sprintf(
					wp_kses(
						/* translators: %s: post title */
						__( 'Leave a Comment<span class="screen-reader-text"> on %s</span>', 'memex' ),
						array(
							'span' => array(
								'class' => array(),
							),
						)
					),
					get_the_title()
				)
			);
			echo '</span>';
		}
	}
endif;

if ( ! function_exists( 'memex_post_thumbnail' ) ) :
	/**
	 * Displays an optional post thumbnail.
	 *
	 * Wraps the post thumbnail in an anchor element on index views, or a div
	 * element when on single views.
	 */
	function memex_post_thumbnail() {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) :
			?>

	<div class="post-thumbnail">
			<?php the_post_thumbnail(); ?>
	</div>

	<?php else : ?>

	<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
		<?php
			the_post_thumbnail(
				'post-thumbnail',
				array(
					'alt' => the_title_attribute(
						array(
							'echo' => false,
						)
					),
				)
			);
		?>
	</a>

		<?php
		endif; // End is_singular().
	}
endif;

if ( ! function_exists( 'memex_term_links' ) ) :
	/**
	 * Prints a comma-separated list of links to term archives.
	 *
	 * @param WP_Term[] $terms Terms to link to.
	 */
	function memex_term_links( $terms ) {
		$links = array();

		foreach ( $terms as $term ) {
			$links[] = sprintf(
				'<a href="%1$s" class="%2$s">%3$s</a>',
				esc_url( get_term_link( $term ) ),
				esc_attr( $term->slug ),
				esc_html( $term->name )
			);
		}

		echo implode( ', ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
endif;

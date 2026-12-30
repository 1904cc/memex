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

if ( ! function_exists( 'memex_entry_footer' ) ) :
	/**
	 * Prints HTML with meta information for the categories, tags and comments.
	 */
	function memex_entry_footer() {

		// Note: "Category" and "Tag" deliberately use the translations of WordPress itself.

		$terms = get_the_terms( get_the_ID(), 'category' );

		if ( $terms && ! is_wp_error( $terms ) ) {

			foreach ( $terms as $term ) {

				printf(
					'<h3>%1$s: <a href="%2$s">%3$s</a></h3>',
					esc_html__( 'Category' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
					esc_url( get_term_link( $term ) ),
					esc_html( $term->name )
				);

				// Other items in this category, excluding the current post.
				$categories_query = new WP_Query(
					array(
						'posts_per_page'      => 4,
						'cat'                 => $term->term_id,
						'post__not_in'        => array( get_the_ID() ),
						'orderby'             => 'rand',
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				);

				if ( $categories_query->have_posts() ) {
					echo '<ul class="footer-list">';

					while ( $categories_query->have_posts() ) {
						$categories_query->the_post();
						echo '<li><a href="' . esc_url( get_permalink() ) . '">' . wp_kses_post( get_the_title() ) . '</a></li>';
					}

					echo '</ul>';
				}

				wp_reset_postdata();
			}
		}

		/* translators: used between list items, there is a space after the comma */
		$tags_list = get_the_tag_list( '', esc_html_x( ', ', 'list item separator', 'memex' ) );

		if ( $tags_list && ! is_wp_error( $tags_list ) ) {
			echo '<span class="tags-links">';
			echo esc_html__( 'Tag' ) . ': '; // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			echo wp_kses_post( $tags_list );
			echo '</span>';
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

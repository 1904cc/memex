<?php
/**
 * Template part for displaying results in search pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package memex
 */

?>

<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<header class="entry-header">
		<?php the_title( sprintf( '<h2 class="entry-title"><a href="%s" rel="bookmark">', esc_url( get_permalink() ) ), '</a></h2>' ); ?>

		<?php
		// Keep terms with their result without loading the related posts from memex_entry_footer().
		$separator  = esc_html_x( ', ', 'list item separator', 'memex' );
		$categories = get_the_term_list( get_the_ID(), 'category', '', $separator );
		$tags       = get_the_term_list( get_the_ID(), 'post_tag', '', $separator );

		if ( $categories && ! is_wp_error( $categories ) ) {
			/* translators: %1$s: List of categories. */
			printf( '<div class="cat-links">' . esc_html__( 'Posted in %1$s', 'memex' ) . '</div>', wp_kses_post( $categories ) );
		}

		if ( $tags && ! is_wp_error( $tags ) ) {
			/* translators: %1$s: List of tags. */
			printf( '<div class="tags-links">' . esc_html__( 'Tagged %1$s', 'memex' ) . '</div>', wp_kses_post( $tags ) );
		}
		?>
	</header><!-- .entry-header -->

	<?php memex_post_thumbnail(); ?>

	<div class="entry-summary">
		<?php the_excerpt(); ?>
	</div><!-- .entry-summary -->

</article><!-- #post-<?php the_ID(); ?> -->

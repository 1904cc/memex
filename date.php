<?php
/**
 * The template for displaying date archives
 *
 * Yearly archives also include posts whose event date is in that year,
 * see memex_archive_query(). Monthly and daily archives use the main query.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package memex
 */

memex_set_backlink();

$memex_news_array = array();

if ( is_year() ) {
	$memex_date_title = memex_get_archive_year();
	$memex_news_array = memex_archive_query( $memex_date_title );
} else {
	$memex_date_title = is_month() ? get_the_date( 'F Y' ) : get_the_date();

	while ( have_posts() ) {
		the_post();
		$memex_news_array[] = memex_create_news();
	}
}

get_header(); ?>

	<div id="primary" class="content-area content-list list-view">
		<main id="main" class="site-main">

			<?php if ( $memex_news_array ) : ?>

				<header class="page-header">
					<h1 class="page-title year-title"><?php echo esc_html( $memex_date_title ); ?></h1>
				</header><!-- .page-header -->

				<div id="grid" class="grid">
					<?php
					foreach ( $memex_news_array as $memex_item ) {
						memex_echo_news( $memex_item, 'archive' );
					}
					?>
				</div><!-- #grid -->

				<?php
				// The yearly archive lists everything on one page.
				if ( ! is_year() ) :
					the_posts_navigation();
				endif;

			else :

				get_template_part( 'template-parts/content', 'none' );

			endif;
			?>

		</main><!-- #main -->
	</div><!-- #primary -->

<?php
get_sidebar();
get_footer();

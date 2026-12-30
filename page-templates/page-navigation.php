<?php
/**
 * Template Name: Navigation
 *
 * @package memex
 */

get_header(); ?>

	<div id="primary" class="content-area">
		<main id="main" class="site-main">

			<?php
			while ( have_posts() ) :
				the_post();

				?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<header class="page-header">
					<?php the_title( '<h1 class="page-title">', '</h1>' ); ?>
				</header><!-- .entry-header -->
			
				<div class="entry-content">
					<?php
						the_content();

					?>
											<?php // "Categories" and "Tags" deliberately use the translations of WordPress itself. ?>
						<h2><?php esc_html_e( 'Categories' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain ?></h2>
						<?php memex_term_links( get_categories() ); ?>

						<h2><?php esc_html_e( 'Tags' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain ?></h2>
						<?php memex_term_links( get_tags() ); ?>

				</div><!-- .entry-content -->
			
			</article><!-- #post-<?php the_ID(); ?> -->
			
				<?php
			endwhile; // End of the loop.
			?>

		</main><!-- #main -->
	</div><!-- #primary -->

<?php
get_sidebar();
get_footer();

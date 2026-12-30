<?php
/**
 * The template for displaying archive pages
 * Example: archive by category
 *
 * Note: date/year uses the date.php template
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package memex
 */

memex_set_backlink();

get_header(); ?>

	<div id="primary" class="content-area content-list list-view">
		<main id="main" class="site-main">

				<?php
				if ( have_posts() ) :
					?>
		
					<header class="page-header">
						<?php

						// Using Core function the_archive_title
						// Filtered with custom function ...

							the_archive_title( '<h1 class="page-title">', '</h1>' );

							the_archive_description( '<div class="archive-description">', '</div>' );
						?>
					</header><!-- .page-header -->
					
					<div id="grid" class="grid">
		
					<?php
					/* Start the Loop */
					while ( have_posts() ) :
						the_post();

						// Note: posts are not sorted by event date here.
						// For that, use memex_cat_query( $category_id ).
						memex_echo_news( memex_create_news(), 'archive' );

					endwhile;

					?>
					
					</div><!-- #grid -->
					
					<?php

					the_posts_navigation();

				else :

					get_template_part( 'template-parts/content', 'none' );

				endif;
				?>
		
			
		</main><!-- #main -->
	</div><!-- #primary -->

<?php
get_sidebar();
get_footer();

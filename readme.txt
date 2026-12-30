=== memex ===

Contributors: ms-studio, automattic
Tags: custom-background, custom-logo, custom-menu, editor-style, featured-images, threaded-comments, translation-ready

Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.3
License: GNU General Public License v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A theme for archival documentation called memex. Based on the _underscores starter theme by automattic.

== Description ==

A theme for archival documentation and knowledge management.

== Installation ==

1. In your admin panel, go to Appearance > Themes and click the Add New button.
2. Click Upload Theme and Choose File, then select the theme's .zip file. Click Install Now.
3. Click Activate to use your new theme right away.

== Frequently Asked Questions ==

= Does this theme support any plugins? =

memex displays the event dates of the Minimalistic Event Manager plugin, and sorts yearly archives by event date. Without the plugin, publication dates are used.

memex includes support for Infinite Scroll in Jetpack.

== Changelog ==

= 1.1.3 =
* Posts with several categories: show one list of related posts instead of one per category.
* Translate the "Category" and "Tag" labels.
* Restyle the search form.
* Reduce the line height of long post titles.

= 1.1.2 =
* Restyle the links to older and newer posts.

= 1.1.1 =
* Add styles for comments and the comment form.

= 1.1.0 =
* Fix PHP warnings when the Minimalistic Event Manager plugin is not active.
* Fix monthly and daily archives, which listed no posts.
* Fix 404 error on yearly archives that only contain events.
* Fix sorting of yearly archives, and broken year links for events spanning several years.
* Fix title of posts with exactly one comment.
* Security: escape output, validate the backlink cookie, keep private posts out of cached yearly archives.
* Add block editor styles, theme.json, wp_body_open() and responsive embeds.
* Make submenus accessible by keyboard, remove obsolete scripts.
* Build process: remove unused dependencies, use Sass modules.

= 1.0 - May 12 2015 =
* Initial release

== Credits ==

* Based on Underscores https://underscores.me/, (C) 2012-2017 Automattic, Inc., [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html)
* normalize.css https://necolas.github.io/normalize.css/, (C) 2012-2016 Nicolas Gallagher and Jonathan Neal, [MIT](https://opensource.org/licenses/MIT)

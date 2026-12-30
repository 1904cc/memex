# Contextual Backlink

This theme applies a little trick to the "main navigation backlin", in the shape of a close button.

This backlink is "contextual", it may link back either to the frontpage, or to some "overview page" related to the currently navigated page.

This works by some specific pages (the overview pages) setting a cookie, named "memexbacklink".

# How is the cookie retrieved?

With a function named "memex_contextual_backlink()", which is defined in : inc/template-functions.php

If no cookie is set, this function will produce a link to the sites frontpage.

# How is the cookie set?

In the base Memex theme, the cookie is set when visiting a Category archive or Date archive.

A child theme can set the cookie in specific page templates (e.g. some sort of "overview page" or "index page").

The template can call this function, before `get_header()`:

```php

memex_set_backlink();

```

This will store the URL of the current page in the cookie, for 24 hours. Only URLs of the same site are accepted as backlink.

It will be overridden if another "overview page" sets the same cookie.

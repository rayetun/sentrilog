# Author-enumeration test (local, throwaway)

This test checks SentriLog's username-enumeration protection on a local WordPress 7.1.5 site (SQLite) against real HTTP requests.

**Setup**
1. Install WordPress with **search engines allowed**. Sitemaps are off otherwise.
2. Install SentriLog.
3. Run `php -d extension=pdo_sqlite -d extension=sqlite3 sl-setup.php <site>`. It activates SentriLog, turns on pretty permalinks, and adds the author `janedoe` with one post and one comment.

**Run**
1. Start the server with `php ... -S 127.0.0.1:8899 router.php`. `router.php` expects the site in `./site`.
2. Run `python sl-test.py <site> <php> on` with the protection on.
3. Run it again with `off` to print what leaks without the protection.

**Results, 29 Dec 2026**

Protection on: 10 of 10 checks pass, and with indexing allowed the users sitemap is gone.

Protection off, these leaks show:
- the `?author=3` redirect to `/author/janedoe/`
- the byline link
- the `comment-author-janedoe` class
- oEmbed `author_url`
- the users sitemap

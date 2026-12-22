# Reverse the Inversion on WordPress

- `theme/` the site's theme. No plugins are needed.
- `content.json` the archive exported from the Astro site by `export-content.mjs`.
- `import.php` loads `content.json` into a new WordPress, once.
- `server/` the PHP and nginx settings.

## Set up the private copy

The live site, its folder (`src-repo/dist`) and its nginx file stay untouched throughout.

1. **Check the address is free.** `inverted.m8n1ac.com` must have no nginx site and serve nothing of its own. If it serves anything, stop.
2. **Get the code** into its own checkout: branch `wordpress`, at `/var/www/reversetheinversion/wp-repo`.
3. **User and pool.** Create the system user `rti-wp` (no login shell), then install `server/php-fpm-pool.conf` as `/etc/php/8.3/fpm/pool.d/reversetheinversion.conf`. Run `php-fpm8.3 -t`, then reload PHP-FPM.
4. **Database.** Create `reversetheinversion_wp` (utf8mb4) with its own MySQL user limited to that database, on localhost.
5. **WordPress.** As `rti-wp`, in `/var/www/reversetheinversion/wordpress` (owned by `rti-wp`), with wp-cli:
   - `wp core download`, then `wp config create` with random salts and these constants: `DISALLOW_FILE_EDIT` true, `FORCE_SSL_ADMIN` true, `WP_POST_REVISIONS` 20.
   - `wp core install --url=https://inverted.m8n1ac.com --title="Reverse the Inversion" --skip-email`, with a username that is not `admin`.
   - Link the theme: `wp-content/themes/reverse-the-inversion` → `/var/www/reversetheinversion/wp-repo/wordpress/theme`, and activate it.
   - `wp eval-file /var/www/reversetheinversion/wp-repo/wordpress/import.php`, then `wp rewrite flush`.
   - `wp option update blog_public 0`. Delete the bundled plugins (Akismet, Hello Dolly) and all bundled themes but the newest.
   - Copy into the WordPress folder: `scans/`, `og.png`, `favicon.svg`, `favicon.ico`, `apple-touch-icon.png` from `wp-repo/public/`, and `og/` from the live `src-repo/dist/og/`.
6. **Passwords.** Generate the WordPress password, the database password and the preview password at random. Write the preview and WordPress logins to `/root/reversetheinversion-logins.txt` (root only, mode 600). Never print them.
7. **nginx.** Install `server/nginx-wordpress.conf` as `/etc/nginx/snippets/reversetheinversion-wordpress.conf` and `server/nginx-private.conf` as the site for `inverted.m8n1ac.com`. Create `/etc/nginx/.htpasswd-reversetheinversion`. Run `nginx -t`, then reload.

## Check it

- Every address in the live site's `sitemap-0.xml` returns 200 on the private copy, with the login. Without it, everything returns 401.
- Signed in to the admin, upload one picture, one video, one audio file and one file of about 1 GB through the Media Library. Put the first three in a draft blog post and a draft entry, and check that they show and play. An upload without signing in must be refused. Delete the test files and drafts afterwards.
- Every other site on the server still answers as before.

## Going live, later and only when Darrin says so

1. Back up the database and the current `reversetheinversion.com` nginx file. The Astro site in `src-repo/dist` stays as the rollback.
2. `wp search-replace https://inverted.m8n1ac.com https://reversetheinversion.com --all-tables --skip-columns=guid`, then `wp option update blog_public 1` and `wp rewrite flush`.
3. In the live nginx site, replace the `root` and `location` rules with the shared snippet, and move the `limit_req_zone` line there. `nginx -t`, reload, check.
4. Rollback: restore the saved nginx file and reload.

## Updating the theme

`git pull` in `wp-repo`. Text, pictures and posts are edited in WordPress, not here.

# Reverse the Inversion on WordPress

- `theme/` the site's theme. No plugins are needed.
- `content.json` the archive exported from the Astro site by `export-content.mjs`.
- `import.php` loads `content.json` into a new WordPress, once. `add-entries.php` adds more entries from a file in the same format, and `lib-entry.php` is what both use. `set-groups.php` fills in the home page groups, and `set-home.php` sets the tagline, the home page picture and the site icon (`import.php` runs both).
- `set-standard.php` loads the short "Standard" text of entries from a JSON file (its comment gives the format). An entry with one gets a Standard / Extended switch, Standard first; the entry's own text is the Extended view.
- `set-files.php` renames "The Archive" to "The Files" in the text of the About page, once.
- `set-quote.php` puts the Bukele quote on the home page and the picture of his post on the About page, once. After that both are edited in WordPress, under Pages.
- `set-source-links.php` replaces four dead source links in entries 17, 35 and 38 with working pages, once.
- `add-media.php` puts cited pictures, documents, films and posts beside the text of entries, from one JSON file per entry. Each becomes a "Cited media" block that can be edited in WordPress. Running it again for an entry replaces what it added there, with any edits made to those blocks.
- `apply-media-changes.php` removes or recaptions cited media by item id where it sits, from a file like `media-changes-20261229.json`; a dry run unless `apply` is given.
- `chapter-media/` those JSON files, for entries whose media is live.
- `media/` the prism at the top of the home page, the first poster, the picture of the Bukele post, the site icon and the layout the share picture (`public/og.png`) is made from.
- `server/` the PHP and nginx settings.

## Set up the private copy

The live site, its folder (`src-repo/dist`) and its nginx file stay untouched throughout.

1. **Check the address is free.** `inverted.m8n1ac.com` must have no nginx site and serve nothing of its own. If it serves anything, stop.
2. **Get the code** into its own checkout: branch `wordpress`, at `/var/www/reversetheinversion/wp-repo`.
3. **User and pool.** Create the system user `rti-wp` (no login shell), then install `server/php-fpm-pool.conf` as `/etc/php/8.3/fpm/pool.d/reversetheinversion.conf`. Run `php-fpm8.3 -t`, then reload PHP-FPM.
4. **Database.** Create `reversetheinversion_wp` (utf8mb4) with its own MySQL user limited to that database, on localhost.
5. **WordPress.** As `rti-wp`, in `/var/www/reversetheinversion/wordpress` (owned by `rti-wp`), with wp-cli:
   - `wp core download`, then `wp config create` with random salts and these constants: `DISALLOW_FILE_EDIT` true, `FORCE_SSL_ADMIN` true, `WP_POST_REVISIONS` 20, `DISABLE_WP_CRON` true.
   - Because the password blocks WordPress's own timer, add `/etc/cron.d/reversetheinversion-wp`: every 5 minutes, as `rti-wp`, `wp --path=/var/www/reversetheinversion/wordpress cron event run --due-now --quiet`. Scheduled posts and WordPress security updates depend on it.
   - `wp core install --url=https://inverted.m8n1ac.com --title="Reverse the Inversion" --skip-email`, with a username that is not `admin`.
   - Link the theme: `wp-content/themes/reverse-the-inversion` → `/var/www/reversetheinversion/wp-repo/wordpress/theme`, and activate it.
   - `wp eval-file /var/www/reversetheinversion/wp-repo/wordpress/import.php`, then `wp rewrite flush`.
   - `wp option update blog_public 0`. Delete the bundled plugins (Akismet, Hello Dolly) and all bundled themes but the newest.
   - Copy into the WordPress folder: `scans/`, `og.png`, `favicon.svg`, `favicon.ico`, `apple-touch-icon.png` from `wp-repo/public/`, and `og/` from the live `src-repo/dist/og/`.
6. **Passwords.** Generate the WordPress password, the database password and the preview password at random. Write the preview and WordPress logins to `/root/reversetheinversion-logins.txt` (root only, mode 600). Never print them.
7. **nginx.** The certificate for `inverted.m8n1ac.com` already exists, so issue nothing new. Install `server/nginx-limit.conf` as `/etc/nginx/conf.d/reversetheinversion-limit.conf`, `server/nginx-wordpress.conf` as `/etc/nginx/snippets/reversetheinversion-wordpress.conf` and `server/nginx-private.conf` as the site for `inverted.m8n1ac.com`. Create `/etc/nginx/.htpasswd-reversetheinversion`. Run `nginx -t`, then reload.

## Check it

Have a separate verification agent do this, fix what it finds, and check again until it is clean.

- Every address in the live site's `sitemap-0.xml` returns 200 on the private copy with the login, or leads to a page that does. Without the login, everything returns 401 or 403: pages, `wp-login.php`, `wp-json`, uploads.
- Home, an entry with a scan (21), a long entry, the blog, a post, themes, timeline, sources, search and about, in a real browser at 390, 820, 1366 and 1920 pixels wide, dark and light: no sideways scrolling, nothing clipped or overlapping.
- Signed in to the admin, as a user who has never opened the editor:
  - In a new entry, the "Entry details" box is visible under the text without opening anything, and the "Sources" and "Standard version" panels are in the Entry sidebar. Two sources, a subtitle with quotes and the years all save and show.
  - Opening and saving entry 21 keeps its 8 sources, and no block is marked invalid.
  - Upload one picture, one video, one audio file, no large samples: a few MB at most, through the Media Library. Put them in a draft blog post and a draft entry, and check that they show and play. Report the upload limit as configured.
  - A blog post can be published from the editor and appears at `/blog/`. A scheduled post publishes on time.
- Home page: the prism stands alone in the top right corner with no visible box, dark and light, and never touches the headline; "INVERSION" and the prism turn upright once, together (not with reduced motion); the three questions run down the left side from 1024 pixels up; the group bar jumps to each group. Page descriptions, share tags and `/rss.xml` carry the line "Almost everything you KNOW is a LIE". `/og.png` is the prism card, `/favicon.ico` and the icon links in the page show the two triangles. A new entry appears in the group picked for it.
- An upload without signing in is refused, and a `.php` file in uploads does not run.
- Delete every test post, entry, file and user afterwards.
- Every other site on the server answers as it did before.
- Unknown addresses such as `/about-us/` return 404. `/feed/` leads to `/rss.xml`. Search passages read as sentences. After a change to `rti_index()`, index everything again: `wp eval 'foreach (get_posts(["post_type" => ["entry", "post"], "post_status" => "any", "numberposts" => -1, "fields" => "ids"]) as $id) rti_index($id);'`

## Going live, later and only when the owner says so

1. Back up the database (`wp db export`) and the current `reversetheinversion.com` nginx file. The Astro site in `src-repo/dist` stays as the rollback.
2. `wp search-replace https://inverted.m8n1ac.com https://reversetheinversion.com --all-tables`, then `wp option update blog_public 1` and `wp rewrite flush`.
3. In the live nginx site, replace the `root` and `location` rules with the shared snippet, dropping any setting the snippet already makes. `nginx -t`, reload, check. Remove the password-protected site last, once the live one is checked.
4. Rollback: restore the saved nginx file and reload, then import the database backup so WordPress answers on the private address again.

## Sources, markers and pictures of an entry

- **Sources** are the entry's `_rti_sources` field: a list of `{title, url, kind, supports, also}`. A source's number is its place in the list, starting at 1. Only `title` is required. `kind` is `primary`, `official`, `court`, `legislative`, `research`, `book`, `journalism`, `proponent` or `reference` (when left out); `supports` is the note shown under the source; `also` lists more copies as `{title, url}`.
- **Markers** are typed in the text as the source's number in square brackets: `[3]`, or `[3][7]` for two. The page turns each into a small link to that source. A number the entry has no source for stays as typed. Never write the `<sup>` yourself.
- **Standard text**, the short view, is the `_rti_standard` field: `{intro, segments: [{part, heading, conditioned, truth: [], why, quote: {text, by} or null}]}`. It takes the same markers. Send it whole; `{}` removes it.
- **Entry details**: `rti_number` is the entry number, a whole number from 1 that no other published entry has (a taken one is refused with 409; drafts may share one). `rti_years` is one year or a range, `"1967"` or `"1917–1959"`; it places the entry on the timeline. The subtitle and topic line are `_rti_subtitle` and `_rti_topic` in `meta`, plain text up to 300 characters. All four are what the "Entry details" box edits.
- **Picture**: the featured image. It is the share picture, and is not shown on the entry's page.

All of it is edited in the Entry sidebar, or over REST by a user who can edit the entry, with an application password:

```
POST /wp-json/wp/v2/media     the file, with Content-Disposition: attachment; filename="picture.jpg"
POST /wp-json/wp/v2/entry
{
  "status": "draft",
  "title": "Title",
  "excerpt": "Summary for cards and search engines.",
  "content": "<!-- wp:paragraph {\"className\":\"entry-intro\"} -->\n<p class=\"entry-intro\">A statement [1], and another [2].</p>\n<!-- /wp:paragraph -->",
  "featured_media": 123,
  "rti_number": 99,
  "rti_years": "1917–1959",
  "meta": {
    "_rti_subtitle": "Shown under the title",
    "_rti_topic": "Small line / On cards",
    "_rti_sources": [
      {"title": "First source", "url": "https://example.com/a", "kind": "primary", "supports": "What it supports."},
      {"title": "A book with no link", "kind": "book", "supports": "Pages 10 to 12."}
    ]
  }
}
```

`_rti_sources` replaces the whole list, so to add one source, read the list, append, and send it all.

## The video blog

`/media/` lists the posts under **Videos** in WordPress. To add one: Videos, Add new video, choose the file, write the title and description, Publish. A featured image replaces the opening frame as the poster.

Files go up in 8 MB pieces, are retried when the connection drops, and carry on where they stopped when the same file is chosen again. So the server's upload limits don't apply. An upload that would leave less than 5 GB free on the disk is refused. Unfinished ones wait in `uploads/.unfinished` and are removed after a week; nginx must keep refusing addresses with a leading dot.

After first adding this to a server, run `wp rewrite flush`.

## Updating the theme

`git pull` in `wp-repo`. If `public/` changed, copy the files named in step 5 again. Text, pictures and posts are edited in WordPress, not here.

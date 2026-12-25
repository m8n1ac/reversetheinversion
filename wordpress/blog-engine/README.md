# Blog engine

Turns the archive's entries into researched, cited blog drafts that wait for approval. Modeled on the RF Supplements and Baig Medical blog engines: the same stages, a separate claims check that blocks approval, and nothing published without a person's yes.

**Topic idea → Draft → In review → Approved → Published → Retired**, or Rejected.

- The plugin (`rti-blog-engine.php`, `inc/`) adds the Blog engine screen to WordPress, keeps the stages, and shows sources and claims on the post. Posts are ordinary WordPress posts at `/blog/`.
- The worker (`worker/worker.py`) does one job at a time: finds ideas, or researches, writes and checks a draft. It runs Claude Code with the login of the user it runs as. There is no API key and no separate bill; it uses that account's plan.
- What Claude is told is in `worker/prompts/`.

How a draft is made: one Claude searches the web, the worker downloads every source, a second Claude writes from the downloads alone, and a third, which only sees the post and the downloads, checks every sentence. The worker then looks up each passage the checker relied on, word for word, in the source. Failures go back for repair up to twice. What still fails stays in Drafts for the editor.

Never put drafts, sources' text or logins in this repository: it is public.

## Install

1. Check out branch `blog-engine` at `/var/www/reversetheinversion/blog-engine-repo` (its own checkout, apart from `wp-repo`).
2. `apt-get install poppler-utils` if `pdftotext` is missing.
3. Link `wp-content/plugins/rti-blog-engine` to `blog-engine-repo/wordpress/blog-engine` and activate it with wp-cli as `rti-wp`.
4. As the user whose Claude Code login the worker uses, make `/var/lib/rti-blog` (owned by that user, mode 700). That user needs `sudo -u rti-wp wp` without a password.
5. `/etc/cron.d/reversetheinversion-blog`, with that user, their home folder and the full path of `claude` filled in:

```
PATH=/usr/local/bin:/usr/bin:/bin
HOME=/home/USER
RTI_WP="sudo -u rti-wp wp --path=/var/www/reversetheinversion/wordpress"
RTI_WORK=/var/lib/rti-blog
* * * * * USER flock -n /var/lib/rti-blog/lock python3 /var/www/reversetheinversion/blog-engine-repo/wordpress/blog-engine/worker/worker.py >> /var/lib/rti-blog/worker.log 2>&1
```

`wp rti-blog status` lists every post with its stage and what holds it back.

## Turn it off

Set the pace to Off on the Blog engine screen to stop automatic drafts. Removing the cron file stops the worker. Published posts keep showing their sources only while the plugin is active.

# BuddyTech CMS — staged migration

This branch adds a PHP 8.1+ / MySQL CMS over the existing site. No existing static
HTML, app privacy policy, portfolio, CNAME, app-ads.txt, analytics consent or
quote-worker implementation is modified. Existing article paths stay identical.
The original articles are imported byte-for-byte and remain read-only in the first
CMS version; new articles are editable. The database is the authoritative store
for new content, not GitHub. Back it up independently together with cms-media.

## Before installing

- Use the new **temporary** Hostinger site only, not another hosted site.
- Leave production DNS and GitHub Pages intact. Do not transfer the domain.
- Ask the account owner before storing any real customer data on shared hosting.
  Account owners can access the site and database and cancel service.
- Use the branch feature/database-cms. Do not merge into main before validation.
- Deploy via a one-time clone or archive; don't automatically overwrite the
  database, uploaded images or out-of-web-root configuration on redeploy.
- Set PHP 8.1+ and enable PDO MySQL, DOM, mbstring and fileinfo. HTTPS is required
  for the administrator. Verify .htaccess rewriting and response headers on
  Hostinger (including noindex on the temporary address).

## Configure secrets

On the staging site's server, create **buddytech-cms-config.php in the parent of
public_html**, NOT inside the public web root or GitHub. Restrict filesystem access.
Use the saved MySQL password and a separate strong admin password. Generate a
password hash with PHP on the server (enter password locally, never in chat).
Example shell command, run interactively:

    read -r -s -p "New admin password: " ADMIN_PASSWORD; echo
    printf '%s' "$ADMIN_PASSWORD" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
    unset ADMIN_PASSWORD

Configuration template (replace placeholders privately):

    <?php
    return [
        'database' => 'DATABASE_NAME',
        'username' => 'DATABASE_USER',
        'password' => 'DATABASE_PASSWORD',
        'admin_password_hash' => 'PASSWORD_HASH',
    ];

Do not use a real production password on staging. The stored hash is used for
admin authentication. No publicly accessible initial installer is provided.
Ensure the user's PHP process can read the file without exposing it publicly.

## Initialise (SSH/terminal, from public_html)

    php -v
    php cms/setup.php
    php cms/tests.php --database

The installer creates the schema and imports original articles. It is safe to
rerun without overwriting existing rows. The tests create temporary records in a
transaction and roll back. Keep external database connections disabled. If SSH
is unavailable, import cms/schema.sql in phpMyAdmin, then run the CLI importer
through an authorised, restricted server terminal; do not expose it via HTTP.

## Verify before any cutover

- Home, guides, gaming news, app listing, all privacy-policy URLs, demos and
  app-ads.txt work and retain the existing layout.
- Compare original article HTML and metadata; run tests above.
- Confirm /cms/admin.php requires login and HTTPS; create a draft and check it
  does not appear publicly. Schedule a test article and check it is invisible
  until its publish date. Test link and image escaping, cover upload, search,
  category filtering, pagination, sitemap and correct canonical article URLs.
- On the temporary domain, verify X-Robots-Tag noindex, nofollow on both HTML
  and assets; on the real domain after cutover, verify the header is absent.
  Verify analytics stays off on the test host (existing consent script checks
  the hostname). Do not submit the real quote form from staging.
- Verify /cms/schema.sql, /cms/setup.php, /cms/bootstrap.php and /.git/config
  are not publicly readable. Verify the private config cannot be reached.
- Test backups and rollback, SSL, mobile layout and accessibility, and verify
  the quote form's approved worker origin. Never expose the DB remotely.
- Only after approval, migrate DNS A/AAAA records in Cloudflare as specified
  by Hostinger and verify HTTPS. Preserve MX, SPF, DKIM, analytics, redirects,
  ads.txt/app-ads.txt and all URLs; keep GitHub Pages as rollback until stable.
- Existing static public pages continue to work if the DB is unavailable.
  New CMS articles return 503 during a database outage; back up the DB regularly.

## Scope

First version: single-admin CMS, MySQL article content, new draft/published/
scheduled/archived articles, body editor supporting headings, lists and safe
links, local image upload, categories, tags, search, SEO and sitemap updates.
Imported originals remain unchanged. Client enquiries still use the existing
quote flow; no real customer data is copied to the friend's hosting. Editing
legacy article HTML, role-based accounts, automated backups and richer editing
can be added after staging approval.

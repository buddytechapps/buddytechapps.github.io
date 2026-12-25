# CMS page management (review branch)

This change reconciles the manually added PHP home and shared layout from the Hostinger staging workflow with source control. The existing static HTML remains the fallback and GitHub Pages keeps serving the original static site. The shared components contain only their own markup (no duplicate body closing tags or skip links). Public routes use explicit allowlists, supporting both directory and index.html URLs.

App and service page editing is a deliberately limited first version: metadata and editable plain-text headings/paragraphs. Rich text containing links or nested tags, quote form copy, all privacy policies, scripts, navigation, and existing URLs are preserved. App cards, images, Play Store links, and status labels are still source-managed.

## Deploy to staging only

1. Back up the current Hostinger website and database. Compare the live files with this branch, including any manual edits or newly uploaded assets. Do not deploy the branch wholesale or overwrite newer content without checking.
2. Deploy the changed public files, shared templates, and CMS PHP modules together. Keep the database configuration outside public_html and do not commit credentials.
3. Apply the additive bt_page_overrides migration via schema.sql, or let the first authenticated page save create the table (requires CREATE privileges). Existing articles and login records are unchanged.
4. Sign in to the CMS. Open Manage app and service pages. Edit one staging page, verify the original URL and its shared header/footer, then restore the original. Test directory URLs and existing contact/quote form behaviour.
5. Verify tests, review file permissions and staging noindex, and resolve enquiry security before any production DNS change.

A source HTML hash prevents stale text overrides being applied after upstream markup changes. Restore original text removes the overrides and keeps the static page. The current email system and Cloudflare configuration are deliberately untouched. Enquiry persistence and secure submission tests are separate follow-up work.

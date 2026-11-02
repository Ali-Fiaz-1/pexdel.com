# PEXDEL - hosting package

This is a clean initial deployment package. It contains no accounts, passwords, access tokens, candidate CVs, private database or training records.

## What is included in this version

- White PEXDEL logo in the header over the home hero, in the menu and in dark mode; dark logo on the sticky header and light inner pages.
- Contact details pre-filled: hr@pexdel.com, +92 328 1648517, Lahore, Pakistan.
- Facebook, Instagram, Pinterest, Threads and LinkedIn links in the menu, footer and Contact page.
- Eight placeholder team lead profiles (dummy names, initials instead of photos) ready to be edited in Admin > Team.

## Folder layout

- `public_html/`: domain document root; includes assets, index.php, .htaccess and an empty uploads folder.
- `app/`: application source, beside public_html and outside public access.
- `storage/`: initially empty, private and writable by PHP; the site initializes its database here.
- `bin/sync-social.php`: scheduled social sync command.
- `docs/`: owner setup guide, team access and rollback guide, social feed setup.

## Initial deployment

1. Use PHP 8.2+ hosting with PDO SQLite, cURL, fileinfo, mbstring and OpenSSL. Enable HTTPS and URL rewriting.
2. Copy public_html contents, including .htaccess, to your domain's public folder. Keep app, storage and bin beside that folder. Do not put private storage inside public_html.
3. Give PHP write access to storage and public_html/uploads. Set upload_max_filesize to at least 6M and post_max_size to at least 8M.
4. Create storage/setup-key.txt privately with a random one-time phrase of at least 20 characters (or set the PEXDEL_SETUP_KEY environment variable).
5. Visit the company's HTTPS URL followed by /admin. Create the owner account using that setup key and a password of at least 12 characters. Remove the setup key afterward.
6. Check the contact details in Admin > Company settings (add a WhatsApp number if wanted), replace the placeholder team names and photos, review sample stories and add real vacancies. Generated workplace scenes are illustrative, not actual PEXDEL photographs.
7. Add real social credentials privately in Admin > Social connections. Use your Meta app's supported API version, then Sync now and verify the live responses.
8. Add a scheduled task, normally every 15 minutes: php /absolute/path/to/bin/sync-social.php
9. Test the public pages, a contact inquiry and an authorized test job application on the hosted domain.
10. Add your team in Admin > Users & access (see docs/PEXDEL-ACCESS-AND-ROLLBACK.md).

## Updating an existing installation

Back up storage and public_html/uploads first. Copy only app/, bin/ and public_html/ (except uploads). Preserve the existing private database, encryption key, CVs, sessions and uploads. This clean package is not a data backup.
An existing database keeps its own content: set the contact details and team profiles in the admin panel, because the pre-filled values only apply to a brand-new install.

## Current limits

Team access: super admins add admins in Admin > Users & access (see docs/PEXDEL-ACCESS-AND-ROLLBACK.md). New applications and messages are emailed to HR and applicants get an automatic confirmation; check delivery with Company settings > Send test email. Live social connections and hosting are pending owner configuration.

## Run locally

PHP 8.2+ with the pdo_sqlite extension. From this folder:

```bash
php -S localhost:8080 -t public_html dev-router.php
```

Open http://localhost:8080. The SQLite database is created in `storage/` on first visit.
For the admin area, create `storage/setup-key.txt` with a phrase of 20+ characters, open
`/admin` and create the owner account with that key.

`dev-router.php` copies what `public_html/.htaccess` does on Apache, for PHP's built-in server only.

Private runtime data (`storage/*.sqlite`, sessions, CVs, uploads, setup key) is git-ignored.

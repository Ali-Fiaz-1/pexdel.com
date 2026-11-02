# PEXDEL: owner and admin guide

## Start here
- Website: https://darkslategrey-wren-549233.hostingersite.com/
- Admin: add `/admin` to the website address and sign in with your email or username.
- Team access, password resets and rollback: [PEXDEL-ACCESS-AND-ROLLBACK.md](./PEXDEL-ACCESS-AND-ROLLBACK.md).
- The workplace photos are AI-generated previews, not real PEXDEL staff or offices. Replace them with approved photos when available.

## Company settings
- Contact email, careers email, phone, WhatsApp, address and social links (shown in the footer, menu and Contact page).
- **Email alerts**: HR is emailed for every new application and contact message, and applicants get an automatic confirmation. Use **Send test email** to check delivery. For best delivery, set a sender address created on the domain in Hostinger (e.g. `no-reply@pexdel.com`).
- **Your account**: your name, username, email and password.

## Photos
1. **Photo library → Add a photo**: JPG, PNG or WebP, under 5 MB, with a caption and short description.
2. Choose the page and section: Hero (main image), Photo gallery, Events or Team photo wall, Extra page photos, **Feature photo** (Home/Career) or **Scrolling strip** (Home/About us).
3. Choose **Library only** to use a photo as a story or team cover later.
4. **Edit** moves a photo; **Archive** hides it (restore it from Archived items).

## Stories and events
**Life & events → Add new**: title, category, date, location, summary, full story and a library photo. Untick **sample** for real updates. Tick **Published** to show it; leave it unticked to save a draft.

## Jobs and applications
1. **Job openings → Add new**: title, department, location, job type, description, responsibilities, requirements and an optional closing date.
2. Choose **Open for applications**, untick **sample**, tick **Published**. The job appears on Career with an **Apply now** button, share buttons, and Google for Jobs data.
3. Applications arrive in **Applications**, with details, cover letter, CV and documents (private downloads). Use search, the job/status filters and **Export CSV**. Update each applicant's status as you review.
4. Set the job to **Closed** when hiring ends; the Apply button disappears.
5. Sample jobs are shown only while no real job is published.

## Team and pages
- **Team**: edit each profile's name, role, biography and photo; untick **sample** when it's real. Profiles without a photo show initials.
- **Pages**: edit the headings and text of every page, including the **Privacy policy**.
- **Page sections**: add text-and-photo blocks, galleries or call-to-action blocks to any page.

## Instagram and Facebook feed
Enter the account IDs and tokens in **Social connections**, then **Sync now**. Full steps: [PEXDEL-SOCIAL-SETUP.md](./PEXDEL-SOCIAL-SETUP.md). Until connected, the social cards are previews.

## Hosting checklist
- PHP 8.2+ with PDO SQLite, cURL, fileinfo, mbstring, OpenSSL; HTTPS on.
- `public/` contents go in `public_html/`; `app/`, `storage/` and `bin/` sit beside it (never inside).
- PHP must be able to write to `storage/` and `public_html/uploads/`.
- First admin on a new server: create `storage/setup-key.txt` with a random phrase (20+ characters), enter it at `/admin`, then delete the file.
- Optional cron every 15 minutes for the social feed: `php /absolute/path/to/bin/sync-social.php`.
- Back up `storage/` and `public_html/uploads/`; keep them during code updates.

# PEXDEL: team access and rollback guide

## Part 1: Giving your team access

### Who can do what

| | Super admin | Admin |
|---|---|---|
| Pages, photos, stories, jobs, team, sections | Yes | Yes |
| Applications, CVs, messages, CSV export | Yes | Yes |
| Social connections, company settings | Yes | Yes |
| Own profile and password | Yes | Yes |
| **Users & access** (add people, reset passwords, disable, delete) | Yes | No |
| **Activity log** (who did what, when) | Yes | No |

Super admins: development@systematicitsolutions.com and hr@pexdel.com.

### Add a person
1. Sign in at **/admin** as a super admin.
2. Open **Users & access** in the left menu.
3. Under **Add a person**, enter their full name, a username (e.g. `sana.hr`), their email and a password (12+ characters, letters and numbers).
4. Choose the access level: **Admin** (everything except Users & access and the Activity log) or **Super admin** (full access).
5. Click **Add person**, then send them the website address, their username or email, and the password privately (not in a group chat).

They sign in at **/admin** with either their email or their username. They can change their own name, username, email and password under **Company settings → Your account**.

### Reset someone's password
People cannot reset their own password from the login page. The **Forgot password?** link tells them to ask a super admin.
1. **Users & access**, find the person, type a new password in **New password**, click **Reset password**.
2. They are signed out on every device immediately. Share the new password privately.

### Remove access
- **Disable**: they are signed out and cannot sign in. Use **Enable** to restore access. Good for leave or a temporary block.
- **Delete**: removes the account permanently. Their past actions stay in the Activity log.
- The site always keeps at least one active super admin, and you cannot disable, delete or demote yourself.

### See who is working
- **Users & access** shows each person's last sign-in time.
- **Activity log** lists sign-ins, failed sign-in attempts, edits, uploads, CV downloads, status changes, exports and account changes. Filter by person, or search (e.g. "password", "CV", a job title).

## Part 2: Rollback

### Undo a content change
- Archived stories, jobs, team profiles, sections and photos are kept: open the list, click **Archived items**, then **Restore**.
- Text edits overwrite the previous wording (no version history), so copy important text before big edits.

### Roll back a code update (Hostinger)
Before every update, a backup folder is created next to `public_html`:

```
domains/darkslategrey-wren-549233.hostingersite.com/
├─ app/                      ← live code
├─ public_html/              ← live public files
├─ storage/                  ← live database, CVs, keys (never delete)
├─ _backup-20261030/         ← Hostinger's original placeholder page
├─ _backup-YYYYMMDD-HHMMSS/  ← one folder per update: app/, site.css, site.js, .htaccess, pexdel.sqlite
```

To return to the version before an update:
1. hPanel → **Websites → Manage → File manager** and open the domain folder.
2. Open the newest `_backup-…` folder from **before** the update you want to undo.
3. Copy its `app` folder over the live `app` folder (replace all files).
4. Copy `site.css` into `public_html/assets/css/`, `site.js` into `public_html/assets/js/`, and `.htaccess` into `public_html/`.
5. Reload the website. Content, applications and accounts are untouched, because the database is not replaced.

Or ask your developer (or Claude, through the SSH key) to run the rollback. It takes about a minute.

### Restore the database (last resort)
Only if data was damaged. This **loses everything saved after the backup** (new applications, messages, edits, accounts).
1. Download the current `storage/pexdel.sqlite` first, as a safety copy.
2. Copy `pexdel.sqlite` from the chosen `_backup-…` folder into `storage/`, replacing the live file. Also delete `storage/pexdel.sqlite-wal` and `storage/pexdel.sqlite-shm` if present.

### Hostinger's own backups
hPanel → **Websites → Manage → Files → Backups** keeps Hostinger's automatic backups (daily or weekly, depending on the plan). You can restore files or the whole site from there.

### Local copies
The project folder on the development computer keeps every hosting package (`pexdel-hosting-package-YYYYMMDD.zip`). Any of them can be re-uploaded in place of `app/` and `public_html/` (keep `storage/` and `public_html/uploads/`).

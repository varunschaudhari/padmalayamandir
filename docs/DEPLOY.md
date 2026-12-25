# Deploying the Padmalaya site

This guide puts the site that runs on your computer onto a web host: first as a password-protected **staging** site for the temple trust to review, later as the live site.

## What the host needs

- PHP 8.1 or newer, with at least 256 MB of memory for PHP (512 MB is better; WooCommerce is heavy).
- MySQL 5.7+ or MariaDB 10.3+.
- HTTPS on the address you will use. Most hosts give a free certificate; turn it on before deploying.
- **WordPress already installed** on that address, using the host's one-click installer. Any username and password will do, because the deploy replaces them.
- SSH access, ideally. Many hosts offer it in the panel (on Hostinger, it's under *Advanced → SSH Access*). If yours doesn't, use the manual route below.

## Route 1: with SSH (recommended)

1. On your computer, run `bash scripts/deploy.sh` once. It creates `.env.deploy`.
2. Fill in `.env.deploy`: the site address, SSH details, the WordPress folder on the host and your email. Leave the passwords empty to have strong ones generated.
3. Run `bash scripts/deploy.sh` again. It will:
   1. Build a bundle from your local site (see "What's in a bundle").
   2. Upload it, and back up the host's current database to `~/padmalaya-backups/`.
   3. Install the code, plugins, photos and Marathi files, and import the database.
   4. Set the admin email and password, and a **preview password**.
   5. Check that the site answers.
4. **Save the passwords it prints.** They are shown once and not stored anywhere.
   - **Admin:** user `admin`, at `https://your-site/wp-admin`.
   - **Preview password:** give this to the temple trust.

## Route 2: without SSH (file manager and phpMyAdmin)

1. On your computer, run `bash scripts/package.sh https://your-site.example`. This creates `dist/padmalaya-<date>.tar.gz`.
2. In the host's file manager, upload the bundle to a folder **outside** `public_html` and extract it.
3. In phpMyAdmin:
   1. **Export** the current database as a backup.
   2. **Import** the bundle's `database.sql`.
4. Edit `public_html/wp-config.php`:
   - Make the table prefix line read `$table_prefix = 'wp_';`
   - Add `define( 'WP_ENVIRONMENT_TYPE', 'staging' );` above the line that says "That's all, stop editing".
5. Copy the bundle's `wp-content` folders into `public_html/wp-content`, replacing what's there: `themes/padmalaya`, the four plugins, `uploads` and `languages`.
6. Set your admin password. In phpMyAdmin, run the query below with your own password and email. WordPress upgrades the MD5 hash to a secure one the first time you log in.
   ```sql
   UPDATE wp_users SET user_pass = MD5('choose-a-strong-password'), user_email = 'you@example.com' WHERE user_login = 'admin';
   ```
7. Log in at `/wp-admin` and finish setting up:
   - Set your email under *Settings → General*.
   - Set a **preview password** under *Padmalaya → Darshan Timings*.
8. Delete `database.sql` and the bundle folder from the host.

## What's in a bundle

| Part | Contents |
|---|---|
| Code | The theme and `padmalaya-core`, exactly as in the last git commit. Uncommitted changes are left out, and the script warns you. |
| Plugins | WooCommerce, Razorpay and TranslatePress, in the same versions you tested locally. |
| Media and languages | `uploads` (photos) and WordPress's Marathi language pack. |
| `database.sql` | A cleaned copy of the local database. See below. |

What happens to the database copy (your local site is not changed):

- **Removed:**
  - test orders and test staff accounts
  - sessions and order statistics
  - any devotee details TranslatePress had recorded
- **Set:** search engines off and the demo banner on.
- **Rewritten:** every address, to the one you gave.

## On the staging site

- **The password page:** visitors see a bilingual page asking for the preview password, and it is remembered for 30 days. You never see it while logged in. To change or remove the password, go to *Padmalaya → Darshan Timings*.
- **What stays reachable without the password:** the login page, the REST API, the calendar feed and Razorpay's payment callbacks. Payments therefore work behind the password.
- **Payments:** the "Test payment" option exists only on local copies, so staging has no test payments. To try the payment flow, enter Razorpay **test** keys under *WooCommerce → Settings → Payments → Razorpay*.
- **Emails:** they are sent from `noreply@your-domain`. If they land in spam, set up the host's email service or an SMTP plugin.
- **Host plugins:** the host's own plugins (cache, security) are switched off by the import. Turn on the ones you want again.
- **Page cache:** if the host has one (LiteSpeed and others), purge it after each deploy.
- **Sign-in captcha:** LiteSpeed hosts can put a "Bot Verification" captcha in front of `wp-login.php` after a few sign-ins from one network. The site turns it off with this block in its `.htaccess`, just after cPanel's own block, and the padmalaya-core plugin pauses sign-in for 15 minutes after 8 failed attempts instead (`includes/login-guard.php`). Add the block again on every new host or domain:

  ```apache
  # BEGIN Padmalaya sign-in
  <IfModule LiteSpeed>
  WordPressProtect off
  </IfModule>
  # END Padmalaya sign-in
  ```

## Updating staging later

| What you want | How |
|---|---|
| **Code changes only** (theme or plugin) | Set `CODE_ONLY=1` in `.env.deploy` and run `bash scripts/deploy.sh`. Only `themes/padmalaya` and `plugins/padmalaya-core` are replaced; the host's database and uploads are kept. |
| **A full redeploy** | Run `bash scripts/deploy.sh` with `CODE_ONLY=0`. **This replaces the host's database**, so any content the trust has edited there is lost. Use it only before the trust starts editing. |

Once trust staff are editing content on the host, the host is the master copy. From then on, deploy code only.

## Going live (after the trust approves)

1. **Payments:** the trust opens its own Razorpay account. Enter its **live** keys under *WooCommerce → Settings → Payments → Razorpay*.
2. **Demo mode:** turn it off under *Padmalaya → Darshan Timings*, and turn off the preview password there too.
3. **Search engines:** allow them under *Settings → Reading* (untick "Discourage search engines").
4. **Environment:** in `wp-config.php`, change `WP_ENVIRONMENT_TYPE` to `production`.
5. **Admin account:** create a personal administrator for each person who manages the site, then remove or rename the shared `admin` account.

## Rolling back

Every deploy saves the previous database in `~/padmalaya-backups/` on the host (or wherever `--backup-dir` points). To restore one:

```bash
wp db import ~/padmalaya-backups/before-padmalaya-<date>.sql
```

Without SSH, import the backup file in phpMyAdmin instead.

## Rehearsing on your computer

```bash
bash scripts/test-deploy.sh
```

This builds a bundle and installs it into a throwaway "host" on your computer: a fresh WordPress at http://localhost:8090, on MariaDB 10.11, with a different table prefix and no WP-CLI. It then checks the result. To remove the test host afterwards, run `bash scripts/test-deploy.sh --down`.

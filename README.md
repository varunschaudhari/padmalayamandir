# Shri Kshetra Padmalaya website

WordPress site for Shri Kshetra Padmalaya, the swayambhu Ganesh temple near Erandol, Jalgaon. It is being built as a proposal to the temple trust, so **demo mode stays on until the trust approves the site**.

## Run it locally

You need Docker Desktop and Git Bash.

```bash
bash scripts/setup.sh
```

- Site: http://localhost:8080
- Admin: http://localhost:8080/wp-admin (user `admin`; the password is `WP_ADMIN_PASSWORD` in `.env`, created on the first run)

Running `setup.sh` again is safe. It re-applies settings and seed data, but never overwrites pages that staff have edited. To stop the site, run `docker compose stop`. To wipe it and start fresh, run `docker compose down -v`.

## What's where

| Path | What it is |
|---|---|
| `wp-content/themes/padmalaya/` | Custom block theme. Design tokens live in `theme.json`, components in `assets/css/theme.css`, and home page sections in `patterns/`. |
| `wp-content/plugins/padmalaya-core/` | Temple data: darshan and aarti timings, the festival calendar, and the blocks and shortcodes that display them. |
| `scripts/setup.sh`, `provision.sh`, `seed.php` | Local install and seeding. |
| `scripts/data/festivals.json` | The 2026–27 Sankashti and festival calendar, with Jalgaon moonrise times. |

The theme handles presentation and the plugin handles data, so the trust's data survives a future redesign.

### Blocks and shortcodes (from padmalaya-core)

| Block | Shortcode | Shows |
|---|---|---|
| `padmalaya/status` | `[padmalaya_status]` | Open now or closed, in IST |
| `padmalaya/today` | `[padmalaya_today]` | Darshan today, next aarti, next Sankashti (flagged if it is an Angarki) |
| `padmalaya/timings` | `[padmalaya_timings]` | Full darshan hours and aarti table |
| `padmalaya/festivals` | `[padmalaya_festivals count="4" kind="sankashti"]` | Upcoming festivals |

Time-dependent text is rendered on the server and re-checked in the browser by `live.js`, so it stays correct behind a page cache.

### What trust staff edit

- Under **Padmalaya → Darshan Timings**: opening hours, aartis, a note for devotees, and the demo mode switch. Editors can use this screen, not only administrators.
- Under **Padmalaya → Festivals**: one entry per Sankashti or utsav, with its date, type and moonrise time. A Sankashti that falls on a Tuesday is marked Angarki automatically.
- **Pages, News and the Site Editor**: everything else.

## Before going live

- [ ] The trust reviews the history text in `patterns/about.php` and `patterns/hero.php`. It is drawn from jalgaon.gov.in and press features.
- [ ] The trust confirms darshan and aarti timings. Only the 7:30 PM closing time is sourced; the rest are placeholders.
- [ ] The trust confirms which panchang it follows. For 24 Feb 2027, most Marathi panchangs give Wednesday the 24th; some give Tuesday the 23rd, which would make it an Angarki.
- [ ] Replace the placeholder illustrations in `assets/images/` with real photos.
- [ ] Get the trust's registered name, registration number, contact details and 80G status.
- [ ] Switch payments to live mode with the trust's own Razorpay account.
- [ ] Turn demo mode off under **Padmalaya → Darshan Timings**, and set *Settings → Reading → Search engine visibility* to allow indexing.

## Credits

Fonts are Mukta and Tiro Devanagari Marathi, both under the SIL Open Font License and self-hosted in `assets/fonts/`. The plane icon is from Lucide (ISC licence).

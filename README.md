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
| `scripts/data/seva.json` | Example poojas: names, prices, days, daily limits. |
| `docker/php.ini` | Local PHP limits: 512 MB memory (WooCommerce's first install needs more than 128 MB) and 32 MB uploads. |

The theme handles presentation and the plugin handles data, so the trust's data survives a future redesign.

### Blocks and shortcodes (from padmalaya-core)

| Block | Shortcode | Shows |
|---|---|---|
| `padmalaya/status` | `[padmalaya_status]` | Open now or closed, in IST |
| `padmalaya/today` | `[padmalaya_today]` | Darshan today, next aarti, next Sankashti (flagged if it is an Angarki) |
| `padmalaya/timings` | `[padmalaya_timings]` | Full darshan hours and aarti table |
| `padmalaya/festivals` | `[padmalaya_festivals count="4" kind="sankashti"]` | Upcoming festivals |

Time-dependent text is rendered on the server and re-checked in the browser by `live.js`, so it stays correct behind a page cache.

## Donations and pooja bookings

These use WooCommerce with the official Razorpay plugin. `setup.sh` installs both.

- **/donate/**: preset amounts (₹101, ₹251, ₹501 and more) or any amount, a purpose, and an optional "in the name of". The devotee goes straight to checkout.
- **/book-pooja/**: one card per pooja with a booking form: date, name(s) for the sankalp, gotra, occasion, and whether they will attend.
  - Some poojas can be booked only on a Sankashti; their dates come from the festival calendar.
  - Each pooja can have a daily limit. Once the limit is reached, further bookings for that day are refused.
- **Checkout**: asks only for name, mobile number, email and town. It has no address fields, shipping, coupons or tax.
- **After payment**: the devotee sees their receipt number.
  - Donation-only orders are marked *completed* straight away.
  - Pooja orders stay *processing* until the pooja is performed.

### Payments

- **Razorpay**:
  1. Put **test** keys (`rzp_test_…`) in `.env` as `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET`.
  2. Run `bash scripts/setup.sh` again.

  Without keys, Razorpay stays switched off.
- **Test payment**: a gateway that marks the order paid without taking money, so the whole flow can be tried before keys exist. It is only registered when `WP_ENVIRONMENT_TYPE` is `local` or `development`, so it can never appear on the hosted site.

### Blocks (from padmalaya-core)

| Block | Shortcode | Shows |
|---|---|---|
| `padmalaya/donate-form` | `[padmalaya_donate_form]` | The donation form |
| `padmalaya/pooja-list` | `[padmalaya_pooja_list]` | All bookable poojas with their booking forms |

## What trust staff edit

| Where | What | Who |
|---|---|---|
| Padmalaya → Darshan Timings | Opening hours, aartis, a note for devotees, demo mode switch | Editor, Administrator |
| Padmalaya → Festivals | One entry per Sankashti or utsav: date, type, moonrise. A Sankashti on a Tuesday is marked Angarki automatically. | Editor, Administrator |
| Padmalaya → Pooja Bookings | The day's list for the priests: the next 7 days at a glance, *Mark done*, print, CSV | Pooja Desk, Accountant, Administrator |
| Padmalaya → Donations | By date range, totals by purpose, CSV for the accounts | Accountant, Administrator |
| Padmalaya → Seva Settings | Suggested amounts, donation purposes, minimum amount | Editor, Administrator |
| Products | Each pooja's name, price, description, and the *Padmalaya seva* box (Marathi name, which days, daily limit) | Administrator |
| WooCommerce → Orders | Full order details and refunds | Accountant, Administrator |
| Pages, News, Site Editor | Everything else | Editor, Administrator |

Staff roles are created by the plugin. **Temple Accountant** and **Pooja Desk** see only their own screens; use the core **Editor** role for content staff. CSV files include a byte-order mark so Excel shows Marathi text correctly.

## Before going live

- [ ] The trust reviews the history text in `patterns/about.php` and `patterns/hero.php`. It is drawn from jalgaon.gov.in and press features.
- [ ] The trust confirms darshan and aarti timings. Only the 7:30 PM closing time is sourced; the rest are placeholders.
- [ ] The trust confirms which panchang it follows. For 24 Feb 2027, most Marathi panchangs give Wednesday the 24th; some give Tuesday the 23rd, which would make it an Angarki.
- [ ] Replace the placeholder illustrations in `assets/images/` with real photos.
- [ ] Get the trust's registered name, registration number, contact details and 80G status.
- [ ] The trust confirms the poojas, prices, daily limits and donation purposes. The seeded ones in `scripts/data/seva.json` are examples.
- [ ] The trust opens its own Razorpay account (KYC in the trust's name and bank account). Switch from test keys to live keys only after the trust approves the site.
- [ ] If the trust has 80G registration, add PAN collection and 80G receipts (Phase 2).
- [ ] Turn demo mode off under **Padmalaya → Darshan Timings**, and set *Settings → Reading → Search engine visibility* to allow indexing.

## Credits

Fonts are Mukta and Tiro Devanagari Marathi, both under the SIL Open Font License and self-hosted in `assets/fonts/`. The plane icon is from Lucide (ISC licence).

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
| `scripts/data/pages/*.html` | Starting content (block markup) for the History, Plan Your Visit and Live Darshan pages. Seeded once; after that, staff edit the pages in WordPress. |
| `scripts/data/translations-mr.json` | Marathi for database content, seeded into TranslatePress. |
| `scripts/i18n.sh` | Rebuilds the `.pot`, `.po`, `.mo` and `.l10n.php` translation files after string changes. |
| `wp-content/themes/padmalaya/assets/images/photos/` | Temple photos and `CREDITS.md` (source, author, licence for each). `setup.sh` also imports them into the Media Library and the Gallery page. |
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

## Donations, pooja bookings and prasad

These use WooCommerce with the official Razorpay plugin. `setup.sh` installs both.

- **/donate/**: preset amounts (₹101, ₹251, ₹501 and more) or any amount, a purpose, and an optional "in the name of". The devotee goes straight to checkout.
- **/book-pooja/**: one card per pooja with a booking form: date, name(s) for the sankalp, gotra, occasion, and whether they will attend.
  - Some poojas can be booked only on a Sankashti; their dates come from the festival calendar.
  - Each pooja can have a daily limit. Once the limit is reached, further bookings for that day are refused.
- **/prasad/**: prasad items with a quantity for each. The devotee chooses how to receive them:
  - **Collect at the temple** on a day they pick, from tomorrow up to 30 days ahead. They show the receipt number at the prasad counter.
  - **By post** anywhere in India, for a flat delivery charge per order (₹100 by default). Items made fresh, such as ukadiche modak, can only be collected. Staff can switch postal delivery off.
- **Checkout**: asks only for name, mobile number, email and town. The delivery address appears only for prasad sent by post. There is no shipping set-up, coupons or tax.
- **After payment**: the devotee sees their receipt number.
  - Donation-only orders are marked *completed* straight away.
  - Pooja orders stay *processing* until the pooja is performed.
  - Prasad orders stay *processing* until staff mark them handed over or posted, which completes the order and emails the devotee.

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
| `padmalaya/prasad-form` | `[padmalaya_prasad_form]` | The prasad order form |
| `padmalaya/volunteer-form` | `[padmalaya_volunteer_form]` | The volunteer signup form |

## Volunteers

**/volunteer/** lets devotees offer their seva. They choose how they would like to help (darshan queues, annadan, upkeep, parking, first aid, office work, bhajan) and when they can come, and agree to be contacted. A signup from the same mobile number updates the earlier one instead of adding a duplicate. Each signup is emailed to the site's admin address and listed under **Padmalaya → Volunteers**, where the office records a status and a note. Volunteers are stored privately and never appear on the public site. Bots are kept out by a hidden honeypot field and a limit of 5 signups an hour from one address.

## Inner pages

| Page | What's on it |
|---|---|
| **History** (`/history/`) | The name, the two swayambhu idols, three legends (Sahasrarjuna, Shesha, Bhima and Bakasura), the restoration by Govind Maharaj, the great bell, and festivals. Ends with a note that the trust will review it. |
| **Plan Your Visit** (`/visit/`) | Darshan timings (live from the settings), how to get here with the map, when to visit, what to see, temple etiquette, where to stay, and a short FAQ. |
| **Live Darshan** (`/live-darshan/`) | The YouTube player, the daily aarti times, and the next Sankashti and festival dates. |
| **Darshan & Aarti** (`/darshan/`) | Today's darshan status and next aarti (live), the aarti table, Sankashti days with the next three dates, the *Sukhakarta Dukhaharta* aarti text, and links to live darshan and pooja booking. |
| **Festival Calendar** (`/festivals/`) | A highlighted card for the next Angarki Chaturthi, dates grouped by month with All / Sankashti / Festivals filters, "add to your phone" links, and background on Sankashti, Angarki and the temple's festivals. |

All three are ordinary pages made of blocks, so staff can edit them in WordPress. Running `setup.sh` again only replaces a page's content if nobody has edited that page since it was seeded.

**Sources and wording.** The History text follows the research done for this site: mainly the Jalgaon district administration's page and press features. Legends are presented as tradition, and uncertain details are worded cautiously ("said to", "according to"). The "2½ Ganesh peeth" claim is left out because sources disagree. Erandol's "Pandav Wada" is not mentioned because it is the subject of a court case.

### Calendar feed

The festival calendar is also published as a calendar feed, so devotees can see Sankashti dates and moonrise times in their phone's calendar.

| Feed | URL |
|---|---|
| All dates (subscribe) | `/?padmalaya_ics=1&lang=en` or `&lang=mr` |
| One date (download) | the same, plus `&event=<festival ID>` |

- The calendar page links to the feed for Google Calendar, Apple Calendar and as a download.
- Subscribed calendars refresh daily, so dates staff add under **Padmalaya → Festivals** appear on devotees' phones automatically.
- Google Calendar can only subscribe once the site is on a public address.

### Live darshan

- **Until the temple has a YouTube channel,** the player shows a "coming soon" panel with the next Sankashti date.
- **To switch it on,** enter the channel ID under **Padmalaya → Darshan Timings**. The ID starts with `UC`; signed in to the temple's channel, it's at youtube.com/account_advanced. You can also paste the channel URL.
- **What it plays:** whatever the channel is streaming live. To show one particular stream or recording instead, paste its link in the "specific video" field.
- **Loading:** YouTube loads only when the visitor taps **Watch live darshan**, which saves mobile data.

## Marathi and English

English is at `/` and Marathi at `/mr/` (for example http://localhost:8080/mr/donate/). The **English | मराठी** switch in the top bar keeps the visitor on the same page. TranslatePress (free) handles the switching, and `setup.sh` installs and configures it.

| What | Where its Marathi lives | How to change it |
|---|---|---|
| Theme and plugin text (headings, buttons, forms, errors, status lines) | `wp-content/themes/padmalaya/languages/mr.po`, `wp-content/plugins/padmalaya-core/languages/padmalaya-core-mr.po` | Edit the `.po` file (Poedit works well), then run `bash scripts/i18n.sh` |
| WooCommerce checkout and receipt text (WooCommerce has no Marathi pack) | `wp-content/plugins/padmalaya-core/languages/woocommerce-mr.php` | Edit the file. `woocommerce-en.php` replaces shop wording in English ("Product" → "Offering") |
| Content staff write: pages, festival names, poojas, aarti names, donation purposes | TranslatePress dictionary, seeded from `scripts/data/translations-mr.json` | Staff click **Translate Site** in the admin bar and edit on the page |
| Day and month names | WordPress's Marathi language pack | Nothing to do |

Notes:
- When you add or change a translatable string in PHP, run `bash scripts/i18n.sh`, fill in the new empty `msgstr` lines, and run it again.
- **Bilingual labels** such as "सेवा · Seva" show only the Marathi half on Marathi pages. Text that is already Marathi (mantras, the logo) is marked `data-no-translation` so TranslatePress leaves it alone.
- On Marathi pages, pooja names come from each product's *Name in Marathi* field.
- **Digits:** Marathi pages use Western digits (5:00 AM, ₹501), as most Marathi websites do. This also keeps the live countdown working.

## What trust staff edit

| Where | What | Who |
|---|---|---|
| Padmalaya → Darshan Timings | Opening hours, aartis, a note for devotees, the live darshan YouTube channel, demo mode switch | Editor, Administrator |
| Padmalaya → Festivals | One entry per Sankashti or utsav: date, type, moonrise. A Sankashti on a Tuesday is marked Angarki automatically. | Editor, Administrator |
| Padmalaya → Pooja Bookings | The day's list for the priests: the next 7 days at a glance, *Mark done*, print, CSV | Pooja Desk, Accountant, Administrator |
| Padmalaya → Donations | By date range, totals by purpose, CSV for the accounts | Accountant, Administrator |
| Padmalaya → Prasad Orders | What to prepare and hand over each day (with item totals for the kitchen), parcels to post with a tracking number, print | Prasad Counter, Accountant, Administrator |
| Padmalaya → Volunteers | Signups by status and kind of seva, status and office note, CSV | Editor, Administrator |
| Padmalaya → Seva Settings | Suggested amounts, donation purposes, minimum amount; prasad by post on or off, delivery charge, days to post | Editor, Administrator |
| Products | Each pooja's or prasad item's name, price and description, and the *Padmalaya seva* box (Marathi name; for poojas which days and the daily limit; for prasad whether it can be posted). Mark an item *Out of stock* to pause it. | Administrator |
| WooCommerce → Orders | Full order details and refunds | Accountant, Administrator |
| Pages, News, Site Editor | Everything else | Editor, Administrator |

The temple office has its own look (`includes/admin-ui.php`, `assets/admin.css`). It has:

- A **Padmalaya colour scheme**: maroon menu, saffron highlights and gold accents. It is compiled from WordPress's own scheme sources into `assets/admin-colors.css` and set for every account. Anyone can pick another under *Profile*.
- **Padmalaya screens** with a header band (titles in Marathi and English), summary tiles and day pickers.
- A **"Today at Padmalaya" card** on the dashboard: today's poojas and prasad, parcels to post, this month's donations, new volunteers and the next Sankashti.
- A **branded sign-in page**.

Staff roles are created by the plugin. **Temple Accountant**, **Pooja Desk** and **Prasad Counter** see only their own screens; use the core **Editor** role for content staff, who also look after volunteers. CSV files include a byte-order mark so Excel shows Marathi text correctly.

## Android app

`app/` is a Flutter app for devotees and the temple office, built on GitHub Actions; see [app/README.md](app/README.md). It reads and writes through the site's REST API (`/wp-json/padmalaya/v1`, in `includes/api.php`), so the app and the website always show the same timings, festivals, poojas, prasad and bookings. Devotees can order prasad and sign up as volunteers in the app too, and the temple office gets the prasad counter and volunteer lists there. Staff sign in with their website account, and the app receives an application password that is deleted when they sign out. Payments in the app use the website's Razorpay keys.

## Putting it on a server

`scripts/package.sh <site URL>` builds one bundle from the local site, with test orders, devotees' details and staff accounts removed. `scripts/deploy.sh` copies it to a host over SSH and installs it behind a preview password. To rehearse on a throwaway host first, run `scripts/test-deploy.sh`. Hosts without SSH, the manual route, updates and rollback are covered in [docs/DEPLOY.md](docs/DEPLOY.md).

## Before going live

- [ ] The trust reviews the history text in `patterns/about.php` and `patterns/hero.php`. It is drawn from jalgaon.gov.in and press features.
- [ ] The trust confirms darshan and aarti timings. Only the 7:30 PM closing time is sourced; the rest are placeholders.
- [ ] The trust reviews the History and Plan Your Visit pages: legends, restoration details, the bell, temple etiquette, and the distances and travel times.
- [ ] The trust checks the *Sukhakarta Dukhaharta* text on the Darshan page against the version sung at Padmalaya.
- [ ] The trust sets up a YouTube channel for live darshan and enters its ID under **Padmalaya → Darshan Timings**.
- [ ] The trust confirms which panchang it follows. For 24 Feb 2027, most Marathi panchangs give Wednesday the 24th; some give Tuesday the 23rd, which would make it an Angarki.
- [ ] Add the trust's own photos (idols, lotus pond, bell, festivals). The two photos in use are openly licensed shots of the shikhara from Wikimedia Commons; see `assets/images/photos/CREDITS.md`. CC BY-SA requires the on-image credits, so keep them for as long as these photos are used.
- [ ] Get the trust's registered name, registration number, contact details and 80G status.
- [ ] The trust reviews the Privacy Policy page (`scripts/data/pages/privacy-policy.html`) and gives a phone or email for data requests. The page is also the app's privacy policy on Google Play (see `app/store/README.md`).
- [ ] A native Marathi speaker from the trust reviews the Marathi text: the two `.po` files, `woocommerce-mr.php` and `translations-mr.json`. The Marathi spelling of "Mukhpat" also needs confirming; it is left out of the Marathi address for now.
- [ ] The trust confirms the poojas, prices, daily limits and donation purposes. The seeded ones in `scripts/data/seva.json` are examples.
- [ ] The trust confirms the prasad items, prices, which can be posted, the delivery charge, and where the prasad counter is. The seeded prasad is an example too.
- [ ] Set the site's admin email (*Settings → General*) to the temple office's address: new volunteer signups are emailed there.
- [ ] The trust opens its own Razorpay account (KYC in the trust's name and bank account). Switch from test keys to live keys only after the trust approves the site.
- [ ] If the trust has 80G registration, add PAN collection and 80G receipts (Phase 2).
- [ ] Replace the home page mantra, `assets/audio/mantra.mp3`. It is a placeholder of unknown origin, so it must not go public. Use the trust's own recording, or a licensed one such as [*Om Gam Ganapataye* by SergeQuadrado](https://pixabay.com/music/meditationspiritual-om-gam-ganapataye-300574/) (Pixabay Content License, free to use, no credit needed).
- [ ] Turn demo mode off under **Padmalaya → Darshan Timings**, and set *Settings → Reading → Search engine visibility* to allow indexing.

## Credits

Fonts are Mukta and Tiro Devanagari Marathi, both under the SIL Open Font License and self-hosted in `assets/fonts/`. The plane icon is from Lucide (ISC licence). The Ganesh-in-a-lotus logo (`assets/images/logo-ganesh.svg`) and the favicons made from it were drawn for this site.

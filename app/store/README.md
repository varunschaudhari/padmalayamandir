# Google Play: Shri Kshetra Padmalaya

The app is published from the **Ashaparth AI** Google Play developer account on
behalf of Shri Kshetra Padmalaya Devasthan, which approved it in December 2026
(the same arrangement as the Shri Mangal Grah Mandir app, `io.aumora.mandir`).

| | |
| --- | --- |
| App ID | `com.ashaparth.padmalaya` (permanent) |
| Bundle | `padmalaya-play-<N>.aab` from the **padmalaya-play-bundle** artifact of the "Android app" workflow; the version code is the run number `<N>` |
| Signing | Upload key `upload` from the `PLAY_UPLOAD_KEYSTORE_B64` and `PLAY_UPLOAD_PASSWORD` secrets; Google holds the app signing key (Play App Signing). The key's backup is kept outside this repository. |
| Website it talks to | `SITE_URL` in `.github/workflows/android-app.yml` (staging for internal testing; the trust's domain before going public) |
| Privacy policy | `/privacy-policy/` on that website (`scripts/data/pages/privacy-policy.html`) |
| Category | Lifestyle |

## Listing files

- `en-US/` and `mr-IN/`: title, short description and full description, ready to paste.
- `graphics/icon.png` (512 × 512) and `graphics/feature-graphic.png` (1024 × 500), made from the
  HTML next to them. To change them, edit the HTML and render again from the repository root:

  ```sh
  docker run --rm -v "$PWD:/repo" zenika/alpine-chrome --no-sandbox --hide-scrollbars \
    --window-size=1024,500 --screenshot=/repo/app/store/graphics/feature-graphic.png \
    file:///repo/app/store/graphics/feature-graphic.html
  ```

- Phone screenshots (at least 2, ideally 4 to 8) are taken on a phone running the
  internal test build: home, darshan timings, Sankashti calendar, book a pooja, prasad,
  donate, and the staff pooja list.

## First release: internal testing

1. Play Console → **Create app**: name "Shri Kshetra Padmalaya", default language English
   (India) or Marathi, App, Free.
2. **Test and release → Internal testing → Testers**: add a list with the Gmail addresses
   of the trustees and office staff who will test.
3. **Create new release**: accept Play App Signing (Google-generated key), upload
   `padmalaya-play-<N>.aab`, add release notes, then **Save → Review release → Start rollout**.
4. Send the testers the **opt-in link** from the Testers tab. They open it, accept, and
   install from the Play Store.

Each later build: download the newest bundle artifact and upload it as a new release.
Play rejects a version code it has seen before, so always take the newest run.

## Setup answers (App content)

| Section | Answer |
| --- | --- |
| Privacy policy | `https://padmalayamandir.foreverstory.in/privacy-policy/` (change to the trust's domain later) |
| App access | Devotee features need no sign-in. The staff section does: a reviewer account with only the Pooja Desk role exists on staging (created 23 Dec 2026; its login is kept with the upload key backup, not in this repository). Steps for Google: More → Temple office → Sign in. Delete the account once the app is approved. |
| Ads | No ads |
| Content rating | Reference / religious information; no violence, gambling, user chat or user-generated content shared with others |
| Target audience | 13 and over (not designed for children) |
| News app | No |
| Government app | No |
| Financial features | None (donations and offerings are paid through Razorpay; the app offers no financial services) |
| Health | No |

### Data safety

Data is sent over HTTPS (encrypted in transit). Users can ask for deletion through the
temple office (see the privacy policy). Devotees do not create accounts; staff accounts are
made by the temple.

| Data type | Collected | Shared | Optional | Purpose |
| --- | --- | --- | --- | --- |
| Name | Yes | No | No | App functionality (offerings, receipts, volunteers) |
| Email address | Yes | No | Yes | App functionality (receipts) |
| Phone number | Yes | No | No | App functionality (contact about the offering or seva) |
| Address | Yes | No | Yes | App functionality (prasad by post) |
| Other info (gotra, sankalp, volunteer message, age) | Yes | No | Yes | App functionality |
| Payment info | Yes, by the Razorpay SDK | No | No | App functionality (payments) |

Before submitting, check Razorpay's current Play data safety guidance for its SDK
(it may also collect device identifiers for fraud prevention) and add what it lists.

## Before going public (production)

- [ ] The trust's own domain, with `SITE_URL` updated and a new build uploaded.
- [ ] Razorpay live account and keys in the trust's name on the website.
- [ ] Real pooja and prasad prices, darshan timings, history text and photos from the trust.
- [ ] Replace the placeholder mantra recording with the trust's own or a licensed one.
- [ ] Confirm the trust's registered name and a contact phone or email for the privacy policy.
- [ ] Turn off demo mode on the website (it shows the demo notice in the app as well).
- [ ] If the Ashaparth AI account is a personal account opened after November 2023, run a
      closed test with at least 12 testers for 14 days before applying for production.

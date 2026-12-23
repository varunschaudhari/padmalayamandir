# Padmalaya app (Android)

Flutter app for devotees and the temple office of Shri Kshetra Padmalaya. It
uses the temple website as its backend (`/wp-json/padmalaya/v1`, in the
`padmalaya-core` plugin), so timings, festivals, poojas, donations and
bookings are the same everywhere.

**Devotees:** today's darshan and next aarti, the next Sankashti with
moonrise, the festival calendar with on-phone reminders, donations, pooja
booking and prasad orders (collect at the temple or by post) with Razorpay
(UPI, cards, netbanking), receipts, volunteer signup, live darshan, the
mantra, and the website's history, visit, gallery and news pages. Marathi and
English.

**Temple office** (sign in under More → Temple office with a website
account): the day's pooja list with "done" ticks, the prasad counter (what to
prepare and hand over each day, parcels to post with tracking numbers), the
donations report, darshan and aarti timings, festival dates, and volunteers
(call or WhatsApp, status, office note). Each part follows the account's role
on the website, and the app picks up role changes the next time the Temple
office opens.

## Building

Android builds run on GitHub Actions (`.github/workflows/android-app.yml`).
Each push that changes `app/` builds a signed APK and publishes it as the
`app-latest` pre-release. The repository keeps only what differs from
Flutter's Android template; CI runs `flutter create` and
`tool/patch_android.py` to produce the rest.

To build locally (needs Flutter and a JDK 21):

```sh
cd app
flutter create --platforms=android --org org.padmalaya --project-name padmalaya_app .
python3 tool/patch_android.py
flutter run --dart-define=SITE_URL=https://padmalayamandir.foreverstory.in
```

## Google Play

The trust approved the app in December 2026. It is published as `com.ashaparth.padmalaya`
from the Ashaparth AI developer account on the trust's behalf. CI builds two things:

- the **demo APK** (`org.padmalaya.app`, public demo key) on the `app-latest` release, which
  installs next to the Play Store app instead of clashing with it;
- the **Play bundle** (`padmalaya-play-<run>.aab`, signed with the private upload key from the
  `PLAY_UPLOAD_*` secrets) as the `padmalaya-play-bundle` workflow artifact.

The listing text, graphics, Play Console steps, data safety answers and the go-live checklist
are in [`store/README.md`](store/README.md).

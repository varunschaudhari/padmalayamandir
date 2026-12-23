# Demo signing key (demo APK only)

`padmalaya-demo.p12` signs the demo APK (`org.padmalaya.app`) on the
`app-latest` release, so a newer demo build installs over an older one. It is
**not secret**: the password is `padmalaya-demo` and it is in this public
repository.

Never use it for the Play Store. Play builds (`com.ashaparth.padmalaya`) are
signed with the private upload key held in the `PLAY_UPLOAD_KEYSTORE_B64` and
`PLAY_UPLOAD_PASSWORD` GitHub Actions secrets, and enrolled in Play App
Signing. The two apps have different IDs, so a phone can have both; the demo
can simply be uninstalled once the Play Store version is installed.

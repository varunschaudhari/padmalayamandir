# Demo signing key (pitch builds only)

`padmalaya-demo.p12` signs the APKs built for showing the app to the temple
trust, so a newer build installs over an older one. It is **not secret**:
the password is `padmalaya-demo` and it is in this public repository.

Never use it for the Play Store. When the trust approves the app, create an
upload key in the trust's name, keep it out of the repository (a GitHub
Actions secret), and enrol in Play App Signing. Devotees who installed a demo
APK will need to uninstall it before installing from the Play Store.

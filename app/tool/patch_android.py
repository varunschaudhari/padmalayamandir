"""Adjust the Android build files that `flutter create` generates in CI.

The repository keeps only what differs from Flutter's template (manifest,
icons, app name, shrinker rules), so the Gradle files always match the
Flutter version CI uses. This script then sets the app's ID, the minimum
Android version, Java 8+ API desugaring (needed by flutter_local_notifications),
release signing with the demo key, and Razorpay's shrinker rules. It fails
loudly if the template has changed shape.
"""
import pathlib
import re
import sys

path = pathlib.Path('android/app/build.gradle.kts')
if not path.exists():
    sys.exit('android/app/build.gradle.kts not found (did flutter create run?)')
src = path.read_text()
orig = src


def sub(pattern, repl, text, what):
    new, n = re.subn(pattern, repl, text, count=1, flags=re.M)
    if n != 1:
        sys.exit(f'patch_android: could not {what}; pattern {pattern!r} not found')
    return new


src = sub(r'applicationId\s*=\s*"[^"]*"', 'applicationId = "org.padmalaya.app"', src, 'set applicationId')
src = sub(r'minSdk\s*=\s*[^\n]+', 'minSdk = 23', src, 'set minSdk')
src = sub(r'compileOptions\s*\{', 'compileOptions {\n        isCoreLibraryDesugaringEnabled = true', src, 'enable desugaring')
src = sub(
    r'(\n\s*)buildTypes\s*\{',
    r'''\1signingConfigs {
        create("demo") {
            storeFile = file("../demo-signing/padmalaya-demo.p12")
            storeType = "pkcs12"
            storePassword = "padmalaya-demo"
            keyAlias = "padmalaya-demo"
            keyPassword = "padmalaya-demo"
        }
    }
\1buildTypes {''',
    src,
    'add the demo signing config',
)
src = sub(
    r'signingConfig\s*=\s*signingConfigs\.getByName\("debug"\)',
    'signingConfig = signingConfigs.getByName("demo")\n'
    '            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")',
    src,
    'sign release builds',
)
src = src.rstrip() + '\n\ndependencies {\n    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.5")\n}\n'

path.write_text(src)
print('--- android/app/build.gradle.kts after patching ---')
print(src)

# «خُطى» — Android (Google Play) package · UPDATE-08 W8b

**Nothing was uploaded.** Nasser uploads from his Google Play Console account.

## What is here
| File | What |
|---|---|
| `twa-prod/app-release-bundle.aab` | **Upload this to Play** — package `app.khota.twa`, «خُطى», v1.8.0 (versionCode 10800), opens **https://khota.app** |
| `twa-prod/app-release-signed.apk` | the same app as an APK (for a quick install on a phone) |
| `twa-staging/app-release-signed.apk` | **test now:** package `app.khota.twa.staging`, «خُطى تجريبي», opens **https://test.khota.app** — install it on an Android phone («تثبيت تطبيقات من مصادر غير معروفة») |
| `twa-*/twa-manifest.json` | the Bubblewrap project definition (regenerate with `bubblewrap update`) |
| `../screenshots/play-phone/` (8 × 1080×1920), `../screenshots/play-tablet/` (2 × 1600×2560) | store screenshots (staging demo data «دار النور», no real families) |
| `twa-prod/store_icon.png` | 512×512 store icon |

Built with Bubblewrap 1.27, JDK 17 and Android SDK 35/36, all installed under `/home/nasser/android` (no system packages, no other site touched). minSdk 24 (Android 7+), targetSdk 36. It is a Trusted Web Activity: full screen, no browser bar, because the domain is verified.

## Signing key (upload key)
- Keystore: `/home/nasser/.secrets/khota-android/khota-upload.jks` (PKCS12, RSA 4096, alias `khota-upload`, valid 10 000 days). Its passwords are in
  `/home/nasser/.secrets/khota-android/keystore.env` (chmod 600). **Never in git.**
- **BACK UP that folder off the server now** (USB / password manager). If the upload key is lost, Play support can reset it, but that takes days.
- Upload-key SHA-256: `14:8F:E7:7F:70:AB:0C:68:81:E1:60:FF:04:B9:AE:41:EB:EC:18:61:FE:46:8B:33:8D:DB:1D:80:15:14:DE:73`

## Digital Asset Links (the full-screen proof)
`/.well-known/assetlinks.json` is live on **khota.app** (one static file in the parked placeholder site) and on **test.khota.app** (`public/.well-known/`).
Both list the two packages with the upload-key fingerprint.
**After the first upload**, Play re-signs the app with Google's «App signing key»: copy its SHA-256 from Play Console → Setup → App integrity
and ADD it to both assetlinks files. Otherwise the installed store app shows a browser bar.

## Rebuild (new version)
```bash
export JAVA_HOME=~/android/jdk-17.0.21+9
cd docs/store/android/twa-prod
# bump appVersionName / appVersionCode in twa-manifest.json, then:
bubblewrap update --skipVersionUpgrade
set -a; . /home/nasser/.secrets/khota-android/keystore.env; set +a
BUBBLEWRAP_KEYSTORE_PASSWORD="$KHOTA_KEYSTORE_PASSWORD" BUBBLEWRAP_KEY_PASSWORD="$KHOTA_KEY_PASSWORD" bubblewrap build --skipPwaValidation
```

## Before submitting (Nasser)
1. Production must be live on https://khota.app (today it is the parked placeholder, and the store app opens it).
2. Play Console: create the app «خُطى», default language Arabic, free; upload the AAB to «Internal testing» first.
3. Store listing texts: `../listing.md`. Data safety: `../data-safety.md`. Content rating, target audience and Families: `../families-and-rating.md`.
4. Privacy policy URL: https://khota.app/privacy · Account deletion URL: https://khota.app/account/delete
5. Add the Play «App signing» SHA-256 to assetlinks (above).

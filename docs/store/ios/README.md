# «خُطى» — iOS (App Store) package · UPDATE-08 W8c

**Nothing was uploaded, and nothing can be BUILT here.** iOS apps build only on macOS (Xcode). This folder has the ready project and the steps.

## What is here
- `khota-ios/` — Capacitor 7 project (`app.khota.ios`, «خُطى», v1.8.0 build 10800) that opens **https://khota.app** in a full-screen WKWebView, plus native bits:
  - **Background audio** (`UIBackgroundModes: audio`): recitation keeps playing with the screen off / app in background.
  - **Offline**: `WKAppBoundDomains` = khota.app (+ test.khota.app) and `limitsNavigationsToAppBoundDomains`. Without these the service worker
    is off in WKWebView. With them, the cached Mushaf / plan / outbox work offline as on Android.
  - **Push** (`remote-notification` + `@capacitor/push-notifications`) — see «Push» below, needs one server piece first.
  - **Share** (`@capacitor/share`), status bar, splash (#123B2E), Arabic permission texts (microphone, camera, photos), `ITSAppUsesNonExemptEncryption = NO`.
  - App icon 1024 (`ios/App/App/Assets.xcassets/AppIcon.appiconset/AppIcon-512@2x.png`) — upscaled from the 512 web icon. **Replace with a real 1024 master.**
- `khota-ios/codemagic.yaml` — cloud-Mac build (Codemagic), if Nasser has no Mac.
- Screenshots: `../screenshots/ios-6.7/` (8 × 1290×2796), `ios-5.5/` (8 × 1242×2208), `ios-ipad-12.9/` (3 × 2048×2732).
- Texts: `../listing.md` · privacy labels: `../data-safety.md` («Apple App Privacy») · age rating: `../families-and-rating.md`.

## Guideline 4.2 («not just a website») — what we show the reviewer
Background recitation audio with lock-screen controls (Media Session), offline Mushaf + plan + recitation queue, push reminders, native share,
microphone recording for «سمّع بصوتك», a child mode without a phone. **Push must work at review time** → do «Push» first.

## Push (one server piece before submitting)
Our web push is Web Push (VAPID), which WKWebView does not support. The native path:
1. Nasser: Apple Developer → Keys → create an **APNs key (.p8)**. Put it in `/home/nasser/.secrets/khota-apns/` (Key ID + Team ID in a .env).
2. Build agent (next update): a tiny bridge in the web app — when `window.Capacitor` exists, `PushNotifications.register()` → POST the device
   token to `/push/apns` → stored like web-push subscriptions; the reminder / «محتاج مراجعة» / weekly notifications get an APNs channel
   (HTTP/2 to api.push.apple.com with the .p8 key). Not built in v1.8.0: there is no key yet.

## Build steps (Mac with Xcode 16+)
```bash
cd docs/store/ios/khota-ios
npm ci
npx cap sync ios
cd ios/App && pod install && cd ../..
npx cap open ios          # Xcode opens App.xcworkspace
```
In Xcode: Signing & Capabilities → Team = Nasser's team, Bundle ID `app.khota.ios`; add capabilities **Push Notifications** and
**Background Modes → Audio, Remote notifications**. Product → Archive → Distribute → App Store Connect → **Upload** (Nasser does this).

## What Nasser must provide
| Item | For |
|---|---|
| Apple Developer Program membership (organisation needs a **D-U-N-S number**; or individual) | App Store |
| App Store Connect app record «خُطى», bundle `app.khota.ios`, SKU | upload |
| APNs key (.p8) + Key ID + Team ID | push |
| A Mac with Xcode, **or** a Codemagic account linked to the Apple account | build |
| A 1024×1024 icon master (no transparency) | store icon |
| Production live on https://khota.app | the app opens it |
| Support URL https://khota.app/contact · Privacy https://khota.app/privacy | listing |
| Review demo login (a TEST guardian account on production) | App Review |

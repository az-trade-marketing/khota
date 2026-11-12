# BLOCKED.md — items skipped after 3 different failed attempts (or needing Nasser)

- 2026-11-10 P0.6 GitHub push: repo `az-trade-marketing/khota` not reachable («Repository not found»).
  اعمل repo باسم khota في az-trade-marketing (private) وضيف المفتاح اللي في GITHUB-KEY.txt كـ Deploy key بصلاحية write في repo khota.
  Meanwhile: commits stay local; push is retried at the start of every run.
  RESOLVED 2026-11-11: push works (main + tags v1.0.0, v1.1.0 on github.com:az-trade-marketing/khota).

## 2026-11-12 — UPDATE-03 W1: real-device screen-off proof needs Nasser's phone (server has no Android device/emulator/adb)
Done here: engine rewritten (one continuous server-built track per session; per-ayah fallback with blob prefetch + silent-mp3 pauses; Media Session lock-screen controls); Playwright proof with the page hidden AND every timer throttled to ≥ 60 s AND no animation frames → all modes advance (docs/evidence/update-03/w1-background.json).
Still needed (≈ 15 min, Nasser): Android phone, Chrome → https://test.khota.app → المصحف → سورة النبأ → تشغيل → اقفل الشاشة 10 دقايق (and again from the INSTALLED app, and once with «كرّر واحفظ» ×3 + pause). Expected: keeps reciting, lock-screen shows سورة/آية/القارئ with ⏮ ⏯ ⏭. If it still stops: battery saver off for Chrome/the app (Settings → Apps → Chrome → Battery → Unrestricted) and report the phone model.

## 2026-11-12 — UPDATE-03 W5: real phone push needs Nasser's phone (headless Chromium here cannot subscribe to Google's push service)
Proven here: server sends real encrypted VAPID pushes (mock push service), dead subscriptions removed, service worker shows the notification + in-app banner + chime. Still needed (5 min): Android Chrome → test.khota.app → القائمة → 🔔 التذكير → «فعّل التذكير على الجهاز ده» → اسمح → «جرّب دلوقتي» → a notification must arrive (also with the app closed). iPhone: Share → «إضافة إلى الشاشة الرئيسية» first (iOS 16.4+), open from the icon, then the same steps.

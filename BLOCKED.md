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

## UPDATE-04 W7 — needs Nasser (not blocking the release)
- Real phones: «سمّع بصوتك» on an Android phone and an iPhone (iOS records mp4/aac — supported, but only a real device proves it). 5 minutes: افتح «ملفي أنا» ← سمّع ← «سمّع بصوتك» ← سمّع آيتين ← «خلصت» ← استنى التنبيه ← راجع.
- Speed decision: on this server the automatic evaluation takes ≈ 0.6–0.85× the recording length (1 minute of reciting ≈ 40–50 s), one at a time. If many users record at once they queue. A small separate GPU box would make it near-instant — your decision, nothing needed now.

## UPDATE-05 W0 — real phone push test (needs Nasser, 3 minutes)
1. من Chrome على الموبايل افتح test.khota.app وادخل بحسابك.
2. القائمة ☰ ← «🔔 التذكير» ← «فعّل التذكير على الجهاز ده».
3. هتظهر رسالة «السماح بالإشعارات؟» ← «سماح». (لو ماظهرتش: هتلاقي الخطوات مكتوبة في الشاشة — 🔒 جنب العنوان ← الأذونات ← الإشعارات ← سماح.)
4. افتح «حالة التذكير على الجهاز ده» ← لازم تشوف: شغال ✓ / مسموح / مشترك ✓.
5. دوس «جرّب دلوقتي» واقفل الشاشة — المفروض يوصلك إشعار خلال ثواني، و«آخر تذكير وصل» يتحدّث.

## 2026-11-13 — UPDATE-06 (needs Nasser, not blocking the release)
- Real-phone offline run (5 min): log in online → Mushaf «حمّل» → airplane mode → plan step, Mushaf flips, tasmee → online → «✓ متزامن». Steps in HANDOVER-UPDATE-06.md «مفتوح».
- Dynamic HTML brotli = server-wide LSWS setting (static brotli already on) — only with Nasser's OK.

## 2026-11-13 — UPDATE-07 (needs Nasser, not blocking the release)
- «عائلة عادل»: one member has no child linked — link from «كل المستخدمين» → the member → «اربطه بطفل» (HANDOVER-UPDATE-07 §1).
- Surah title font: kept the Mushaf text font (light); the board's «أسماء السور» font is 1.1 MB — only with Nasser's OK (would go into «حمّل المصحف», +~0.85 MB once).

## 2026-11-16 — UPDATE-08 W2 (needs Nasser, not blocking)
- WhatsApp Cloud API for OTP / notices: a verified WhatsApp Business number + Meta app token + phone_number_id, and two APPROVED templates in Arabic: «رمز التحقق» (body with {{1}} = the 6-digit code, copy-code button) and «إعادة تعيين كلمة السر». Add them in الإدارة → «ربط واتساب» (service «otp», and «alerts» for notices). Until then codes go by e-mail only (accounts without an e-mail ask the group manager for a temporary password).
- E-mail is LIVE: no-reply@khota.app + support@khota.app created on this server (passwords in /home/nasser/.secrets/khota-mail.env, chmod 600); DKIM / SPF / DMARC / MX / mail.khota.app published and verified (DKIM pass). Read support@ in webmail (CyberPanel → Email → Access Webmail) or any IMAP client: host mail.khota.app, IMAP 993 / SMTP 587.

## UPDATE-08 W6 — Madani 15-line page layout (needs Nasser's OK) — 2026-11-16
Licence research done: docs/research/W6-MADANI-LAYOUT-LICENCE.md. Recommended source: DigitalKhatt (MIT) line boundaries.
Reply «موافق على DigitalKhatt» (and say whether to e-mail them for written confirmation first) → import + diff test + 15-line renderer.
- 2026-11-16 02:30:33 backup FAIL (test): storage tar failed — previous good dumps kept in storage/backups/
  → RESOLVED 05:00: cause = UPDATE-08 W5 feedback photos dir created 0700 by the web user (backup runs as nasser). Code now 0770/0660 like voice/, existing dir fixed, backup re-run OK (tar 342 MB).

# UPDATE-08 — «خُطى»: navigation & Mushaf-open fixes, Minshawy, e-mail + OTP, open sign-up, child account, feedback, real mushaf layout, «علّم ولوّن», legal + store packages → v1.8.0

Source: Nasser's notes 2026-11-13 15:50 → 2026-11-15 23:17 (docs/inbox/update-08-ref/NASSER-REQUESTS-2026-11-15.md).
If UPDATE-07 is not released, finish it first (v1.7.0).
Standing rules: additive migrations only, never migrate:fresh/reseed, mysqldump before migrations, never artisan
optimize/config:cache on staging, protected group «عائلة عادل» untouched by seeders/tests (TEST clones only), NEVER touch
user #1, never type Quran text, no AI-written religious text, KFGQPC files byte-for-byte, secrets only in
/home/nasser/.secrets/ + .env (never git, never chat). THE UPDATE-06 PERFORMANCE GATE + OFFLINE BATTERY ARE LAW. Commit +
push per item («UPDATE-08 Wn: …»). Visual items: rasterize before/after (light + dark, 360 / 768) → DECISIONS.md.

## W0 — Quick fixes: dedication wording, back/home/Mushaf everywhere, «افتح في المصحف» at the ayat + play, «السور» rows
### Dedication wording (Nasser 2026-11-14 20:56)
- Replace «المرحوم /» with «المغفور له بإذن الله /» in the dedication line EVERYWHERE (footer, PDFs, certificates, about,
  emails, store listing text): «صدقة جارية على روح المغفور له بإذن الله / عادل أحمد عبدالوهاب، نسألكم الدعاء له بالرحمة والمغفرة».

### «افتح في المصحف» must open AT the requested ayat, highlighted, and play from their start (Nasser, screenshots: surah sheet Al-‘Alaq)
- From a surah sheet / segment row / plan card / tasmee result: open the Mushaf on the page of the first ayah, highlight the
  requested range (start–end) clearly, scroll it into view, and start playback from its first ayah with the player dock open
  (range = that segment, repeat options visible). Not just «open the page».

### «السور» screen layout + ▶ behaviour (screenshots)
- The ▶ circle on the left with the strength bar under it looks out of place. New row: [number tile] [name + status word]
  [strength bar full width under the name] [one clear ▶ button 44 px at the end, aligned]. Consistent spacing, no overlap.
- Tapping ▶ (row or sheet «اسمع») = open the Mushaf on that surah/segment AND play (see + hear together), with the player
  dock + repeat settings — never audio-only in the background with no Mushaf/controls (Al-Shams sheet bug).

### Navigation everywhere
- A back button (top-start, 44 px, «رجوع») on every screen except the home root; plus a persistent quick «الرئيسية» and
  «المصحف» access on every screen (bottom nav stays visible on all daily screens incl. sheets/sub-pages; in screens that hide
  the nav, show small home + Mushaf icons in the top bar). Android hardware back = same behaviour (history-aware).

## W1 — Reciter Minshawy murattal + repeat ×7
### Add reciter: المنشاوي — مرتل (Nasser 2026-11-13 15:50, screenshot of the EveryAyah folder name)
- EveryAyah folder «Minshawy_Murattal_128kbps» (exact name from Nasser's screenshot) — same import path as the other six
  (verify 6236 files / sizes, our storage, signed URLs, offline download, data-saver 32 kbps variant if our pipeline makes one).
- Word timings: check whether quran-align (CC BY 4.0) ships timings for this exact recitation; if yes import + verify
  like the others (word highlight works); if NOT, the reciter is still offered with AYAH-level highlight only and the
  UI says so quietly («تلوين الآية بس مع القارئ ده») — never fake word timings.
- Display name «محمد صدّيق المنشاوي — مرتل»; added to every reciter picker (Mushaf, «كرّر واحفظ», listening tasks,
  public Mushaf), credits/rights page updated. Same verification as UPDATE-01 (play 5 random ayat + a full short surah).

### «كرّر واحفظ» — add 7 repetitions (Nasser 16:54)
- Add «٧» to the repetition-count choices everywhere they appear (ayah repeat, range repeat, listening tasks, defaults per
  user/child, the lock-screen/player sheet), keeping the existing choices and «رقم تاني» custom value.

## W2 — E-mail mailbox + notifier + OTP
### Create and use the product mailbox (Nasser 23:17: «خطّى فيه الأمر بتاع إنشاء الإيميل عادي واستخدامه جوّا النظام»)
- Create `no-reply@khota.app` (and `support@khota.app` for replies/feedback) on THIS server with the CyberPanel CLI, e.g.
  `sudo cyberpanel createEmail --domainName khota.app --userName no-reply --password <generated>` (generate a strong password,
  store in /home/nasser/.secrets/khota-mail.env chmod 600). If sudo/CLI is not available to you, write the exact commands
  for Nasser in BLOCKED.md (numbered, one line each, server 209.74.95.30) and continue with a fake mail driver.
- DNS for deliverability: MX, SPF (`v=spf1 a mx ip4:209.74.95.30 ~all`), DKIM (CyberPanel → Email → DKIM manager), DMARC
  (`p=none` first). If the DNS zone is in CyberPanel, add them; otherwise list the exact records for Nasser in BLOCKED.md.
  Check with `dig` that they resolve. SSL for mail.khota.app if needed.
- Laravel: MAIL_MAILER=smtp to localhost:587 (STARTTLS) with that mailbox, from «خُطى <no-reply@khota.app>», reply-to support@.
  Queue all mails. Test: send to support@khota.app itself, verify receipt in the mailbox + headers show DKIM=pass.

### OTP + external messages via WhatsApp or e-mail (Nasser 12:25)
- Channels behind one notifier: E-mail (SMTP — needs AZ/khota mailbox credentials from Nasser → .env, never git) and WhatsApp
  (Meta WhatsApp Cloud API — needs a verified business number + approved templates «رمز التحقق», «إعادة تعيين كلمة السر»).
  Until credentials exist: build + test with a fake driver, log in BLOCKED what Nasser must supply; UI shows only channels
  that are configured.
- Uses: sign-up mobile verification, «نسيت كلمة السر» self-reset with OTP (6 digits, 5-min expiry, 5 tries, rate limits),
  optional notices (new account reviewed, account suspended, tasmee reviewed).

## W3 — Open self sign-up for every type + owner review feed
### Open self sign-up for every type (Nasser 2026-11-15 12:25)
- «سجّل» from public pages: choose type — ولي أمر / محفظ / مسجد / دار تحفيظ / أسرة / فرد بيحفظ لنفسه (all existing group types).
  Instant account + group, NO approval. Mandatory reachable contact: mobile verified by OTP (see 11) + optional email.
- Owner panel: «تسجيلات جديدة» feed with badge + push to the owner; per new account: type, group, contact, created, activity;
  actions: «تواصل واتساب» (wa.me), mark reviewed, add note, suspend / close the account or group (reason, audit, user notified).
- Replaces the «اطلب مجموعة» approval flow (keep data, convert pending requests). Anti-abuse: rate limit, honeypot, one account
  per verified mobile, quotas from UPDATE-02 apply automatically.

## W4 — Child account (child follows, memorises, records; adult reviews)
### Child account — the child follows, memorises and records by himself (Nasser 2026-11-15 23:14)
- Guardian (or teacher) enables «حساب للطفل» → login without a phone: child username + 4-digit PIN or a QR code the guardian
  shows/prints (rotatable, revocable); device can stay signed in.
- Child view (garden look, very simple): today's plan, Mushaf + «كرّر واحفظ», «سمّع بصوتك» recording, mark «حفظت ✓» (needs
  confirmation by the adult to count if the group setting says so), worship log, medals.
- Child CANNOT change plans, goals, splits or scores. Every child recording / mark goes to the responsible guardian/teacher
  («محتاج مراجعة» + push) who listens, reviews, edits and approves the score — then strength/plan update (existing review flow).
- Privacy: no ads, no external links, no free text to others; child data rules in the privacy policy.

## W5 — Feedback form with image
### Feedback form «اقتراح / شكوى / مشكلة» (Nasser 12:25)
- Simple form from the menu and footer (also for guests): type, message, optional screenshot/photo (≤ 5 MB, compressed client-side),
  auto-attached app version/device/page; offline-capable (outbox). Owner inbox with status (جديد / بيتشاف / اتحل), reply to the
  sender in-app (+ e-mail/WhatsApp when configured).

## W6 — Real Madani page layout (research licence FIRST)
### Real Madani Mushaf page layout — same lines as the printed mushaf (Nasser 16:53, photo of a printed page, Yusuf p.238)
«عايزين نحافظ على نفس شكل وتنسيق المصحف الحقيقي».
- Goal: page = exactly the printed Madinah mushaf (15 lines, same words on each line, same page breaks, surah bands and
  basmala on their own lines), ayah markers in place, justified like print (kashida-style stretching where the font allows).
- Needs a line-layout dataset (page → line → first/last word). Research and REPORT before using (no download/import until
  the licence is confirmed in DECISIONS.md + Nasser OKs): (a) Digital Khatt project (its New Madina layout/text, OFL font;
  check the licence of its text/layout data), (b) QUL «Mushaf layouts» Madani 15-line (check its licence/terms), (c) any
  KFGQPC-published layout data. Never take data from an API whose terms forbid storage (Quran Foundation API).
- Words must still match our Tanzil text word-for-word (diff test over all 6236 ayat); keep word spans for highlight/tasmee.
- Fit-to-screen: the whole 15-line page scales to the screen width (phone portrait = smaller text, pinch/«Aa» zoom = pan
  inside the page, landscape/tablet = bigger); «قراءة متصلة» remains the option for large text.
- Keep the UPDATE-06 performance gate green (layout data per page ~1–2 KB, cached in the Quran pack).

## W7 — «علّم ولوّن» personal / group highlights
### Thematic colouring of related words + margin notes (like the «تدبّر/موضوعي» printed mushaf in Nasser's photo)
- That printed edition's colours and margin explanations are a publisher's copyrighted editorial work → we must NOT copy them,
  and the project rule forbids AI-written religious text/tafsir. So, two parts:
  (a) NOW: «علّم ولوّن» tool — teacher / guardian / learner can select a word or phrase and colour it (6 colours) + optional
      short note of THEIR OWN; layers: personal / shared with my group (teacher's layer visible to his students); toggle
      layers on/off; works offline (outbox); printable with the page.
  (b) LATER, only with written permission/licence: a ready thematic/meanings layer from a recognised source (publisher or
      KFGQPC-approved dataset) — Nasser decides the source.

## W8 — Legal pages + store packages
### Legal pages + store readiness (Google Play + Apple App Store)
- Full Arabic (+ English) pages: سياسة الخصوصية (children's data, what is stored, voice recordings + 30-day retention,
  push, analytics none/what), شروط الاستخدام, الحقوق والمصادر (Tanzil, EveryAyah, quran-align, Digital Khatt OFL, KFGQPC
  fonts EULA, Cairo OFL), حذف الحساب والبيانات (public URL + in-app button — required by Google Play), تواصل معنا.
  Linked from footer, login, sign-up, settings. Versioned (date) + users accept on sign-up.
- Store prep doc (no publishing): Android = TWA (Bubblewrap) with assetlinks.json, icons/splash/screenshots list, Data-safety
  form answers draft, content rating (Everyone), target audience incl. children → Families policy checklist; iOS = Capacitor
  wrapper plan + what Apple needs (developer account, privacy nutrition labels, guideline 4.2 «not just a website» — native
  bits: push, offline, audio background, share). List what Nasser must provide (developer accounts, D-U-N-S/organisation, icons).

### Nasser 23:17: «في أكونتات (أبل وجوجل) ممكن نستخدمها عادي» — build the packages, Nasser uploads
- Android: Bubblewrap/TWA project for https://khota.app (package id e.g. app.khota.twa — record in DECISIONS), generate the
  upload keystore (store in /home/nasser/.secrets/khota-android/ chmod 600 + a backup note), assetlinks.json served from
  khota.app AND test.khota.app, build a signed AAB if JDK/Android SDK can be installed in the user's home without touching
  other sites (else write the exact local build steps). Icons (adaptive), splash, 8 phone screenshots + 2 tablet from staging
  (Arabic UI, TEST data only), store listing texts AR/EN, Data-safety + content-rating + Families answers drafted.
- iOS: Capacitor project wrapping the PWA with native bits (push via APNs, background audio, offline, share) to pass guideline
  4.2; it CANNOT be built on Linux — produce the project + a step list for building on a Mac or a cloud Mac CI (e.g. Codemagic),
  App Store texts, privacy nutrition-label answers, screenshots 6.7"/5.5"/iPad.
- Never upload or publish anything; Nasser does the store uploads. Put all files under docs/store/ (no secrets).

## W9 — Regression + perf + offline
Full suite, route crawler for every role incl. child account, new sign-up types and guest; perf gate + offline battery
(incl. child recording offline → review later); background playback + word highlight; push panel; e-mail delivery test.

## W10 — Release
VERSION 1.8.0, CHANGELOG + «ما الجديد», tag, push. HANDOVER-UPDATE-08.md (Arabic): what changed per item, the mailbox +
DNS status, what Nasser must still give (WhatsApp business number/templates, store uploads, any DNS record), how to make a
child account, the owner «تسجيلات جديدة» feed, feedback inbox, store package locations + upload steps. Rewrite RESUME.md,
recreate ALL_DONE.flag.

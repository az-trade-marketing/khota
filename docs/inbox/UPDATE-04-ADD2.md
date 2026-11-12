# UPDATE-04-ADD2 — URGENT: «سمّع» opens a raw 403 FORBIDDEN (Nasser 13:36, phone, URL /app/9/tasme…)
Nasser (owner / guardian-teacher in group 9) taps «سمّع» (bottom nav raised button and from the plan) and gets the bare Laravel «403 FORBIDDEN» page, browser tab and installed app.
- Find the root cause from the access log + policies (likely the W4 «ملفي أنا» / W5 tasmee-scope / W7 automatic tasmee changes: policy expects a child or an own learner record, active group/context mismatch, middleware order). Reproduce with TEST clones of EVERY role in a multi-member group like 9: owner, group manager, guardian-teacher with children, guardian with no children yet, teacher, adult with «أنا» record, individual learner.
- Fix so each role reaches tasmee for the learners it may see; if a user truly has no learner yet, show a friendly Arabic screen («ضيف طفل» / «فعّل ملفي أنا») instead of an error.
- Branded Arabic error pages for 403 / 404 / 419 / 429 / 500 / 503 (product look, short Arabic message, «رجوع» + «الرئيسية»), never the raw Laravel pages.
- Route crawler: every nav/button target per role returns 200 (no 403) — add it to the regression gate. Playwright proof at 412 px.

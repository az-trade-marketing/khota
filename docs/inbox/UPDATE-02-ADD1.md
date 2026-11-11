# UPDATE-02 ADDENDUM 1 (Nasser 15:50)

The raw Laravel page «419 PAGE EXPIRED» appeared on /login (supervisor account). Never show it to users:
- Handle TokenMismatchException: redirect back to the same form (login, password change, any POST) with input kept and an Arabic flash «الصفحة فضلت مفتوحة كتير، دوس تاني» — never the raw 419 page.
- Keep the CSRF token fresh on long-open pages (light keep-alive every 10 min that refreshes the token; nothing on low-end mode beyond that).
- Login sessions: remember the device 30 days; session lifetime long enough for a halaqa session; on expiry redirect to login with a message.
- If W2 changed APP_KEY/session driver/cookie name, document it; it must not log real users out repeatedly.
- Playwright: open /login, wait past token expiry (simulate by deleting the session), submit → back on login with the Arabic message, second submit logs in.
Do it right after the current W item, before continuing. Commit «UPDATE-02 ADD1: …».

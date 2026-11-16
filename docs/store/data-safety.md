# Google Play «Data safety» + Apple «App privacy» — draft answers (from the system as built, 2026-11-16)

**General:** data is encrypted in transit (HTTPS) ✔ · users can request deletion ✔ (https://khota.app/account/delete + in-app) · no data sold ·
no data shared with third parties for their own use · no ads · no analytics or crash SDKs · not used for tracking.

| Data type (Play) | Collected | Shared | Purpose | Optional? |
|---|---|---|---|---|
| Name | Yes | No | App functionality, account management | Required |
| Email address | Yes | No | Account management (codes, password reset) | Optional when the mobile is used |
| Phone number | Yes | No | Account management (login) | Required for adults (Egyptian mobile) |
| User IDs | Yes | No | Account management | Required |
| Age / date of birth (of the learner) | Yes | No | App functionality (age-band evaluation) | Required for a learner |
| Gender (of the learner) | Yes | No | App functionality (group) | Optional |
| Photos | Yes | No | App functionality (optional child photo; optional feedback screenshot) | Optional |
| Voice or sound recordings | Yes | No | App functionality («سمّع بصوتك»: automatic check on OUR server, then an adult reviews; deleted after 30 days by default) | Optional, needs guardian consent |
| Other user-generated content | Yes | No | App functionality (recitation marks, notes, highlights, feedback) | Optional |
| App interactions | Yes | No | App functionality (plan marks, listening log for repeats) | Required |
| Diagnostics | Feedback form only (version, page, device type) | No | App functionality / support | Optional |
| Location, contacts, calendar, financial, health, web history, installed apps | **No** | — | — | — |

Ephemeral processing: web push goes through the browser / OS push service (notification text only). E-mail: our own mail server.
WhatsApp (when configured): Meta WhatsApp Business API, only for messages the user asked for.

**Apple «App Privacy» labels:** Data Linked to You — Contact Info (name, e-mail, phone), User Content (audio, photos, other), Identifiers (user ID),
Usage Data (product interaction); all «App Functionality». **Data Used to Track You: none.**

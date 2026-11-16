# Content rating, target audience, Families policy — draft (Google Play) + Apple age rating

## Content rating (IARC questionnaire)
- Category: Education / reference. Violence, fear, sexuality, gambling, drugs, crude language: **none**.
- User interaction: users can exchange content? → **Limited**: notes / highlights are shared only by a teacher with his own group;
  adults message the platform (feedback). **No chat between users, no public profiles, children cannot send free text to others.**
- Shares location: No. Digital purchases: No. Expected rating: **Everyone / PEGI 3**.

## Target audience
- Ages: **6–8, 9–12, 13–15, 16–17, 18+** (children AND adults). Because children are included → **Families policy applies**.

## Families policy checklist
- [x] No ads at all (no ad SDK).
- [x] No analytics / tracking SDKs; no advertising ID; no location.
- [x] Children never see other children or comparisons; the child view has **no links outside the app** (verified by an e2e test on every child page).
- [x] Child accounts are created only by a guardian / teacher; no child e-mail or phone.
- [x] Voice recording only after the guardian's consent; stored privately; analysed on our own server; deleted after 30 days by default.
- [x] Privacy policy covers children: https://khota.app/privacy (section «الأطفال»).
- [x] Account and data deletion: https://khota.app/account/delete + in-app.
- [x] TWA: the web content is the same as the website; Play requires the same policies for the web content → met by the above.
- [ ] Nasser: «Teacher Approved» programme is optional (later).
- [ ] Nasser: Google Play «Families» self-certification + developer contact details in the Console.

## Apple
- Age rating questionnaire → **4+** (no objectionable content, no unrestricted web access: the app only shows khota.app pages).
- **Kids Category: NOT recommended for the first version.** It forbids third-party links / requires parental gates on any link out and
  purchase. The adult screens link out (wa.me, az-eg.net), so submit under **Education** with a 4+ rating. The child view itself already
  has no links out.

# Winup Academy - Design Research Brief

Legend: **[S]** = sourced (URL given). **[I]** = my inference or established practice, not directly sourced. Contrast ratios were computed by me (WCAG relative-luminance formula) **[computed]**.
Caveat: web search was limited (about 5 searches, 4 page reads). Landing-page claims about Coursera/Udemy/Duolingo/Brilliant etc. are NOT sourced here; treat those as **[I]**. NN/g had no quiz-timer article surfaced.

## 1. Key findings

### Landing / course-page patterns
- Vendor blogs agree on: sticky mobile CTA, price next to CTA with a risk-reducer (refund/guarantee), specific testimonials (3-5, one above the fold), module-by-module curriculum so buyers self-select. Most figures (e.g. "+40% mobile conversions from sticky button", "2-3x from specific proof") are unsourced vendor anecdotes; directional only. [S] https://teachable.com/blog/course-sales-page-conversions , https://convert.com/blog/optimization/sales-page-optimization-elearning , https://mewayz.com/blog/course-landing-pages-that-convert-7-design-principles-backed-by-real-data
- Higher-priced courses need longer pages with more social proof and a clear transformation narrative; 3-6% conversion cited for $197+ courses (vendor claim). [S] same sources as above.
- 44px minimum tap targets recommended. [S] (vendor) https://freshlearn.com/blog/landing-pages-for-courses/
- 10 Minute School home page (fetched): Bangla-first, BN/EN toggle and 24/7 phone in header; hero is a row of enrolment cards with status badges ("admissions open"); big-number proof ("30,000+ students", Play Store 4.5+ from ~300k); named student testimonials with school + result; app-download block repeated; footer carries refund, privacy, terms, certificate verification and helpline. No prices on the home page (prices live on product pages). [S] https://10minuteschool.com
- bKash is the dominant payment trust signal in Bangladeshi edtech: 10 Minute School and Shikho run bKash cashback campaigns; checkout redirects to the bKash gateway (number, OTP, PIN). [S] https://www.bkash.com/en/campaign/payment-10minschool-oct25 , https://www.tbsnews.net/node/420830 , https://thefinancialexpress.com.bd/trade/cashback-discounts-on-bkash-payment-for-10-minute-school-shikho-area71-academy-and-learning-bangladesh-course-fees
- Coursera/Udemy/Duolingo/Brilliant/Ostad/Shikho/Bohubrihi: not verified in this research. [I] Commonly: Udemy/Coursera show price + rating + learner count + "what you'll learn" checklist; Duolingo uses a single huge CTA, streak/progress framing; Brilliant uses interactive previews. Verify live before copying.

### Visual trends and caveats
- Glassmorphism: NN/g says use sparingly; translucent layers hurt text contrast over varied backgrounds; check contrast against every possible background; stronger blur or simple backgrounds. [S] https://www.nngroup.com/articles/glassmorphism/
- backdrop-filter forces GPU compositing; ~20 glass cards in a scrolling grid can jank on mobile; limit to a few elements (e.g. nav) and provide solid fallback via `@supports` and `prefers-reduced-transparency`. [S] (dev blogs) https://lifa-su.github.io/blog/ai-css-glassmorphism-accessible-design.html , https://xjustice.github.io/articles/designing-for-accessibility.html
- Bento grids: build with semantic HTML (lists/links/headings), not div soup, to keep keyboard and screen-reader semantics. [S] https://xjustice.github.io/articles/designing-for-accessibility.html
- WCAG 1.4.3: 4.5:1 normal text, 3:1 large text. [S] same.
- Aurora/mesh gradients, dark sections, variable display type, micro-interactions are established; keep them cheap (CSS gradients, no video/Lottie on mobile). [I]

### UX evidence (progress, checkout, quiz)
- Baymard: progress/step indicators must mirror every real step, keep earlier steps clickable, differentiate done/current/upcoming by more than colour, show instant loading state and disable the submit button after click, users get anxious after ~5 s of waiting; skip indicators on one-page checkout. Fake or stalled progress is a named mistake. [S] https://baymard.com/blog/progress-indicator-ui-ux
- NN/g: determinate (percent-done) indicators suit tasks of known length; attention wanders after a few seconds of wait. A quiz is known-length, so use "Question 7 of 20" + bar. [S] https://www.nngroup.com/articles/progress-indicators
- Goal-gradient effect: progress toward a milestone motivates; gamification amplifies it via milestones. [S] (secondary) https://blog.logrocket.com/ux-design/goal-gradient-effect
- Timers, streaks, leaderboards: no solid source found. Recommendation below is **[I]**: timers only for exam-simulation mode, with pause-free but generous warnings and a non-flashing display; streaks/XP optional and quiet.

### Bangla typography / mobile
- W3C Bengali layout notes: words break at inter-word spaces, keep conjunct clusters intact; letter-spacing, synthetic italics and justification are flagged as problematic/unresolved; no concrete line-height values given. [S] https://www.w3.org/TR/2026/DNOTE-beng-lreq-20260320/
- Practical rules **[I]**: Bangla glyphs have tall matras and deep below-base forms, so use line-height 1.6-1.75 for body (vs 1.5 Latin), never below 1.4 for headings; avoid letter-spacing, italics, and `text-align: justify`; no `text-transform` effects; min body 16px (Bangla at 14px is hard to read). Candidate fonts: Hind Siliguri (UI/body, 5 weights), Noto Sans Bengali (variable, widest coverage), Anek Bangla (variable, has display character), Baloo Da 2 (friendly headings). Subset to `bengali`+`latin`, `font-display: swap`, self-host WOFF2, max 2 families.
- Data-light **[I]**: AVIF/WebP, `loading=lazy`, no autoplay video, system-font fallback stack with Bangla-capable fallbacks, skeleton not spinner, offline-tolerant quiz player (save answers locally every question).

## 2. Visual language for Winup

### Palette (contrast computed on stated pairing)
| Token | Hex | Use | Contrast |
|---|---|---|---|
| navy-900 | #082A5E | headings, dark sections, footer | 13.97:1 on white [computed] |
| brand-600 | #1363DF | primary buttons, links | 5.42:1 vs white text (AA pass); 5.08:1 on #F4F8FF |
| brand-700 | #0B4FB8 | hover/pressed, link on tinted | 7.43:1 on white |
| sky-500 | #1E90FF | logo blue, decorative only | 3.24:1 on white = FAILS for text; only icons/large graphics (3:1); 4.32:1 on navy (large text only) |
| sky-300 | #5CB3FF | text/icons on navy | 6.22:1 on navy |
| accent amber | #F5B301 | CTA-on-dark, badges, stars | 7.54:1 with navy text on it; 1.85 on white so never as text on light |
| accent orange (alt) | #FF7A1A | warm highlight on dark | 5.36:1 vs navy |
| ink | #0F172A | body text | 16.76:1 on #F4F8FF |
| slate-600 | #475569 | secondary text | 7.58:1 white, 7.11:1 on #F4F8FF |
| on-navy muted | #CBD5E1 | secondary text on navy | 9.41:1 |
| surface | #F4F8FF | page tint | - |
| success | #0B7A55 | passed/correct | 5.34:1 white (#0E9F6E fails at 3.39) |
| danger | #B42318 | wrong/error | 6.57:1 white |
| warn text | #C2410C | warnings | 5.18:1 white |

Recommended pairing (inference **[I]**): blue carries trust, amber is the one "act now" accent (navy label on amber buttons over dark sections; brand-600 buttons on light). Use amber on at most one element per viewport. Never use correct/wrong colour alone; add icon + label.
Gradients: hero = navy #082A5E to #0B4FB8 with two blurred radial blobs of sky-500 at ~25% opacity (CSS only, static). Text over gradient must be white or #CBD5E1 and checked at the lightest point.

### Type scale (mobile / desktop) **[I]**
- Display: Anek Bangla or Baloo Da 2 for hero H1 only; body/UI: Hind Siliguri or Noto Sans Bengali; Latin pairing: "Plus Jakarta Sans" or Inter (variable) for numerals and English UI. Keep to 2 families + weights 400/600/700.
- H1 34/44px lh 1.25 (Bangla 1.35); H2 26/34 lh 1.3; H3 20/24 lh 1.35; body 16/17 lh 1.7 Bangla, 1.6 English; small 14 lh 1.6 (min); button 16 semibold. Use `clamp()` for fluid headings. Line length 60-72ch.

### Tokens **[I]**
- Spacing: 4px base; section padding 56px mobile / 96px desktop; card padding 20/28.
- Radius: 10 (inputs/buttons), 16 (cards), 24 (hero/bento tiles), full (chips).
- Shadow: sm `0 1px 2px rgb(8 42 94/.08)`; md `0 8px 24px -8px rgb(8 42 94/.18)`; focus ring 3px #1363DF at 40% + 2px white offset. Tint shadows navy, not black.
- Tap targets: min 44x44 (button height 48 primary). Gap between adjacent targets 8px.
- Borders: 1px #DCE6F5 on cards instead of heavy shadows (cheaper to paint).

### Motion rules **[I]**
- 150-250 ms ease-out for UI, 400 ms max for reveal; animate only `transform` and `opacity`.
- Honour `prefers-reduced-motion` (disable parallax, count-ups, confetti) and `prefers-reduced-transparency`.
- One signature moment per page (hero entrance, result-score ring fill). No looping animation in viewport near text. Pause everything when `document.hidden`.
- Alpine `x-transition` + CSS only; no animation libraries on public pages.

### What makes it "not a template" **[I]**
Bento-style benefit grid with 1 oversized tile (certificate/Level 4 outcome), oversized Bangla numerals for stats, a diagonal or curved navy section divider, real trainer/learner photos (no stock), one illustrated motif derived from the logo's chevron, tinted navy shadows, and Bangla microcopy touches ("শুরু করুন", "সফল হোন") alongside English labels.

## 3. Page-by-page

### Landing
1. Header: logo, BN/EN toggle, phone/WhatsApp, "Enrol" button (amber on navy or brand-600 on white). [S-pattern: 10MS]
2. Hero: outcome headline (what Level 4 lets a trainer do), one-line proof ("N learners, certificate recognised by ..."; only real numbers), primary CTA + secondary "Try a free quiz" (lowest-friction entry). Right side: course card with price and "bKash / Nagad" chips. Mobile: stack, CTA above the fold.
3. Proof strip directly under hero: numbers, awarding-body/partner logos, rating if real.
4. Bento "why": 5-6 tiles (live/recorded, quiz bank, assessor feedback, certificate, support, mobile-friendly).
5. Curriculum accordion by module with lesson counts/duration and lock/free-preview icons; native `<details>` or Alpine; first module open. [S: module outline helps self-selection]
6. Free quiz teaser: interactive 3-question demo (conversion driver and brand differentiator). [I]
7. Testimonials: named, with photo, role, specific result; 3-5, one in first scroll. [S]
8. Pricing card: single plan, price large, what's included checklist, refund/guarantee line adjacent to button, payment logos, EMI/instalment if available. Avoid fake countdowns. [S/I]
9. FAQ (payment, validity, device, refund), then final CTA on navy section.
10. Sticky bottom bar on mobile after hero leaves view: price + "Enrol now" (48px, safe-area padding, hides when the pricing card is visible). [S: sticky CTA; details I]
11. Footer: refund, privacy, terms, helpline, certificate verification (pattern from 10MS). [S]

### Quiz catalogue
Filter chips (level, topic, free/premium), cards with question count, time, difficulty, best score, lock badge for premium (with "unlock" not shame copy). Sort "continue where you left" first. Skeleton loading; paginate rather than infinite scroll. [I]

### Quiz player
- Sticky top: "Question 7 of 20" + determinate bar (not colour only). [S NN/g]
- One question per screen on mobile; large option buttons (min 56px), radio semantics, keyboard 1-4.
- Timer only in "exam mode"; practice mode untimed. Show remaining time as text with `aria-live` announcements at milestones only (not every second). [I]
- Autosave each answer (localStorage + sync) to survive weak connections; "Submit" shows instant loading state and disables button. [S Baymard]
- Question navigator drawer with answered/flagged states (icon + shape). Confirm before submit showing unanswered count.
- Immediate feedback only in practice mode; short explanation with expand.

### Result
Score ring (animated once, reduced-motion safe), pass/fail wording that is plain, per-topic breakdown bars, "review wrong answers", next best action (retry weak topic / upgrade for more), share button. Celebration restrained: one subtle confetti on pass, none on fail. Do not use leaderboards by default. [I]

### Dashboard
Top: "Continue learning" card (last lesson, progress %, one button). Then streak/weekly goal (optional, small), quiz stats, upcoming/recent results, certificate progress, support link. Single column on mobile, bottom tab bar (Home, Courses, Quizzes, Profile; 56px). Progress on course = lessons done/total, shown as number and bar. [I]

### Checkout
- 3 visible steps only if truly 3 (Details, Pay, Done); earlier steps clickable; do not change count mid-flow. [S Baymard]
- Order summary pinned (collapsible on mobile) with price, discount, total in ৳ with Bangla/Latin numerals consistent.
- Payment method radio cards with bKash/Nagad logos, short "how it works" (number, OTP, PIN) mirroring gateway steps; manual TrxID fallback field clearly explained if used. [S flow; I fallback]
- Trust: refund policy link, "secure payment" text, support number/WhatsApp, no hidden fees. Disable button + loading on submit; message if gateway takes >5 s. [S]
- Success screen: receipt, "Start course" button, email/SMS confirmation.

### Admin
Dense but calm: neutral slate surfaces with brand-600 accent, 14-15px text, sticky table headers, row actions in kebab, bulk actions, status pills with text, empty states with next action. Desktop-first but usable at 768px; reuse the same tokens. Do not apply marketing gradients or glass. [I]

## 4. Anti-patterns
- Using #1E90FF for body text or white-text buttons (3.24:1 fail).
- Glass cards in every bento tile; blur over busy images; no solid fallback. [S]
- Bento built from clickable divs. [S]
- Justified, letter-spaced, italic or tightly leaded Bangla; Bangla below 16px. [S/I]
- Fake countdown/scarcity, invented student counts or ratings (credibility and legal risk). [I]
- Autoplay hero video, heavy Lottie, parallax on mid-range phones. [I]
- Flashing timers, per-second screen-reader announcements, streak guilt copy. [I]
- Progress bars that stall or misrepresent steps. [S]
- Colour-only correct/wrong or step states. [S]
- Hiding price until late checkout; no refund statement near CTA. [S/I]
- More than 2 font families or 4+ weights loaded.

## 5. Prioritised checklist
**P0 (do first)**
1. Lock palette tokens in Tailwind v4 `@theme` with the contrast table; ban #1E90FF text.
2. Bangla-first type setup: Hind Siliguri/Noto Sans Bengali + Latin pair, 16px min, lh 1.7, no justify.
3. Landing: hero + proof + pricing card with refund and bKash/Nagad chips + mobile sticky CTA.
4. Quiz player: progress bar, autosave, big tap targets, submit loading state.
5. Checkout step indicator and trust block.
**P1**
6. Bento benefit grid, curriculum accordion, testimonials with real names.
7. Result screen with topic breakdown; dashboard "continue" card.
8. Free-quiz teaser on landing.
9. Reduced-motion/transparency handling; focus rings; keyboard on quiz.
**P2**
10. Navy section dividers, aurora blobs, signature micro-interactions (score ring).
11. Admin restyle on shared tokens.
12. Performance budget: LCP < 2.5 s on throttled 4G, hero image AVIF < 80 KB, total fonts < 100 KB; test on a mid-range Android.
13. Validate everything against live 10 Minute School / Shikho / Ostad / Udemy pages in a browser (not covered here).

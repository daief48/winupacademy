# Winup Academy design system (v2)

Source of truth: `resources/css/app.css` (tokens + utilities), `resources/views/components/**`, the three layouts.
Research basis: `docs/DESIGN_RESEARCH.md`. No dark mode is shipped (deliberately: not done fully, so not done). Dark *sections* (navy aurora) are a style, not a theme.

## 1. Tokens
| Token (Tailwind class) | Value | Use |
|---|---|---|
| `brand-600/700` | #1363DF / #0F4FB5 | primary buttons, links, active states (white on brand-600 = 5.4:1) |
| `navy-900/950` | #082A5E / #051B3E | headings, dark sections, footer, admin sidebar |
| `accent` | #1E90FF | **fills, glows, borders, big decorative shapes only. Never text/links (3.24:1).** |
| `sky-glow` | #5CB3FF | text/icons on navy (6.2:1) |
| `gold-500` / `gold-400` | #F5B301 / #FBBF24 | the ONE warm CTA/offer per viewport; **navy-950 text on it**; never as text on light (use `gold-700`) |
| `canvas` | #F4F8FF | page background; `line` #DCE6F5 = card borders |
| shadows | `shadow-card`, `shadow-lift`, `shadow-pop`, `shadow-glow`, `shadow-glow-amber` | layered, navy tinted |
| fonts | Plus Jakarta Sans Variable + Hind Siliguri (self-hosted, swap) | h1/h2 weight 800 with tight tracking (global base) |

Status colours: success emerald-700/800 text, danger red-700/800, warning amber-900 on amber-50 (always with icon or text, never colour alone).
Radii: inputs/buttons `rounded-xl`/`rounded-full`, cards `rounded-2xl`/`rounded-3xl`, hero tiles `rounded-[2rem]`.

## 2. CSS utilities (app.css)
`.container-page` page width. `.glass` / `.glass-dark` (solid fallback; blur only under `@supports`; solid under `prefers-reduced-transparency`; **use on few elements: navbar, chips, sticky bar**). `.gradient-border`, `.gradient-border-spin` (rotating conic border, pricing). `.bg-aurora`, `.bg-aurora-soft` (dark gradient hero backgrounds), `.bg-grid`, `.bg-grid-light`, `.bg-noise`, `.bg-dots`. `.text-gradient` (on light), `.text-gradient-light` (on navy), `.text-gradient-warm` (large headings only). `.lift` (hover raise), `.spotlight` (pointer-follow glow), `.btn-shine`, `.marquee`/`.marquee-track`, `.timeline-rail`/`.timeline-fill`, `.prose-winup`. Add class `on-dark` to any dark surface so focus rings turn cyan. Animations: `animate-aurora`, `animate-float`, `animate-marquee`. Reveal: `data-reveal` (optionally `="scale|left|right"`, `style="--reveal-delay: 120ms"`). Count-up: `<x-public.counter>`. Parallax-lite: `data-parallax="0.06"`. All motion is transform/opacity only and disabled by `prefers-reduced-motion`.
Bangla: any `lang="bn"` element automatically gets min 16px, line-height 1.7, no letter-spacing. Do not justify Bangla, do not add tracking to it.

## 3. Components (all backwards compatible; props listed are additions or existing)
- `<x-button variant size href type block shine>` variants: `primary` (gradient + glow), `amber` (warm CTA, navy label), `navy`, `secondary`, `outline`, `ghost`, `light` and `glass` (for dark backgrounds), `danger`. Sizes `sm md lg xl`. Pill shaped; hover lift; press scale; shine sweep on primary/amber/light.
- `<x-card title variant hover :padding>` variant `default|flat|glass|gradient|dark`; slots `header`, `footer`.
- `<x-badge type|variant>` neutral primary success warning danger info free premium locked + new `offer` (amber) and `dark`.
- `<x-alert type title dismissible>`, `<x-flash>` (left accent bar). `<x-input|select|textarea>` (rounded-xl, 16px text so mobile does not zoom, 4px focus halo), `<x-checkbox>`, `<x-label>`, `<x-error>`.
- `<x-stat-card label value hint icon href>` (gradient icon tile), `<x-table>` (hover rows), `<x-empty-state title description icon>`, `<x-page-header title subtitle eyebrow>` + `actions` slot, `<x-modal name title maxWidth>` (blurred backdrop, focus trap), `<x-icon name>` (unchanged set).
- New: `<x-icon-tile name tone="brand|cyan|amber|navy|soft|glass" size="md|lg">`, `<x-aurora :grid :blobs :noise>` (decorative backdrop; parent must be `relative overflow-hidden on-dark bg-aurora`).
- `public/*`: `<x-public.section-heading eyebrow bn title subtitle center dark highlight>` (`highlight` = substring of title rendered as gradient), `<x-public.page-hero eyebrow bn title subtitle highlight>` (dark inner-page hero that pulls under the navbar; put actions in the slot), `<x-public.counter :value>` ("500+" animates 0 to 500), `<x-public.chip icon label value tone float>`, `<x-public.marquee>` (pass `<li>`s).
- `student/progress-bar`, `quiz/card`, `admin/*`: still work unchanged (progress bar re-skinned).

## 4. Layouts
- `layouts.app`: fixed-height (4.5rem) sticky wrapper with a floating glass pill navbar (shadow + logo shrink on scroll, no layout shift). Hero pages start with `-mt-[4.5rem] pt-[4.5rem]` to sit under it. Footer shows a CTA band on marketing routes only (`$showCta`). Sections: `title`, `meta_description`, `content`, optional `main_class`; stacks `head`, `scripts`.
- `layouts.dashboard`: white sidebar with gradient active pill, glass top bar. `layouts.admin`: navy sidebar (amber unread/pending badges kept), plain white top bar (admin stays calm: no glass/marketing gradients in page bodies; use `card`, `table`, `stat-card`).

## 5. Patterns, do / don't
Do: one amber CTA per viewport; gradient text only on 1-3 words of a big heading; `rounded-3xl` white cards with `border-line shadow-card` on `canvas`; semantic lists/links for bento grids; first-class focus rings; 44px tap targets; real data from settings only.
Don't: use `accent`/#1E90FF for text; stack glass on glass; put amber text on white; letter-space Bangla; animate width/height/top; add looping animation near body text; invent counts, ratings, countdowns or guarantee wording that settings/policies do not support.

## 6. Guidance for the quiz player and checkout (next agents)
Quiz player: show "Question X of N" with a determinate bar (`<x-student.progress-bar>`; text plus bar, not colour only); sticky top bar; one question per screen on mobile with answer options >= 56px tall and radio semantics; timer only for timed/exam quizzes (text, `aria-live` only at milestones, non-flashing); autosave feedback ("Saved" text) after each answer; Submit disables and shows a loading state immediately; confirm unanswered count before submit; correct/wrong always icon + label, never colour only; feedback after each answer only in practice mode.
Checkout: step indicator must match the real steps (do not invent steps; earlier steps stay links; done/current/upcoming differ by icon/label not just colour); pinned order summary (collapsible on mobile); payment methods as radio cards (labels from `PaymentGateway::label()`, only gateways in `GatewayManager::available()`); refund policy link + support contact near the pay button; disable the button and show loading on submit, explain if it takes > 5 s; success screen with receipt and "Start course".

## 7. Screenshots and checks
Verified at 390 / 768 / 1366 with no horizontal overflow on home, courses, about, contact, faq, legal, 404, login, dashboard, admin.

# Plan execution check-list — Dimgent Technologies website

One checkbox per step — this file tracks **step-level progress only**. Detailed per-item state (including `[VERIFY]` resolution and open issues) lives in `PROGRESS.md` in the project root; full acceptance criteria per step are in [plan.md](plan.md) section 4.

**How to use**
- The executing agent ticks a step's single box only when **all** of that step's criteria (bullets under it) pass, adds the date, and updates the Status line.
- `[!]` marks a blocked step — describe it in `PROGRESS.md` → Open issues.
- Verification commands assume the command prefix from plan section 4.0: `PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe`, run from `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`; frontend checks via `npm run build|types:check|check`.
- Decisions are frozen in plan section 1.1 — do not re-decide anything while executing.

**Status:** 3 / 13 steps complete. Launch gate: not passed.

## Steps

- [x] **Step 1 — Baseline and progress file** (date: 2026-12-25)
  - `PROGRESS.md` created in project root (goal, plan reference, command prefix, environment versions); versions recorded (PHP, Laravel via `artisan --version`, Node, npm)
  - Baseline green: `"$PHP" artisan test --compact` (full existing suite) and `npm run build`
  - `PROGRESS.md` updated with the baseline results

- [x] **Step 2 — Strip auth: backend** (date: 2026-12-25)
  - Full `route:list` (incl. vendor routes) shows no login/register/password/verification/two-factor/passkeys/dashboard/settings/`.well-known/passkey-endpoints` routes; Fortify route registration disabled via `Fortify::ignoreRoutes()` (plan [VERIFY #5])
  - Deleted: `routes/settings.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, auth/settings/dashboard tests
  - `HandleInertiaRequests::share()` no longer shares `auth`/`sidebarOpen`; full test suite green

- [x] **Step 3 — Strip auth: frontend** (date: 2026-12-25)
  - Deleted: `pages/auth/`, `pages/settings/`, `pages/Dashboard.vue`, auth layouts/components/composables — **and the dashboard app shell** (`AppLayout.vue`, `layouts/app/`, shell components), deleted now per owner decision (plan said keep until step 5). `Welcome.vue` is kept **as the page served at `/`**, with its dead auth nav/imports removed (step 9 deletes the file)
  - `app.ts` layout resolver cleaned, no auth imports remain; `wayfinder:generate` re-run (no auth endpoints in generated files)
  - `npm run build` + `npm run types:check` green; test suite green (8 tests / 18 assertions)

- [ ] **Step 4 — Content layer** (date: ____)
  - Six classes in `app/Content/` (one per page), copy transcribed from `drafts/content/`
  - `[PLACEHOLDER: …]` markers listed in `PROGRESS.md` → Open issues
  - `tests/Unit/ContentTest.php` green; Pint clean

- [ ] **Step 5 — Site layout, theme, root view, favicon** (date: ____)
  - `resources/js/layouts/SiteLayout.vue` (header with logo ≤ 135×20 CSS px, nav, mobile menu, footer with mailto + Sitestar.by credit)
  - Brand palette from `logo.png` mapped in `resources/css/app.css` `@theme` (light + dark); `app.blade.php` updated (`lang="en"`, default title/meta/OG, favicon links)
  - `npm run build` + `types:check` green; manual dev check done

- [ ] **Step 6 — Image pipeline** (date: ____)
  - Optimized derivatives in `public/images/` (large + gallery sizes); `products_page_pics/` duplicates ignored
  - `public/images/logo.png`, `public/downloads/garand101-product-presentation.pdf`, favicon generated from logo
  - Total `public/images/` < ~3 MB, dimensions verified; plan [VERIFY #7] (GD/WebP) resolved and tool recorded in `PROGRESS.md`

- [ ] **Step 7 — Vue pages: Home + Products** (date: ____)
  - `pages/Home.vue`, `pages/Products.vue` — props-driven, `<Head>` title/description per page
  - Products gallery uses optimized images (`width`/`height`, lazy loading, `photo_garand101_12_2.jpg` included as-is); PDF download + gradiometr.com links present
  - `npm run build` + `types:check` green

- [ ] **Step 8 — Vue pages: Services + Projects + About** (date: ____)
  - `pages/Services.vue`, `pages/Projects.vue`, `pages/About.vue` — props-driven, `<Head>` per page
  - `npm run build` + `types:check` green

- [ ] **Step 9 — Public routes, PageController, page tests** (date: ____)
  - Five GET routes (home, products, services, projects, about) + `PageController` methods returning `Inertia::render` with content props
  - `pages/Welcome.vue` deleted; `wayfinder:generate` re-run
  - `tests/Feature/PagesTest.php` green (200 + Inertia component + content prop per route); manual click-through of all five pages + mobile menu done

- [ ] **Step 10 — Mail & Turnstile backend services** (date: ____)
  - `config/services.php` turnstile keys; `config/mail.php` `mail.to.address`; `.env.example` contains the exact mandated mail block + `MAIL_TO_ADDRESS` + `TURNSTILE_SITE_KEY`/`TURNSTILE_SECRET_KEY`
  - `app/Services/TurnstileVerifier.php` (timeout 5 s, `asForm`, checks JSON `success` **and** `hostname`); `app/Mail/ContactMessageMail.php` + `resources/views/mail/contact-message.blade.php` (synchronous, `{{ }}`-escaped, reply-to visitor)
  - `tests/Unit/TurnstileVerifierTest.php` + `tests/Unit/ContactMessageMailTest.php` green

- [ ] **Step 11 — Contact endpoint backend** (date: ____)
  - `SendContactMessageRequest` per plan 2.3 (CRLF rejection on name/email, honeypot `website` prohibited, `cf-turnstile-response` required, `prepareForValidation()` trim/strip)
  - `POST /contact` named `contact.store` with `throttle:contact`; `RateLimiter::for('contact', …)` in `AppServiceProvider`
  - `tests/Feature/ContactFormTest.php` matrix green: validation, honeypot, Turnstile fail/hostname mismatch → no mail, success → `Mail::assertSent` + flash, 429 on 6th attempt, 419 without CSRF token; full suite green

- [ ] **Step 12 — Contacts page, form frontend, Turnstile widget** (date: ____)
  - `components/TurnstileWidget.vue` (explicit render via `api.js?render=explicit&onload=…`, exposed `reset()`, remount-safe across Inertia navigation) + script tag in `app.blade.php`
  - `pages/Contacts.vue` (mailto `info@dimgent.com` + "Minsk, Belarus" + `useForm` with honeypot, token, inline errors, widget reset after submit/error); site key shared via `HandleInertiaRequests`; GET `/contacts` route + `PageController@contacts` + page test
  - `npm run build` + `types:check` green; manual protocol done (valid submit → toast, empty submit → inline errors, navigate away/back → widget re-renders, resubmit after error → reset); plan [VERIFY #3] resolved

- [ ] **Step 13 — SEO basics, 404, polish, final verification** (date: ____)
  - `public/sitemap.xml` (six `https://dimgent.com` URLs) + updated `public/robots.txt` + branded `resources/views/errors/404.blade.php`
  - Polish pass done (spacing/typography, focus states, input labels, contrast, responsive 360/768/1024/1440 px, keyboard navigation)
  - Final gate green: `artisan test --compact`, `pint --dirty --format agent`, `npm run build`, `types:check`, `check`, `route:list --except-vendor` matches plan section 2.2 exactly; `PROGRESS.md` finalized

## [VERIFY] items (plan section 7)

Reference list — record each item's resolution in `PROGRESS.md` (this file tracks steps only, so no boxes here).

- #1 Host provides `/usr/sbin/sendmail` and PHP can execute it — confirm with provider before deploy
- #2 Turnstile widget hostnames include `dimgent.com` (+ local `.test` dev host) — Cloudflare dashboard
- #3 Inertia flash toast payload matches `flashToast.ts` — manual submit, step 12
- #4 CSRF middleware is `PreventRequestForgery` (Laravel 13, web group) — confirmed in docs, no action
- #5 `Fortify::ignoreRoutes()` exists in `laravel/fortify ^1.45` — step 2
- #6 Wayfinder form-variant flag (`--with-form`) — `wayfinder:generate --help`, step 11
- #7 PHP GD / WebP availability on Herd PHP 8.5 — step 6
- #8 PHP `intl` extension — not needed (`email:rfc` used); only if `email:dns` is ever requested
- #9 `Inertia::setRootView()` in inertia-laravel ^3 — optional, only if per-page server-rendered OG is wanted later
- #10 OPcache startup warning is cosmetic — documented in plan section 0, no action
- #11 No passkey/two-factor routes remain after step 2 — `route:list`
- #12 `php artisan make:class` availability — step 4

## Launch gate

- [ ] **Launch gate passed** (date: ____) — all conditions below met
  - All 13 steps ticked above
  - Owner has resolved every `[PLACEHOLDER: …]` listed in `PROGRESS.md` → Open issues
  - Deployment checklist (plan section 5) executed, including production `.env` and the Turnstile hostname check (#2)
  - End-to-end contact form test on production: success toast + email arrives at `info@dimgent.com`; 6 rapid submissions → 429

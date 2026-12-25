# Dimgent Technologies — Website Development Plan

**Status:** plan only — no application code has been written yet.
**Prepared:** 2026-12-25, after two structured decision rounds with the project owner (all decisions in section 1 are confirmed).
**Execution model:** this plan is written for an AI agent with a 131,000-token context window. It is split into 13 self-contained steps, each designed to stay below ~80,000 tokens of context use (estimate per step in section 4). A `PROGRESS.md` file in the project root tracks state between steps.

---

## 0. Verified environment and versions

Every version below was read from this repository's own `composer.json` / `package.json` or verified by running the tool. No separately attached `composer.json`/`package.json` existed (the code-attachments folder was empty), so the repo files are the source of truth.

| Component | Version | Source / how verified |
|---|---|---|
| PHP | 8.5.14 (task requires 8.5; `composer.json` allows `^8.3`) | ran `php -n -v` via Herd |
| Laravel Framework | 13.49.0 (`composer.json`: `^13.17`) | ran `artisan --version` |
| Inertia (server) | `inertiajs/inertia-laravel ^3.0` (v3) | `composer.json` |
| Inertia (client) | `@inertiajs/vue3 ^3.0.0`, `@inertiajs/vite ^3.0.0` | `package.json` |
| Vue | `^3.5.13` | `package.json` |
| Tailwind CSS | `^4.1.1` + `@tailwindcss/vite ^4.1.11`, CSS-first (no `tailwind.config.*`) | `package.json`, repo scan |
| Build tool | **vite-plus** (`vp`) wrapping Vite — use the npm scripts (`npm run build`, `npm run dev`, `npm run check`, `npm run types:check`), **not** raw `vite` | `package.json` scripts, `vite.config.ts` |
| Tests | Pest `^5.5` + `pest-plugin-laravel`; phpunit.xml sets sqlite `:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array` | `composer.json`, `phpunit.xml` |
| Code style | Pint `^1.27`, Larastan `^3.9` | `composer.json` |
| Wayfinder | `laravel/wayfinder ^0.1.14` + `@laravel/vite-plugin-wayfinder` (`formVariants: true`) | `composer.json`, `vite.config.ts` |
| Fortify | `^1.45.0` — present in the starter kit, **to be stripped** (section 1) | `composer.json` |
| Node / npm | v24.11.0 / 10.8.3 | ran `node -v`, `npm -v` |

**Environment quirks (verified on this machine):**

- `php` is **not** on the Git Bash PATH. PHP runs via Laravel Herd: `/c/Users/lenovo/.config/herd/bin/php85/php.exe` (verified working, `artisan` responds).
- Every PHP/artisan invocation prints two cosmetic warnings (`Zend OPcache requires Zend Engine API version …`). They do not affect execution (verified). Pipe through `grep -v OPcache` when clean output matters. Do **not** use `php -n` for artisan/test runs — it would skip ini-loaded extensions (pdo_sqlite, possibly GD).
- Local dev runs on Herd (`.test` host in `APP_URL`). `docs/` exists and is empty. `.ai/rules` does not exist. Git repo on `main`, one commit, clean tree.
- `public/` already contains starter-kit `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `robots.txt` (to be replaced/updated).

**Documentation verification note:** the APIs referenced in this plan were checked against version-specific docs for this project's installed packages via Laravel Boost `search-docs` (`laravel/framework@13.x`, `inertiajs/inertia-laravel@3.x`) and official Cloudflare Turnstile / Inertia v3 documentation. Anything not fully confirmed is marked `[VERIFY]` and collected in section 7. Notable version-specific findings already baked into this plan:

- Laravel 13 CSRF middleware is `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` (in the `web` group by default; two-layer: `Sec-Fetch-Site` check + token fallback).
- Inertia v3 flash data: `Inertia::flash([...])->back()`, readable as `page.flash` and via the global `flash` router event — which is exactly what the existing `resources/js/lib/flashToast.ts` listens for (`detail.flash.toast` with `{ type, message }`).
- Cloudflare siteverify always returns HTTP 200 — the JSON `success` field must be checked; `hostname` should be validated against the expected domain; tokens are single-use and expire (~5 min).

---

## 1. Assumptions and open questions

### 1.1 Settled decisions (confirmed with the owner)

| Area | Decision |
|---|---|
| Scope | Six public pages — Home, Products, Services, Projects, Contacts, About. English only. No admin panel, no blog, no CMS, no user accounts. Content changes happen via code edits + redeploy. |
| Auth | The starter-kit Fortify surface is **stripped**: auth routes, auth/settings/dashboard pages, navigation links, and the related tests are removed (owner approval given, as required by AGENTS.md). The `laravel/fortify` **package stays installed but unused** (removing a dependency needs separate approval). Leftover `users`/`passkeys`/`two_factor` tables and the `User` model/factory stay in place; cleanup only with separate approval. |
| Rendering | Pure client-side-rendered Inertia v3 SPA. **No SSR** in v1 (owner decision). |
| Content storage | Page copy lives in **PHP arrays, one content class per page** under `app/Content/`, passed to Vue pages as Inertia props. Vue pages stay presentational. |
| Contact form | Fields: **name, email, message** + hidden honeypot. Cloudflare Turnstile (invisible) with mandatory server-side verification. Rate limiting. CSRF. Server-side validation + sanitization incl. email header-injection protection. **No auto-reply** to the visitor; on-screen confirmation via the existing flash-toast mechanism. Recipient: `info@dimgent.com` via a new `MAIL_TO_ADDRESS` env key. Nothing is stored in the database. |
| Mail | `sendmail` transport (never PHP `mail()` directly). `.env.example` gains the mandated block (section 5). Mail is sent **synchronously** (no queue worker on shared hosting). |
| Hosting / domain | Classic Linux shared hosting or VPS with `/usr/sbin/sendmail` available. Production URL `https://dimgent.com` with HTTPS redirect. The owner **already has Turnstile keys**; the widget's allowed hostnames must include `dimgent.com` and the local `.test` dev host. |
| Database | Keep SQLite exactly as the starter kit configures it (sessions/cache/queue in DB). No content, no form submissions in the DB. |
| Branding | Palette derived from `drafts/pics/logo.png`, mapped onto the existing Tailwind v4 CSS-variable theme in `resources/css/app.css` (light + dark). Instrument Sans kept (already loaded via bunny fonts). `logo.png` used as-is, displayed at ≤ 135×20 CSS px in the header. Favicon generated from the logo. |
| Content calls | The "Website design by Sitestar.by" credit is **kept** in the footer. `photo_garand101_12_2.jpg` (Russian caption baked into the image) is **used as-is**. Contacts page shows a `mailto:info@dimgent.com` link, the form, and a "Minsk, Belarus" line. Products page links the presentation PDF (shipped as a public download) and `www.gradiometr.com`. |
| Images | ~22 MB of source photos are optimized (resized + compressed) into `public/images/`; `drafts/pics/products_page_pics/` is a byte-identical duplicate set and is ignored (top-level files are used). `drafts/` itself is source material only and is never shipped. |

### 1.2 Assumptions (explicit; veto any of these)

1. No analytics and no cookie banner in v1 (none were requested; Turnstile is privacy-friendly). If analytics are added later, revisit consent requirements.
2. Mail is sent synchronously (`Mail::send`, mailable does not implement `ShouldQueue`); production `.env` sets `QUEUE_CONNECTION=sync` because shared hosting runs no queue worker.
3. SEO without SSR: per-page `<Head>` titles/descriptions (client-rendered; Google indexes JS-rendered Inertia pages), plus static default OG/meta tags in the Blade root view. Social link unfurlers (Telegram/WhatsApp/LinkedIn) will see the default tags only — accepted limitation, see Risks.
4. Standard SEO basics are included: `robots.txt` (already in `public/`, updated) and a static `public/sitemap.xml` with the six page URLs.
5. Rate limit proposal: **5 contact submissions per 10 minutes per IP** (`Limit::perMinutes(10, 5)`), tunable in one place (`AppServiceProvider`).
6. Honeypot: a single hidden text field named `website`, rejected server-side if filled. No time-trap in v1 (optional hardening, see Risks).
7. Local development keeps `MAIL_MAILER=log` in the local `.env` (no sendmail binary on Windows); `.env.example` documents the production `sendmail` values as mandated.
8. Image optimization runs on this Windows machine using PHP GD if available, else PowerShell `System.Drawing` (verified present). WebP output only if the tool supports it; otherwise optimized JPEG/PNG.
9. A custom branded 404 page is included (simple Blade error view).
10. The 173 KB `garand101_product_presentation.pdf` is shipped as-is; its binary content was not inspected (could not be read with available tools).

### 1.3 Open questions (non-blocking; listed for the record)

- The exact hosting provider is unnamed — the deployment checklist (section 5) contains host-specific verification items.
- Apex vs `www` subdomain canonicalization is undecided; plan assumes apex `dimgent.com`.
- The drafts contain **no numeric Garand-101 specifications** (resolution, weight, battery life, price) and **no phone number or street address**. The plan does not invent them; any such content must be supplied by the owner. Until then, marked placeholders are used (section 3.2).
- Whether per-page server-rendered meta (via `Inertia::setRootView`, `[VERIFY #9]`) is worth adding later for link unfurlers.

---

## 2. Architecture

### 2.1 Request flow

```
Browser → Laravel route (web group: sessions, CSRF via PreventRequestForgery)
        → GET pages: PageController → Inertia::render(page, ['content' => …]) → app.blade.php + JSON payload → Vue SPA
        → POST /contact: throttle:contact → SendContactMessageRequest (validation + honeypot + sanitization)
          → TurnstileVerifier (server-side siteverify) → Mail::send(ContactMessageMail) [sync, sendmail transport]
          → Inertia::flash(toast)->back() → existing flashToast.ts shows the result
```

### 2.2 Routes (final state)

| Method | URI | Name | Action | Middleware |
|---|---|---|---|---|
| GET | `/` | `home` | `PageController@home` | web |
| GET | `/products` | `products` | `PageController@products` | web |
| GET | `/services` | `services` | `PageController@services` | web |
| GET | `/projects` | `projects` | `PageController@projects` | web |
| GET | `/about` | `about` | `PageController@about` | web |
| GET | `/contacts` | `contacts` | `PageController@contacts` | web |
| POST | `/contact` | `contact.store` | `ContactController@store` | web + `throttle:contact` |
| GET | `/up` | — | health (existing) | web |

All auth/settings/dashboard/passkeys routes are removed (step 2). Route names are consumed in Vue via **Wayfinder-generated functions** (`@/routes/...`, `@/actions/...`); run `php artisan wayfinder:generate` after every route change.

### 2.3 Backend classes

- **`app/Http/Controllers/PageController.php`** — six methods (`home`, `products`, `services`, `projects`, `about`, `contacts`), each returning `Inertia::render('<Page>', ['content' => <ContentClass>::data()])`.
- **`app/Content/{HomePageContent, ProductsPageContent, ServicesPageContent, ProjectsPageContent, ContactsPageContent, AboutPageContent}.php`** — `final class` with `public static function data(): array`, PHPDoc array-shape per AGENTS.md PHP rules. One file per page; copy transcribed from `drafts/content/` (section 3).
- **`app/Http/Requests/SendContactMessageRequest.php`** — `authorize(): true`; `prepareForValidation()` trims all strings and strips CR/LF from `name`/`email` (defense in depth); rules:

| Field | Rules | Notes |
|---|---|---|
| `name` | `required`, `string`, `max:100`, `not_regex:/[\r\n]/` | goes into mail subject/reply-to name → CRLF rejected |
| `email` | `required`, `email:rfc`, `max:255`, `not_regex:/[\r\n]/` | `email:rfc` avoids the `intl`-dependent `dns`/`spoof` styles ([VERIFY #8]); goes into reply-to → CRLF rejected |
| `message` | `required`, `string`, `min:10`, `max:5000` | newlines allowed — body only, never headers |
| `website` | `prohibited` | hidden honeypot; simple bots that fill it are rejected |
| `cf-turnstile-response` | `required`, `string` | Turnstile token; verified server-side by `TurnstileVerifier` |

- **`app/Http/Controllers/ContactController.php`** — `store(SendContactMessageRequest $request)`: verify Turnstile token → on failure `back()->withErrors(...)`; on success `Mail::to(config('mail.to.address'))->send(new ContactMessageMail($request->validated()))` (synchronous) → `Inertia::flash(['toast' => ['type' => 'success', 'message' => …]])->back()`.
- **`app/Services/TurnstileVerifier.php`** — wraps the HTTP call (verified API shape):

```php
$response = Http::timeout(5)->asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
    'secret'   => config('services.turnstile.secret_key'),
    'response' => $token,
    'remoteip' => $request->ip(),
]);

return $response->successful()
    && $response->json('success') === true
    && $response->json('hostname') === parse_url(config('app.url'), PHP_URL_HOST);
```

  (siteverify always answers HTTP 200 — checking the JSON `success` field and `hostname` is mandatory per Cloudflare docs.)
- **`app/Mail/ContactMessageMail.php`** — mailable with `Envelope` (subject built from the CRLF-sanitized name, `to` from `config('mail.to.address')`, `replyTo` the visitor's validated address) and `Content` (plain-text + Blade view `resources/views/mail/contact-message.blade.php`, all user input output with `{{ }}` escaping). Never builds headers from raw user input — Symfony Mailer's structured API plus the request-level CRLF rejection cover header injection.
- **`AppServiceProvider::boot()`** — adds the named rate limiter (verified Laravel 13 API):

```php
RateLimiter::for('contact', fn (Request $request) => Limit::perMinutes(10, 5)->by($request->ip()));
```

- **Config additions** — `config/services.php`: `'turnstile' => ['site_key' => env('TURNSTILE_SITE_KEY'), 'secret_key' => env('TURNSTILE_SECRET_KEY')]`. `config/mail.php`: `'to' => ['address' => env('MAIL_TO_ADDRESS', 'info@dimgent.com')]`. The existing `sendmail` mailer (`'transport' => 'sendmail'`, `'path' => env('MAIL_SENDMAIL_PATH', …)`) is used as-is; the secret key is read **only** server-side and never shared to the frontend.
- **`app/Http/Middleware/HandleInertiaRequests.php`** — `share()` drops `auth.user`/`sidebarOpen` (auth stripped) and adds `'turnstileSiteKey' => config('services.turnstile.site_key')` (site key is public by design).

### 2.4 Contact-form security matrix (task requirements → implementation)

| Requirement | Implementation | Verified by |
|---|---|---|
| Turnstile client script `https://challenges.cloudflare.com/turnstile/v0/api.js` | Loaded once in `app.blade.php` with `?render=explicit&onload=…` (explicit rendering per Cloudflare docs); `TurnstileWidget.vue` renders into a div on mount | step 12, manual protocol |
| Mandatory server-side verification `POST …/siteverify` | `TurnstileVerifier` (above); failure → validation error, no mail sent | step 10/11 tests with `Http::fake` |
| Works with Inertia navigation (render, reset after submit/error) | Widget component remounts on every Inertia visit → fresh `turnstile.render()`; parent calls exposed `reset()` (`turnstile.reset(widgetId)`) after success/error/expire — tokens are single-use | step 12, manual protocol |
| Keys in `.env`; secret never reaches frontend | `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY`; only the site key is shared as an Inertia prop; secret read only in `TurnstileVerifier` | code review in steps 10–12 |
| Honeypot | Hidden `website` field, `prohibited` rule | step 11 test |
| Rate limiting | Named limiter `contact` (5 / 10 min / IP) + `throttle:contact` on the POST route; 429 automatic | step 11 test |
| CSRF | Nothing to add: `PreventRequestForgery` is in the `web` group (Laravel 13) and Inertia's client automatically sends `X-XSRF-TOKEN` from the `XSRF-TOKEN` cookie. The route is **not** added to any CSRF exception list | step 11 test (POST without token → 419) |
| Server-side validation + sanitization | `SendContactMessageRequest` (rules table above) + `prepareForValidation()` trim/CRLF-strip | step 11 tests |
| Email header-injection protection | CRLF rejected on `name`/`email`; recipient from config (never user input); structured mailable API (Symfony Mailer rejects line breaks in addresses); user input never concatenated into headers | step 10/11 tests |

### 2.5 Frontend structure

- `resources/js/pages/{Home,Products,Services,Projects,About,Contacts}.vue` — presentational, props-driven (`content`), each with `<Head>` title/description.
- `resources/js/layouts/SiteLayout.vue` — public layout: header (logo `≤135×20` CSS px + nav via Wayfinder links + mobile menu toggle using a Vue `ref`), `<main>` slot, footer (mailto link, "Website design by Sitestar.by" credit, copyright).
- `resources/js/components/TurnstileWidget.vue` — explicit render/reset lifecycle (section 2.4), `defineExpose({ reset })`, emits token.
- Reuse existing `resources/js/components/ui/*` (button, input, label, card, …), `resources/js/lib/flashToast.ts` (success/error toasts), `reka-ui`/`lucide` if needed. No new npm dependencies.
- `resources/js/app.ts` — layout resolver simplified: default → `SiteLayout` (auth/settings cases removed in step 3).
- `resources/views/app.blade.php` — `lang="en"`, default title `Dimgent Technologies`, default meta description + static OG tags, Turnstile script tag, logo-derived favicon links.

### 2.6 Directory structure (final, relevant parts)

```text
app/
├── Content/                     (new) one class per page, copy from drafts/content
├── Http/Controllers/PageController.php        (new)
├── Http/Controllers/ContactController.php     (new)
├── Http/Requests/SendContactMessageRequest.php (new)
├── Mail/ContactMessageMail.php                (new)
├── Services/TurnstileVerifier.php             (new)
├── Providers/AppServiceProvider.php           (rate limiter added)
└── Http/Middleware/HandleInertiaRequests.php  (share() updated)
config/services.php, config/mail.php           (turnstile keys, mail.to.address)
resources/js/
├── pages/{Home,Products,Services,Projects,About,Contacts}.vue   (new)
├── layouts/SiteLayout.vue                     (new)
├── components/TurnstileWidget.vue             (new)
├── lib/flashToast.ts                          (reused as-is)
└── app.ts                                     (layout resolver simplified)
resources/views/app.blade.php                  (meta, Turnstile script, favicon)
resources/views/mail/contact-message.blade.php (new)
resources/views/errors/404.blade.php           (new, branded)
resources/css/app.css                          (brand palette in @theme)
public/images/…                                (optimized derivatives, step 6)
public/downloads/garand101-product-presentation.pdf
public/sitemap.xml, public/robots.txt          (updated)
tests/Feature/{PagesTest,ContactFormTest}.php, tests/Unit/{ContentTest,TurnstileVerifierTest,ContactMessageMailTest}.php
PROGRESS.md                                    (project root, maintained every step)
docs/plan.md                                   (this file)
```

### 2.7 Testing strategy (Pest, per AGENTS.md + testing-best-practices)

- **Feature:** every GET page returns 200 and renders the right Inertia component with non-empty `content` props (`assertInertia`); contact form matrix — validation errors (`assertInvalid`/`assertSessionHasErrors`), honeypot filled → rejected + no mail, Turnstile failure (`Http::fake` success=false) → error + no mail, hostname mismatch → rejected, success (`Http::fake` success=true + `Mail::fake`) → `Mail::assertSent(ContactMessageMail::class)` + redirect + flash (`assertInertiaFlash`/`hasFlash`), rate limit → 429 on the 6th attempt, CSRF → POST without token → 419.
- **Unit:** content classes return the required keys; `TurnstileVerifier` true/false/timeout/hostname-mismatch via `Http::fake`; mailable content assertions (`assertTo`, `assertHasReplyTo`, `assertSeeInText`).
- Tests use the phpunit.xml environment (sqlite `:memory:`, array cache/session/mail) — no real sendmail, no real Turnstile calls, no DNS lookups (`email:rfc` only).

---

## 3. Content and images

### 3.1 Source-to-page mapping

| Page | Source file (all readable, verified) | Content class | Vue page | Media used |
|---|---|---|---|---|
| Home | `drafts/content/home_page_content.txt` (1.8 KB, EN; describes company, tagline, trends, Garand-101 showcase, Minsk, old-site nav) | `HomePageContent` | `pages/Home.vue` | `main_photo_of_garand101.jpg` (showcase), `bag_2_forest.jpg` (accent, placement per copy), logo |
| Products | `drafts/content/products_page_content.txt` (1.7 KB, EN; Garand-101 fluxgate magnetometer-gradiometer copy, 7 advantages, target areas, docs links) | `ProductsPageContent` | `pages/Products.vue` | all `photo_garand101_*.jpg` incl. `photo_garand101_12_2.jpg` **as-is** (owner decision), main photo, `bag_2_forest.jpg`; PDF download link; external `www.gradiometr.com` link |
| Services | `drafts/content/services_page_content.txt` (3.7 KB, EN; full-cycle/per-phase development services, advantages, 20+ years / 50+ projects claims) | `ServicesPageContent` | `pages/Services.vue` | none required |
| Projects | `drafts/content/projects_page_content.txt` (1.3 KB, EN; categorized project types: control rooms, testers, gradiometers, gauges, headphones, dimmers, radio extenders, medical devices) | `ProjectsPageContent` | `pages/Projects.vue` | none required |
| Contacts | `drafts/content/contacts_page_content.txt` (120 B stub: email prompt + form mention; **no address present**) | `ContactsPageContent` | `pages/Contacts.vue` | mailto `info@dimgent.com` (owner-confirmed recipient), form, "Minsk, Belarus" line |
| About | `drafts/content/about_us_page_content.txt` (2.8 KB, EN; Minsk development center, 11 experience areas, cost approach) | `AboutPageContent` | `pages/About.vue` | none required |
| Global | `drafts/pics/logo.png` (270×40, 61 KB) | — | `SiteLayout.vue` header/footer, favicon | displayed ≤ 135×20 CSS px |

### 3.2 Content rules for the executing agent

1. Transcribe copy **faithfully** from the draft files — do not invent facts, specs, projects, services, or contact details.
2. Where the drafts are silent (numeric Garand-101 specs, phone, street address), use clearly marked placeholders, e.g. `[PLACEHOLDER: battery life — owner to supply]`, and list them in `PROGRESS.md` under "Open issues" so the owner can fill them before launch.
3. The old-site meta content in `home_page_content.txt` (language switcher EN/PL/RU/BY, "Website design by Sitestar.by") is **not** page copy: the site is English-only (no switcher), but the Sitestar.by credit **is** kept in the footer (owner decision).
4. Contact details shown publicly: only `info@dimgent.com` and "Minsk, Belarus" — both owner-confirmed/sourced from drafts.

### 3.3 Image inventory (verified dimensions and sizes)

| File | Dimensions | Size | Notes |
|---|---|---|---|
| `logo.png` | 270×40 | 61 KB | wide banner; header use ≤ 135×20 CSS px; favicon source |
| `main_photo_of_garand101.jpg` | 1600×1600 | 662 KB | product shot on white; hero/showcase |
| `photo_garand101_5..8,10,11.jpg` (6 files) | 1000×1333 | 1.3–2.0 MB each | portrait field photos |
| `photo_garand101_12_2.jpg` | 568×730 | 436 KB | landscape-ish; **Russian caption baked in** — used as-is per owner decision |
| `bag_2_forest.jpg` | 1000×750 | 955 KB | field/bag photo |
| `garand101_product_presentation.pdf` | — | 177 KB | ship as-is to `public/downloads/`; binary content not inspected |
| `products_page_pics/` (9 files) | identical | ~11.7 MB | **byte-identical duplicates — ignore, use top-level files** |

Total source ≈ 22 MB — far too heavy for the web; optimization is mandatory (step 6).

### 3.4 Image optimization plan

- Output to `public/images/` (e.g. `public/images/products/…`, `public/images/logo.png`), never ship `drafts/`.
- Derivatives per photo: a large variant (max width 1600 for the main photo, 1000 for portrait photos) and a gallery variant (max width 640–800), JPEG quality ~80; **WebP additionally if the tool supports it** (`[VERIFY #7]`), with `<picture>`/fallback or plain `<img>` otherwise.
- Always set `width`/`height` attributes (avoid layout shift) and `loading="lazy"` below the fold; hero image eager.
- Budget: total optimized `public/images/` under ~3 MB.
- Favicon: generate from `logo.png` (e.g. `public/favicon.png` + keep/replace `favicon.ico`/`favicon.svg` links in `app.blade.php`).
- Tooling: prefer a throwaway PHP GD script (check `php -m` for `gd` first, `[VERIFY #7]`); fallback verified available: PowerShell `System.Drawing` resize/save (JPEG/PNG only, no WebP). Remove throwaway scripts afterwards or keep them out of the repo.

---

## 4. Development steps

### 4.0 Execution rules for the AI agent (read first, every step)

1. **Context budget:** you have 131,000 tokens; keep each step's total context use (instructions + files read + docs + command output + generated code + fixes) below ~80,000 tokens. The per-step estimates below are estimates, not guarantees — if a step grows, split it and record the split in `PROGRESS.md`.
2. **Self-contained steps:** never rely on chat history from previous steps. Read `PROGRESS.md` first; it is the handover document.
3. **PROGRESS.md protocol (project root):** at the start of every step read it; at the end update it — completed steps, key decisions, created/changed files, open issues. Keep it short (a page).
4. **Read discipline:** read only the files listed for the current step (plus `PROGRESS.md`, `AGENTS.md`). Never load `vendor/`, `node_modules/`, lock files, build output, or full logs.
5. **Working state:** every step must end with the project in a working, verifiable state — run the step's verification commands and make them pass before finishing.
6. **Project rules:** follow `AGENTS.md` (Laravel Boost guidelines) — use `php artisan make:` commands, Pest tests (`php artisan make:test --pest {name}`, no suite directory in the name), run `vendor/bin/pint --dirty --format agent` after PHP edits, use Wayfinder functions instead of hardcoded URLs, use Boost `search-docs` before relying on ecosystem APIs, and read the `testing-best-practices` skill before writing tests.
7. **No new dependencies** without owner approval (AGENTS.md). Everything in this plan uses built-in Laravel/Inertia/Vue/Tailwind features.

**Command prefix used in every step** (verified on this machine):

```bash
cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe   # Herd PHP 8.5.14; OPcache warnings are cosmetic
"$PHP" artisan …        # e.g. test --compact, route:list, wayfinder:generate
"$PHP" vendor/bin/pint --dirty --format agent
npm run build | dev | check | types:check             # vite-plus scripts, not raw vite
```

---

### Step 1 — Baseline and progress file

- **Goal:** establish a green baseline and create the handover file.
- **Depends on:** nothing.
- **Read:** `AGENTS.md`, `composer.json`, `package.json`, `phpunit.xml`, `PROGRESS.md` (if it exists).
- **Create/change:** `PROGRESS.md` (new).
- **Actions:**
  1. Create `PROGRESS.md` with: project goal, plan reference (`docs/plan.md`), environment command prefix, and a "Step 0 — baseline" entry.
  2. Record exact versions: `"$PHP" -v`, `"$PHP" artisan --version`, `node -v`, `npm -v`.
  3. Run the full existing test suite and the production build to confirm the starter kit is green before any change.
- **Acceptance / verification:**

```bash
"$PHP" artisan test --compact     # all existing tests pass
npm run build                     # succeeds
```

  `PROGRESS.md` exists and records the baseline results and versions.
- **Estimated context:** ~15–25k tokens.

### Step 2 — Strip auth: backend

- **Goal:** remove every auth-related route and backend artifact while keeping the app bootable.
- **Depends on:** step 1.
- **Read:** `routes/web.php`, `routes/settings.php`, `bootstrap/providers.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `app/Actions/Fortify/*`, `app/Http/Controllers/Settings/*`, `app/Http/Middleware/HandleInertiaRequests.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/Auth/*`, `tests/Feature/Settings/*`.
- **Create/change:** delete `routes/settings.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, auth-related tests listed above; edit `routes/web.php`, `bootstrap/providers.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleInertiaRequests.php`.
- **Actions:**
  1. Run `"$PHP" artisan route:list` first and note every auth-related route (login, register, password reset, verification, two-factor, passkeys, dashboard, settings, `.well-known/passkey-endpoints`).
  2. Remove `App\Providers\FortifyServiceProvider::class` from `bootstrap/providers.php` and delete the provider file.
  3. Stop the vendor Fortify provider from registering routes: call `Fortify::ignoreRoutes()` in `AppServiceProvider::boot()` (`[VERIFY #5]` — if the method does not exist in fortify ^1.45, fall back to adding `"laravel/fortify"` to `composer.json` → `extra.laravel.dont-discover` + `composer dump-autoload`, and flag the composer.json edit to the owner). Re-run `route:list` and confirm all auth routes are gone; investigate any that remain (e.g. passkeys) and remove their registration source.
  4. Delete `routes/settings.php` and its `require` in `routes/web.php`; delete the `auth`/`verified` route group in `routes/web.php`.
  5. Delete `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, `config/fortify.php`, and the auth/settings/dashboard test files (owner approval already given). Keep `app/Models/User.php`, the factory, and all migrations untouched.
  6. In `HandleInertiaRequests::share()`, remove the `auth` and `sidebarOpen` entries.
- **Acceptance / verification:**

```bash
"$PHP" artisan route:list --except-vendor   # only / , /up and no auth/settings/dashboard/passkeys routes
"$PHP" artisan test --compact               # remaining tests pass
```

- **Estimated context:** ~30–40k tokens.

### Step 3 — Strip auth: frontend

- **Goal:** remove auth/settings/dashboard Vue code; keep `/` (Welcome) working until step 9 replaces it.
- **Depends on:** step 2.
- **Read:** `resources/js/app.ts`, `resources/js/pages/` (listing), `resources/js/layouts/` (listing), `resources/js/components/` (listing), `resources/js/composables/` (listing), `resources/js/types/` (listing).
- **Create/change:** delete `resources/js/pages/auth/`, `resources/js/pages/settings/`, `resources/js/pages/Dashboard.vue`, auth layouts (`resources/js/layouts/auth/`, `AppLayout.vue` and `resources/js/layouts/app/` if unused after this), auth components (`DeleteUser.vue`, `ManagePasskeys.vue`, `ManageTwoFactor.vue`, `TwoFactorSetupModal.vue`, etc.), `composables/useTwoFactorAuth.ts`; edit `resources/js/app.ts`. **Keep `pages/Welcome.vue`** (still served at `/`).
- **Actions:**
  1. Delete the files listed above (check imports first with grep so nothing referenced remains).
  2. Simplify the layout resolver in `app.ts`: remove the `auth/*` and `settings/*` cases (default layout handling stays; `Welcome` keeps its `null` layout for now).
  3. Regenerate Wayfinder output so generated `routes/`/`actions/` no longer contain auth endpoints: `"$PHP" artisan wayfinder:generate`.
  4. Remove now-unused shared types if grep shows no references.
- **Acceptance / verification:**

```bash
npm run build          # succeeds
npm run types:check    # vue-tsc clean
"$PHP" artisan test --compact
```

- **Estimated context:** ~30–45k tokens (many small deletions).

### Step 4 — Content layer

- **Goal:** transcribe the six draft files into typed PHP content classes.
- **Depends on:** step 1 (independent of 2–3, but run after them to keep diffs clean).
- **Read:** all six files in `drafts/content/` (~11 KB total), one existing `app/` class for style conventions, `AGENTS.md` PHP rules.
- **Create/change:** `app/Content/HomePageContent.php`, `ProductsPageContent.php`, `ServicesPageContent.php`, `ProjectsPageContent.php`, `ContactsPageContent.php`, `AboutPageContent.php`; `tests/Unit/ContentTest.php`.
- **Actions:**
  1. Create each class (`"$PHP" artisan make:class …` if available, `[VERIFY #13]`, else create the file following sibling conventions): `final class`, `public static function data(): array`, PHPDoc array shapes.
  2. Transcribe copy faithfully per section 3.2; use `[PLACEHOLDER: …]` markers for anything the drafts do not contain (numeric specs, phone, address) and list them in `PROGRESS.md` → Open issues.
  3. Structure each array around the page's sections (hero, body sections, CTAs, lists) so Vue pages can render them without logic.
  4. Write `tests/Unit/ContentTest.php`: each class returns a non-empty array containing its required top-level keys.
- **Acceptance / verification:**

```bash
"$PHP" vendor/bin/pint --dirty --format agent
"$PHP" artisan test --compact tests/Unit/ContentTest.php
```

- **Estimated context:** ~25–35k tokens.

### Step 5 — Site layout, theme, root view, favicon

- **Goal:** public layout + brand theme, so pages have somewhere to live.
- **Depends on:** steps 2–3.
- **Read:** `resources/js/app.ts`, `resources/css/app.css` (full), `resources/views/app.blade.php`, `resources/js/layouts/AppLayout.vue` (conventions only), `drafts/pics/logo.png` (view the image to pick colors), `resources/js/components/ui/button.vue` + `input.vue` (conventions).
- **Create/change:** `resources/js/layouts/SiteLayout.vue` (new); edit `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/app.ts`; `public/favicon.*` (from step 6 tooling or a simple PNG copy now).
- **Actions:**
  1. Create `SiteLayout.vue`: header with `<img src="/images/logo.png">` at ≤ 135×20 CSS px, nav links via Wayfinder route functions, mobile menu toggle (Vue `ref` + Tailwind classes), `<main><slot /></main>`, footer with `mailto:info@dimgent.com`, the kept "Website design by Sitestar.by" credit, and copyright.
  2. In `app.css` `@theme`, map colors sampled from `logo.png` onto the existing CSS variables (`--primary`, `--accent`, etc.) for light and dark; keep Instrument Sans; keep the existing radius/shadow scale (Refactoring UI: subtle shadows, consistent spacing scale).
  3. In `app.blade.php`: `lang="en"`, default `<title>Dimgent Technologies</title>`, default meta description + static OG tags, favicon links.
  4. In `app.ts`: make `SiteLayout` the default layout (Welcome still overrides to `null`).
- **Acceptance / verification:**

```bash
npm run build && npm run types:check
"$PHP" artisan test --compact
```

  Manual: `npm run dev`, open the Herd `.test` URL, confirm the header/footer render around the Welcome page.
- **Estimated context:** ~35–50k tokens.

### Step 6 — Image pipeline

- **Goal:** produce web-ready images in `public/`.
- **Depends on:** step 5 (logo placement known).
- **Read:** `PROGRESS.md`, the image inventory in `docs/plan.md` section 3.3 (re-list `drafts/pics/` to confirm).
- **Create/change:** `public/images/**` (new derivatives), `public/images/logo.png`, `public/downloads/garand101-product-presentation.pdf`, `public/favicon.*`.
- **Actions:**
  1. Check tooling: `"$PHP" -m | grep -i gd` (`[VERIFY #7]`). If GD (+WebP) is available, write a throwaway PHP script; otherwise use the verified PowerShell `System.Drawing` fallback (JPEG/PNG only).
  2. Produce derivatives per section 3.4 (large + gallery sizes, JPEG q≈80, WebP if supported). Ignore `drafts/pics/products_page_pics/` (duplicates).
  3. Copy `logo.png` → `public/images/logo.png`; copy the PDF → `public/downloads/garand101-product-presentation.pdf`; generate the favicon from the logo and update `app.blade.php` links if not done in step 5.
  4. Delete throwaway scripts; record output sizes in `PROGRESS.md`.
- **Acceptance / verification:**

```bash
# verify dimensions/sizes of every produced file (PowerShell one-liner pattern from planning):
powershell.exe -NoProfile -Command 'Add-Type -AssemblyName System.Drawing; Get-ChildItem -Path "D:/Projects/laravel_herd_projects/dimgent-com-qwen-local/public/images" -Recurse -File | ForEach-Object { $img = [System.Drawing.Image]::FromFile($_.FullName); Write-Output ($_.Name + " " + $img.Width + "x" + $img.Height + " " + $_.Length); $img.Dispose() }'
du -sh /d/Projects/laravel_herd_projects/dimgent-com-qwen-local/public/images   # target < ~3 MB
npm run build
```

- **Estimated context:** ~25–35k tokens.

### Step 7 — Vue pages: Home + Products

- **Goal:** first two content pages rendered from props.
- **Depends on:** steps 4, 5, 6.
- **Read:** `app/Content/HomePageContent.php`, `app/Content/ProductsPageContent.php`, `resources/js/layouts/SiteLayout.vue`, needed `components/ui/*`, Wayfinder-generated route functions for nav links.
- **Create/change:** `resources/js/pages/Home.vue`, `resources/js/pages/Products.vue`.
- **Actions:**
  1. Build both pages props-driven from their content classes; `<Head>` title + description per page.
  2. Home: hero (tagline + main photo), "what we do", trends/services teasers, Garand-101 showcase section linking to `products()` (Wayfinder), contact/location teaser linking to contacts.
  3. Products: Garand-101 overview, target areas, key technology, advantages list, photo gallery (optimized derivatives, `width`/`height`, lazy loading; include `photo_garand101_12_2.jpg` as-is per owner decision), documentation block with the PDF download link (`/downloads/garand101-product-presentation.pdf`) and the external `https://www.gradiometr.com` link.
  4. Apply Refactoring UI patterns: clear hierarchy (one H1 per page), consistent spacing scale, `max-w-` containers, subtle shadows, responsive grid (mobile-first).
- **Acceptance / verification:**

```bash
npm run build && npm run types:check
"$PHP" artisan test --compact
```

  Pages are not routed yet — verify by temporarily rendering or wait for step 9; build + types must pass.
- **Estimated context:** ~40–60k tokens.

### Step 8 — Vue pages: Services + Projects + About

- **Goal:** remaining content pages (Contacts comes in step 12 with the form).
- **Depends on:** steps 4, 5.
- **Read:** the three content classes, `SiteLayout.vue`, `components/ui/*` as needed.
- **Create/change:** `resources/js/pages/Services.vue`, `Projects.vue`, `About.vue`.
- **Actions:** render each page from its content class with the same design system as step 7 (services list + advantages; projects grouped by category; about: intro, experience areas list, cost approach). `<Head>` per page.
- **Acceptance / verification:**

```bash
npm run build && npm run types:check
"$PHP" artisan test --compact
```

- **Estimated context:** ~30–45k tokens.

### Step 9 — Public routes, PageController, page tests

- **Goal:** wire the five finished pages to URLs; replace Welcome.
- **Depends on:** steps 7–8.
- **Read:** `routes/web.php`, `app/Http/Controllers/Controller.php`, `tests/Feature/ExampleTest.php`, the five content classes.
- **Create/change:** `app/Http/Controllers/PageController.php` (methods `home`, `products`, `services`, `projects`, `about` — `contacts` is added in step 12); edit `routes/web.php`; delete `resources/js/pages/Welcome.vue`; `tests/Feature/PagesTest.php` (new); update/delete `tests/Feature/ExampleTest.php`.
- **Actions:**
  1. Create `PageController` (`"$PHP" artisan make:controller PageController`): each method returns `Inertia::render('<Page>', ['content' => <ContentClass>::data()])`.
  2. Routes: `Route::get('/', [PageController::class, 'home'])->name('home');` etc. for `/products`, `/services`, `/projects`, `/about` (named routes per section 2.2).
  3. Delete `Welcome.vue`; remove its special case from the `app.ts` layout resolver.
  4. `"$PHP" artisan wayfinder:generate` so nav links can use the new named routes.
  5. Write `tests/Feature/PagesTest.php`: each route → 200 + `assertInertia` component name + `content` prop present.
- **Acceptance / verification:**

```bash
"$PHP" artisan route:list --except-vendor
"$PHP" artisan test --compact
npm run build && npm run types:check
```

  Manual: `npm run dev`, click through all five pages, test the mobile menu at a narrow viewport.
- **Estimated context:** ~25–35k tokens.

### Step 10 — Mail & Turnstile backend services

- **Goal:** config, env documentation, Turnstile verifier, mailable — all unit-tested.
- **Depends on:** step 1 (independent); run before step 11.
- **Read:** `config/services.php`, `config/mail.php`, `.env.example`, `app/Providers/AppServiceProvider.php` (style), `tests/Pest.php`.
- **Create/change:** edit `config/services.php`, `config/mail.php`, `.env.example`; create `app/Services/TurnstileVerifier.php`, `app/Mail/ContactMessageMail.php`, `resources/views/mail/contact-message.blade.php`; `tests/Unit/TurnstileVerifierTest.php`, `tests/Unit/ContactMessageMailTest.php`.
- **Actions:**
  1. `config/services.php`: add the `turnstile` key pair (section 2.3). `config/mail.php`: add `'to' => ['address' => env('MAIL_TO_ADDRESS', 'info@dimgent.com')]`.
  2. `.env.example`: apply the mandated mail block **exactly** and add the new keys:

```env
MAIL_MAILER=sendmail
MAIL_SENDMAIL_PATH="/usr/sbin/sendmail -t -i"
MAIL_FROM_ADDRESS="info@dimgent.com"
MAIL_FROM_NAME="Dimgent Technologies"
MAIL_TO_ADDRESS="info@dimgent.com"
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

  (replaces the existing `MAIL_MAILER=log` line in `.env.example`; the **local** `.env` keeps `MAIL_MAILER=log` — no sendmail on Windows.)
  3. Create `TurnstileVerifier` exactly per section 2.3 (timeout 5 s, `asForm`, check `success` **and** `hostname`).
  4. Create `ContactMessageMail` per section 2.3 (envelope + text/Blade content, `{{ }}` escaping, reply-to visitor). Do **not** implement `ShouldQueue` (synchronous send).
  5. Unit tests: verifier — `Http::fake` success / `success:false` / hostname mismatch / connection exception → false; mailable — `assertTo(config('mail.to.address'))`, `assertHasReplyTo`, `assertSeeInText` for name/email/message.
- **Acceptance / verification:**

```bash
"$PHP" vendor/bin/pint --dirty --format agent
"$PHP" artisan test --compact tests/Unit
```

- **Estimated context:** ~30–40k tokens.

### Step 11 — Contact endpoint backend

- **Goal:** `POST /contact` with validation, honeypot, rate limiting, Turnstile, mail — fully feature-tested.
- **Depends on:** step 10.
- **Read:** `routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Services/TurnstileVerifier.php`, `app/Mail/ContactMessageMail.php`, `tests/Pest.php`, an existing feature test for style.
- **Create/change:** `app/Http/Requests/SendContactMessageRequest.php`, `app/Http/Controllers/ContactController.php`; edit `routes/web.php`, `app/Providers/AppServiceProvider.php`; `tests/Feature/ContactFormTest.php`.
- **Actions:**
  1. Create the form request per the rules table in section 2.3 (`prepareForValidation()` trim + CRLF-strip on `name`/`email`; honeypot `website` prohibited; `cf-turnstile-response` required).
  2. Create `ContactController@store` per section 2.3 (verify → mail → `Inertia::flash(['toast' => ['type' => 'success', …]])->back()`; failures → `back()->withErrors(...)` / error toast).
  3. Route: `Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');`
  4. `AppServiceProvider::boot()`: add `RateLimiter::for('contact', fn (Request $r) => Limit::perMinutes(10, 5)->by($r->ip()));`
  5. `"$PHP" artisan wayfinder:generate` (use `--with-form` if confirmed, `[VERIFY #6]`).
  6. Write `tests/Feature/ContactFormTest.php` covering the full matrix in section 2.7 (validation, honeypot, Turnstile fail/hostname mismatch via `Http::fake`, success via `Http::fake` + `Mail::fake` + `assertInertiaFlash`, rate limit 429 on 6th attempt, CSRF 419 without token). Note: tests use array cache, so the limiter resets per test.
- **Acceptance / verification:**

```bash
"$PHP" vendor/bin/pint --dirty --format agent
"$PHP" artisan test --compact tests/Feature/ContactFormTest.php
"$PHP" artisan test --compact     # full suite green
```

- **Estimated context:** ~35–45k tokens.

### Step 12 — Contacts page, form frontend, Turnstile widget

- **Goal:** the public contact form, working across Inertia navigation.
- **Depends on:** steps 9, 11.
- **Read:** `resources/views/app.blade.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/lib/flashToast.ts`, `resources/js/pages/About.vue` (page conventions), Wayfinder-generated contact route function, `docs/plan.md` section 2.4.
- **Create/change:** `resources/js/components/TurnstileWidget.vue`, `resources/js/pages/Contacts.vue`; edit `resources/views/app.blade.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`, `app/Http/Controllers/PageController.php` (add `contacts()`), `tests/Feature/PagesTest.php` (add contacts case).
- **Actions:**
  1. `HandleInertiaRequests::share()`: add `'turnstileSiteKey' => config('services.turnstile.site_key')`.
  2. `app.blade.php`: add `<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileReady" defer></script>` plus a small inline `window.onTurnstileReady` that resolves a shared promise (explicit rendering per Cloudflare docs).
  3. `TurnstileWidget.vue`: on mount, await the ready promise → `widgetId = turnstile.render(el, { sitekey, callback: t => emit('verify', t), 'expired-callback': () => reset(), 'error-callback': () => emit('error') })`; `defineExpose({ reset: () => turnstile.reset(widgetId) })`. Because Inertia unmounts/remounts page components on navigation, the widget re-renders on every visit to Contacts.
  4. `Contacts.vue`: info block (mailto `info@dimgent.com`, "Minsk, Belarus") + form using `useForm` (`name`, `email`, `message`, `website` honeypot hidden off-screen, `cf-turnstile-response`); submit via the Wayfinder-generated URL for `contact.store`; on success/error call `widgetRef.reset()` (tokens are single-use) and `form.reset()` on success; show `form.errors` next to fields; success/error toasts arrive via the existing `flashToast.ts` listener. Add the GET `/contacts` route + `PageController@contacts` + page test.
  5. Set `TURNSTILE_SITE_KEY`/`TURNSTILE_SECRET_KEY` in the **local** `.env` for manual testing (owner has keys; never commit them).
- **Acceptance / verification:**

```bash
npm run build && npm run types:check
"$PHP" artisan test --compact
```

  Manual protocol (with `npm run dev`): submit a valid message → success toast + mail logged (local `MAIL_MAILER=log`); submit with empty fields → inline errors; navigate away and back → widget re-renders and is usable; submit again after an error → widget was reset; honeypot filled (via devtools) → rejected.
- **Estimated context:** ~40–55k tokens.

### Step 13 — SEO basics, 404, polish, final verification

- **Goal:** launch-ready state.
- **Depends on:** all previous steps.
- **Read:** `resources/views/app.blade.php`, `public/robots.txt`, `PROGRESS.md`, any page file needed for the polish pass.
- **Create/change:** `public/sitemap.xml` (new, six URLs, `https://dimgent.com`), `public/robots.txt` (updated, points to sitemap), `resources/views/errors/404.blade.php` (new, branded, links home); polish edits in pages/layout as needed; `PROGRESS.md` (final update).
- **Actions:**
  1. Static default OG/meta tags in `app.blade.php` (already from step 5 — verify) + per-page `<Head>` titles/descriptions (already from page steps — verify all six).
  2. `public/sitemap.xml` with the six canonical URLs; `robots.txt` allows all + `Sitemap: https://dimgent.com/sitemap.xml`.
  3. Branded 404 Blade view.
  4. Polish pass (Refactoring UI): spacing/typography consistency, focus states, labels on all inputs, color contrast, responsive check at 360/768/1024/1440 px, keyboard navigation through nav + form.
  5. Final full verification (below) and wrap up `PROGRESS.md` (all steps done, open issues = placeholder content list + deployment items).
- **Acceptance / verification:**

```bash
"$PHP" artisan test --compact                 # full suite green
"$PHP" vendor/bin/pint --dirty --format agent # no changes needed
npm run build && npm run types:check && npm run check
"$PHP" artisan route:list --except-vendor     # exactly the routes of section 2.2
```

- **Estimated context:** ~30–45k tokens.

---

## 5. Deployment checklist

**Server prerequisites**
- [ ] Linux shared hosting or VPS; PHP 8.3+ (8.5 recommended) with `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`.
- [ ] **`/usr/sbin/sendmail` exists and PHP may execute it** (`sendmail_path`) — confirm with the host before deploying (`[VERIFY #1]`). If the host blocks it, stop and resolve with the owner (the mandated transport depends on it).
- [ ] HTTPS certificate for `dimgent.com` (Let's Encrypt via the host panel) and an HTTP→HTTPS redirect.
- [ ] Node.js is **not** required on the server if `public/build` is uploaded prebuilt (build locally with `npm run build`); no SSR, so no Node process is ever needed in production.

**Build & upload**
- [ ] `composer install --no-dev --optimize-autoloader` on the server (or upload `vendor/` built with the same PHP version).
- [ ] `npm ci && npm run build` locally; upload `public/build` (and `public/images`, `public/downloads`, `public/favicon.*`, `public/sitemap.xml`, `public/robots.txt`).
- [ ] Do **not** upload `drafts/`, `node_modules/`, `.env`, tests, or dev dependencies.
- [ ] Upload `database/database.sqlite` (or create it empty and run `"$PHP" artisan migrate --force`); ensure `storage/`, `bootstrap/cache/`, and the sqlite file are writable by the web server user.

**Production `.env`** (start from `.env.example`):

```env
APP_NAME="Dimgent Technologies"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dimgent.com
APP_LOCALE=en

DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync

MAIL_MAILER=sendmail
MAIL_SENDMAIL_PATH="/usr/sbin/sendmail -t -i"
MAIL_FROM_ADDRESS="info@dimgent.com"
MAIL_FROM_NAME="Dimgent Technologies"
MAIL_TO_ADDRESS="info@dimgent.com"

TURNSTILE_SITE_KEY=<owner's site key>
TURNSTILE_SECRET_KEY=<owner's secret key>
```

- [ ] `php artisan key:generate` (production `APP_KEY`).
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache` (and `migrate --force` if the DB was created empty).

**Cloudflare / Turnstile**
- [ ] In the Cloudflare dashboard, confirm the existing Turnstile widget's **allowed hostnames include `dimgent.com`** (and `www.dimgent.com` if used) plus the local `.test` dev host (`[VERIFY #2]`) — otherwise every verification fails.

**Post-deploy verification**
- [ ] Open all six pages over HTTPS; check the mobile menu at a narrow viewport.
- [ ] Submit the contact form end-to-end: confirmation toast appears and the email arrives at `info@dimgent.com` (check spam folder too — see Risks).
- [ ] Submit 6 times quickly → 429 rate-limit response.
- [ ] Check `storage/logs/laravel.log` for mail/Turnstile errors after the test submissions.
- [ ] Verify `https://dimgent.com/sitemap.xml` and `/robots.txt` are served.

**Ongoing**
- [ ] Back up `database/database.sqlite` and `.env` securely; monitor `storage/logs/laravel.log`.
- [ ] Keep `composer` dependencies updated (notably `symfony/mime` — see Risks).

---

## 6. Risks

| Risk | Impact | Mitigation |
|---|---|---|
| Sendmail deliverability on shared hosting (shared IP reputation, no SPF/DKIM control) | Contact emails land in spam or are rejected | Verify with the host before launch; test end-to-end; if deliverability is poor, the owner may approve switching to an SMTP/API transport later (spec change) |
| Host does not provide/allow `/usr/sbin/sendmail` | Contact form cannot send mail at all | `[VERIFY #1]` before deploying; resolve with owner |
| Turnstile keys not valid for `dimgent.com` | Every submission fails verification | `[VERIFY #2]` in the deployment checklist; verifier logs hostname mismatches |
| No SSR → link unfurlers (Telegram/WhatsApp/LinkedIn) show only default OG tags | Less polished link previews | Accepted (owner decision); static default OG tags in the root view; optional per-page root views via `Inertia::setRootView` (`[VERIFY #9]`) later |
| Fortify package remains installed (unused) | Latent attack surface if routes ever re-register | `Fortify::ignoreRoutes()` (`[VERIFY #5]`) + route:list checks in steps 2 and 13; full removal needs owner approval for the dependency change |
| CRLF/header injection via name/email/reply-to | Mail header manipulation | Request-level CRLF rejection + structured mailable API + Symfony Mailer address validation; keep `symfony/mime` updated (a 2026 CVE affected CRLF handling in `Address`) |
| Honeypot catches only simple bots | Determined bots pass | Turnstile + rate limiting are the primary defenses; optional time-trap hardening later |
| Rate limiter state lives in the cache store | Limits reset if cache is cleared | Acceptable for a contact form; `CACHE_STORE=database` persists across requests on shared hosting |
| SQLite on shared hosting | Write contention under concurrency | Low-traffic marketing site; sessions/cache/queue tables only |
| Image tooling on Windows lacks GD/WebP | Larger page weight, JPEG-only output | PowerShell fallback verified; `[VERIFY #7]` decides early in step 6 |
| Placeholder content shipped by mistake (specs/phone/address missing from drafts) | Incomplete or embarrassing public content | Placeholders are visually marked `[PLACEHOLDER: …]` and tracked in `PROGRESS.md` → Open issues; owner fills them before launch |
| OPcache warning on the dev machine confuses executing agents | Wasted debugging time | Documented in section 0; cosmetic, verified harmless |

---

## 7. `[VERIFY]` items (single list)

1. **Host sendmail support** — confirm the chosen host provides `/usr/sbin/sendmail` and that PHP can execute it (`sendmail_path`). Check with the hosting provider before deployment. (Laravel Cloud's sendmail support was *not* verified and is irrelevant unless the hosting decision changes — its documented mail drivers are API-based.)
2. **Turnstile widget hostnames** — in the Cloudflare dashboard, confirm the owner's existing site/secret keys are valid for `dimgent.com` (and the local `.test` dev host). Check: Cloudflare dashboard → Turnstile → widget settings.
3. **Inertia v3 flash server API** — confirmed via docs: `Inertia::flash([...])->back()`, `page.flash`, global `flash` event, `assertInertiaFlash` in tests. During execution, confirm the exact toast payload shape matches `resources/js/lib/flashToast.ts` (`flash.toast.{type,message}`) with one manual submit.
4. **CSRF middleware name** — confirmed via `laravel/framework@13.x` docs: `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` in the `web` group. No action needed; do not add `/contact` to any exception list.
5. **`Fortify::ignoreRoutes()`** — confirm the method exists in `laravel/fortify ^1.45` (check via Boost `search-docs` scoped to `laravel/fortify`, or grep the vendor package during step 2). Fallback: `composer.json` `extra.laravel.dont-discover` (requires owner approval for the composer.json edit).
6. **Wayfinder form-variant flag** — confirm the exact flag for form variants: `php artisan wayfinder:generate --help` (docs mention `--with-form`; the Vite plugin already has `formVariants: true`).
7. **PHP GD / WebP availability** — run `php -m | grep -i gd` (and check WebP support) on the Herd PHP 8.5 before step 6; decides the image pipeline tool (PowerShell `System.Drawing` fallback is verified available but JPEG/PNG-only).
8. **PHP `intl` extension** — only relevant if `email:dns`/`spoof` validation styles are ever used; this plan uses `email:rfc` precisely to avoid the dependency. Verify with `php -m | grep -i intl` if the owner later wants DNS checks (tests would then need `Validator::fakeDnsLookups()`).
9. **`Inertia::setRootView()` in inertia-laravel ^3** — optional enhancement for per-page server-rendered meta without SSR; confirm via `search-docs` (package `inertiajs/inertia-laravel`) before using.
10. **OPcache startup warning** — cosmetic `Zend Engine API version` mismatch on this machine's Herd PHP; confirmed harmless (artisan runs fine). Optionally fix the php.ini opcache loading; do not use `php -n` for artisan/test runs.
11. **Passkey/2FA route registration source** — during step 2, after removing Fortify routes, re-run `route:list` and confirm no passkeys/two-factor routes remain; if any do, find and remove their registration source.
12. **`php artisan make:class` availability** — confirm via `php artisan list | grep make:class` before step 4; otherwise create content classes as plain files following sibling conventions.

---

*End of plan. Execution starts at section 4, step 1, in a fresh agent session with `PROGRESS.md` as the handover document.*

# PROGRESS.md — Dimgent Technologies website

Handover document between plan steps. **Read this first at the start of every step; update it at the end.**

- **Goal:** convert the Laravel 13 + Inertia v3 + Vue 3 + Tailwind v4 starter kit into a six-page public marketing site (Home, Products, Services, Projects, Contacts, About) with a secured contact form.
- **Plan:** `docs/plan.md` · **Check-list:** `docs/check-list.md` (step-level progress only).

## Environment

- PHP: **8.5.14** (cli, NTS, built Dec 15 2026) via Herd — binary `/c/Users/lenovo/.config/herd/bin/php85/php.exe` (`php` is **not** on the Git Bash PATH).
- Laravel Framework: **13.49.0** · Node: **v24.11.0** · npm: **10.8.3**
- Command prefix (Git Bash, from `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`):

```bash
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe
"$PHP" artisan …                          # test --compact, route:list, wayfinder:generate
"$PHP" vendor/bin/pint --dirty --format agent
npm run build | dev | check | types:check # vite-plus scripts, not raw vite
```

Notes: every PHP/artisan run prints cosmetic `Zend OPcache requires Zend Engine API version …` warnings (and occasional Xdebug step-debug timeout lines) — harmless; filter with `grep -v`. Never use `php -n` for artisan/test runs (it skips ini-loaded extensions).

## Steps

### Step 1 — Baseline and progress file — DONE (2026-12-25)

- Created `PROGRESS.md` (this file). **No application code modified** (`git status` clean apart from this file and `docs/check-list.md`).
- Commands run and results:
  - `"$PHP" -n -v` → PHP 8.5.14 (cli) (NTS Visual C++ 2022 x64)
  - `"$PHP" artisan --version` → Laravel Framework 13.49.0
  - `node -v` → v24.11.0 · `npm -v` → 10.8.3
  - `"$PHP" artisan test --compact` → **PASS — 48 tests, 48 passed, 0 failed, 163 assertions** (~37 s)
  - `npm run build` → **success** (exit 0, "✓ built in 3.73s"; assets in `public/build/`, gitignored)
- Baseline is green; no open blockers.

### Step 2 — Strip auth: backend — DONE (2026-12-25)

- Commands run and results:
  - `"$PHP" artisan route:list` (full, before) → **47 routes**; 40 auth-related: Fortify (login/logout/register, password reset+confirm, email verify, two-factor), Passkeys (login/register/confirm, `.well-known/passkey-endpoints`), dashboard, 7 settings routes. Kept: `/`, `/up`, `_boost/browser-logs`, 2 Inertia DevTools, 2 storage.
  - `composer show laravel/fortify` → **v1.45.0** · `composer show laravel/passkeys` → **v0.3.1**
  - [VERIFY #5]: `method_exists(Laravel\Fortify\Fortify::class, "ignoreRoutes")` → **true** (tinker). `Fortify::ignoreRoutes()` called in `AppServiceProvider::register()` (register phase precedes the vendor provider's boot phase). **No composer.json fallback needed/approved.**
  - `"$PHP" artisan route:list` (full, after) → **7 routes**: `/`, `/up`, `_boost/browser-logs`, `_inertia/devtools/entries(/{id})`, `storage/{path}` (GET/PUT). **Zero** login/logout/register/password/verification/two-factor/passkeys/dashboard/settings/`.well-known/passkey-endpoints` routes — behavioral check covers vendor Fortify **and** Passkeys routes.
  - `"$PHP" vendor/bin/pint --dirty --format agent` → passed
  - `"$PHP" artisan test --compact` → **PASS — 8 tests, 8 passed, 18 assertions** (baseline 48/163; delta = 10 deleted auth/settings/dashboard test files).
- Deleted: `routes/settings.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, `tests/Feature/DashboardTest.php`, `tests/Feature/Auth/*` (7 files), `tests/Feature/Settings/*` (2 files).
- Edited: `routes/web.php` (only `/` → Welcome remains), `bootstrap/providers.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleInertiaRequests.php` (`auth`/`sidebarOpen` shares removed).
- Bootability: app boots fine with `config/fortify.php` deleted (no fallback needed). `User` model, factory, migrations, and both vendor packages untouched.
- `git diff` verified: changes limited to the files above (+ pre-existing `docs/prompt_step2.md`, preserved). No `resources/` or `public/` changes. Generated frontend files still contain auth endpoints — expected until Step 3.

**Next:** Step 3 — Strip auth: frontend (plan section 4).

## Key decisions

All settled decisions are frozen in `docs/plan.md` section 1.1 — do not re-decide or restate them.

## Open issues

none
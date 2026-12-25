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

### Step 3 — Strip auth: frontend — DONE (2026-12-25)

- Commands run and results (all green):
  - `"$PHP" artisan wayfinder:generate` → regenerated `resources/js/actions/` + `resources/js/routes/`; generator removed all stale auth files itself (no manual cleanup needed). Post-generation and post-build greps: **zero** auth leftovers (fortify/passkey/settings/login/register/password/two-factor/verification/profile/security/appearance/user-password/well-known/dashboard); survivors = `home` (`/`), `/up` HealthCheck, storage, Boost browser-logs, Inertia DevTools.
  - `npm run build` → **success** (exit 0, "✓ built in 1.13s").
  - `npm run types:check` → **clean** (vue-tsc --noEmit, exit 0).
  - `"$PHP" artisan test --compact` → **PASS — 8 tests, 8 passed, 18 assertions** (unchanged from Step 2; ~0.7 s).
  - Final sweep grep over all of `resources/js` for every deleted module (types/auth, composables, layouts, `@/routes/*` auth endpoints, deleted components): **no references remain**.
- Deleted (44 files, all under `resources/js/`):
  - `pages/`: `Dashboard.vue`, `auth/` (7), `settings/` (3).
  - `layouts/` (7): `AppLayout.vue`, `AuthLayout.vue`, `app/` (2), `auth/` (3), `settings/Layout.vue` — **dashboard app shell deleted now (owner-confirmed deviation 1: plan said keep until Step 5; recoverable via `git show HEAD:resources/js/layouts/AppLayout.vue`)**.
  - `components/` (24, top-level only): auth/settings-specific (`DeleteUser`, `ManagePasskeys`, `ManageTwoFactor`, `TwoFactorSetupModal`, `TwoFactorRecoveryCodes`, `PasskeyItem`, `PasskeyRegister`, `PasskeyVerify`, `PasswordInput`, `AppearanceTabs`) + dashboard shell (`AppShell`, `AppContent`, `AppHeader`, `AppSidebar`, `AppSidebarHeader`, `NavMain`, `NavUser`, `NavFooter`, `UserInfo`, `UserMenuContent`, `AppLogo`, `AppLogoIcon`, `Breadcrumbs`, `PlaceholderPattern`).
  - `composables/` (3): `useTwoFactorAuth.ts`, `useCurrentUrl.ts`, `useInitials.ts` (`useAppearance.ts` kept — `app.ts` calls `initializeTheme()`).
  - `types/` (2): `auth.ts`, `navigation.ts` (grep-confirmed unreferenced after deletions).
- Edited (5 files):
  - `pages/Welcome.vue` — **minimal edit (owner-confirmed deviation 2: "keep Welcome.vue" = page stays served at `/`)**: dropped `Link` import and the `dashboard`/`login`/`register` route imports, deleted the auth-only `<header>` nav block; everything else byte-identical. Step 9 deletes the file.
  - `app.ts` — removed AppLayout/AuthLayout/SettingsLayout imports; resolver keeps `Welcome → null`, `default → null` (no layout until Step 5 makes SiteLayout default). Title callback, focus directive, progress color, `initializeTheme()`, `initializeFlashToast()` untouched.
  - `types/global.d.ts` — removed `Auth` import and `auth`/`sidebarOpen` shared-prop entries; kept `name`, index signature, module augmentations.
  - `types/index.ts` — re-exports only `./ui` now.
  - `types/ui.ts` — removed `AppVariant` (grep: used only by deleted AppShell/AppContent); kept `Appearance`, `ResolvedAppearance`, `FlashToast`.
- Kept as instructed: generic primitives `Heading.vue`, `AlertError.vue`, `InputError.vue`, `TextLink.vue` (temporarily unreferenced; `InputError` reused in Step 12), all of `components/ui/**` (incl. orphaned `ui/sidebar`, `ui/input-otp`), `lib/flashToast.ts`, `lib/utils.ts`, `types/vue-shims.d.ts`. Backend (`app/`, `routes/`, `config/`, `bootstrap/`, `tests/`, `public/`) untouched; no dependencies removed; no commits/branches/stashes. `git status` diff vs pre-step baseline: changes limited to `resources/js/**` + PROGRESS.md + docs/check-list.md.

**Next:** Step 4 — Content layer (plan section 4).

## Key decisions

All settled decisions are frozen in `docs/plan.md` section 1.1 — do not re-decide or restate them.

## Open issues

none
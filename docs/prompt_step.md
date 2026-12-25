# Agent prompt — Step 2: Strip auth (backend)

Self-contained prompt for a fresh agent session. Everything needed for this step is below; no prior chat history is assumed. The full plan is `docs/plan.md` — read its sections 0, 1.1, 4.0 and "Step 2" in section 4 for context.

## Context

You are executing **Step 2 of 13** of the development plan for the Dimgent Technologies marketing website. Step 1 (baseline + `PROGRESS.md`) is complete — the starter kit was verified fully green on 2026-12-25 (48 tests / 163 assertions, production build OK). The project is a Laravel 13 + Inertia v3 + Vue 3 + Tailwind CSS v4 starter kit located at:

- Windows path: `D:\Projects\laravel_herd_projects\dimgent-com-qwen-local`
- Git Bash path: `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`

The plan converts this starter kit into a six-page public marketing site (Home, Products, Services, Projects, Contacts, About) with a secured contact form. **Step 2 strips the starter-kit auth surface (Fortify, settings, dashboard) from the backend while keeping the app bootable. The frontend auth code (Vue pages/layouts/components) is removed in Step 3 — do not touch `resources/` in this step.**

## Read first (in this order, and nothing else)

1. `PROGRESS.md` (project root) — the handover document; read the Step 1 entry.
2. `AGENTS.md` (project root) — mandatory project rules (Laravel Boost guidelines).
3. `docs/plan.md` — section 0 (verified environment), section 1.1 (settled decisions — frozen, do not re-decide; pay attention to the **Auth** row), section 4.0 (execution rules), and Step 2 in section 4. Also skim the Step 2 box in `docs/check-list.md` for its acceptance bullets.
4. The Step 2 working files: `routes/web.php`, `routes/settings.php`, `bootstrap/providers.php`, `app/Providers/FortifyServiceProvider.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `config/fortify.php` (skim), plus directory listings of `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, and `tests/Feature/` (to locate the auth/settings/dashboard tests).

Note: `.ai/rules` does not exist in this project (verified; only `.ai/guidelines`), so there are no additional rule files to read.

## Environment (verified on this machine)

```bash
cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe
```

- `php` is **not** on the Git Bash PATH — always invoke PHP via `$PHP` above (Herd PHP 8.5.14; Laravel Framework 13.49.0; Node v24.11.0; npm 10.8.3). `composer` **is** on PATH (both ComposerSetup and Herd copies).
- The default shell on this machine is PowerShell. To run the Git Bash commands above, wrap them: `& 'C:\Program Files\Git\bin\bash.exe' -lc 'cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local && …'` (Git Bash verified present at that path).
- Every PHP/artisan run prints cosmetic noise: two `Zend OPcache requires Zend Engine API version …` warnings plus occasional `Xdebug: [Step Debug] Time-out …` lines. All harmless (verified). Filter with `grep -v -e OPcache -e Xdebug` when output cleanliness matters. **Never use `php -n` for `artisan test` or other artisan runs** — it would skip ini-loaded extensions.
- Frontend commands are npm scripts (vite-plus, not raw `vite`): `npm run build`, `npm run dev`, `npm run check`, `npm run types:check`. Not needed for this step.
- Git repo on `main` with two commits (`first commit`, `Plan and models`); Step 1's outputs (`PROGRESS.md` untracked, `docs/check-list.md` modified) are uncommitted — a dirty tree at start is expected and fine.
- Current backend state (verified 2026-12-25): `bootstrap/providers.php` registers `AppServiceProvider` + `FortifyServiceProvider`; `routes/web.php` contains `Route::inertia('/', 'Welcome')->name('home')` (keep — Step 9 replaces it), an `auth`/`verified` middleware group with the `dashboard` route, and `require __DIR__.'/settings.php'`.

## Task — Step 2: Strip auth (backend)

**Goal:** remove every auth-related route and backend artifact while keeping the app bootable. Owner approval for these deletions — including the auth/settings/dashboard test files — is already given in plan section 1.1, so deleting those tests does not violate the "no test deletion without approval" rule.

**Actions:**

1. Run `"$PHP" artisan route:list` first and note every auth-related route (login, register, password reset, email verification, two-factor, passkeys, dashboard, settings, `.well-known/passkey-endpoints`). Record the before/after route counts in `PROGRESS.md`.
2. Remove `App\Providers\FortifyServiceProvider::class` from `bootstrap/providers.php` and delete the provider file.
3. Stop the vendor Fortify provider from registering routes: call `Fortify::ignoreRoutes()` in `AppServiceProvider::boot()`. This is plan item **[VERIFY #5]** — confirm the method exists in the installed `laravel/fortify ^1.45` (e.g. `"$PHP" artisan tinker --execute 'var_dump(method_exists(\Laravel\Fortify\Fortify::class, "ignoreRoutes"));'` — do not browse `vendor/` source) and confirm by behavior that it takes effect (provider boot order matters; app providers boot before package-discovered ones). Re-run `route:list` and confirm the auth routes are gone. If the method does not exist or the routes remain, use the fallback: add `"laravel/fortify"` to `composer.json` → `extra.laravel.dont-discover` (currently `[]`), run `composer dump-autoload` (its `post-autoload-dump` script runs `artisan package:discover` — OPcache noise there is harmless), and flag the `composer.json` edit to the owner in your report. Investigate and remove the registration source of any route that remains (e.g. passkeys).
4. Delete `routes/settings.php` and its `require` in `routes/web.php`; delete the `auth`/`verified` route group in `routes/web.php`. **Keep the `/` → `Welcome` route (it is served until Step 9) and the `/up` health route.**
5. Delete `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, `config/fortify.php`, and the auth/settings/dashboard test files (`tests/Feature/DashboardTest.php`, `tests/Feature/Auth/*`, `tests/Feature/Settings/*` — confirm actual paths from the listing first). **Keep** `app/Models/User.php`, its factory, and all migrations untouched; the `laravel/fortify` package **stays installed but unused** (removing a dependency needs separate owner approval). If deleting `config/fortify.php` somehow breaks boot (the vendor provider may read it), keep the file and flag it — bootability wins; record the outcome in `PROGRESS.md`.
6. In `HandleInertiaRequests::share()`, remove the `auth` and `sidebarOpen` entries.

**Do not:** edit anything under `resources/` (frontend auth removal is Step 3); run `wayfinder:generate` or hand-edit generated frontend files (they will still contain auth endpoints until Step 3 regenerates them — expected); restore any auth surface just to make tests pass; remove dependencies; create verification scripts; start long-running servers. If a test outside the deleted list fails because of the removed auth surface, investigate, identify the cause, and report it — do not hack around it.

## Acceptance criteria (all must pass)

```bash
"$PHP" artisan route:list --except-vendor   # only GET / and GET /up remain — no auth/settings/dashboard/passkeys routes
"$PHP" artisan test --compact               # remaining tests green — record the new pass/fail counts
"$PHP" vendor/bin/pint --dirty --format agent   # required after PHP edits (AGENTS.md)
```

- `PROGRESS.md` updated: Step 2 entry with date, commands + results (routes before/after, tests before/after, files deleted), the [VERIFY #5] resolution (and whether the fallback was used), and "Next: Step 3".
- `git status --short` shows only the intended backend deletions/edits (`app/`, `routes/`, `bootstrap/`, `config/fortify.php`, `tests/`) plus `PROGRESS.md` and `docs/` — nothing under `resources/` or `public/`.

## Final actions

1. Update `PROGRESS.md` as described above (keep it one page; replace the "Next" line).
2. Tick the Step 2 checkbox in `docs/check-list.md` (`[ ]` → `[x]`, add the date) and update its "Status" line to `2 / 13 steps complete` — only if **all** of that step's bullets pass.
3. Reply with a concise report: commands run and their results, files deleted/changed, the [VERIFY #5] outcome, and any issues or deviations.

## Constraints

- Context budget: keep total usage well under 80,000 tokens (this step is estimated at ~30–40k). Read only the files listed above; never open `vendor/`, `node_modules/`, lock files, or build output.
- Follow `AGENTS.md` at all times (Artisan via the command line, Pest for tests, Pint after any PHP edit, no new dependencies without owner approval).
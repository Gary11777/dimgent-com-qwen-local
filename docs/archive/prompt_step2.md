# Agent prompt — Step 2: Strip auth (backend)

Self-contained prompt for a fresh agent session. Everything needed for this step is below; no prior chat history is assumed. The full plan is `docs/plan.md` — read its sections 0, 1.1, 4.0 and "Step 2" in section 4 for context. Work in the existing `step2` branch; do not create or switch branches. The verified execution corrections below refine the plan's Step 2 instructions where they conflict; the frozen decisions in plan section 1.1 do not change.

## Context

You are executing **Step 2 of 13** of the development plan for the Dimgent Technologies marketing website. Step 1 (baseline + `PROGRESS.md`) is complete — the starter kit was verified fully green on 2026-12-25 (48 tests / 163 assertions, production build OK). The project is a Laravel 13 + Inertia v3 + Vue 3 + Tailwind CSS v4 starter kit located at:

- Windows path: `D:\Projects\laravel_herd_projects\dimgent-com-qwen-local`
- Git Bash path: `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`

The plan converts this starter kit into a six-page public marketing site (Home, Products, Services, Projects, Contacts, About) with a secured contact form. **Step 2 strips the starter-kit auth surface (Fortify, settings, dashboard) from the backend while keeping the app bootable. The frontend auth code (Vue pages/layouts/components) is removed in Step 3 — do not touch `resources/` in this step.**

## Read first (in this order)

1. `PROGRESS.md` (project root) — the handover document; read the Step 1 entry.
2. `AGENTS.md` (project root) — mandatory project rules (Laravel Boost guidelines).
3. `docs/plan.md` — section 0 (verified environment), section 1.1 (settled decisions — frozen, do not re-decide; pay attention to the **Auth** row), section 4.0 (execution rules), and Step 2 in section 4. Also read the Step 2 box in `docs/check-list.md`. Its route bullet is a progress tracker, not a substitute for the full-route acceptance criteria below; if it still relies on `--except-vendor`, correct that bullet before ticking Step 2.
4. The Step 2 working files: `routes/web.php`, `routes/settings.php`, `bootstrap/app.php`, `bootstrap/providers.php`, `app/Providers/FortifyServiceProvider.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `config/fortify.php` (skim), and `composer.json` (needed for version checks and any explicitly approved fallback), plus directory listings of `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, and `tests/Feature/` (to locate the auth/settings/dashboard tests).

Note: `.ai/rules` does not exist in this project (verified; only `.ai/guidelines`), so there are no additional rule files to read. Additional reads are allowed only when explicitly required by an action below.

## Environment (verified on this machine)

Run these commands in Git Bash:

```bash
cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe
export PATH="$(dirname "$PHP"):$PATH"
export XDEBUG_MODE=off
```

- `php` is not initially on the Git Bash PATH. Always invoke PHP directly via `$PHP` above (Herd PHP 8.5.14; Laravel Framework 13.49.0; Node v24.11.0; npm 10.8.3). The `PATH` export makes the matching `php` available to Composer; after it, `composer` commands work in this shell. Do not assume that merely finding `composer` on PATH is sufficient.
- The default shell on this machine is PowerShell. To run the Git Bash commands above from PowerShell, wrap them: `& 'C:\Program Files\Git\bin\bash.exe' -lc 'cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local && …'` (Git Bash verified present at that path).
- PHP/artisan can print cosmetic `Zend OPcache requires Zend Engine API version …` warnings. `XDEBUG_MODE=off` prevents the repeated Xdebug client timeouts that can make `route:list` appear to hang; do not use `php -n`, because it skips ini-loaded extensions. Filter remaining OPcache noise with `grep -v -e OPcache -e 'Zend Engine' -e 'Contact Zend'` only when output cleanliness matters.
- Frontend commands are npm scripts (vite-plus, not raw `vite`): `npm run build`, `npm run dev`, `npm run check`, `npm run types:check`. Not needed for this step.
- Before editing, run `git branch --show-current` and `git status --short`, and record the pre-step status/diff file list. The required branch is `step2`; stop and report if it is not checked out or if unexpected changes are present. Preserve all pre-existing changes, including any existing modification to this prompt. Do not assume that `PROGRESS.md` is untracked or that `docs/check-list.md` is modified; inspect the actual state instead.
- Current backend state at the last verification: `bootstrap/providers.php` registers `AppServiceProvider` + `FortifyServiceProvider`; `routes/web.php` contains `Route::inertia('/', 'Welcome')->name('home')` (keep — Step 9 replaces it), an `auth`/`verified` middleware group with the `dashboard` route, and `require __DIR__.'/settings.php'`. `bootstrap/app.php` registers the `/up` health route.

## Task — Step 2: Strip auth (backend)

**Goal:** remove every auth-related route and application-owned auth backend artifact listed below while keeping the app bootable. Retain the artifacts explicitly approved in plan section 1.1. Owner approval for these deletions — including the auth/settings/dashboard test files — is already given, so deleting those tests does not violate the "no test deletion without approval" rule.

**Actions:**

1. Run the full `"$PHP" artisan route:list` before editing and inspect the complete output. Note every auth-related route (login, logout, register, password reset/confirmation, email verification, two-factor, passkeys, dashboard, settings, `.well-known/passkey-endpoints`). Record the exact command and full before/after route counts in `PROGRESS.md`; do not use `--except-vendor` as evidence that vendor auth routes are gone.
2. Remove `App\Providers\FortifyServiceProvider::class` from `bootstrap/providers.php` and delete the provider file.
3. Stop the vendor Fortify provider from registering routes. In `AppServiceProvider::register()` — **not** `boot()` — import `Laravel\Fortify\Fortify` and call `Fortify::ignoreRoutes();`. The installed vendor provider registers routes during its `boot()` method, and package providers are registered before application providers; the register phase therefore runs before the boot phase. Do not repeat the incorrect assumption that application providers boot first.
   - This is plan item **[VERIFY #5]**. Confirm the installed version with `composer show laravel/fortify`, confirm the method exists (for example, `"$PHP" artisan tinker --execute 'var_dump(method_exists(\Laravel\Fortify\Fortify::class, "ignoreRoutes"));'`), and then confirm by behavior with the full `route:list` that vendor Fortify and Passkeys routes are gone. Application-owned dashboard/settings routes may remain until Actions 4–5; do not mistake those expected routes for a failed `ignoreRoutes()` check. Do not browse `vendor/` source for this check.
   - If the method does not exist or any vendor Fortify/Passkeys routes remain, **stop before editing Composer**. Identify every auth provider involved, including `laravel/passkeys`: Fortify 1.45 requires it and it has its own provider, so adding only `laravel/fortify` is not a sufficient generic fallback. Use Boost `search-docs` and `composer show laravel/fortify` / `composer show laravel/passkeys` to determine the required `extra.laravel.dont-discover` entries. Any `composer.json` change requires prior owner approval for those exact entries; if approval or reliable registration-source identification is unavailable, report the step as blocked and do not tick it. Only after approval, edit `composer.json`, run `composer dump-autoload` with the environment prefix above, and re-run the full `route:list`. Never edit `vendor/` or remove dependencies.
4. Delete `routes/settings.php` and its `require` in `routes/web.php`; delete the `auth`/`verified` route group in `routes/web.php`. **Keep the `/` → `Welcome` route (it is served until Step 9) and the `/up` health route.** Verify both in the full route list; they are not expected to appear in `--except-vendor` output.
5. Delete `app/Actions/Fortify/`, `app/Http/Controllers/Settings/`, `config/fortify.php`, and the auth/settings/dashboard test files (`tests/Feature/DashboardTest.php`, `tests/Feature/Auth/*`, `tests/Feature/Settings/*` — confirm actual paths from the listing first). **Keep** `app/Models/User.php`, its factory, and all migrations untouched; the `laravel/fortify` and `laravel/passkeys` packages **stay installed but unused** (removing a dependency needs separate owner approval). If deleting `config/fortify.php` somehow breaks boot (the vendor provider may read it), keep the file and flag it — bootability wins; record the outcome in `PROGRESS.md`.
6. In `HandleInertiaRequests::share()`, remove the `auth` and `sidebarOpen` entries.

**Do not:** edit anything under `resources/` (frontend auth removal is Step 3); run `wayfinder:generate` or hand-edit generated frontend files (they will still contain auth endpoints until Step 3 regenerates them — expected); restore any auth surface just to make tests pass; remove dependencies; edit `vendor/`; change `composer.json` without prior owner approval; create verification scripts; start long-running servers. If a test outside the deleted list fails because of the removed auth surface, investigate, identify the cause, and report it — do not hack around it.

## Acceptance criteria (all must pass)

```bash
"$PHP" artisan route:list       # inspect the full output, including vendor routes
"$PHP" artisan test --compact   # remaining tests green — record the new pass/fail counts
"$PHP" vendor/bin/pint --dirty --format agent   # required after PHP edits (AGENTS.md)
```

- The **full** `route:list` output contains no login, logout, register, password reset/confirmation, email verification, two-factor, passkeys, dashboard, settings, or `.well-known/passkey-endpoints` routes. `/` and `/up` remain. Unrelated vendor routes (for example Boost, Inertia DevTools, or storage routes) are not failures and must not be removed. `--except-vendor` is not acceptance evidence.
- `PROGRESS.md` updated: Step 2 entry with date, exact commands + results (full routes before/after, tests before/after, files deleted), the [VERIFY #5] resolution (including the behavioral Passkeys check and whether an approved fallback was used), and "Next: Step 3".
- Compare `git status --short` and `git diff --name-only` with the pre-step baseline. New changes are limited to the exact files enumerated in Actions 2–6 and Final actions, plus `composer.json` only when its fallback was approved in advance. Preserve pre-existing changes; no new changes under `resources/` or `public/`.

## Final actions

1. Update `PROGRESS.md` as described above (keep it one page; replace the "Next" line).
2. If the Step 2 route bullet in `docs/check-list.md` still relies on `--except-vendor`, correct it to require the full `route:list` and the same auth-route exclusions. Tick the Step 2 checkbox (`[ ]` → `[x]`, add the date) and update its "Status" line to `2 / 13 steps complete` — only if **all** corrected bullets and the acceptance criteria above pass.
3. Reply with a concise report: commands run and their results, files deleted/changed, the [VERIFY #5] outcome (including Passkeys), any fallback approval, and any issues or deviations.

## Constraints

- Context budget: keep total usage well under 80,000 tokens (this step is estimated at ~30–40k). Read only the files listed above plus files explicitly named in an action; never open `vendor/`, `node_modules/`, lock files, or build output. Use Boost `search-docs` and Composer package information for package API/registration investigation; if more source access is needed, stop and ask rather than violating this read discipline.
- Follow `AGENTS.md` at all times (Artisan via the command line, Pest for tests, Pint after any PHP edit, no new dependencies or Composer changes without owner approval).

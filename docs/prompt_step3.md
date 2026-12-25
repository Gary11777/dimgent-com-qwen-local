# Agent prompt — Step 3: Strip auth (frontend)

Self-contained prompt for a fresh agent session. Everything needed for this step is below; no prior chat history is assumed. The full plan is `docs/plan.md` — read its sections 0, 1.1, 2.5, 4.0 and "Step 3" in section 4 for context. Work in the existing `step3` branch; do not create or switch branches. The pre-verified findings and owner-confirmed scope decisions below refine the plan's Step 3 instructions where they conflict; the frozen decisions in plan section 1.1 do not change. Two deviations from the plan's literal Step 3 text were confirmed with the owner while preparing this prompt: **(1)** the dashboard app shell (`AppLayout.vue`, `layouts/app/`, and the shell components) is deleted in this step, not kept until Step 5; **(2)** `Welcome.vue` receives a minimal edit to remove dead auth references — "keep Welcome.vue" means keep the page served at `/`, not keep the file byte-identical.

## Context

You are executing **Step 3 of 13** of the development plan for the Dimgent Technologies marketing website. Step 1 (baseline + `PROGRESS.md`) is complete — the starter kit was verified fully green on 2026-12-25 (48 tests / 163 assertions, production build OK). Step 2 (strip auth: backend) is complete as of 2026-12-25: the full `route:list` shows 7 routes (`/`, `/up`, `_boost/browser-logs`, 2 Inertia DevTools, 2 storage) with zero auth routes; `Fortify::ignoreRoutes()` is called in `AppServiceProvider::register()`; `routes/settings.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `app/Actions/Fortify/`, `app/Http/Controllers/Settings/` and the auth/settings/dashboard tests are deleted; `HandleInertiaRequests::share()` now returns only `name` (plus parent defaults); the suite is green at 8 tests / 18 assertions. The project is a Laravel 13 + Inertia v3 + Vue 3 + Tailwind CSS v4 starter kit located at:

- Windows path: `D:\Projects\laravel_herd_projects\dimgent-com-qwen-local`
- Git Bash path: `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`

The plan converts this starter kit into a six-page public marketing site (Home, Products, Services, Projects, Contacts, About) with a secured contact form. **Step 3 strips the starter-kit auth surface from the frontend (`resources/js`): auth/settings/dashboard pages, layouts, components, composables, types, and the dashboard app shell. The backend is already clean — do not touch `app/`, `routes/`, `config/`, `bootstrap/`, `tests/`, or `public/` in this step. `/` must keep working (served by `Welcome.vue`) until Step 9 replaces it.**

## Read first (in this order)

1. `PROGRESS.md` (project root) — the handover document; read the Step 1 and Step 2 entries.
2. `AGENTS.md` (project root) — mandatory project rules (Laravel Boost guidelines).
3. `docs/plan.md` — section 0 (verified environment), section 1.1 (settled decisions — frozen, do not re-decide; pay attention to the **Auth** row), section 2.5 (final frontend structure), section 4.0 (execution rules), and Step 3 in section 4. Also read the Step 3 box in `docs/check-list.md`. Its "(`Welcome.vue` kept until step 9)" parenthetical means the page stays served at `/` — it does not forbid the minimal edit in Action 3 (owner-confirmed).
4. The Step 3 working files: `resources/js/app.ts`, `resources/js/pages/Welcome.vue`, `resources/js/types/global.d.ts`, `resources/js/types/index.ts`, `resources/js/types/ui.ts`, `package.json` (scripts block only), plus directory listings of `resources/js/pages/`, `resources/js/layouts/`, `resources/js/components/`, `resources/js/composables/`, `resources/js/types/`, and `resources/js/lib/`.

Note: `.ai/rules` does not exist in this project (verified; only `.ai/guidelines`), so there are no additional rule files to read. Additional reads are allowed only when explicitly required by an action below; use `grep` for reference checks instead of opening many files.

## Environment (verified on this machine)

Run these commands in Git Bash:

```bash
cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe
export PATH="$(dirname "$PHP"):$PATH"
export XDEBUG_MODE=off
```

- `php` is not initially on the Git Bash PATH. Always invoke PHP directly via `$PHP` above (Herd PHP 8.5.14; Laravel Framework 13.49.0; Node v24.11.0; npm 10.8.3). The `PATH` export makes the matching `php` available to Composer; after it, `composer` commands work in this shell.
- The default shell on this machine is PowerShell. To run the Git Bash commands above from PowerShell, wrap them: `& 'C:\Program Files\Git\bin\bash.exe' -lc 'cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local && …'` (Git Bash verified present at that path).
- PHP/artisan can print cosmetic `Zend OPcache requires Zend Engine API version …` warnings. `XDEBUG_MODE=off` prevents the repeated Xdebug client timeouts; do not use `php -n`, because it skips ini-loaded extensions. Filter remaining OPcache noise with `grep -v -e OPcache -e 'Zend Engine' -e 'Contact Zend'` only when output cleanliness matters.
- Frontend commands are npm scripts (vite-plus `vp`, not raw `vite`): `npm run build` runs `vp build`; `npm run types:check` runs `vue-tsc --noEmit`. **They are separate commands — `npm run build` does NOT type-check**, which is why both are acceptance criteria below. `npm run dev` is long-running: do not start it. `npm run check` exists but is not required by this step.
- Before editing, run `git branch --show-current` and `git status --short`, and record the pre-step status/diff file list. The required branch is `step3`; stop and report if it is not checked out or if unexpected changes are present. Expected pre-step state: the Step 2 changes recorded in `PROGRESS.md` are committed on `step2` per the owner's workflow — if you instead find them still uncommitted on `step2`, stop and report; do not commit, branch, or stash anything yourself. Preserve all pre-existing changes, including any existing modification to this prompt.
- Current frontend state (pre-verified while preparing this prompt — re-verify with grep, do not blindly trust line numbers):
  - `resources/js/app.ts` imports `AppLayout`, `AuthLayout`, `SettingsLayout`; its layout resolver is a `switch` with cases: `Welcome` → `null`, `auth/*` → `AuthLayout`, `settings/*` → `[AppLayout, SettingsLayout]`, default → `AppLayout`.
  - `resources/js/pages/Welcome.vue` (443 lines): lines 3–4 import `dashboard`/`login`/`register` from `@/routes`; lines 15–41 are a `<header>` block containing only the auth nav links (Dashboard / Log in / Register), including `v-if="$page.props.auth.user"` at line 20; the `Link` import on line 2 is used only inside that header block.
  - `resources/js/types/global.d.ts` declares `sharedPageProps { name, auth: Auth, sidebarOpen }` and imports `Auth` from `@/types/auth` — but `HandleInertiaRequests::share()` has provided only `name` since Step 2.
  - `resources/js/components/NavUser.vue` (line 20) reads `page.props.auth.user` — the dashboard shell depends on shared props that Step 2 removed.

## Task — Step 3: Strip auth (frontend)

**Goal:** remove every auth/settings/dashboard Vue artifact listed below — including the dashboard app shell (owner-confirmed scope) — while keeping `/` (Welcome) working and the build, type-check, and backend test suite green.

**Actions:**

1. Record the pre-step git state (branch + `git status --short`). Run reference greps before deleting (e.g. `grep -rln <Name> resources/js --include='*.vue' --include='*.ts' | grep -v actions/ | grep -v routes/`) so nothing still-referenced is deleted; the delete lists below were verified against the current code, but re-confirm with grep.
2. Delete pages: `resources/js/pages/auth/` (7 files: `ConfirmPassword.vue`, `ForgotPassword.vue`, `Login.vue`, `Register.vue`, `ResetPassword.vue`, `TwoFactorChallenge.vue`, `VerifyEmail.vue`), `resources/js/pages/settings/` (3 files: `Appearance.vue`, `Profile.vue`, `Security.vue`), and `resources/js/pages/Dashboard.vue`. **Keep `resources/js/pages/Welcome.vue`** (edited minimally in Action 3; Step 9 deletes it).
3. Minimally edit `resources/js/pages/Welcome.vue` (owner-confirmed; required — without it `/` crashes at runtime because the `auth` share no longer exists, and `npm run build` / `types:check` fail after Action 9 removes the `login`/`register`/`dashboard` route exports):
   - line 2: `import { Head, Link } from '@inertiajs/vue3';` → `import { Head } from '@inertiajs/vue3';` (`Link` is used only inside the header block being removed);
   - delete lines 3–4 (the `dashboard`/`login`/`register` imports from `@/routes`);
   - delete the entire `<header>…</header>` block (lines 15–41 in the pre-verified state — re-locate by content, not blindly by line number; it contains only the auth nav);
   - leave every other line byte-identical.
4. Delete layouts: `resources/js/layouts/AuthLayout.vue`, `resources/js/layouts/auth/` (`AuthCardLayout.vue`, `AuthSimpleLayout.vue`, `AuthSplitLayout.vue`), `resources/js/layouts/settings/Layout.vue`, **`resources/js/layouts/AppLayout.vue`, and `resources/js/layouts/app/`** (`AppHeaderLayout.vue`, `AppSidebarLayout.vue`) — owner-confirmed: the dashboard shell is deleted now, not kept until Step 5. (If Step 5 later needs layout conventions, `AppLayout.vue` remains readable from git history via `git show HEAD:resources/js/layouts/AppLayout.vue`.)
5. Delete app-level components (everything directly under `resources/js/components/`, not `components/ui/`):
   - auth/settings-specific: `DeleteUser.vue`, `ManagePasskeys.vue`, `ManageTwoFactor.vue`, `TwoFactorSetupModal.vue`, `TwoFactorRecoveryCodes.vue`, `PasskeyItem.vue`, `PasskeyRegister.vue`, `PasskeyVerify.vue`, `PasswordInput.vue`, `AppearanceTabs.vue`;
   - dashboard shell (owner-confirmed scope): `AppShell.vue`, `AppContent.vue`, `AppHeader.vue`, `AppSidebar.vue`, `AppSidebarHeader.vue`, `NavMain.vue`, `NavUser.vue`, `NavFooter.vue`, `UserInfo.vue`, `UserMenuContent.vue`, `AppLogo.vue`, `AppLogoIcon.vue`, `Breadcrumbs.vue`, `PlaceholderPattern.vue`.
   - **Keep** the generic primitives `Heading.vue`, `AlertError.vue`, `InputError.vue`, `TextLink.vue` even though they are temporarily unreferenced — later steps reuse them (e.g. `InputError.vue` for the contact form's inline errors in Step 12). **Keep all of `resources/js/components/ui/**`** — plan section 2.5 explicitly reuses `ui/*` (button, input, label, card, …); do not prune orphaned `ui/` modules (such as `ui/sidebar` or `ui/input-otp`) without owner approval. Keep `resources/js/lib/flashToast.ts` and `resources/js/lib/utils.ts`.
6. Delete composables: `resources/js/composables/useTwoFactorAuth.ts`, `useCurrentUrl.ts`, `useInitials.ts` (all verified used only by the deleted pages/shell). **Keep `useAppearance.ts`** — `app.ts` calls `initializeTheme()` and light/dark theming stays in the final design.
7. Edit `resources/js/app.ts`: remove the `AppLayout`, `AuthLayout`, and `SettingsLayout` imports; in the layout resolver remove the `auth/*` and `settings/*` cases; `Welcome` keeps its `null` case; the **default case now returns `null`** (no layout) until Step 5 makes `SiteLayout` the default — keeping the `switch` shape with `default: return null` or collapsing the resolver to `layout: () => null` are both acceptable. Keep everything else unchanged: the `title` callback, the `focus` directive in `withApp`, the `progress` color, `initializeTheme()`, and `initializeFlashToast()`.
8. Types:
   - Edit `resources/js/types/global.d.ts`: remove `import type { Auth } from '@/types/auth';` and the `auth: Auth;` / `sidebarOpen: boolean;` entries from `sharedPageProps`; keep `name: string`, the `[key: string]: unknown` index signature, and the `vite/client` / `vue` module augmentations. Note: the kept index signature types any leftover `page.props.auth…` read as `unknown`, so `types:check` fails with "Object is of type 'unknown'" on any file you missed — use this as a detection net.
   - Delete `resources/js/types/auth.ts` (`User`/`Auth`/`Passkey`/`TwoFactorConfigContent` — all auth-domain).
   - Delete `resources/js/types/navigation.ts` if grep confirms no remaining references (`BreadcrumbItem`/`NavItem` were used only by the deleted shell).
   - Prune `resources/js/types/ui.ts`: remove `AppVariant` if grep shows no references (it was used by the deleted `AppShell`/`AppSidebar`); keep `Appearance`, `ResolvedAppearance` (used by `useAppearance.ts`) and `FlashToast` (used by `flashToast.ts`).
   - Update `resources/js/types/index.ts` to re-export only the surviving modules (`./ui`). Keep `resources/js/types/vue-shims.d.ts`.
9. Run `"$PHP" artisan wayfinder:generate` so the generated `resources/js/actions/**` and `resources/js/routes/**` no longer contain auth endpoints. Then grep the generated output for auth leftovers (`Fortify`, `Passkeys`, `Settings`, `login`, `register`, `password`, `two-factor`, `verification`, `profile`, `security`, `appearance`, `user-password`, `well-known`). Expected survivors: the `/` home route, `/up` health, storage, Boost browser-logs, and Inertia DevTools entries. If stale generated files remain (the generator does not always clean), delete them manually — generated output is safe to delete and regenerates on the next run. Re-run the grep after `npm run build` as well, since the Wayfinder Vite plugin may regenerate during the build.
10. Final sweep: grep all of `resources/js` for references to every deleted module (`@/types/auth`, `useTwoFactorAuth`, `useCurrentUrl`, `useInitials`, `@/layouts/AppLayout`, `@/layouts/AuthLayout`, `@/routes/login`, `@/routes/register`, `@/routes/dashboard`, …) — nothing may reference a deleted file.

**Do not:** touch `app/`, `routes/`, `config/`, `bootstrap/`, `tests/`, or `public/` (the backend is Step 2's, already clean, and PHP tests do not execute frontend files); edit `vendor/` or `node_modules/`; remove npm or Composer dependencies (the `@laravel/passkeys` npm package and the `laravel/fortify` / `laravel/passkeys` Composer packages stay installed but unused — removal needs separate owner approval); hand-edit Wayfinder-generated files (except deleting stale generated files after Action 9); delete `components/ui/*` or the kept generic primitives listed in Action 5; add or delete tests (none needed this step); create verification scripts; start long-running servers (`npm run dev`); restore any auth surface just to make checks pass; commit, branch, or stash (that is the owner's workflow).

## Acceptance criteria (all must pass)

```bash
npm run build          # vp build succeeds
npm run types:check    # vue-tsc --noEmit clean — build alone does NOT type-check
"$PHP" artisan test --compact   # backend suite still green — Step 2 left 8 tests / 18 assertions; record the actual counts
```

- `npm run build` succeeds and `npm run types:check` is clean. (vue-tsc checks every file under `resources/js`, including unimported ones — orphaned files with type errors still fail the check.)
- Grep evidence: no file in `resources/js` references a deleted module, and the generated `actions/`/`routes/` contain no auth endpoints.
- `/` is still routed to `Welcome` (`routes/web.php` untouched) and `Welcome.vue` no longer references auth props or auth routes.
- `PROGRESS.md` updated: Step 3 entry with date, exact commands + results, the full deleted/edited file lists, the two owner-confirmed deviations (shell deletion scope; `Welcome.vue` minimal edit), and "Next: Step 4".
- Compare `git status --short` and `git diff --name-only` with the pre-step baseline. New changes are limited to `resources/js/**` (deletions plus the edits enumerated in Actions 3, 7, 8), `PROGRESS.md`, and `docs/check-list.md` (plus this prompt file only if modified). No new changes under `app/`, `routes/`, `config/`, `bootstrap/`, `tests/`, or `public/`.

## Final actions

1. Update `PROGRESS.md` as described above (keep it one page; replace the "Next" line with Step 4).
2. In `docs/check-list.md`, correct any Step 3 bullet whose wording conflicts with the executed scope **before** ticking — e.g. clarify that "(`Welcome.vue` kept until step 9)" means kept as the page served at `/` with its dead auth references removed, and that the deleted set includes the dashboard app shell per the owner's decision. Then tick the Step 3 checkbox (`[ ]` → `[x]`, add the date) and update its "Status" line to `3 / 13 steps complete` — only if **all** corrected bullets and the acceptance criteria above pass.
3. Reply with a concise report: commands run and their results, files deleted/changed, the owner-confirmed deviations, and any issues or deviations from this prompt.

## Constraints

- Context budget: keep total usage well under 80,000 tokens (this step is estimated at ~30–45k; many small deletions). Read only the files listed above plus files explicitly named in an action; never open `vendor/`, `node_modules/`, lock files, or build output. Prefer `grep` reference checks over opening files.
- Follow `AGENTS.md` at all times (Artisan via the command line, Pint after any PHP edit — none expected in this step, no new dependencies without owner approval, no test additions or deletions in this step).

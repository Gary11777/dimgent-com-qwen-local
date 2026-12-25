# Agent prompt — Step 1: Baseline and progress file

Self-contained prompt for a fresh agent session. Everything needed for this step is below; no prior chat history is assumed. The full plan is `docs/plan.md` — read its sections 0, 1.1, 4.0 and "Step 1" in section 4 for context.

## Context

You are executing **Step 1 of 13** of the development plan for the Dimgent Technologies marketing website. The project is a Laravel 13 + Inertia v3 + Vue 3 + Tailwind CSS v4 starter kit located at:

- Windows path: `D:\Projects\laravel_herd_projects\dimgent-com-qwen-local`
- Git Bash path: `/d/Projects/laravel_herd_projects/dimgent-com-qwen-local`

The plan converts this starter kit into a six-page public marketing site (Home, Products, Services, Projects, Contacts, About) with a secured contact form. **Step 1 only establishes a verified baseline and creates the progress file — do not modify any application code in this step.**

## Read first (in this order, and nothing else)

1. `AGENTS.md` (project root) — mandatory project rules (Laravel Boost guidelines).
2. `docs/plan.md` — section 0 (verified environment), section 1.1 (settled decisions — frozen, do not re-decide), section 4.0 (execution rules), and Step 1 in section 4.
3. `composer.json`, `package.json`, `phpunit.xml` — skim only.
4. `PROGRESS.md`, if it exists (it should not yet — you will create it).

Note: `.ai/rules` does not exist in this project (verified), so there are no additional rule files to read.

## Environment (verified on this machine)

```bash
cd /d/Projects/laravel_herd_projects/dimgent-com-qwen-local
PHP=/c/Users/lenovo/.config/herd/bin/php85/php.exe
```

- `php` is **not** on the Git Bash PATH — always invoke PHP via `$PHP` above (Herd PHP 8.5.14).
- Every PHP/artisan run prints two cosmetic `Zend OPcache requires Zend Engine API version …` warnings. They are harmless (verified). For clean version output you may use `"$PHP" -n -v`, but **never use `-n` for `artisan test` or other artisan runs** — it would skip ini-loaded extensions.
- Frontend commands are npm scripts (vite-plus, not raw `vite`): `npm run build`, `npm run dev`, `npm run check`, `npm run types:check`.
- Node v24.11.0, npm 10.8.3. Git repo on `main`, one commit, clean working tree.
- `docs/` contains `plan.md`, `check-list.md`, `prompt_step.md`. `PROGRESS.md` does not exist yet.

## Task — Step 1: Baseline and progress file

**Goal:** establish a green baseline and create the handover file `PROGRESS.md`.

**Actions:**

1. Create `PROGRESS.md` in the project root. Keep it short (one page). Required content:
   - project goal (one line) and references: plan `docs/plan.md`, check-list `docs/check-list.md`;
   - environment: PHP path + version, Laravel version, Node/npm versions, and the command prefix above;
   - a "Steps" section starting with the Step 1 entry (see Final actions);
   - "Key decisions": one line pointing to plan section 1.1 (decisions are frozen — do not re-decide or restate them all);
   - "Open issues": initially `none`.
2. Record exact versions into `PROGRESS.md`: `"$PHP" -n -v`, `"$PHP" artisan --version`, `node -v`, `npm -v`.
3. Run the baseline checks below and record their results in `PROGRESS.md`.

**Do not:** edit anything under `app/`, `routes/`, `resources/`, `config/`, `tests/`; install or remove dependencies; create verification scripts; start `npm run dev` (long-running).

## Acceptance criteria (all must pass)

```bash
"$PHP" artisan test --compact    # entire existing suite green — record pass/fail counts
npm run build                    # succeeds — record the result
```

- `PROGRESS.md` exists at the project root with the required content and the baseline results.
- No application code was modified — verify with `git status --short`: only `PROGRESS.md` and `docs/` may appear as new/untracked.

## If the baseline is red

Do **not** fix application code on your own. Investigate only enough to identify the cause, record it in `PROGRESS.md` → Open issues, tick nothing in the check-list, and report back. A red baseline blocks all later steps.

## Final actions

1. Update `PROGRESS.md` with the Step 1 entry: date, commands run, their results, files created.
2. Tick the Step 1 checkbox in `docs/check-list.md` (`[ ]` → `[x]`, add the date) and update its "Status" line to `1 / 13 steps complete`.
3. Reply with a concise report: commands run and their results, files created/changed, and any issues or deviations.

## Constraints

- Context budget: keep total usage well under 80,000 tokens (this step should need roughly 15–25k). Read only the files listed above; never open `vendor/`, `node_modules/`, lock files, or build output.
- Follow `AGENTS.md` at all times (Artisan via the command line, Pest for tests, Pint after any PHP edit — none expected in this step, no new dependencies without owner approval).

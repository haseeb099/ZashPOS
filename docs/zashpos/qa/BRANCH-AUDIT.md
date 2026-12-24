# ZashPOS Branch & Pull Request Audit

Compared against `origin/master` (`5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c`) on `2026-12-23`.

## 1. Non-Dependabot Remote Development Branches (16 total — ALL MERGED)

Every non-Dependabot branch has **0 commits ahead** of `origin/master`. No unmerged feature work exists on any development branch. None were deleted or modified.

| Remote Branch | Tip SHA | Ahead of `origin/master` | Behind `origin/master` | Associated PR | Classification |
| --- | --- | --- | --- | --- | --- |
| `origin/qa/pilot-fixes` | `59d2c1fe5` | 0 | 1 | [#41](https://github.com/haseeb099/ZashPOS/pull/41) | **Merged** |
| `origin/cursor/pos-zashdine-admin-ux-af08` | `f2a2f6d7b` | 0 | 7 | [#39](https://github.com/haseeb099/ZashPOS/pull/39) | **Merged** |
| `origin/cursor/money-path-readiness-0c0a` | `0e2aaae14` | 0 | 24 | [#38](https://github.com/haseeb099/ZashPOS/pull/38) | **Merged** |
| `origin/cursor/fresh-install-readiness-08ee` | `2d23b1865` | 0 | 34 | [#40](https://github.com/haseeb099/ZashPOS/pull/40) | **Merged** |
| `origin/security-staging-dependency-fixes` | `9beb933d6` | 0 | 46 | [#37](https://github.com/haseeb099/ZashPOS/pull/37) | **Merged** |
| `origin/phase-6-card-payments` | `5b2b5ee55` | 0 | 69 | [#36](https://github.com/haseeb099/ZashPOS/pull/36) | **Merged** |
| `origin/phase-5-http-exception-status` | `30fd8fa15` | 0 | 72 | [#35](https://github.com/haseeb099/ZashPOS/pull/35) | **Merged** |
| `origin/phase-5-remote-staging` | `b8f07a231` | 0 | 75 | [#34](https://github.com/haseeb099/ZashPOS/pull/34) | **Merged** |
| `origin/phase-5-deployment-readiness` | `406a5a35f` | 0 | 79 | [#33](https://github.com/haseeb099/ZashPOS/pull/33) | **Merged** |
| `origin/phase-5-package-validation` | `3213b2145` | 0 | 83 | [#32](https://github.com/haseeb099/ZashPOS/pull/32) | **Merged** |
| `origin/phase-4-modifiers` | `b6db49109` | 0 | 91 | [#31](https://github.com/haseeb099/ZashPOS/pull/31) | **Merged** |
| `origin/phase-3b-realtime-waiter-ready` | `7a9d9ab12` | 0 | 95 | [#30](https://github.com/haseeb099/ZashPOS/pull/30) | **Merged** |
| `origin/phase-3a-kitchen-routing` | `c55286baa` | 0 | 99 | [#29](https://github.com/haseeb099/ZashPOS/pull/29) | **Merged** |
| `origin/phase-2c-vue-popups` | `3898068f3` | 0 | 105 | [#28](https://github.com/haseeb099/ZashPOS/pull/28) | **Merged** |
| `origin/phase-2b-dine-in-pos` | `584f8b9f1` | 0 | 108 | [#26](https://github.com/haseeb099/ZashPOS/pull/26) | **Merged** |
| `origin/fix/timezone-canonical-identifiers` | `a3828657d` | 0 | 123 | [#27](https://github.com/haseeb099/ZashPOS/pull/27) | **Merged** |

## 2. Open Dependabot Branches (20 total — Triage Against Current Lockfiles)

All 20 Dependabot branches were generated on `2026-11-02` (131–136 commits behind `origin/master`, prior to PR #37's security lockfile refresh and ZashPOS Phases 2–6). None should be blindly merged.

| PR | Branch | Proposed Bump | Current `master` Locked Version | Triage Classification |
| --- | --- | --- | --- | --- |
| [#1](https://github.com/haseeb099/ZashPOS/pull/1) | `dependabot/composer/vlucas/phpdotenv-5.8.0` | `5.6.3 -> 5.8.0` | `v5.8.1` | **Superseded / Obsolete** (`master` already has `v5.8.1`) |
| [#2](https://github.com/haseeb099/ZashPOS/pull/2) | `dependabot/composer/laravel/pint-1.32.1` | `1.29.3 -> 1.32.1` | `v1.29.3` | **Unmerged (Dev-only, low risk, stale lockfile)** |
| [#3](https://github.com/haseeb099/ZashPOS/pull/3) | `dependabot/composer/picqer/php-barcode-generator-3.3.0` | `3.2.4 -> 3.3.0` | `v3.2.4` | **Unmerged (Non-security minor, stale lockfile)** |
| [#4](https://github.com/haseeb099/ZashPOS/pull/4) | `dependabot/composer/laravel/tinker-3.0.2` | `2.11.1 -> 3.0.2` | `v2.11.1` | **Major Jump — Defer** (`composer.json` constrains `^2.0`) |
| [#5](https://github.com/haseeb099/ZashPOS/pull/5) | `dependabot/composer/dompdf/dompdf-3.1.6` | `3.1.5 -> 3.1.6` | `v3.1.6` | **Superseded / Obsolete** (`master` already has `v3.1.6` from PR #37) |
| [#6](https://github.com/haseeb099/ZashPOS/pull/6) | `dependabot/npm_and_yarn/wordpress/hooks-5.0.0` | `4.38.0 -> 5.0.0` | `4.38.0` | **Major Jump — High Compatibility Risk** (`nsHooks` powers core + module POS hooks) |
| [#7](https://github.com/haseeb099/ZashPOS/pull/7) | `dependabot/composer/laravel/reverb-1.12.0` | `1.10.2 -> 1.12.0` | `v1.10.2` | **Unmerged (Non-security minor, stale lockfile)** |
| [#8](https://github.com/haseeb099/ZashPOS/pull/8) | `dependabot/npm_and_yarn/vue-3.5.44` | `3.5.28 -> 3.5.44` | `3.5.28` | **Unmerged (Patch bump, non-security, stale lockfile)** |
| [#9](https://github.com/haseeb099/ZashPOS/pull/9) | `dependabot/npm_and_yarn/chart.js-4.6.1` | `4.5.1 -> 4.6.1` | `4.5.1` | **Unmerged (Minor bump, non-security)** |
| [#10](https://github.com/haseeb099/ZashPOS/pull/10) | `dependabot/composer/nikic/php-parser-5.9.0` | `5.8.0 -> 5.9.0` | `v5.10.0` | **Superseded / Obsolete** (`master` already has `v5.10.0`) |
| [#11](https://github.com/haseeb099/ZashPOS/pull/11) | `dependabot/composer/laravel/boost-2.10.4` | `2.4.10 -> 2.10.4` | `v2.11.1` | **Superseded / Obsolete** (`master` already has `v2.11.1`) |
| [#12](https://github.com/haseeb099/ZashPOS/pull/12) | `dependabot/npm_and_yarn/dicebear/avataaars-9.4.2` | `9.3.2 -> 9.4.2` | `9.3.2` | **Unmerged (Minor bump, non-security)** |
| [#13](https://github.com/haseeb099/ZashPOS/pull/13) | `dependabot/composer/laravel/telescope-5.26.0` | `5.20.0 -> 5.26.0` | `v5.20.0` | **Unmerged (Audit with `composer audit` in §20)** |
| [#14](https://github.com/haseeb099/ZashPOS/pull/14) | `dependabot/composer/symfony/http-client-8.1.10` | `7.4.14 -> 8.1.10` | `v7.4.26` | **Major Jump / Superseded Security Fix** (`composer.json` requires `^7.0`; `v7.4.26` already includes security patches) |
| [#15](https://github.com/haseeb099/ZashPOS/pull/15) | `dependabot/npm_and_yarn/ckeditor5-49.0.1` | `47.6.0 -> 49.0.1` | `47.6.0` | **Major Jump (2 majors) — High Compatibility Risk** (`@ckeditor/ckeditor5-vue` peer coupling) |
| [#16](https://github.com/haseeb099/ZashPOS/pull/16) | `dependabot/npm_and_yarn/sortablejs-1.15.7` | `1.15.6 -> 1.15.7` | `1.15.6` | **Unmerged (Patch bump, check `npm audit` in §20)** |
| [#17](https://github.com/haseeb099/ZashPOS/pull/17) | `dependabot/npm_and_yarn/sass-1.107.0` | `1.97.3 -> 1.107.0` | `1.97.3` | **Unmerged (Dev-only build tool)** |
| [#18](https://github.com/haseeb099/ZashPOS/pull/18) | `dependabot/npm_and_yarn/laravel-echo-2.6.3` | `2.3.0 -> 2.6.3` | `2.3.0` | **Unmerged (Check Reverb compatibility & `npm audit` in §20)** |
| [#19](https://github.com/haseeb099/ZashPOS/pull/19) | `dependabot/npm_and_yarn/prettier-3.9.10` | `3.9.6 -> 3.9.10` | `3.9.6` | **Unmerged (Dev-only formatter)** |
| [#20](https://github.com/haseeb099/ZashPOS/pull/20) | `dependabot/npm_and_yarn/tailwindcss/vite-4.3.3` | `4.2.1 -> 4.3.3` | `4.2.1` | **Unmerged (Dev-only CSS compiler)** |

> Note: Recent Dependabot dynamic runs (`npm_and_yarn in /ns`, `composer in /ns`) also failed in GitHub Actions because `.github/dependabot.yml` references a legacy `/ns` directory that does not exist in this repository. We will inspect `.github/dependabot.yml` during CI/Security review (§20/§28).

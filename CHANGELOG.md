# Changelog

All notable changes to Untitled CMS will be documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
This project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Security
- **Publish permission enforced**: `pages.publish` was listed in Roles but never checked, so anyone with `pages.edit` could publish or unpublish. Publishing or unpublishing a page, creating a page as Published, and doing either through the AI assistant now need `pages.publish` (admins always pass). Editing a live page without changing its status still needs only `pages.edit`. The Pages screens hide or disable the publish switch for roles without it.
- **AI undo authorization**: Undo on the Activity Log checked `update` on the Page class for every record, which failed with a server error. It now checks the record it reverts: edit rights on that page or banner, delete rights to undo an AI create, and `pages.publish` when the undo publishes or unpublishes a page.
- **AI actions and the trash**: the AI assistant no longer finds or quietly restores trashed pages and banners; it asks for them to be restored first. `update_page` and `update_banner` actions now change only content fields, so a crafted action can't change status or other fields.

### Fixed
- AI publishing now sets the page's `published_at`, like publishing by hand, and undoing it clears it again.
- The Activity Log Undo button posted to a URL without the `/admin` prefix, so it never reached the server.
- AI page status actions reject statuses other than `draft` and `published`.

### Changed
- New tests for the publish permission and AI undo, plus a check that laravel/ai 1.6.0's OpenRouter driver sends tools, pauses for approval and runs an approved tool once (OpenRouter replies are faked). Groundwork for Agent Mode.

---

## [0.6.3] — 2026-12-21

Security patch release for backend (Composer) dependencies. No migrations or config changes.

### Security
- **Backend dependencies**: Laravel 13.48.0 (from 13.44.1) clears all ten `laravel/framework` advisories in `composer audit`, including X-Forwarded-Prefix URL injection from trusted proxies, an open redirect bypass in `enforceSameOrigin()`, operator injection in two-argument `whereRelation()`/`wherePivot()`/`whereNot()`, IP spoofing and `distinct` rule bypass and DoS. Symfony components 8.2.2 (http-foundation, http-kernel, routing, mailer, mime and error-handler advisories) and Carbon 3.16.0 come with it.
- **More backend dependencies**: `mongodb/laravel-mongodb` 5.13.1 (from 5.11.0; mass-assignment guard bypass, query expression injection in `incrementEach()`, authorization gaps in `whereDoesntHave` morph maps, `beforeQuery` callbacks and embedded relation writes), `phpseclib/phpseclib` 4.0.5 (SFTP local file name run as PHP, AES-GCM DoS, ReDoS), `league/html-to-markdown` 5.2.6 (quadratic-time DoS, link and code content breaking out), `guzzlehttp/guzzle` 7.19.1 (proxy header and credential leaks) and `laravel/ai` 1.6.0 (from 1.0.1; unbounded remote attachment downloads). `composer audit --no-dev` is clean.

### Changed
- In-range Composer updates pulled in by the framework: Symfony 8.1 → 8.2, Monolog 3.14, `league/commonmark` 2.10.15, `guzzlehttp/psr7` 2.13.8, `laravel/prompts` 0.3.29. `symfony/polyfill-uuid` is no longer installed; `symfony/polyfill-deepclone` is new. `composer.json` is unchanged (`laravel/framework` stays `^13.0`).
- `mongodb/laravel-mongodb` 5.13 includes a fix for `whereNot()` with an operator after Laravel 13.46's change to it. `mongodb/mongodb` stays at 2.4.2, so `ext-mongodb` 2.4 is still enough.
- `league/html-to-markdown` 5.2 changes some Markdown output (served to AI agents via `llms.txt`, `llms-full.txt` and `Accept: text/markdown`): non-breaking spaces are kept, and several escaping and blank-line fixes.

---

## [0.6.2] — 2026-12-06

Security patch release for frontend (npm) dependencies. No migrations or config changes.

### Security
- **Frontend dependencies**: in-range npm updates clear all `npm audit` advisories (previously 4 critical, 10 high), including `vite` 8.4.1, `zod` 4.6.7, `axios` 1.22.0, `concurrently` 10.1.0 and `shadcn` 4.24.1, which no longer bundles the MCP SDK and Express stack. `@tailwindcss/typography`'s pinned `postcss-selector-parser` is overridden to `^6.1.6`.

### Changed
- In-range npm updates: `@inertiajs/react` 3.11, `radix-ui` 1.8, `lucide-react` 1.88, `recharts` 3.11, React 19.3.1, Tailwind CSS 4.3.5.

---

## [0.6.1] — 2026-12-06

Security patch release. Only dependency versions changed; no migrations or config changes.

### Security
- **Backend dependencies**: Laravel 13.44.1 (CVE-2026-128083), Symfony components 8.1.12 (routing, http-foundation, http-kernel, mailer, mime and yaml advisories), `phpseclib/phpseclib` 4.0.4 and PHPUnit 13.4.8. `composer audit` is clean. We were already past the fix for CVE-2026-114508 (Laravel 13.27.0).

---

## [0.6.0] — 2026-10-03

Dependency and AI SDK upgrade. **Requires Node.js 22.12+.** The Bedrock AI provider is no longer supported.
See `docs/dependency-upgrade-plan.md` and `docs/laravel-13.34-upgrade-plan.md`.

### Changed
- **Requirements** — Node.js `>=22.12.0` (needed by Vite 8, react-dropzone 20 and concurrently 10).
- **Backend dependencies** — Laravel 13.34, `inertiajs/inertia-laravel` 3.5, `intervention/image` 4, PHPUnit 13.4, `resend/resend-laravel` 1.6, plus in-range Composer updates (Socialite 5.31 pulls in `phpseclib/phpseclib` 4).
- **AI SDK** — `laravel/ai` 1.0 (from 0.5, via 0.11; drops `prism-php/prism`). Gemini text generation now uses Google's Interactions API. `aws/aws-sdk-php` is no longer installed.
- **AI Hub** — the seeded Gemini hub uses `gemini-flash-latest`. Google has retired `gemini-2.5-pro` for new API keys, so fresh installs failed. Existing hubs are unchanged; edit the model in AI Integrations if you see a 404. Form placeholders suggest current models.
- **Admin sidebar** — shows the real app version (read from `package.json` at build time) instead of a hardcoded `v0.2.0`.
- **Frontend dependencies** — Vite 8 with `@vitejs/plugin-react` 6 and `laravel-vite-plugin` 3, `@inertiajs/react` 3.8, `@tanstack/react-table` 9, `lucide-react` 1, `react-dropzone` 20, `@shadcn/react` 0.3, `concurrently` 10, `@types/node` 26, plus in-range npm updates (see Known issues for `npm audit`).
- **Vault** — `OptimizeVaultImageJob` converts to WebP with Laravel's `Image` facade (`IMAGE_DRIVER`, default `gd`) instead of calling Intervention directly. New `OptimizeVaultImageJobTest`.
- **Data tables** — migrated to the TanStack Table v9 API: `useTable` with a shared `dataTableFeatures` set and `DataTableColumnDef<T>`.
- **Inertia v3** — the root template uses `<title data-inertia>`, shared props are typed through `InertiaConfig.sharedPageProps`, and pages resolve with a typed default-export glob.
- **npm** — `package.json` overrides `@babel/plugin-transform-runtime` to `^7.29.0`. Without it, npm can't resolve `@vitejs/plugin-react` 6's optional Babel peers next to the shadcn CLI's Babel 7.

### Removed
- `@tailwindcss/vite` (unused; Tailwind loads through `@tailwindcss/postcss`).
- **Bedrock AI provider** — `laravel/ai` 1.0 no longer ships the AWS SDK. Activating a Bedrock hub now returns a clear "not supported" error.

### Fixed
- Dashboard chart tooltip `labelFormatter` now handles non-date labels (type error surfaced by the recharts update).
- **Pages** — creating or updating a page with an empty editor no longer returns a 500 error (`clean()` received `null`). An update that omits `content` leaves the existing content untouched.
- **Editor** — TinyMCE now syncs content on every edit, not only on blur, so clicking Save straight after typing sends the latest text. The editor id stays stable across renders, which stops TinyMCE re-initialising on every render and leaking editor instances.
- **Pages** — Create Page no longer re-renders nonstop once a title is typed. Fast typing in the editor could hit React error #185, reload the page and lose the form. A hand-typed slug is no longer overwritten on every render.
- **Vault** — the upload dialog showed the size limit in bytes labelled as MB (e.g. "2097152MB"). It now shows MB, using the smallest of PHP's upload/post limits and `vault.max_upload_kb`.

### Security
- `league/commonmark` 2.10.3 — fixes a `DisallowedRawHtml` bypass and a quadratic-time DoS in the GFM table extension. `composer audit` is clean.

### Not upgraded
- Guzzle 8: `league/oauth1-client` 1.x (required by Socialite) only allows Guzzle 7.
- TypeScript 7: ships without a compiler API. Upgrade path is 5.9 → 6.0 → 7.0.

### Known issues
- `npm audit --omit=dev` reports high-severity advisories in `braces` (via the `shadcn` CLI → `fast-glob` → `micromatch`). No patched version exists yet. The CLI only runs when adding components and is not part of the browser bundle.

---

## [0.5.1] — 2026-09-13

Security patch. Upgraders must update the MongoDB PHP extension to 2.4+ (`pecl upgrade mongodb`, or `pecl install -f mongodb`) before running `composer install`.

### Changed
- **Requirements** — `ext-mongodb` `^2.4` is now declared in `composer.json` (required by `mongodb/mongodb` 2.4).

### Security
- **Dependencies** — Resolved all `composer audit --no-dev` advisories: `laravel/framework` 13.31.0, `league/commonmark` 2.10.1, `guzzlehttp/guzzle` 7.15.5, `guzzlehttp/psr7` 2.13.1, `phpseclib/phpseclib` 3.0.57, `mongodb/mongodb` 2.4.2, and `mongodb/laravel-mongodb` 5.11.0. Dev dependency `symfony/yaml` updated to 8.1.6, so the full `composer audit` is clean too.

---

## [0.5.0] — 2026-09-13

### Added
- **Windows Installer** — Native PowerShell installer (`install.ps1`) with prerequisite checks, mirroring `install.sh`.
- **AI Chat UI Primitives** — Chat sidebar rebuilt on shadcn chat components (`bubble`, `message`, `message-scroller`, `marker`).
- **Vault Form Requests** — Dedicated request classes for move, batch move, batch restore/delete, rename, alt text, and optimization toggles; batch `uuids` capped at 500.
- **Vault Folder Unique Index** — Migration adding a unique index on `vault_folders` (idempotent; a lost write race returns 422).
- **Test Coverage** — Feature tests for menus, vault folders/uploads, policies, AI chat, banners, and public Markdown pages; unit test for `AiHttpClient`.
- **`AGENTS.md`** — Canonical configuration for all AI coding agents; `CLAUDE.md` and `GEMINI.md` now forward to it.

### Changed
- **AI Provider HTTP** — Provider calls now go through `AiHttpClient` (timeouts + logging); `SafeHttpClient` remains for untrusted URLs.
- **AI Chat Resilience** — `AiService` chat retries once on provider rate limits.
- **Vault Browser** — `Vault/Index.tsx` split into `useVaultBrowser` hook, `VaultDialogs`, and `VaultFolderInfoPopover`; search is debounced and stale responses are dropped.
- **Installer Hardening** — `install.sh` fails fast with an error trap, warns on Windows, and stops if `composer install` fails.
- **Documentation** — README facts corrected against the code; wiki cross-references converted to standard Markdown links; legacy `RELEASE_NOTES_*` files removed.
- **Package Metadata** — `composer.json` gains Packagist keywords, homepage, and support links; the pinned `version` field was removed so Packagist derives versions from git tags.

### Fixed
- **Menus** — Item validation matches the real `{id, title, url, target, order, subItems}` shape; saves no longer strip item data.
- **Vault Policies** — Folder creation requires `media.create` even with a parent; new `forceDelete` requires `media.delete`; AI image saves authorize the target folder; folder restore checks for name collisions.
- **Vault Folder Listing** — `folders.list?all=1` returns the full tree, so nested folders are visible.
- **Draft Preview** — Public draft preview is authorized through `PagePolicy::viewAny`.
- **Banners** — Slug uniqueness uses `Rule::unique(...)->ignore($id)` so edits don't collide with themselves.
- **AI Context** — Recent pages/banners sorted by `created_at` explicitly, fixing context ordering on MongoDB.

### Security
- **Dependencies** — Updated vulnerable Composer dependencies.

---

## [0.4.0] — 2026-06-13

### Added
- **Apple Password Rules** — Added Apple `passwordrules` hint to improve the password generation experience.
- **Documentation Updates** — Promoted Shadcn UI theming by adding a comprehensive CLI preset command guide to the README.

### Changed
- **Laravel 13 Upgrade** — Integrated support for Laravel 13.8 and 13.14 features.
- **Security & Performance** — Conducted a comprehensive security sweep across the platform and applied significant performance optimizations within the Media Vault.

---

## [0.3.0] — 2026-05-23

### Changed
- **React 19 & Tailwind v4** — Upgraded frontend to React 19 and Tailwind v4, and applied the `b2fA` preset.
- **Laravel 13 Skeleton** — Synchronized Laravel 13 skeleton and hardened backend security (including a patch for CVE-2026-44167 in phpseclib).
- **Media Vault Optimizations** — Hardened the Media Vault and applied performance and memory optimizations.
- **Dependencies** — Cleaned up unused dependencies to unblock Dependabot.

---

## [0.2.0] — 2026-04-12

### Added
- **OpenRouter Integration** — Native support for OpenRouter in the AI Hub for text and vision generation tasks.
- **AI Hub Security Refactor** — Implemented explicit API key revocation UI and optimized `AiContextService`.
- **LLM Wiki** — Established a persistent, agent-maintained knowledge base (`wiki/`) enforcing Automated Retrieval Protocols for AI assistants.

### Changed
- **Laravel 13 Upgrade** — Migrated framework from Laravel 12 to 13.4, bumping MongoDB, Laravel AI, and dependencies. Replaced deprecated HTML Purifier wrapper with native service.
- **Email Webhook Abstraction** — Unified webhook handling across Resend, Mailgun, and SendGrid to a generic `/webhooks/email` endpoint.

---

## [0.1.0] — 2026-03-15

Initial public release.

### Added

- `/llms.txt` and `/llms-full.txt` endpoints — AI-discoverability standard (llmstxt.org), exposing all published content as plain Markdown for LLM ingestion and RAG pipelines
- GitHub Actions CI workflow — automated testing (PHP 8.2 + 8.3), Pint code style, security audit, and frontend build on every push and pull request
- GitHub issue templates (bug report, feature request) and pull request template
- **Auth & RBAC** — Login, registration, email verification, password reset, token-based user invitations, granular role/permission system with Laravel Gate policies
- **Social Login** — OAuth via Google and GitHub (Laravel Socialite)
- **Pages** — CKEditor 5 rich text editor, Draft/Published workflow, SEO meta fields, AI-generated meta, dynamic public routing, scheduled publishing support
- **Banners** — Drag-and-drop reordering (`@dnd-kit`), active/inactive scheduling with `start_at / end_at`
- **The Vault** — Hierarchical media manager with 3-panel resizable layout, secure 7-stage upload pipeline (double-extension detection → MIME validation → image sanitization → moderation → ClamAV scan → UUID generation → metadata extraction), folder-level permissions, full audit log, AI-generated alt text
- **AI Hub** — Multi-provider manager supporting OpenAI, Anthropic, Gemini, Groq, Mistral, Deepseek, and Ollama; runtime configuration (no restart required), per-hub monthly usage tracking, text generation, SEO meta generation, vision-based alt text, image generation
- **Markdown for Agents** — Public pages respond with YAML frontmatter + Markdown when `Accept: text/markdown` is sent; `Content-Signal` and `x-markdown-tokens` headers included
- **Sitemap for Agents** — `/sitemap.md` optimised for AI crawlers
- **RSS Feed** — `/rss` and `/feed`
- **Dashboard** — Analytics cards and Recharts charts, recent activity feed
- **Activity Log** — Comprehensive, filterable audit trail for all admin actions with before/after state snapshots
- **Settings** — Admin-configurable key/value store, custom maintenance mode with admin bypass, custom error pages
- **Menus** — Navigation system with drag-and-drop hierarchy management
- **Profile** — User profile editing, password change, account deletion
- **Security** — OWASP Top 10 mitigations: SSRF protection (`SafeHttpClient`), XSS blocking in banner URLs, input sanitization, admin role protection, image polyglot prevention
- **Installation** — Interactive `install.sh` installer and `composer run setup` one-command setup
- **Docker** — Development and production `docker-compose` configurations
- **Deployment** — `deploy.sh` and `backup.sh` scripts with Nginx + systemd examples in `docs/deployment.md`
- **Dark mode** — System-preference aware, toggle in admin UI
- **34 permissions** — Organised by resource group across all modules

[Unreleased]: https://github.com/watchtower/untitled-cms/compare/0.6.3...HEAD
[0.6.3]: https://github.com/watchtower/untitled-cms/compare/0.6.2...0.6.3
[0.6.2]: https://github.com/watchtower/untitled-cms/compare/0.6.1...0.6.2
[0.6.1]: https://github.com/watchtower/untitled-cms/compare/0.6.0...0.6.1
[0.6.0]: https://github.com/watchtower/untitled-cms/compare/0.5.1...0.6.0
[0.5.1]: https://github.com/watchtower/untitled-cms/compare/0.5.0...0.5.1
[0.5.0]: https://github.com/watchtower/untitled-cms/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/watchtower/untitled-cms/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/watchtower/untitled-cms/compare/0.2.0...0.3.0
[0.2.0]: https://github.com/watchtower/untitled-cms/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/watchtower/untitled-cms/releases/tag/0.1.0

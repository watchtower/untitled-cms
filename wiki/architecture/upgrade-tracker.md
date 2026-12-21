# Upgrade Tracker

> Laravel changelog review checkpoint, plus what is still pending upgrade

Last updated: 2026-12-21

## Source

- Human page: https://laravel.com/framework/docs/changelog (feature notes only, no version numbers)
- Feed: https://laravel.com/rss/oss-changelog (Atom, ~366 entries back to 2025-06).
  The feed's `<updated>` and entry `<id>`s carry dates (`#item-YYYY-MM-DD-<slug>`), so they work as a checkpoint.
  Entries arrive as a **monthly digest**, all stamped on the month's last day (e.g. `2026-09-30T23:59:59`).
- Version numbers come from `composer outdated --direct`, not the changelog.

## Checkpoint

| Field | Value |
|---|---|
| Last reviewed | 2026-10-03 |
| Feed `<updated>` at review | `2026-09-30T23:59:59+00:00` |
| Newest entry seen | `item-2026-09-30-laravel-framework-13x-semantic-and-hybrid-search-for-typesense` |
| Digests covered | everything up to and including **2026-09** |
| Installed framework | v13.48.0 (2026-12-21) |
| Previous review | 2026-09-13, see `docs/dependency-upgrade-plan.md` |

List entries newer than the checkpoint:

```bash
curl -sL https://laravel.com/rss/oss-changelog | python3 -c '
import sys, xml.etree.ElementTree as ET
ns = {"a": "http://www.w3.org/2005/Atom"}
for e in ET.parse(sys.stdin).getroot().findall("a:entry", ns):
    if e.findtext("a:updated", namespaces=ns) > "2026-09-30T23:59:59+00:00":
        print(e.findtext("a:updated", namespaces=ns)[:10], e.findtext("a:title", namespaces=ns))'
```

After a review, bump the checkpoint table and the date in the command above.

## Pending

Branch: `chore/laravel-13.34-upgrade`. Full plan: [docs/laravel-13.34-upgrade-plan.md](../../docs/laravel-13.34-upgrade-plan.md). Phases 1 and 2 done 2026-10-03.

**Phase 1: minor/patch releases (done 2026-10-03)**
- [x] laravel/framework 13.31.0 → 13.34.0, inertiajs/inertia-laravel 3.3.4 → 3.5.1 (+ `@inertiajs/react` 3.8.0)
- [x] phpunit 13.4.0, resend-laravel 1.6.0, sail 1.68.0, intervention/image 4.3.3, htmlpurifier 4.19.1
- [x] league/commonmark 2.10.1 → 2.10.3 (two advisories: DisallowedRawHtml bypass, GFM table DoS)
- [x] Gate green: 97 tests, Pint, tsc, build, `composer audit` clean

**Security patch (done 2026-11-27)**
- [x] Checked CVE-2026-114508 (GHSA-5wcm-3v2w-8362, relationship inclusion that can wipe a related table; fixed in 13.27.0). Not affected: we were already on 13.34.0.
- [x] `composer audit` still flagged other advisories, so ran `composer update laravel/framework "symfony/*" phpseclib/phpseclib phpunit/phpunit -W`:
  - laravel/framework 13.34.0 → 13.44.1 (CVE-2026-128083, Concurrency task output injection, fixed in 13.40.0)
  - symfony/* 8.1.7–8.1.8 → 8.1.12 (routing host-placeholder access-control bypass, `private_ranges` trusted-proxy spoofing, http-kernel forwarded-header URLs, mailer STARTTLS, mime header injection, yaml parse DoS)
  - phpseclib 4.0.1 → 4.0.4 (PBKDF iteration DoS), phpunit 13.4.0 → 13.4.8 (CVE-2026-119193, dev-only)
  - Also brought in patch bumps for guzzle 7.17.0, league/commonmark 2.10.10, carbon 3.15.1 and others
- [x] Gate: `composer audit` clean, 98 tests pass (no PHP or JS source changes, so Pint and the build weren't rerun)

**Laravel 13.48 (2026-12-21, branch `chore/laravel-13.48`)**
- [x] `composer update laravel/framework --with-dependencies`: laravel/framework 13.44.1 → 13.48.0, symfony/* 8.1.x → 8.2.x (8.2.2 for http-foundation, http-kernel, routing, mailer, mime, console), carbon 3.16.0, monolog 3.14.0, commonmark 2.10.15. `symfony/polyfill-uuid` removed, `symfony/polyfill-deepclone` added. `composer.json` unchanged.
- [x] `composer audit`: 59 advisories in 14 packages → 20 in 6. Fixed: all 10 laravel/framework advisories (fixed in 13.45/13.46), Symfony http-foundation/http-kernel/routing/mailer/mime/error-handler, Carbon.
- [x] Then, on Navin's request, the five packages still flagged: mongodb/laravel-mongodb 5.11.0 → 5.13.1, phpseclib 4.0.4 → 4.0.5, league/html-to-markdown 5.1.2 → 5.2.6, guzzle 7.17.0 → 7.19.1, laravel/ai 1.0.1 → 1.6.0 (plain `composer update <pkgs>`, no `-W`, so `mongodb/mongodb` stays 2.4.2 and `ext-mongodb` ^2.4 still holds; 2.6.0 would need ext 2.5). `composer audit --no-dev` clean; only laravel/pint (dev) still flagged.
- laravel/ai 1.0 → 1.6: UPGRADE.md changes (classification `$attachments`, OpenAI `InsufficientCreditsException`) don't touch our code, which only uses `AnonymousAgent` and `Base64Image` with the hub's model. 1.4.3 updated the providers' default text models, which only applies when a hub has no `default_model`.
- laravel-mongodb 5.13 adds a fix for `whereNot()` with an operator after Laravel 13.46 (we use `whereNot('mime_type', 'like', ...)` in `VaultController`). html-to-markdown 5.2 changes some Markdown output (keeps non-breaking spaces, escaping fixes).
- Release notes 13.45–13.48 checked: no app code uses `trustProxies()`, `trustHosts()`, `whereRelation()`/`wherePivot()`, the `dimensions` or `distinct` rules. Behaviour changes to know: the wildcard TrustProxies change was reverted in 13.45 and a HEAD-only 405 now returns 404 (13.48).
- [ ] Gate: CI on PR 30 (PHPUnit with MongoDB, Pint, frontend build, `composer audit --no-dev`). Not run locally.

**npm security update (2026-12-06, branch `fix/npm-security`)**
- [x] Dependabot showed 44 npm alerts (2 critical); `npm audit` showed 24 (4 critical, 10 high). Ran `npm update` + `npm audit fix` within existing ranges; `package.json` ranges unchanged.
  - `shadcn` 4.21.1 → 4.24.1 no longer pulls in `@modelcontextprotocol/sdk`, `express`, `hono` or `@hono/node-server`, so the `proxy-addr`, `body-parser`, `qs` and hono alerts are gone with them
  - `vite` 8.4.1, `zod` 4.6.7 (in the browser bundle), `axios` 1.22.0 (`follow-redirects` 1.16.3), `concurrently` 10.1.0 (`shell-quote` 1.12.0), `undici` 7.30.5, `systeminformation` 5.33.32, `source-map-js` 1.3.0
  - Also in-range minors: `@inertiajs/react` 3.11, `radix-ui` 1.8, `lucide-react` 1.88, `recharts` 3.11, React 19.3.1, Tailwind 4.3.5
- [x] `@tailwindcss/typography` 0.5.20 (the newest version) pins `postcss-selector-parser` to exactly 6.0.10 (GHSA-rj75-hqrm-r3gf). npm's suggested fix downgrades typography to 0.5.4, so a scoped `overrides` entry is used instead: `"@tailwindcss/typography": { "postcss-selector-parser": "^6.1.6" }`. The built CSS was byte-identical before and after. **Remove the override** once typography ships with `>=6.1.5`.
- [x] Gate: `npm audit` 0 vulnerabilities, `npm run build` (tsc + vite) OK, 98 PHP tests pass
- The earlier `braces` known issue (via the `shadcn` CLI) is resolved; `npm audit` is fully clean.

**Phase 2: `laravel/ai` 0.11.2 → 1.0.1 (done 2026-10-03)**
- [x] Bedrock blocked in `AiService::configureActiveAi()` with a test. `aws/aws-sdk-php`, `aws-crt-php`, `jmespath` and `symfony/filesystem` were removed.
- [x] Gemini smoke test on the Interactions API: rawPrompt, SEO meta, tags, chat and moderation (`Base64Image`) all OK
- [ ] Follow-up: evaluate `Ai::build()` (runtime provider config) to replace the `config([...])` override, see [AI Hub](../modules/ai-hub.md)
- [x] Follow-up: `AiHubSeeder` now seeds `gemini-flash-latest` instead of the retired `gemini-2.5-pro` (2026-10-03)

**Blocked**
- Guzzle 7 → 8: `league/oauth1-client` 1.11 (via `laravel/socialite`) caps at `^7`. Re-check with `composer why guzzlehttp/guzzle`.

**Possibly useful from the 2026-09 digest (not adopted)**
- `Storage::copyToDisk()` / `moveToDisk()` for [Vault](../modules/vault.md) disk moves
- `#[CountCrashesAsExceptions]` for queued jobs (e.g. `OptimizeVaultImageJob`)
- `Mail::assertSentOnce()` / `Notification::assertSentToOnce()` in tests

Not relevant here: MariaDB/MySQL vector and index changes (we use MongoDB), Typesense/Meilisearch Scout, Horizon, Echo Mercure.

## See also

- [Stack](stack.md)
- [Testing](testing.md)
- [AI Hub](../modules/ai-hub.md)

# HyperCache — Roadmap

> Phases are scoped so each one is shippable and useful on its own. We don't ship "almost done" — each phase ends in a tagged release.

## Phase 0 — Idea + Spec ✅

Done. We decided to build, picked a name, picked a license, picked an architecture.

## Phase 1 — Foundations (current)

**Goal:** Installable, no-op plugin. No cache engine, but everything around it is in place: header, autoloader, config, admin page stub, activation/deactivation, uninstall cleanup.

**Acceptance:**

- [x] Plugin header with WP-compliant metadata
- [x] PSR-4 autoloader via Composer
- [x] `Plugin` singleton with explicit boot order
- [x] `Config` with defaults + constant overrides
- [x] `Activator` / `Deactivator` / `uninstall.php`
- [x] Empty `Engine` + `DriverInterface` skeletons (so the boot doesn't crash)
- [x] `readme.txt` in WP.org format
- [x] `README.md` with feature matrix
- [x] Architecture doc
- [x] Road-map doc
- [ ] CI: PHPCS + PHPUnit on push
- [ ] First commit + tag `v0.1.0`

**Status:** Foundations files written, commit + tag pending.

## Phase 2 — MVP cache

**Goal:** A working page cache. Hit / miss / purge. No fancy stuff.

**Scope:**

- `Cache\KeyBuilder` — pure function, unit-tested
- `Cache\Driver\FileDriver` — atomic writes, TTL, size cap
- `Cache\Engine` — output buffer + shutdown hook
- `Core\AdvancedCache` — generates `wp-content/advanced-cache.php`
- `Hooks\PurgeCoordinator` — on `save_post`, `comment_post`, `wp_update_nav_menu`, etc.
- `Admin\AdminPage` — enable/disable, clear cache, view stats
- `Admin\AdminBar` — purge current URL, purge all
- `Admin\DashboardWidget` — cache size, hit/miss counts
- `Htaccess\Nginx` + `Htaccess\Apache` — config helper snippets
- `Hooks\WpCli` — `wp hypercache purge / status / config show`
- `Utils\Logger` — debug log with size rotation

**Acceptance:**

- [ ] On a clean WP install with the plugin active, first request is a miss, second is a hit (verified by header `X-HyperCache: HIT`)
- [ ] Updating a post purges the post URL + the home URL
- [ ] Purging the home URL also purges paginated home (`/page/2/`, etc.)
- [ ] Cookie exclusion: requests with `wordpress_logged_in_*` cookie never hit the cache
- [ ] nginx helper snippet successfully bypasses PHP on cache hit (verified by `access.log` showing no upstream hit)
- [ ] All 10 unit tests pass
- [ ] PHPCS clean (WordPress-Extra standard, excluding universal concerns flagged in the ruleset)
- [ ] Smoke test on a real site (your network — pick one for QA)

**Estimated scope:** ~1500 LoC, ~25 files, 1-2 weeks at sustained pace for one focused implementer.

## Phase 3 — Quality of life

- Redis driver (drop-in)
- Cloudflare API integration (BYO key, opt-in)
- Per-URL purge from admin bar
- Per-post-type purge rules
- Cache warmup: pre-populate after full purge
- Health checks: detect if `wp-content/cache/` is unwritable, fail loudly

## Phase 4 — Beyond caching

- Critical CSS auto-gen
- Varnish integration helpers
- Image lazy-load helpers (defer to core, but provide a UI to opt out)
- Browser cache headers helper (one-click config)

## Phase 5 — Hardening

- Multisite network admin UI
- Object cache integration (separate plugin, not bundled)
- Stats export (Prometheus format, for ops dashboards)
- Performance regression test suite (k6 / gatling against a sandboxed WP)

## Anti-roadmap (things we will deliberately not do)

- ❌ Image optimization (use ShortPixel / Imagify / EWWW)
- ❌ Database optimization (use WP-Optimize / Adv DB Cleaner)
- ❌ Heartbeat control (use dedicated plugin)
- ❌ Analytics / telemetry / cloud optimizer
- ❌ Premium tier / upsell flow
- ❌ License keys
- ❌ JS-based admin UI (Vue/React). Admin is server-rendered PHP. Faster to ship, no build step, no bundle to debug, less attack surface.

# HyperCache — Architecture

> A cache plugin should be a quiet, boring piece of infrastructure. The architecture reflects that.

## Goals

1. **Predictable.** No magic, no globals polluting the request, no singleton soup. You can read `Plugin.php` and see everything that happens.
2. **Testable.** Every public method is unit-testable with a real or mock Config. No static state except where WP forces it.
3. **Fast on the front-end path.** When cache hits, the cost should be ~1 `file_exists` + 1 `readfile`. Nothing in the plugin should run on a cache hit. (See "Early bailout" below.)
4. **Driver-pluggable.** Storage is behind a `DriverInterface`. File driver ships first; Redis is a drop-in.
5. **GPL-clean.** No vendor lock-in, no license keys, no phone-home. Config and cache live on the user's server.

## Request lifecycle

```
                    ┌──────────────────────────────────────┐
   HTTP request ───▶│  WordPress front controller         │
                    └──────────────────────────────────────┘
                                  │
                                  ▼
                    ┌──────────────────────────────────────┐
                    │  HYPERCACHE EARLY BAILOUT            │  ← advanced-cache.php
                    │  - read request URI                  │     loaded by WP BEFORE
                    │  - build cache key                   │     the rest of the plugin
                    │  - if hit: readfile() and exit       │     when WP_CACHE is on
                    │  - if miss: fall through             │
                    └──────────────────────────────────────┘
                                  │ miss
                                  ▼
                    ┌──────────────────────────────────────┐
                    │  WordPress loads normally,           │
                    │  runs PHP, builds the page           │
                    └──────────────────────────────────────┘
                                  │
                                  ▼
                    ┌──────────────────────────────────────┐
                    │  HyperCache output buffer callback   │  ← registered on 'init'
                    │  - on shutdown: write the rendered   │     priority 99999
                    │    HTML to the cache file            │
                    └──────────────────────────────────────┘
```

### Early bailout (the "drop-in" pattern)

WP supports loading a `wp-content/advanced-cache.php` file before its own bootstrap. WP looks for this file only if `WP_CACHE` is `true` in `wp-config.php`. We **do not** modify `wp-config.php` ourselves — that's a sacred line. Instead, the admin panel instructs the user to add the constant, and we manage `advanced-cache.php` ourselves.

This is the same pattern used by WP Super Cache, W3 Total Cache, and FlyingPress. It's the only way to bypass the full WP load on a cache hit.

## Module map

| Module | Responsibility |
|---|---|
| `Core\Plugin` | Singleton service registry + boot order |
| `Core\Config` | Frozen settings (DB + constant overrides) |
| `Core\Activator` | Plugin activation: create dirs, schedule cron, prime options |
| `Core\Deactivator` | Plugin deactivation: unschedule cron, keep cache |
| `Core\AdvancedCache` | Writes `wp-content/advanced-cache.php` for early bailout |
| `Cache\Engine` | The main cache orchestrator. Owns the driver, manages keys, writes/reads |
| `Cache\KeyBuilder` | Pure function — given a request, build the cache key |
| `Cache\Driver\DriverInterface` | Storage contract: `get`, `set`, `delete`, `purge_all`, `stats` |
| `Cache\Driver\FileDriver` | File system implementation (atomic writes, LRU-ish) |
| `Cache\Driver\RedisDriver` | Redis implementation (later phase) |
| `Hooks\PurgeCoordinator` | Listens to WP actions, calls `Engine::purge()` |
| `Hooks\WpCli` | `wp hypercache purge / status / config` commands |
| `Htaccess\Nginx` | Generates the nginx config-helper snippet |
| `Htaccess\Apache` | Generates the `.htaccess` snippet |
| `Admin\AdminPage` | Settings page |
| `Admin\AdminBar` | "Purge cache" menu in the admin bar |
| `Admin\DashboardWidget` | Cache stats on the WP dashboard |
| `Integrations\*` | WooCommerce, ACF, Polylang, WPML, Varnish — opt-in, self-gate |
| `Utils\Logger` | Debug log with size rotation |
| `Utils\SizeCap` | Enforces the `max_size_mb` cap during GC |

## Boot order (Plugin::boot)

1. **Config** — read once, freeze.
2. **Logger** — other services may want to log during boot.
3. **Cache Engine** — only if `cache.enabled` is true. Builds the driver, registers output buffer hook.
4. **PurgeCoordinator** — always, even with engine off (no-op hooks).
5. **Admin UI** — `is_admin()` only.
6. **AdminBar** — front-end too.
7. **Config generators** — Nginx + Apache, callable on demand.
8. **WP-CLI** — only when `WP_CLI` is defined.
9. **Integrations** — each self-checks dependencies.

## Storage layout (file driver)

```
wp-content/cache/hypercache/
├── index.html
├── .htaccess
├── /global/                        # responses that ignore host (rare)
│   └── {md5(key)}.html             # the rendered HTML
└── /{host-hash}/                   # e.g. /a1b2c3d4/
    ├── /{md5(path)}/              # the path key
    │   └── index.html              # the cached response
    │   └── meta.json               # cache metadata (ttl, headers, mtime)
```

Each cached entry is its own directory so we can store metadata next to the response without parsing it.

## Out of scope (we will NOT build)

- **CDN integration beyond Cloudflare.** BunnyCDN, Fastly, etc. — community PRs welcome.
- **Image optimization.** There are 10 great plugins for this. We will not compete.
- **Database optimization.** Same. Use WP-Optimize, Advanced Database Cleaner, etc.
- **Heartbeat control.** Use the dedicated plugin.
- **Analytics dashboards.** Telemetry-free by design. Local stats in admin only.

## Security boundaries

- All file paths go through `realpath()` + whitelist check before any I/O.
- No eval, no `create_function`, no dynamic `include`.
- Cache file names are `md5()` of the request URI, not the URI itself — prevents path traversal.
- Purge operations check capability (`manage_options`) before acting.
- REST API endpoints use WP nonces + `permission_callback`.

## Testing strategy

- **Unit tests** for pure logic: `KeyBuilder`, `Config`, `SizeCap`, `Logger`.
- **Integration tests** against a real WP test suite (`wp-env` / `wp-cli scaffold plugin-tests`).
- **Behavioral tests** for the boot order: assert services are registered in the right order.
- **No browser tests** in CI. This is server-side infra. Smoke-test on a real staging site.

=== HyperCache ===
Contributors: REPLACE_ME
Tags: cache, performance, speed, page cache, wp-cache
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightning-fast page cache for WordPress. No SaaS, no upsells, no telemetry — just a cache that works.

== Description ==

HyperCache is a from-scratch, GPL-licensed WordPress page cache built for performance and transparency.

**Why another cache plugin?**

Most "free" WordPress cache plugins are freemium funnels. They phone home, push you toward a paid plan for features that should be free, and treat your server as a telemetry source. HyperCache exists because a cache plugin should be a quiet, boring piece of infrastructure — not a SaaS front-end.

**Features (MVP — Phase 2+ in progress)**

* File-based page cache with atomic writes (no race conditions, no half-cached responses)
* Automatic purge on post/comment/theme updates
* Cache key respects: hostname, path, query string normalization, mobile-UA opt-in, cookie exclusions
* Native WordPress admin UI — no React SPA, no separate dashboard
* nginx config helper snippet generator (Apache/.htaccess too)
* WP-CLI command for cache operations

**Roadmap**

* Cloudflare API integration (free, opt-in, BYO API key — no telemetry back to us)
* Redis driver (drop-in alternative to file storage)
* Critical CSS auto-generation
* Lazy load + image optimization helpers
* Varnish integration helpers
* Multisite-aware network admin UI

See the [GitHub repo](https://github.com/REPLACE_ME/hypercache) for the full roadmap and to file issues.

== Installation ==

1. Upload the `hypercache` folder to `/wp-content/plugins/`, or install via the WordPress plugin installer.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **Settings → HyperCache** to review defaults. For nginx, copy the helper snippet into your server config (instructions in the admin panel).
4. Done. Pages will be cached on the next request.

== Frequently Asked Questions ==

= Does HyperCache phone home? =

No. The plugin does not make outbound requests to any server controlled by the developers. Optional features (Cloudflare purge) require you to supply your own API key, stored locally in WordPress options.

= Will it work on shared hosting? =

Yes, as long as your host gives PHP write access to `wp-content/cache/`. For best performance, run on a VPS or dedicated server with nginx + PHP-FPM (the helper snippet is provided).

= Is there a paid version? =

No. HyperCache is GPLv2+ and will always be free. If you want to support development, star the repo, file issues with reproductions, or send PRs.

== Screenshots ==

1. Settings page — main controls.
2. Admin bar — quick purge menu.
3. Cache status widget on the dashboard.

== Changelog ==

= 0.1.0 =
* Initial scaffolding. Phase 1 — no cache engine yet, foundations only.

== Upgrade Notice ==

= 0.1.0 =
Initial release. Foundation only — no cache engine. Do not install on production yet.

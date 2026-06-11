# HyperCache

> Lightning-fast page cache for WordPress. No SaaS, no upsells, no telemetry — just a cache that works.

[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress: 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/)
[![PHP: 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

## Why?

Most "free" WordPress cache plugins are freemium funnels. They phone home, push you toward a paid plan for features that should be free, and treat your server as a telemetry source.

HyperCache exists because a cache plugin should be a quiet, boring piece of infrastructure — not a SaaS front-end.

**No license keys. No "free" tier with nag screens. No cloud optimizer that requires a subscription. No telemetry. No upsells. Just a cache.**

## Status

**🚧 Phase 1: Foundations (current).** Plugin header, autoloader, structure, admin stubs. No cache engine yet — do not install on production.

See [docs/ROADMAP.md](docs/ROADMAP.md) for the full plan.

## Features (planned)

| Feature | Phase | Status |
|---|---|---|
| File-based page cache | 2 | 📝 planned |
| Auto-purge on content update | 2 | 📝 planned |
| nginx config helper | 2 | 📝 planned |
| Apache `.htaccess` helper | 2 | 📝 planned |
| WP-CLI commands | 2 | 📝 planned |
| Admin settings page | 2 | 📝 planned |
| Admin bar quick purge | 2 | 📝 planned |
| Cache status dashboard widget | 2 | 📝 planned |
| Cookie exclusion rules | 2 | 📝 planned |
| Mobile UA opt-in | 2 | 📝 planned |
| Redis driver | 3 | 📝 planned |
| Cloudflare API integration (BYO key) | 3 | 📝 planned |
| Critical CSS auto-gen | 3 | 📝 planned |
| Varnish integration | 4 | 📝 planned |
| Image optimization | 4 | 📝 planned |

## Architecture

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

TL;DR: PSR-4 namespaced (`HyperCache\`), driver pattern for storage, hooks into WP lifecycle, native admin UI, no global functions except the bootstrap.

## Development

```bash
git clone https://github.com/REPLACE_ME/hypercache.git
cd hypercache
composer install
```

### Coding standards

```bash
composer phpcs      # lint
composer phpcbf     # auto-fix
```

### Tests

```bash
composer test
```

### Project layout

```
hypercache/
├── hypercache.php           # Plugin entry point + WP header
├── uninstall.php            # Cleanup on plugin deletion
├── composer.json
├── readme.txt               # WP.org format
├── src/
│   ├── Core/                # Plugin bootstrap, activator, deactivator
│   ├── Cache/               # Cache engine + driver interface
│   ├── Htaccess/            # nginx/Apache config generators
│   ├── Admin/               # Settings page, admin bar
│   ├── Hooks/               # WP lifecycle integration
│   ├── Integrations/        # Hosting/i18n/plugin compatibility
│   └── Utils/               # Logger, helpers
├── templates/               # Admin view templates (PHP, no React)
├── assets/                  # css/js for admin
├── languages/               # i18n .pot
├── tests/                   # PHPUnit
└── docs/                    # Architecture, roadmap
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

Copyright contributors.

# Symfony Static Site Demo

A bilingual (EN/PL) developer blog and portfolio template built on Symfony 7.4. Generates fully static HTML — no database, no runtime PHP (except the contact form). Use this as a starting point for your own static site.

## Production
```bash
./deploy.sh --prod           # deploy with APP_ENV=prod, port 80
./deploy.sh --prod --port 8081  # deploy on a non-default port
```

## Development
**DDEV**
```bash
ddev start
ddev build
```

**Docker Compose (prod-like, local)**
```bash
./deploy.sh --port 8081        # APP_ENV=dev, exposed on :8081
./deploy.sh --prod --port 8081 # APP_ENV=prod, exposed on :8081
```

## Tech Stack

- **PHP 8.5** + **Symfony 7.4** (minimal, no database)
- **DDEV** for local development
- **Markdown** content with YAML frontmatter — no database
- **Twig** templates
- **Pagefind** for client-side search (WASM, auto language split)
- **Cloudflare Turnstile** captcha on contact form
- **AssetMapper** for frontend assets (no Node.js build step)

## Documentation

| File | Contents |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Deep-dive into the content pipeline, routing, services, and templates |
| [docs/EDITOR_GUIDE.md](docs/EDITOR_GUIDE.md) | How to write and publish blog posts and pages (frontmatter, images, EN/PL) |
| [docs/STYLEGUIDE.md](docs/STYLEGUIDE.md) | Design tokens, components, and conventions for the living styleguide |
| [docs/LOCALES.md](docs/LOCALES.md) | How to add, remove, or manage locales — config files, URL routing, translations, nginx |
| [docs/CONTENT_ANALYSIS.md](docs/CONTENT_ANALYSIS.md) | Full inventory of all posts and pages — tags, categories, images, series, parity notes |

## Architecture

```
Request → nginx → static HTML (95%+ of requests, no PHP)
                → Symfony PHP-FPM (POST /api/contact only)
```

Markdown content → Symfony static site generator → pre-rendered HTML served by nginx. EN at `/`, PL at `/pl/`. See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the full pipeline.

## Build & Deploy

```bash
ddev build          # full build: sass + assets + static HTML + pagefind search index
./deploy.sh --prod  # production: build Docker image, start services, full build
```

## Code Quality

```bash
ddev code-check   # composer validate + audit + PHP CS Fixer (dry-run) + PHPStan
ddev code-fix     # auto-fix PHP CS Fixer issues, then re-run code-check
```

## Key Commands

| Command | Description |
|---|---|
| `ddev start` | Start DDEV development environment |
| `ddev build` | Full production build (static HTML + search index) |
| `ddev code-check` | Run PHP CS Fixer (dry-run) + PHPStan |
| `ddev code-fix` | Auto-fix PHP code style |
| `ddev exec php bin/console app:build` | Render all static pages |
| `ddev exec php bin/console sass:build --watch` | SCSS watch mode |

## Requirements

- [DDEV](https://ddev.readthedocs.io/) (provides PHP 8.5, Composer, nginx)
- Node.js/npx (for Pagefind only, at build time)

## Claude Code MCP Servers

Two MCP servers are used for AI image generation. Run once to configure:

### Hugging Face

```bash
claude mcp add --transport http hf-mcp-server https://huggingface.co/mcp \
  --header "Authorization: Bearer YOUR_HF_TOKEN"
```

Get your token at https://huggingface.co/settings/tokens (read access is enough).

### Draw Things

Requires [Draw Things](https://drawthings.ai/) running with the API server enabled.

```bash
claude mcp add draw-things \
  --env DRAWTHINGS_HOST=YOUR_DRAW_THINGS_IP \
  --env DRAWTHINGS_PORT=7860 \
  -- npx -y mcp-drawthings
```

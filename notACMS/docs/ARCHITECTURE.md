# Architecture

holas.pl is a Symfony 7.4 application that reads Markdown + YAML content files and generates a static HTML website. There is no database and no Node.js dependency.

---

## Build Pipeline

Four-step static build:

```
1. php bin/console sass:build          → public/assets/app-<hash>.css
2. php bin/console asset-map:compile   → public/assets/ (hashed copies)
3. php bin/console app:build           → public/static/**/*.html
4. npx pagefind --site public/static   → public/pagefind/ (WASM search index)
```

Local development: `ddev start` + `php bin/console sass:build --watch`

---

## Request Flow (live mode)

```
HTTP Request
  → nginx (DDEV)
  → PHP-FPM
  → Symfony Kernel
  → LocaleListener (priority 8) — detects /pl/ prefix → sets locale to 'pl'; default is 'en'
  → Router
  → Controller
  → ContentService::findByUrl($url, $locale)
  → Twig render
  → HTML Response
```

---

## Content Layer

**Storage:** Unified `content/` directory — co-located Markdown files (`pl.md` + `en.md`) with YAML frontmatter. Blog posts in `content/blog/{category}/{post-dir}/`, pages in `content/pages/{page-dir}/`. Images alongside content in `files/` subdirs, served at `/media/{post-dir}/`.

**Key frontmatter fields:**

| Field | Type | Purpose |
|---|---|---|
| `title` | string | Page/post title |
| `description` | string | Meta description and excerpt fallback |
| `date` | date | Publication date |
| `updated` | date | Last modified date |
| `tags` | array | Tag list |
| `slug` | string | Full URL path (e.g. `2026/01/10/my-post` or `pl/2026/01/10/my-post`) |
| `category` | string | Localized category slug (e.g. `tips-and-tricks` or `ciekawostki`) |
| `image` | string | Featured image path (e.g. `/media/my-post/photo.jpg`) |
| `image_alt` | string | Alt text for featured image |
| `draft` | bool | Exclude from build if true |
| `pinned` | bool | Posts only. Sort to top of all listings; featured card style on homepage |
| `featured` | bool | Projects only. If `true`, the post appears in the curated grid on `/projects/` |
| `dynamic` | bool | Skip static pre-rendering; always served by Symfony |
| `template` | string | Custom Twig template (default: `page/default`) |
| `menu` | object | Navigation entry (`weight`, `label`) |
| `series` | string | Series key (e.g. `lets-encrypt`). Posts sharing a key are shown as a numbered series |
| `series_order` | int | Position within the series (1-based) |

**Classes:**

| Class | File | Purpose |
|---|---|---|
| `ContentItem` | `src/Content/ContentItem.php` | Value object: parsed frontmatter + rendered HTML body; key methods: `readingTime()` (word-count estimate), `wordCount()` (raw word count for schema.org), `relatedSlugs()` (manual `related:` frontmatter), `isScheduled()`, `isPinned()`, `isDraft()`, `isFeatured()`, `series()`, `seriesOrder()`, `directoryKey()` (co-location translation key) |
| `ContentTree` | `src/Content/ContentTree.php` | Typed collection of ContentItem for one locale; sorts posts by pinned first, then date DESC; key methods: `getRelatedPosts()` (hybrid algorithm + manual), `getAdjacentPosts()` (returns `AdjacentPosts` VO with `->prev` / `->next`), `getSeriesPosts()` (posts in the same series, sorted by series_order) |
| `ContentTreeBuilder` | `src/Service/Content/ContentTreeBuilder.php` | Implements `ContentTreeBuilderInterface`. Scans `content/` for `{locale}.md` and `_index_{locale}.md` files → ContentTree (uses `league/commonmark`; injected as `MarkdownParserInterface`) |
| `ParsedMarkdown` | `src/Content/ValueObject/ParsedMarkdown.php` | Value object returned by `MarkdownParser::parse()` — `->frontMatter` (array) + `->html` (string) |
| `AdjacentPosts` | `src/Content/ValueObject/AdjacentPosts.php` | Value object returned by `ContentTree::getAdjacentPosts()` — `->prev` + `->next` (`?ContentItem`) |
| `ContentService` | `src/Service/Content/ContentService.php` | Facade: `findByUrl()`, `findPostBySlug()`, `findScheduledPostBySlug()`, `getTree()`, `getRecentPosts()`, `getTranslationMap()` |
| `SrcsetExtension` | `src/Twig/SrcsetExtension.php` | Twig filter `srcset_media` — post-processes rendered HTML to inject `srcset`/`sizes` attributes into `<img src="/media/...webp">` tags for inline content images |

**Global metadata:** `content/_site.yaml` — site name, base URL, locales config (first key = default), social links. Loaded by `SiteConfigService` and exposed to templates via `SiteConfigExtension` (Twig globals: `site_locales`, `site_locales_list`, `site_default_locale`; Twig function: `content_url()`).

---

## Service Layer

All services are behind interfaces for testability. Controllers depend only on interfaces. Services are grouped by domain in subdirectories.

**`src/Service/Content/`** — content pipeline:

| Service | Interface | Purpose |
|---|---|---|
| `ContentService` | `ContentServiceInterface` | Content access facade: `getTree()`, `findByUrl()`, `getPosts()`, `getTranslationMap()`, `translateTag()` |
| `ContentTreeBuilder` | `ContentTreeBuilderInterface` | Scans `content/` filesystem and builds `ContentTree` per locale |
| `MarkdownParser` | `MarkdownParserInterface` | Parses Markdown + YAML frontmatter; returns `ParsedMarkdown` value object |
| `SidebarDataProvider` | `SidebarDataProviderInterface` | Builds sidebar data (recent posts, categories, tags, archive months) |
| `TranslationMapBuilder` | `TranslationMapBuilderInterface` | Builds locale↔locale URL pairs via co-location (directory key) |

**`src/Service/Image/`** — image processing:

| Service | Interface | Purpose |
|---|---|---|
| `ImageResizer` | `ImageResizerInterface` | ImageMagick wrapper: `resize()` generates responsive variants; `optimize()` recompresses in-place |
| `ResponsiveImageService` | `ResponsiveImageServiceInterface` | Computes variant widths and builds `srcset` attribute values |

**`src/Service/Preview/`** — dev preview toggles:

| Service | Interface | Purpose |
|---|---|---|
| `DraftPreviewService` | `DraftPreviewServiceInterface` | Session-based toggle for showing `draft: true` posts in dev |
| `ScheduledPreviewService` | `ScheduledPreviewServiceInterface` | Session-based toggle for showing future-dated posts in dev |

**`src/Service/`** — standalone:

| Service | Interface | Purpose |
|---|---|---|
| `SiteConfigService` | `SiteConfigServiceInterface` | Central locale authority: `getLocales()`, `getDefaultLocale()`, `getLocaleConfig()`, `getSiteConfig()`. Reads `content/_site.yaml`; locale list derived from `array_keys(site.locales)`, first key = default |
| `TurnstileValidator` | `TurnstileValidatorInterface` | Verifies Cloudflare Turnstile CAPTCHA tokens against siteverify API |

---

## Routing

### `#[LocalizedRoute]` attribute + `LocalizedRouteLoader`

Controllers use a custom `#[LocalizedRoute]` attribute with the **default locale's path**. The `LocalizedRouteLoader` (`src/Routing/LocalizedRouteLoader.php`) generates `{name}_{locale}` routes for all configured locales:

- **Default locale** → attribute's path as-is (e.g. `/blog/`)
- **Override in `content/_routes.yaml`** → `/{locale}` + override path (e.g. `/pl/wpisy/`)
- **No override** → `/{locale}` + attribute's path (e.g. `/pl/feed/`)

Each generated route gets a `locale` default parameter, so controller methods receive `string $locale`.

### URL resolution — two patterns

| What | Pattern | Source of truth |
|---|---|---|
| **Structural routes** (listings, archive, tags, search, contact, feed, errors, API) | `path('route_name_' ~ locale)` | `#[LocalizedRoute]` + `content/_routes.yaml` |
| **Content pages/posts** (about, privacy, individual posts) | `content_url(directoryKey, locale)` | `slug` in `.md` frontmatter |

`content_url()` is a Twig function that looks up a `ContentItem` by directory key + locale and returns `->url()`.

### Controllers & Routes

| Controller | EN routes | PL routes (overrides in `_routes.yaml`) |
|---|---|---|
| `HomeController` | `GET /` | `GET /pl/` |
| `BlogController` | `GET /blog/`, `/blog/page/{page}/`, `/blog/{category}/`, `/tag/{tag}/`, `/archive/{year}/{month}/`, `/archive/{year}/`, `/feed/` | `/pl/wpisy/`, `/pl/wpisy/strona/{page}/`, `/pl/wpisy/{category}/`, `/pl/tag/{tag}/`, `/pl/archiwum/{year}/{month}/`, `/pl/archiwum/{year}/`, `/pl/feed/` |
| `ContactController` | `GET /contact/`, `POST /api/contact` | `GET /pl/kontakt/`, `POST /pl/api/contact` |
| `ProjectsController` | `GET /projects/` | `GET /pl/realizacje/` |
| `SearchController` | `GET /search/` | `GET /pl/szukaj/` |
| `ErrorController` | `GET /404/`, `GET /500/` | `GET /pl/404/`, `GET /pl/500/` |
| `PageController` | `GET /{slug}/`, `GET /sitemap.xml` | `GET /pl/{slug}/` |

Route naming convention: `<name>_pl` / `<name>_en` (e.g. `home_pl`, `blog_list_en`). Templates always use `path('home_' ~ locale)` — never hardcoded URLs.

**Common template variables** passed by every controller:

| Variable | Type | Source |
|---|---|---|
| `locale` | `string` | `'en'` or `'pl'` |
| `content` | `ContentItem\|null` | `ContentService::findByUrl()` |
| `sidebar` | `SidebarData` | `SidebarDataProvider::getData()` |
| `translation_map` | `array` | `ContentService::getTranslationMap()` |

---

## Static Build Internals

**`BuildStaticSiteCommand`** (`src/Command/BuildStaticSiteCommand.php`):
- Invalidates the content cache so content changes are always picked up
- Collects URLs using `UrlGeneratorInterface` to generate all route URLs dynamically — no hardcoded paths
- Also renders scheduled (future-dated, non-draft) post URLs as Coming Soon pages — `BlogController` detects the post is scheduled and returns `page/coming-soon.html.twig` with `noindex`
- Makes Symfony sub-requests via `HttpKernelInterface::handle()` — no real HTTP traffic
- Writes each response to `public/static/{path}/index.html`
- Skips dynamic pages (`dynamic: true` in frontmatter) and POST/API endpoints
- Copies `files/` directories from content to `public/static/media/{post-dir}/` (`copyMediaFiles()`)
- Recompresses all `.webp` originals in `public/static/media/` in-place via `ImageResizer::optimize()` (`optimizeOriginals()`) — strips EXIF metadata and applies max WebP encoder effort; skips variant files (`-640w`/`-960w` suffix); runs before variant generation so variants are derived from already-stripped sources
- Generates responsive image variants (`-640w.webp`, `-960w.webp`) for all `.webp` images wider than 640px using `ImageResizer::resize()` (`generateResponsiveImages()`); used by `srcset` in templates and `srcset_media` Twig filter
- `renderPages()` handles all HTML rendering (posts, listings, pages, error pages, sitemap, RSS) and returns a `RenderResult` value object with `pages`, `skipped`, and `errors` counts
- Renders sitemap and RSS feeds (EN at `/feed/`, PL at `/pl/feed/`)

**Search index** — Pagefind is run via `npx pagefind --site public/static` after `app:build`. There is no PHP command for this step.

---

## Multi-Language Architecture

**Locale configuration** is centralized in `content/_site.yaml`. The `site.locales` keys define the locale list; **first key = default locale**. `SiteConfigServiceInterface` is the single authority — all PHP code injects it instead of `%locales%` or `%kernel.default_locale%`.

- **English (default):** root paths (`/`, `/contact/`, `/blog/`)
- **Polish:** `/{locale}/` prefix (`/pl/`, `/pl/kontakt/`, `/pl/wpisy/`); translated path segments via `content/_routes.yaml`
- `LocaleListener` (`src/EventListener/LocaleListener.php`, priority 8) iterates non-default locales from `SiteConfigServiceInterface` to detect locale from URL path; defaults to the configured default locale
- First-time visitors are auto-redirected by `assets/locale-redirect.js` based on `navigator.language`; preference stored in a session cookie (`lang`)
- Content in different languages is linked via **co-location** — `pl.md` and `en.md` in the same directory are automatically linked
- `TranslationMapBuilder` builds `[directoryKey → {locale → url}]` passed to every template for the language switcher and hreflang tags
- UI strings in `translations/messages.pl.yaml` and `translations/messages.en.yaml`
- SEO redirects for old URLs (e.g. `/wpisy/` → `/pl/wpisy/`, `/uploads/` → `/media/`) handled in nginx configuration

---

## Template Hierarchy

```
templates/
├── base.html.twig                    ← layout, hreflang, OG + Twitter social meta (with image dimensions), WebSite JSON-LD, nav, sidebar, cookie banner
├── page/
│   ├── home.html.twig                ← homepage with post cards
│   ├── default.html.twig             ← generic content page
│   ├── projects.html.twig            ← portfolio grid with featured project cards
│   ├── contact.html.twig             ← contact form + Turnstile widget
│   ├── error.html.twig               ← error pages (404, 500)
│   ├── coming-soon.html.twig         ← scheduled post placeholder (green terminal, noindex)
│   └── search.html.twig              ← Pagefind client-side search
├── blog/
│   ├── list.html.twig                ← post listing with pagination (category/tag/archive); CollectionPage + ItemList JSON-LD when posts exist
│   └── post.html.twig                ← single post; BlogPosting JSON-LD with `inLanguage`, `wordCount`, `articleSection`, `keywords`, ImageObject for featured image
├── feed/
│   ├── rss.xml.twig                  ← RSS feed with `content:encoded` (full HTML), `<category>` tags, `<lastBuildDate>`
│   └── sitemap.xml.twig              ← XML sitemap with hreflang + image:image entries (image:loc, image:title) for posts with featured images
├── email/
│   └── contact.html.twig             ← email template for contact form submissions
├── search/
│   └── index.html.twig               ← Pagefind client-side search page
└── components/
    ├── navigation.html.twig
    ├── sidebar_top.html.twig
    ├── sidebar_bottom.html.twig
    ├── language_switcher.html.twig
    ├── breadcrumb.html.twig           ← HTML breadcrumb nav + BreadcrumbList JSON-LD for rich results
    ├── pagination.html.twig
    ├── post_card.html.twig           ← card component; 4 layout variants (top/right/text/left); uses responsive_img
    ├── post_card_mini.html.twig      ← compact card for related posts section; entire card is a single `<a>` block
    ├── post_navigation.html.twig     ← prev/next post navigation (prev = older, next = newer)
    ├── responsive_img.html.twig      ← `<img>` with srcset (640w/960w/1280w) and sizes; used by featured_image and post_card
    ├── share_buttons.html.twig
    ├── series_nav.html.twig          ← collapsible series navigation for multi-part posts
    ├── featured_image.html.twig      ← wraps responsive_img; adds pagefind meta attribute
    └── contact_widget.html.twig
```

---

## Asset Pipeline

- **SCSS** → CSS: `assets/styles/app.scss` compiled by dart-sass (`symfonycasts/sass-bundle`). No Node.js required.
- **JavaScript**: all files in `assets/`. Global (every page): `cookie-banner.js`, `nav-toggle.js`, `tagline.js`, `locale-redirect.js` (runs sync in `<head>`). Also global: `lightbox.js` — bundled into `app.js` via importmap, not a `<script src>` tag. Page-specific (via `{% block javascripts %}`): `code-copy.js` (blog posts), `table-of-contents.js` (blog posts — auto-generates ToC for 3+ headings), `contact.js` + Turnstile (contact page), `search.js` (search page). See AGENTS.md → "JavaScript loading" for the rule on adding new JS.
- Asset versioning via `symfony/asset-mapper` — `{{ asset('file.js') }}` in templates outputs hashed paths.

SCSS directory layout:

```
assets/styles/
├── app.scss              ← entry point, imports all partials
├── _variables.scss       ← design tokens (colors, typography, spacing)
├── _base.scss            ← CSS reset + base typography
├── layout/
│   ├── _layout.scss      ← .container, .content-layout, .content-sidebar
│   ├── _header.scss      ← .site-header, .site-title, .site-nav
│   └── _footer.scss
├── components/
│   ├── _navigation.scss
│   ├── _sidebar.scss
│   ├── _pagination.scss
│   ├── _post-card.scss
│   ├── _post-card-mini.scss
│   ├── _share-buttons.scss
│   ├── _table-of-contents.scss
│   └── _series-nav.scss
└── pages/
    ├── _home.scss
    ├── _entry.scss        ← blog post + generic page styles
    ├── _contact.scss
    ├── _about.scss
    ├── _projects.scss     ← portfolio grid + project cards
    ├── _error.scss
    ├── _cookie-banner.scss
    └── _styleguide.scss
```

---

## Contact Form Flow

The contact page (`/contact/`, `/pl/kontakt/`) is **pre-rendered static HTML** by `app:build`. CSRF protection is disabled on `ContactType` because a static file cannot carry a session-bound token; Turnstile serves as the bot protection layer instead.

1. nginx serves pre-rendered static HTML with Turnstile widget (site key baked in at build time)
2. Turnstile callback writes token into hidden `contact[turnstile_token]` field
3. `contact.js` intercepts submit, posts form data via `fetch()` to `/api/contact` (EN) or `/pl/api/contact` (PL)
4. `ContactController::handleSubmit()` validates form, verifies Turnstile token, sends email via `MailerInterface`
5. Returns `{"success": true}` (200), `{"error": "..."}` (422 validation), or `{"error": "..."}` (500 mailer)
6. `contact.js` shows success or error message based on response

---

## Key Configuration Files

| File | Purpose |
|---|---|
| `content/_site.yaml` | **Locale list** (keys of `site.locales`, first = default), per-locale metadata (`og_locale`, `font_preload`, `label`, `date_format`), site name, base URL, social links |
| `content/_routes.yaml` | Locale-specific URL path overrides for structural routes (e.g. `blog_list: {pl: /wpisy/}`) |
| `content/_tags.yaml` | Tag translations: canonical (default locale) tag → `{locale: equivalent}`. Used by `ContentService::translateTag()` for language switcher on tag pages |
| `.env` | `MAILER_DSN`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `CONTACT_EMAIL` |
| `.ddev/config.yaml` | DDEV local environment: PHP 8.5, nginx-fpm, no database, Mailpit on port 1025 |
| `config/packages/framework.yaml` | `default_locale: en` — Symfony internals only (translator fallback); must match first key in `_site.yaml` |
| `config/packages/translation.yaml` | `default_locale: en`, `fallbacks: [pl]` |
| `config/packages/` | Symfony package configuration (mailer, twig, framework, etc.) |
| `docker/nginx.conf` | Production nginx: static-first serving, API routing, SEO redirects, error pages |

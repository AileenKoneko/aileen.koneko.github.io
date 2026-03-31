# AGENTS.md

This file provides guidance to Claude Code (claude.ai/code) and other AI agents when working with code in this repository.

---

## Plans

Non-trivial tasks are tracked as plan files in `.plans/` at the project root.

**Naming:** `YYYY-MM-DD-HHMMSS-plan-name.md` — always run `date '+%Y-%m-%d-%H%M%S'` to get the exact current timestamp before creating the file (e.g. `2026-02-25-150641-contact-form-fix.md`). Never guess or make up times.

**Content:** The plan file must contain the **full plan** — this means ALL of the following sections are required:
- **Context** — why the change is being made, what the problem is, what prompted it
- **Scope / files to modify** — exact file paths and what changes to each
- **Technical details** — the actual code/approach (before/after snippets, variable names, design decisions)
- **Steps** — numbered checkboxes covering every implementation step
- **Verification** — how to confirm the change works

A stub with just a title, 2 bullet points, and 3 checkboxes is **not acceptable**. The plan file must be detailed enough that another agent could implement it from scratch using only that file.

**Timing:** Create the `.plans/` file **before** starting implementation — not after. The file is the source of truth; update checkboxes as steps complete. When using plan mode (Claude-internal `~/.claude/plans/`), **copy the plan to `.plans/` as the very first step of implementation**, before touching any code.

**Updates:** Check items off as they complete. If requirements change mid-task, update the plan file rather than abandoning it.

**Partial implementation:** When a plan is implemented in parts across multiple sessions, reorganize the plan file into two clear sections — **DONE** and **TO DO** — both in the issue list itself and in the summary table. Mark completed items with ✅ in the summary table. Do not leave status only at the bottom; every issue entry should visually reflect its current state.

**Completing:** When all steps are done, move the file to `.plans/done/` and prepend `DONE-` (e.g. `.plans/done/DONE-2026-02-25-083956-architecture-md.md`).

**Phased execution:** When executing a plan with multiple phases, **always stop after completing each phase** and ask the user for permission to continue. Never auto-proceed to the next phase.

**Resuming work:** If unfinished plans exist in `.plans/` that are relevant to the current task, list them and ask the user what to do — do not resume automatically.

---

## Mockups

HTML mockups live in `.mockups/` at the project root. The folder is gitignored.

**Format:** Always create **standalone HTML files** that can be opened directly in a browser (`file://`). Inline all CSS — never reference project assets or dev server URLs.

**Naming:** If the mockup relates to a plan item, prefix with the plan item number: `{number}-{short-description}.html` (e.g. `18-sidebar-collapsible.html`, `17-reading-progress.html`). For standalone mockups not tied to a plan, use a descriptive name (e.g. `contact-form-redesign.html`).

**Content:** Match the site's real styles (dark terminal theme, colors, fonts, spacing) as closely as possible. Include before/after comparisons when proposing changes. Use a constrained viewport width when demonstrating mobile behavior.

---

## Site tone & content voice

When writing or editing any content (blog posts, pages, UI strings, descriptions), **read `docs/EDITOR_GUIDE.md` → "Writing for holas.pl"** before proceeding. It contains the full reference for voice, titles, descriptions, intros, body structure, EN/PL parity, and good/bad examples.

---

## Documentation review

The project has six documentation files: `README.md` (root) and five in `docs/`: `ARCHITECTURE.md`, `EDITOR_GUIDE.md`, `STYLEGUIDE.md`, `LOCALES.md`, `CONTENT_ANALYSIS.md`.

**After any implementation task, review whether the change affects any of these docs and update them.** Do not leave docs out of sync with the code.

| Changed area | Docs to review |
|---|---|
| Architecture, routing, services, content pipeline | `docs/ARCHITECTURE.md`, `README.md` |
| Locale config, translations, adding/removing languages | `docs/LOCALES.md`, `docs/ARCHITECTURE.md` |
| Content authoring, frontmatter, images, slugs | `docs/EDITOR_GUIDE.md` |
| SCSS, design tokens, Twig components | `docs/STYLEGUIDE.md` |
| nginx, Docker, env vars | `README.md` |
| Build commands, deploy process, dev workflow | `README.md` |
| Adding or editing a blog post or page | `docs/CONTENT_ANALYSIS.md` |

**`docs/CONTENT_ANALYSIS.md` must be kept up to date.** When adding a new post or page, or editing frontmatter (title, tags, category, image, draft status, series), update the relevant rows and counts in `docs/CONTENT_ANALYSIS.md`. The Summary section counts and the Chronological Timeline must also reflect any new content.

---

## Development environment

**Always use DDEV for development.** Never use the production `docker-compose.yaml` / `deploy.sh` unless explicitly asked.

```bash
ddev start        # start dev environment
ddev exec <cmd>   # run any command inside the container
```

The production Docker Compose setup (`docker-compose.yaml`, `deploy.sh`) is only for the production server.

---

## Commands

All PHP commands run inside DDEV (`ddev exec`). Start the environment with `ddev start`.

```bash
# Development
ddev start
ddev build                                        # full build (clears dart-sass, cache, sass, assets, static, pagefind)
ddev exec php bin/console sass:build --watch      # SCSS watch mode

# Code quality — always use these commands after writing or modifying PHP code
ddev code-check   # composer validate + audit + PHP CS Fixer (dry-run) + PHPStan
ddev code-fix     # auto-fix PHP CS Fixer issues, then re-run code-check
```

---

## Architecture

### Content → Static HTML pipeline

```
content/blog/**/{locale}.md + content/pages/**/{locale}.md
    ↓  ContentTreeBuilder  (reads filesystem, parses frontmatter + Markdown)
    ↓  ContentTree         (in-memory index per locale)
    ↓  ContentService      (caching facade, locale-aware)
    ↓  Controllers + Twig  (same code path for dev and static build)
    ↓  BuildStaticSiteCommand → public/static/**/*.html + copies files/ → public/static/media/
    ↓  nginx               (serves static files directly; PHP only for contact form)
```

### Content files

- **Unified structure:** content is co-located by directory, not by locale
  - Blog posts: `content/blog/{category}/{post-dir}/pl.md` + `en.md`
  - Category indexes: `content/blog/{category}/_index_pl.md` + `_index_en.md`
  - Blog root: `content/blog/_index_pl.md` + `_index_en.md`
  - Static pages: `content/pages/{page-dir}/pl.md` + `en.md`
- **Images:** stored alongside content in `content/{...}/files/`, served at `/media/{post-dir}/`
- **URL slugs in frontmatter:** full URL path in `slug:` field (e.g. `slug: "2026/01/10/my-post"` or `slug: "pl/2026/01/10/my-post"`)
- **Category in frontmatter:** `category: tips-and-tricks` (EN) or `category: ciekawostki` (PL)
- **Translation linking:** co-location replaces `translation_key` — both locale files in the same directory ARE the translation link. `directoryKey()` on ContentItem replaces `translationKey()`
- `dynamic: true` in frontmatter = not pre-rendered, always served by Symfony
- `draft: true` in frontmatter = excluded from all builds; visible in dev only when draft preview is toggled on
- **Scheduled posts** (future `date:`) = excluded from listings and RSS, but their URLs are pre-rendered as "Coming Soon" pages (`templates/page/coming-soon.html.twig`) by the static build. If within 14 days of publishing, the date is shown. Page is `noindex`.
- **Robots meta strategy:** `base.html.twig` sets the default `{% block robots %}<meta name="robots" content="max-image-preview:large, max-snippet:-1">{% endblock %}`. Child templates override this block for pages that should not be indexed:
  - Coming-soon pages (`coming-soon.html.twig`): `noindex, nofollow`
  - Search page (`search/index.html.twig`): `noindex`
  - Draft posts: excluded from the static build entirely (no HTML rendered)

Key frontmatter fields: `title`, `description`, `date`, `updated`, `tags`, `image`, `slug`, `category`, `draft`, `dynamic`, `template`, `menu.weight`, `menu.label`

**Category directory mapping:**

| Directory | EN category | PL category (slug) |
|---|---|---|
| `content/blog/projects/` | projects | realizacje |
| `content/blog/tutorials/` | tutorials | porady |
| `content/blog/community/` | community | spolecznosc |

**Tags:** See `docs/EDITOR_GUIDE.md` → "Choosing categories and tags" for full tag rules and the approved tag list. New tags can be proposed when a post genuinely needs one not on the list — add it to both the post and the approved list in `docs/EDITOR_GUIDE.md`.

### Locale handling

- Locale list derived from `content/_site.yaml` → `site.locales` keys; first key = default
- `SiteConfigServiceInterface` (`src/Service/SiteConfigService.php`) is the single authority for locale config — all PHP code injects it
- EN: root (`/`), no prefix — default locale
- PL: `/pl/` prefix; translated path segments in `content/_routes.yaml`
- `LocaleListener` (priority 8) iterates non-default locales from `SiteConfigServiceInterface` to detect locale from URL path
- `TranslationMapBuilder` builds `{directoryKey → {locale → url}}` map used for hreflang tags and language switcher (based on co-location, not `translation_key`)

### Multi-language details

Content is **co-located** — both locale files live in the same directory. Category slugs are localized in frontmatter:

```
content/blog/tutorials/my-post/
    pl.md  → category: porady, slug: "pl/2026/01/10/my-post"
    en.md  → category: tutorials, slug: "2026/01/10/my-post"
    files/ → images served at /media/my-post/
```

**Translation linking**: co-location replaces `translation_key`. Both `pl.md` and `en.md` in the same directory are automatically linked. `TranslationMapBuilder` produces `{directoryKey → {locale → url}}`. If no translation exists (only one locale file present), the language switcher falls back to the other language's homepage.

**UI strings**: `{{ 'key'|trans }}` in Twig, YAML files in `translations/messages.{pl,en}.yaml`.

**Partial translations**: Not all posts need both locale files. Each locale's listings only show content that exists in that locale. RSS feeds and sitemap `hreflang` entries only include available translations.

### URL routing

Controllers use `#[LocalizedRoute]` attributes (`src/Attribute/LocalizedRoute.php`) with the default locale's path. `LocalizedRouteLoader` (`src/Routing/LocalizedRouteLoader.php`) generates `{name}_{locale}` routes for all configured locales, applying overrides from `content/_routes.yaml`.

**URL resolution — two patterns:**
- **Structural routes** (listings, tags, search, contact, feed, errors): `path('route_name_' ~ locale)`
- **Content pages/posts** (about, privacy, individual posts): `content_url(directoryKey, locale)` — Twig function that looks up by directory key

**EN routes (no prefix — default language):**

| URL Pattern | Controller |
|---|---|
| `/` | HomeController |
| `/blog/`, `/blog/page/{page}/` | BlogController (listing) |
| `/blog/{category}/` | BlogController (category or post) |
| `/tag/{tag}/` | BlogController (tag) |
| `/archive/{year}/{month}/`, `/archive/{year}/` | BlogController (archive) |
| `/contact/` | ContactController |
| `/api/contact` (POST) | ContactController |
| `/search/` | SearchController |
| `/feed/` | BlogController (RSS) |
| `/sitemap.xml` | PageController |
| `/{slug}/` | PageController (low priority catch-all) |
| `/media/{dir}/{file}` | Served by nginx (content images) |

**PL routes**: same patterns under `/pl/` prefix with translated path segments from `content/_routes.yaml` (e.g. `/pl/wpisy/`, `/pl/kontakt/`, `/pl/archiwum/{year}/{month}/`). Routes not in `_routes.yaml` get auto-prefixed (e.g. `/pl/tag/{tag}/`, `/pl/feed/`).

### Key source files

| File | Purpose |
|---|---|
| `src/Content/ContentItem.php` | Value object for a post/page; `url()`, `isDynamic()`, `directoryKey()` |
| `src/Content/ContentTree.php` | Per-locale index; `getAllPosts()`, `getScheduledPosts()`, `findScheduledPostBySlug()`, `getPostsByCategory()`, `getArchiveMonths()`, `getUrlMap()`, etc. |
| `src/Content/ValueObject/` | Value objects used by the content layer: `AdjacentPosts`, `ArchiveMonth`, `CategoryCount`, `ParsedMarkdown`, `RenderResult`, `SidebarData`, `TagCount` |
| `src/Content/Enum/CardLayout.php` | Enum for post card layout variants |
| `src/Service/Content/ContentTreeBuilder.php` | Scans `content/` for `{locale}.md` and `_index_{locale}.md` files, parses MD, builds ContentTree |
| `src/Service/Content/MarkdownParser.php` | League\CommonMark wrapper (GFM + FrontMatter + HeadingPermalink) |
| `src/Service/Content/ContentService.php` | Cached facade over ContentTreeBuilder; cache indefinite in prod, disabled in dev |
| `src/Service/Content/SidebarDataProvider.php` | Recent posts, categories, tags, archive months for sidebar |
| `src/Service/Content/TranslationMapBuilder.php` | Builds `{directoryKey → {locale → url}}` map for hreflang and language switcher (based on co-location) |
| `src/Service/Image/ImageResizer.php` | ImageMagick wrapper; `optimize()` and `resize()` |
| `src/Service/Image/ResponsiveImageService.php` | Computes variant widths and builds `srcset` attribute values |
| `src/Service/Preview/DraftPreviewService.php` | Session-based toggle for showing draft posts in dev |
| `src/Service/Preview/ScheduledPreviewService.php` | Session-based toggle for showing scheduled posts in dev |
| `src/Service/SiteConfigService.php` | Central locale authority: `getLocales()`, `getDefaultLocale()`, `getLocaleConfig()`, `getSiteConfig()`. Reads `content/_site.yaml` |
| `src/Service/TurnstileValidator.php` | Validates Cloudflare Turnstile CAPTCHA tokens |
| `src/Attribute/LocalizedRoute.php` | Custom PHP attribute for locale-aware routing: `name`, `path`, `requirements`, `methods`, `priority` |
| `src/Routing/LocalizedRouteLoader.php` | Scans controllers for `#[LocalizedRoute]`, reads `content/_routes.yaml` overrides, generates `{name}_{locale}` routes |
| `content/_routes.yaml` | Locale-specific URL path overrides for structural routes |
| `src/Command/BuildStaticSiteCommand.php` | Renders all routes for all configured locales via Symfony sub-requests to `public/static/`; uses `UrlGeneratorInterface` for all URLs |
| `src/EventListener/LocaleListener.php` | Sets locale from URL path via `SiteConfigServiceInterface`; priority 8 (after Symfony's built-in listeners at 15/16) |

### Templates

- `templates/base.html.twig` — master layout with `<html lang>`, hreflang, OG meta (with `og:image:width/height/type`), Twitter Card meta, WebSite JSON-LD, nav, sidebar, cookie banner; OG locale from `site_locales[locale].og_locale`; font preload from `site_locales[locale].font_preload`; RSS link via `path('rss_' ~ locale)`; privacy link via `content_url('privacy-policy', locale)`
- `templates/blog/post.html.twig` — uses `.post-*` CSS classes; BlogPosting JSON-LD (includes `inLanguage`, `wordCount`, `articleSection`, `keywords`, featured image as ImageObject), `article:*` OG meta
- `templates/components/breadcrumb.html.twig` — HTML breadcrumb nav + BreadcrumbList JSON-LD schema for Google rich results
- `templates/blog/list.html.twig` — blog/category/tag/archive listings with pagination; CollectionPage + ItemList JSON-LD when posts exist (replaces WebSite schema on listing pages)
- `templates/page/default.html.twig` — uses `.page-content` / `.page-body` CSS classes
- `templates/page/contact.html.twig` — static shell; form submits via AJAX to `/api/contact`
- `templates/page/coming-soon.html.twig` — shown for scheduled (future-dated) posts; green terminal style, optional publish date if ≤14 days, `noindex`
- `templates/components/responsive_img.html.twig` — renders `<img>` with srcset, sizes, alt, `width`/`height` (defaults: 1280×720, matching featured image spec), loading, fetchpriority, pagefind meta
- `templates/feed/rss.xml.twig`, `sitemap.xml.twig` — per-locale RSS, sitemap with hreflang

### SCSS

Entry point: `assets/styles/app.scss`. Structure: `layout/`, `components/`, `pages/`. Compiled by `symfonycasts/sass-bundle` (dart-sass, no Node.js). Every selector in SCSS corresponds to a class used in a Twig template.

### JavaScript loading

**Page-specific JS must not be loaded globally.** Use the `{% block javascripts %}` block in child templates.

`base.html.twig` defines `{% block javascripts %}{% endblock %}` before `</body>`. Child templates override it to add scripts only needed on that page:

```twig
{# In a specific template, e.g. blog/post.html.twig #}
{% block javascripts %}
<script src="{{ asset('my-feature.js') }}" defer></script>
{% endblock %}
```

**Currently loaded globally** (legitimately on every page): `cookie-banner.js`, `nav-toggle.js`, `tagline.js`, `locale-redirect.js`. Additionally, `lightbox.js` is bundled into `app.js` and loaded globally via the importmap — it is not a `<script src>` tag.

**Currently page-specific**: `code-copy.js` (blog posts only, in `blog/post.html.twig`), `table-of-contents.js` (blog posts only, in `blog/post.html.twig`), `contact.js` + Turnstile (contact page, in `page/contact.html.twig`), `search.js` (search page, in `search/index.html.twig`).

**Rule**: when adding new JS, ask — is this needed on every page? If not, add it to the relevant template's `{% block javascripts %}`, not to `base.html.twig`.

### CSS loading

**CSS ships as a single global bundle** — do not split it per page.

Unlike JS, unused CSS rules have no execution cost. The site's total compiled CSS is small (~20–30 KB), and a single cached file is more efficient than multiple per-page stylesheets. The SCSS pipeline (dart-sass, single `app.scss` entrypoint) compiles everything into one file.

**Rule**: all SCSS partials go into `app.scss` regardless of which pages use them. Only reconsider if a genuinely large, heavy stylesheet is added (e.g. a syntax highlighter theme, a rich-text editor).

**`_styleguide.scss`** is included in `app.scss` and ships globally. This is intentional — see the note below.

**Known limitation — page-specific SCSS is not supported** by the current sass-bundle + AssetMapper setup. All approaches were investigated and fail:
- Adding a standalone `root_sass` entry: sass compiles to `var/sass/*.output.css` which AssetMapper cannot serve via `asset()` — no mapping exists.
- Excluding the `.scss` from AssetMapper and using a JS import: AssetMapper can't resolve the import because the file is excluded; causes circular reference errors.
- Not excluding and using a JS import: `CssAssetUrlCompiler` scans the raw SCSS and fails on `@import 'variables'` during `asset-map:compile`.

**Conclusion**: all SCSS must go through `app.scss`. If a truly heavy page-specific stylesheet is needed in the future (e.g. a rich-text editor), consider shipping it as a plain pre-compiled `.css` file outside AssetMapper (e.g. in `public/vendor/`) and referencing it with a hardcoded path.

### Styleguide (`/styleguide/`)

Dev-only page at `src/Controller/StyleguideController.php` + `templates/page/styleguide.html.twig`. Not included in the static build.

**Use real CSS classes** when demonstrating components — never create `sg-*` wrappers that duplicate existing selectors. Only `sg-*` classes are allowed for scaffolding with no real equivalent (section separators, color swatches, spacing bars, type scale specimens).

| Good | Bad |
|---|---|
| `<div class="content-sidebar">` | `<div class="sg-sidebar-demo">` |

**When real code changes, what needs updating in the styleguide:**

- **Style-only change (SCSS)** — nothing; the styleguide uses the same classes and reflects the change automatically.
- **New component added** — add a `sg-section` to `styleguide.html.twig` that includes the component with dummy data; update `docs/STYLEGUIDE.md`.
- **Component removed or renamed** — remove its section from `styleguide.html.twig`; update `docs/STYLEGUIDE.md`.
- **New design token (variable/mixin)** — add it to the Colors, Spacing, or Mixins section in both the template and `docs/STYLEGUIDE.md`.
- **Dummy data changes** — update `StyleguideController.php` if updated components require new `ContentItem` fields or value objects.

### Contact form (only dynamic feature)

- Contact page HTML is pre-rendered (static)
- Form submits via AJAX POST to `/api/contact` (EN) or `/pl/api/contact` (PL)
- Cloudflare Turnstile CAPTCHA validated server-side in `TurnstileValidator`
- `assets/contact.js` — intercepts submit, posts via fetch, shows success/error boxes

### nginx serving strategy

```nginx
# Static-first: try pre-rendered HTML, then fall through to Symfony
location / {
    try_files $uri /static$uri/index.html /static$uri /index.php$is_args$args;
}
# Dynamic routes — always bypass static files, go to PHP-FPM
location ~ ^/(contact|pl/kontakt)/ { ... }
location ~ ^/(api|pl/api)/ { ... }
# Content images — served from static build output
location /media/ {
    alias /path/to/public/static/media/;
}
# Legacy redirects for old /uploads/ paths → /media/
include docker/nginx-uploads-redirects.conf;
```

Full config in `nginx.conf.example`.

### Global config: `content/_site.yaml`

**Locale list** (keys of `site.locales`, first = default), per-locale metadata (`og_locale`, `font_preload`, `label`, `date_format`), site name, base URL, social links, contact email. Loaded by `SiteConfigService` and exposed to templates via `SiteConfigExtension` (globals: `site_locales`, `site_locales_list`, `site_default_locale`; function: `content_url()`).

---

## Code Style Guidelines

## Frontend (Twig)

**Strict comparisons** — always use `is same as()` instead of `==` for equality checks in Twig:

```twig
{# Good #}
{% if locale is same as('pl') %}
{% if app.environment is same as('dev') %}
{{ current_path is same as('/styleguide/') ? ' nav-item--active' : '' }}

{# Bad — loose comparison, avoid #}
{% if locale == 'pl' %}
{% if app.environment == 'dev' %}
```

This mirrors the PHP rule of using `===` over `==`.

**Named routes for URLs** — always use Symfony's `path()` function with locale-suffixed route names. Never hardcode URL strings.

Route naming convention: `<route>_pl` / `<route>_en`.

```twig
{# Good — locale-aware named routes #}
<a href="{{ path('home_' ~ locale) }}">
<a href="{{ path('blog_list_' ~ locale) }}">
<a href="{{ path('blog_category_' ~ locale, {category: cat.slug}) }}">
<a href="{{ path('blog_tag_' ~ locale, {tag: tag}) }}">
<a href="{{ path('blog_archive_' ~ locale, {year: month.year, month: '%02d'|format(month.month)}) }}">
<a href="{{ path('search_' ~ locale) }}">
{{ form_start(form, {action: path('api_contact_' ~ locale)}) }}

{# Bad — hardcoded strings #}
<a href="{{ locale is same as('pl') ? '/pl/wpisy/' : '/blog/' }}">
<a href="{{ locale is same as('pl') ? '/pl/tag/' : '/tag/' }}{{ tag }}/">
```

All locale-aware routes are generated by `LocalizedRouteLoader` with `{name}_{locale}` naming: `home`, `blog_list`, `blog_list_paginated`, `blog_category`, `blog_tag`, `blog_archive`, `blog_archive_year`, `rss`, `contact`, `api_contact`, `projects`, `search`, `error_404`, `error_500`, `static_page`.

**Content page URLs** use `content_url(directoryKey, locale)` instead of `path()` — this looks up the page by directory key and returns the URL from its frontmatter slug:

```twig
{# Good — content URL from frontmatter #}
<a href="{{ content_url('about', locale) }}">
<a href="{{ content_url('privacy-policy', locale) }}">

{# Bad — hardcoded slug per locale #}
<a href="{{ path('static_page_' ~ locale, {slug: locale is same as('pl') ? 'o-mnie' : 'about'}) }}">
```

Exception: `language_switcher.html.twig` uses different URL logic (locale switching via translation map) — do not apply the `path()` pattern there.

---

## Frontend (SCSS)

SCSS is compiled by `symfonycasts/sass-bundle` (dart-sass, no Node.js required).

- Source: `assets/styles/app.scss` (entrypoint) + partials `_*.scss`
- Structure: `layout/`, `components/`, `pages/` subdirs
- Variables: `assets/styles/_variables.scss`
- Import via `@import` (dart-sass legacy API)
- In dev: compiled on-the-fly by AssetMapper
- In prod: run `php bin/console sass:build` before `asset-map:compile`
- Watch mode: `php bin/console sass:build --watch`
- `app.js` imports `./styles/app.scss` directly

### SCSS Variables Rule

**All values must use variables — never hardcode colors, font sizes, spacings, transitions, or border-radii.**

Every design token is defined in `_variables.scss`. If you need a value, use the variable:

| Category | Variables |
|---|---|
| Colors | `$color-bg`, `$color-text`, `$color-muted`, `$color-border`, `$color-accent`, `$color-entry-bg`, `$color-input-bg`, `$color-success`, `$color-error`, `$color-sidebar-bg` |
| Code token colors | `$color-code-bg`, `$color-code-surface`, `$color-code-string`, `$color-code-keyword`, `$color-code-function`, `$color-code-number`, `$color-code-builtin`, `$color-code-param`, `$color-code-comment` |
| Font sizes | `$fs-xs`, `$fs-sm`, `$fs-base`, `$fs-lg`, `$fs-xl`, `$fs-xxl` |
| Spacing | `$sp-xs`, `$sp-sm`, `$sp-md`, `$sp-lg`, `$sp-xl`, `$sp-xxl` |
| Typography | `$font`, `$font-mono`, `$lh` |
| Layout | `$sidebar-w`, `$max-w`, `$pad` |
| Breakpoints | `$bp-md`, `$bp-lg` |
| Animation | `$transition` (`.15s`), `$radius-sm` (`2px`) |

Exceptions (intentionally hardcoded, context-specific values):
- `rgba(0,0,0,.85)` lightbox overlay background
- `border-radius: 0` on form inputs (deliberate design choice)
- `font-size: 2.5rem` lightbox close button icon
- Typographic relative values (`1em`, `2.2em`, heading `line-height: 1.2`, etc.)

### Automated Code Style Enforcement

We use PHP CS Fixer to automatically enforce coding standards. The configuration is in `.php-cs-fixer.php` and uses the `@Symfony` ruleset with additional rules.

**Available Commands:**

```bash
# Check for style issues (dry-run, shows diff)
ddev exec vendor/bin/php-cs-fixer fix --dry-run --diff

# Fix all auto-fixable issues
ddev exec vendor/bin/php-cs-fixer fix

# Check specific file
ddev exec vendor/bin/php-cs-fixer fix src/Service/ContentService.php --dry-run --diff
```

**Configuration:**

```php
'@Symfony' => true,                              // Base ruleset (100+ rules)
'declare_strict_types' => true,                  // NOT in @Symfony
'strict_comparison' => true,                     // NOT in @Symfony
'yoda_style' => ['equal' => true, ...],          // Override: all comparison types
'blank_line_before_statement' => [...],          // Override: add throw, try
```

**Key Additional Rules (not in @Symfony):**
- `declare_strict_types` - All files must have strict types
- `strict_comparison` - Use `===` and `!==` instead of `==` and `!=`

**Rules Enhanced Beyond @Symfony:**
- `yoda_style` - Extended to all comparison types (equal, identical, less_and_greater)
- `blank_line_before_statement` - Extended to include throw and try statements

### Static Analysis with PHPStan

We use PHPStan for static type analysis at level 6. The configuration is in `phpstan.neon`.

**Available Commands:**

```bash
# Run PHPStan analysis
ddev exec vendor/bin/phpstan analyse

# Check specific file
ddev exec vendor/bin/phpstan analyse src/Service/ContentService.php
```

**Configuration:**

```yaml
parameters:
    level: 6
    paths:
        - src
```

**Key Checks at Level 6:**
- Missing type hints
- Wrong argument types
- Unknown methods
- Unused variables
- Strict comparison checks

### PHP Standards
- **Strict Types**: All files MUST have `declare(strict_types=1);` on line 3
  - **Exception**: Symfony-generated files (Kernel.php) are exempt from strict_types requirement
- **PHP Version**: 8.5 (DDEV uses 8.5)
- **PSR-4 Autoloading**: `App\` namespace maps to `src/`

### Formatting (per .editorconfig)
- Indent: 4 spaces (2 spaces for YAML)
- Line endings: LF
- Charset: UTF-8
- Trim trailing whitespace (except .md)
- Insert final newline

### Naming Conventions
- Classes: PascalCase (e.g., `ContentService`)
- Interfaces: PascalCase with Interface suffix (e.g., `ContentServiceInterface`)
- Methods/Variables: camelCase (e.g., `getRecentPosts`)
- Constants: UPPER_SNAKE_CASE
- Private properties: camelCase with type declarations

### Type Declarations
- Always use explicit type declarations for parameters and return types
- Use `?Type` for nullable types
- Use `array<Type>` in PHPDoc for typed arrays
- Return types: `: void`, `: int`, `: array`, `: ?ClassName`, etc.

### Code Patterns

**Class Structure:**
```php
<?php

declare(strict_types=1);

namespace App\Service;

use App\Content\ContentItem;  // Own namespace imports first
use Psr\...;                  // External interfaces
use Symfony\...;              // Framework imports
use League\...;               // Third-party

final class ContentService implements ContentServiceInterface
{
    public function __construct(
        private readonly ContentTreeBuilder $builder,
    ) {
    }
}
```

**Yoda Conditions:**
```php
// Preferred
if (0 === $count) { }
if (null !== $page) { }
if ([] === $posts) { }

// For instance checks, prefer positive logic
if ($item instanceof ContentItem) { }

// When negation is needed
if (!($object instanceof Type)) { }

// Comparison operators
true === $isDryRun
0 < $result->errors
```

**Strict Comparisons:**
- Use `===` and `!==` instead of `==` and `!=`

**Date comparisons:**
- Always put `$date` on the left and `now` on the right: `$date > new \DateTimeImmutable()`
- Use right-open intervals: the boundary value belongs to the next state, not the current one
  - `isScheduled`: `$date > now` — post with `date` exactly equal to now is already published
  - `isPinned`: `$until > today` — pin expires on the `until` date (that day it is no longer pinned)

**Blank Line Before Return Statements:**
Per Symfony coding standards (`@Symfony` ruleset), an empty line must precede all `return` statements:

```php
// BAD
public function getValue(): string
{
    $value = calculate();
    return $value;
}

// GOOD
public function getValue(): string
{
    $value = calculate();

    return $value;
}
```

**Exceptions:**
- Single-line methods (return only)
- Return statements at the start of a block with no preceding statements
- Ternary operators on a single line

**Rationale:** Improves readability by visually separating the computation logic from the return statement.

**Error Handling:**
```php
try {
    // operation
} catch (\Throwable $e) {
    // Return error state or re-throw
}
```

### Comments Policy

**Golden Rule:** Good code does not need comments. If you need to comment your code, refactor it.

**Allowed comments:**
1. **PHPDoc type annotations** - `@param`, `@return`, `@var` for static analysis (PHPStan requirement)
2. **"Why" comments** - Explaining complex business logic, compliance requirements, or non-obvious decisions

**NOT allowed comments:**
1. **"What" comments** - Explaining what the code does (code should be self-documenting)
   - Instead: Extract to private method with descriptive name
   - Instead: Rename variables/functions for clarity

### Architecture Principles
- **Final Classes**: All classes must be `final` (no inheritance)
- **Interface Segregation**: Small, focused interfaces (e.g., `ContentServiceInterface`)
- **Dependency Injection**: Inject via interfaces, not concrete classes
- **Single Responsibility**: Each service has one job

### Interface Segregation (ISP)

**Each interface should have a single purpose.** Avoid "god interfaces" with multiple unrelated methods.

**Rule:** An interface should have 1-5 methods maximum. If more are needed, consider splitting.

### Value Objects over Associative Arrays

**Never return associative arrays for complex data.** Use typed Value Objects instead.

**Rule:** If a method returns more than one piece of related data, return a Value Object.

**Example - Good:**
```php
final readonly class TagCount
{
    public function __construct(
        public string $slug,
        public int $count,
    ) {}
}
```

**Why:** Type safety, IDE autocomplete, self-documenting code, immutability.

### Enums for Type-Safe Constants

**Use PHP enums instead of string/integer constants for type safety.**

### Service Naming Conventions

**Concrete service classes should match their interface name pattern.**

**Rule:** If interface is `XxxInterface`, concrete class should be `Xxx` (without "Interface" suffix).

**Examples:**
| Interface | Concrete Class |
|-----------|---------------|
| `ContentServiceInterface` | `ContentService` |
| `TurnstileValidatorInterface` | `TurnstileValidator` |
| `SidebarDataProviderInterface` | `SidebarDataProvider` |
| `ImageResizerInterface` | `ImageResizer` |
| `DraftPreviewServiceInterface` | `DraftPreviewService` |
| `ScheduledPreviewServiceInterface` | `ScheduledPreviewService` |
| `MarkdownParserInterface` | `MarkdownParser` |
| `ContentTreeBuilderInterface` | `ContentTreeBuilder` |

**Interface requirement:** Every injectable class in `src/Service/` (and subdirectories) must have a corresponding `XxxInterface`. The concrete class implements the interface; all injection points (controllers, commands, other services) type-hint against the interface, never the concrete class.

**Constants belong in the interface:** Any constant used by a service must be declared in its interface (as `public const`), not in the concrete class. The concrete class inherits and uses it via `self::CONSTANT_NAME`.

Current interfaces (grouped by subdirectory):
- `App\Service\Content`: `ContentServiceInterface`, `ContentTreeBuilderInterface`, `MarkdownParserInterface`, `SidebarDataProviderInterface`, `TranslationMapBuilderInterface`
- `App\Service\Image`: `ImageResizerInterface`, `ResponsiveImageServiceInterface`
- `App\Service\Preview`: `DraftPreviewServiceInterface`, `ScheduledPreviewServiceInterface`
- `App\Service` (root): `SiteConfigServiceInterface`, `TurnstileValidatorInterface`

### Configuration Principles
- **Attributes over YAML/XML**: Prefer PHP 8 attributes for service configuration where possible
- Use `#[Autowire]` attribute for constructor parameters requiring parameters or environment variables
- Keep third-party bundle configurations in YAML files
- Example:
  ```php
  use Symfony\Component\DependencyInjection\Attribute\Autowire;

  final class ContentTreeBuilder
  {
      public function __construct(
          #[Autowire('%kernel.project_dir%/content')]
          private readonly string $contentDir,
      ) {
      }
  }
  ```

### Import Organization
```php
// 1. App namespace imports
use App\Content\ContentItem;
use App\Service\ContentService;
// 2. PSR interfaces
use Psr\Log\LoggerInterface;
// 3. Symfony components
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
// 4. Third-party libraries
use League\CommonMark\MarkdownConverter;
```

### Value Objects
- Immutable DTOs with `public readonly` properties (no getters needed)
- Use constructor property promotion for cleaner code
- Access properties directly: `$valueObject->property`
- All data via constructor, no setters

### Constructor Guidelines
- **No Side Effects**: Constructors should not load data or perform I/O operations
- Use lazy initialization when possible
- Inject dependencies only
- Move initialization logic to private methods triggered on first use

### Return Values
- **Value Objects over Arrays**: Return typed Value Objects instead of associative arrays
- Use Value Objects for multi-value returns (e.g., result stats, operation results)
- Improves type safety and self-documentation

## Feature Addition Patterns

When adding new features, follow these templates and patterns:

### Adding a New Service

**Step 1: Create Interface** (in the appropriate subdirectory: `src/Service/Content/`, `src/Service/Image/`, `src/Service/Preview/`, or `src/Service/` for standalone external services)
```php
<?php

declare(strict_types=1);

namespace App\Service\Content; // or Image, Preview, or root App\Service

interface NewServiceInterface
{
    public function performAction(string $input): ActionResult;
}
```

**Step 2: Create Implementation** (same directory)
```php
<?php

declare(strict_types=1);

namespace App\Service\Content; // match the interface namespace

final class NewService implements NewServiceInterface
{
    public function __construct(
        // Add dependencies here
    ) {
    }

    public function performAction(string $input): ActionResult
    {
        return new ActionResult(/* ... */);
    }
}
```

**Step 3: Inject via Interface**
```php
public function __construct(
    private readonly NewServiceInterface $newService,
) {
}
```

### Adding a New Value Object

```php
<?php

declare(strict_types=1);

namespace App\Content;

final readonly class TagCount
{
    public function __construct(
        public string $slug,
        public int $count,
    ) {
    }
}
```

### Adding a New Configuration Option

**Step 1: Add to `.env`:**
```bash
NEW_CONFIG_OPTION=default_value
```

**Step 2: Inject via Autowire:**
```php
public function __construct(
    #[Autowire('%env(NEW_CONFIG_OPTION)%')]
    private readonly string $newConfigOption,
) {
}
```

**Step 3: Use type casting for non-strings:**
```php
#[Autowire('%env(int:NEW_NUMERIC_OPTION)%')]
private readonly int $newNumericOption,
```

---

## AI Image Generation

When working with content images (blog post featured images, background image, any visual assets), **read `docs/EDITOR_GUIDE.md` → "AI image generation"** before proceeding. It contains the full reference for:

- Model selection and parameters (Draw Things models, when to use each)
- Model switching workflow (Draw Things app settings that must be changed manually)
- Generation batch rules (always 8 images in parallel)
- Preferred styles per series
- Saving generated files (`.generated/` session folders)
- Image format rules (WebP, exceptions)
- Featured image spec (1280×720, quality 82) and ImageMagick crop commands
- `image_alt` requirement (set in both EN and PL frontmatter after choosing a featured image)
- Fallback to Hugging Face if Draw Things is unavailable

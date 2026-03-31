# Managing Locales

This guide covers how the locale system works and how to add a new language to the site.

---

## How it works

The locale list is defined in `content/_site.yaml` under `site.locales`. The **first key is the default locale** (currently `en`). All locale-aware behavior — routing, URL generation, templates, JavaScript — derives from this config via `SiteConfigServiceInterface`.

### Config files

| File | What it controls |
|---|---|
| `content/_site.yaml` | Locale list and per-locale metadata (label, og_locale, date_format, font_preload) |
| `content/_routes.yaml` | Translated URL path segments for structural routes (listings, archive, search, etc.) |
| `content/_tags.yaml` | Tag slug translations between locales |
| `translations/messages.{locale}.yaml` | UI strings (nav labels, form labels, error messages, etc.) |
| `config/packages/framework.yaml` | `default_locale` for Symfony internals (translator fallback) |
| `config/packages/translation.yaml` | Translator fallback chain |
| `docker/nginx.conf.template` | Locale-specific API routes, error pages, SEO redirects (marked with `# LOCALE-DEPENDENT`) |

### URL patterns

- **Default locale** (EN): no prefix — `/`, `/blog/`, `/contact/`
- **Other locales**: `/{locale}/` prefix — `/pl/`, `/pl/wpisy/`, `/pl/kontakt/`
- Translated path segments are defined in `content/_routes.yaml`. Routes not listed there get auto-prefixed: e.g. `/tag/{tag}/` → `/pl/tag/{tag}/`

### Two URL resolution patterns in templates

| Type | Pattern | Example |
|---|---|---|
| Structural routes (listings, search, contact, etc.) | `path('route_name_' ~ locale)` | `path('blog_list_' ~ locale)` |
| Content pages/posts (about, privacy, blog posts) | `content_url(directoryKey, locale)` | `content_url('about', locale)` |

---

## Adding a new locale

Example: adding German (`de`).

### 1. `content/_site.yaml` — register the locale

Add a new key under `site.locales`. **Order matters** — the first key remains the default.

```yaml
site:
  locales:
    en:
      label: "English"
      og_locale: en_US
      date_format: "M d, Y"
      tagline: "$ whoami"
      tagline_commands: [...]
    pl:
      label: "Polski"
      og_locale: pl_PL
      font_preload: fonts/inter-normal-latin-ext.woff2
      date_format: "d.m.Y"
      tagline: "$ whoami"
      tagline_commands: [...]
    de:                              # ← new locale
      label: "Deutsch"
      og_locale: de_DE
      date_format: "d.m.Y"
      tagline: "$ whoami"
      tagline_commands: [...]
```

Required fields: `label`, `og_locale`, `date_format`.
Optional: `font_preload` (path to a font file that needs preloading for this locale's character set), `tagline`, `tagline_commands`.

### 2. `content/_routes.yaml` — add translated URL paths

Add entries for any structural route that needs a German slug. Routes without an entry auto-prefix with `/de/`.

```yaml
routes:
  blog_list:
    pl: /wpisy/
    de: /beitraege/              # ← new
  blog_list_paginated:
    pl: /wpisy/strona/{page}/
    de: /beitraege/seite/{page}/ # ← new
  blog_category:
    pl: /wpisy/{category}/
    de: /beitraege/{category}/   # ← new
  blog_archive:
    pl: /archiwum/{year}/{month}/
    de: /archiv/{year}/{month}/  # ← new
  blog_archive_year:
    pl: /archiwum/{year}/
    de: /archiv/{year}/          # ← new
  contact:
    pl: /kontakt/
    de: /kontakt/                # ← new (same as PL in this case)
  projects:
    pl: /realizacje/
    de: /projekte/               # ← new
  search:
    pl: /szukaj/
    de: /suche/                  # ← new
```

Routes you can skip (auto-prefix with `/de/`): `blog_tag`, `rss`, `api_contact`, `error_404`, `error_500`, `static_page`, `home`.

### 3. `content/` — create content files

Create `de.md` files alongside existing `en.md` and `pl.md`:

```
content/pages/about/
    en.md
    pl.md
    de.md     ← new

content/blog/tutorials/my-post/
    en.md
    pl.md
    de.md     ← new
```

Each `de.md` needs frontmatter with a German `slug` and `category`:

```yaml
---
title: "Über mich"
slug: "ueber-mich"
description: "..."
template: page/about
menu:
  weight: 40
  label: "Über mich"
---
```

Not every page/post needs a German version. The site only shows content that exists in each locale. The language switcher falls back to the other locale's homepage if no translation exists.

### 4. `translations/messages.de.yaml` — UI strings

Create the translation file with all keys from `messages.en.yaml`:

```bash
cp translations/messages.en.yaml translations/messages.de.yaml
# Then translate all values
```

### 5. `content/_tags.yaml` — tag translations

Add German equivalents for tags that differ from the English canonical slug:

```yaml
security:
  pl: bezpieczenstwo
  de: sicherheit          # ← new
hardware:
  pl: sprzet
  de: hardware             # ← same as EN, can omit
```

Tags identical to the canonical (EN) slug don't need entries.

### 6. `config/packages/translation.yaml` — translator fallback

Add the new locale to the fallback chain:

```yaml
framework:
    default_locale: en
    translator:
        default_path: '%kernel.project_dir%/translations'
        fallbacks:
            - pl
            - de    # ← new
```

### 7. `docker/nginx.conf.template` — production nginx

Search for `# LOCALE-DEPENDENT` comments and add German equivalents. Key sections:

**API routes** (line ~21):
```nginx
location ~ ^/(api|pl/api|de/api)/ {
```

**Error pages** (lines ~33, ~44) — add `if` block:
```nginx
if ($request_uri ~ "^/de/") {
    rewrite ^ /de/404.html break;
}
```

**SEO redirects** — add any German legacy URL redirects if needed.

**Catch-all dated URLs** — add pattern for `/de/YYYY/MM/DD/slug/` if applicable.

### 8. No PHP or Twig changes required

All PHP services, controllers, templates, and JavaScript read locale configuration dynamically. No code changes are needed to add a new locale.

---

## Removing a locale

1. Remove the key from `content/_site.yaml` → `site.locales`
2. Remove its entries from `content/_routes.yaml`
3. Remove its entries from `content/_tags.yaml`
4. Delete `translations/messages.{locale}.yaml`
5. Optionally delete `{locale}.md` content files (they'll be ignored if the locale isn't configured)
6. Remove locale-specific nginx blocks from `docker/nginx.conf.template`

---

## Changing the default locale

The default locale is the **first key** in `site.locales`. To change it:

1. Reorder keys in `content/_site.yaml` (new default first)
2. Update `config/packages/framework.yaml` → `default_locale` to match
3. Update `content/_routes.yaml` — the new default locale's routes lose the prefix; other locales gain it
4. Update content slugs — the default locale's content uses unprefixed URLs
5. Update `docker/nginx.conf.template` — error pages, API routes, SEO redirects
6. Rebuild: `ddev build`

This is a significant change — test thoroughly.

---

## Key architecture details

- `SiteConfigServiceInterface` (`src/Service/SiteConfigService.php`) — single authority for locale config. Injected by all services, controllers, listeners, and the route loader.
- `LocalizedRouteLoader` (`src/Routing/LocalizedRouteLoader.php`) — generates `{name}_{locale}` routes from `#[LocalizedRoute]` attributes + `content/_routes.yaml` overrides.
- `content_url(directoryKey, locale)` — Twig function that looks up content pages by directory key. Used for linking to about, privacy, etc. without hardcoded slugs.
- `ContentService::translateTag()` — translates tags between locales using `content/_tags.yaml`.
- JavaScript reads locale config from `data-*` attributes on `<html>` (set by `base.html.twig`): `data-locales`, `data-default-locale`, and translated UI labels.
- nginx locale-dependent sections are marked with `# LOCALE-DEPENDENT` comments.

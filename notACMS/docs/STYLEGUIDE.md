# Styleguide

A living design system reference for holas.pl, accessible at `/styleguide/` in the dev environment.

## Access

```
https://holas-pl.ddev.site/styleguide/
```

The page is **dev-only** — the controller returns 404 in any environment other than `dev`. It is also not included in the static site build (`app:build` does not enumerate the route).

The link appears in the main navigation automatically when `APP_ENV=dev`.

## What It Covers

| Section | What is shown |
|---|---|
| Colors | All 13 design token colors as swatches with variable names and hex values |
| Typography | Both font families (Inter, JetBrains Mono), 6-step font size scale, font weights (400/700), heading hierarchy h1–h6 |
| Spacing | Visual bars for the 6-step spacing scale ($sp-xs … $sp-xxl); responsive breakpoints ($bp-md, $bp-lg); container padding ($pad) |
| Mixins | Live demos of all 10 mixins: `card()`, `terminal-label`, `label-caps`, `btn-outline()`, `btn-solid`, `interactive-border`, `focus-ring`, `image-filter`, `image-hover-scale()`, `article-headings` (reference only) |
| Buttons | Primary, disabled, read-more, pagination prev/next |
| Form elements | Text input, email, invalid state with error message, textarea, submit button |
| Alerts | Success and error alert variants |
| Code & blockquote | Inline code, code block, blockquote |
| Table | Sample data table |
| Skip link | `.skip-link` — accessibility link, visually hidden by default, shown on keyboard focus; forced visible in styleguide for reference |
| Navigation | `components/navigation.html.twig` with real locale-aware rendering |
| Language switcher | `components/language_switcher.html.twig` |
| Post card | `components/post_card.html.twig` — 4 layout variants (top/right/text/left), featured + badge, ghost watermark, no-image fallback; badges: `.post-card-badge` PINNED (orange), `--draft` (gray), `--planned` (yellow, auto from future `date:`), `--new` (cyan, auto from past `date:`), `--updated` (lime green, auto from `updated:`); PINNED stacks with NEW/UPDATED; DRAFT and PLANNED are mutually exclusive with all others |
| Post card mini | `components/post_card_mini.html.twig` — compact card used in the related posts section; entire card is a single `<a>` block link; image 16:9 on top, title + `$ category • date` meta below; `[PLANNED]` badge shown for scheduled posts; no excerpt, no tags |
| Pagination | `components/pagination.html.twig` — three variants: first page (prev disabled), middle page, last page (next disabled) |
| Share buttons | `components/share_buttons.html.twig` |
| Sidebar | `components/sidebar_top.html.twig` (search + contact) and `components/sidebar_bottom.html.twig` (recent posts, categories, tags, archive) wrapped in `.content-sidebar`; active state modifiers: `.is-active` on `li` (category/archive), `.tag-link--active` on tag cloud links — shown on listing pages |
| Cookie banner | Cookie banner with Accept + dismiss (×) buttons, `position: static` override |
| Contact widget | `components/contact_widget.html.twig` — sidebar promo with `> ` title, intro text, `$ ` social links |
| Breadcrumb | `components/breadcrumb.html.twig` — `$ home / category / title` post breadcrumb |
| Post page layout | `.post`, `.post-header`, `.post-title`, `.post-meta`, `.post-date`, `.post-category`, `.post-content`, `.post-footer`, `.post-tags-bar` |
| Reading progress | `.reading-progress-bar` (3px top bar) + `.reading-progress` (bottom-left percentage widget); static demos showing 42% state |
| Post navigation | `components/post_navigation.html.twig` — `.post-navigation`, `.post-navigation__item`, `.post-navigation__item--next`, `.post-navigation__label`, `.post-navigation__title`; shown below post, above related posts |
| Series nav | `components/series_nav.html.twig` — `.series-nav`, `.series-nav__title`, `.series-nav__list`, `.series-nav__item`, `.series-nav__item--current`; shown before post body for multi-part series; current post rendered as `<span>`, others as `<a>`; two demos: Part 2 of 3 active, Part 1 of 2 active |
| Page structure | `.page-header`, `.page-intro` (listing pages); `.page-content`, `.page-body` (static pages); `.archive-header`, `.no-posts` |
| Home sections | `.home-intro`, `.section-title`, `.all-posts-link` |
| Search results | `.search-page`, `.search-page__input`, `.search-result`, `.search-result__image`, `.search-result__body`, `.search-page__no-results` |
| Image utilities | `.alignleft`, `.alignright`, `.aligncenter`, `figure` + `figcaption`, lightbox `data-full` trigger |
| About profile | `.about-profile` + `.about-avatar` + `.about-info-*` — initials avatar, name, role; `.opensource-grid` + `.opensource-card`, `.opensource-card-name`, `.opensource-card-role`, `.opensource-card-desc` — 2-col grid of clickable open source project cards; data from `site_author.open_source` in `_site.yaml` |
| Skills pills | `.skills-pills`, `.sp-row`, `.sp-cat`, `.pills`, `.pill` — horizontal pill-based skills display with category labels |
| Tech stack YAML | `.tech-stack` (pre-formatted YAML block) with syntax classes `.yk` (keys, cyan), `.yv` (values, yellow), `.yc` (comments, grey) |
| About CTA | `.about-cta`, `.about-cta-text`, `.about-cta-link` — call-to-action card |
| Recommendations | `.recommendations-list` + `.recommendation-card` (`<blockquote>`) — each card has `.recommendation-quote` (short italic pull quote with decorative opening guillemet), `.recommendation-expand` (toggle button, monospace, underlined), `.recommendation-full` (full text, hidden by default; toggled via inline JS in `about.html.twig`), `.recommendation-footer` with `.recommendation-author` + `.recommendation-role` + `.recommendation-link`; data from `site_author.recommendations[].quote` + `.text` in `_site.yaml` |
| Projects grid | `.projects-grid` (responsive 1/2/3-col grid) + `.project-card` (clickable card with image, title, description, tags) + `.project-card__image`, `__body`, `__title`, `__desc`, `__tags`, `__tag` + `.projects-view-all` (terminal-style "View all" link) |
| Stack grid | `.stack-grid` + `.stack-item` — `--tag` style tech badges |
| Footer | `.site-footer`, `.terminal-prompt`, `.terminal-host`, `.terminal-path`, `.terminal-cursor` — terminal-prompt footer bar |
| Error pages | `.error-terminal`, `__code`, `__text`, `__cursor`, `__hint` — terminal-style 404/5xx error display inside `.page-content` |
| Coming soon | `.coming-soon-terminal`, `__code`, `__text`, `__date`, `__cursor`, `__hint` — green terminal-style page for scheduled (future-dated) posts; rendered by `page/coming-soon.html.twig` |

## Design Tokens

All tokens are defined in `assets/styles/_variables.scss`.

### Colors

| Variable | Value | Usage |
|---|---|---|
| `$color-bg` | `#242424` | Page background |
| `$color-sidebar-bg` | `#1a1a1a` | Header, footer, sidebar background |
| `$color-text` | `#F8F8F2` | Primary text |
| `$color-muted` | `#8C8C8C` | Secondary text, hover states |
| `$color-border` | `#524F47` | Borders, dividers |
| `$color-entry-bg` | `rgba(18, 18, 18, .88)` | Card / entry background |
| `$color-input-bg` | `#1a1a1a` | Form input background |
| `$color-success` | `#A6E22E` | Success alerts |
| `$color-error` | `#F92672` | Error alerts |
| `$color-accent` | `#FFA040` | Accent / highlight color (amber) |
| `$color-terminal` | `$color-accent` | Terminal theme primary color |
| `$color-terminal-dim` | `rgba(255,160,64,.12)` | Terminal dim borders, backgrounds |
| `$color-terminal-glow` | `rgba(255,160,64,.25)` | Terminal glow hover state |

### Typography

| Variable | Value | Notes |
|---|---|---|
| `$font` | Inter, Segoe UI, system-ui, sans-serif | Body and UI text |
| `$font-mono` | JetBrains Mono, Cascadia Code, Consolas, monospace | Code blocks |
| `$lh` | `1.6` | Global line-height |

### Font size scale (base 15px at 62.5% root)

| Variable | rem | px | Usage |
|---|---|---|---|
| `$fs-xs` | 1.1rem | 11px | Captions, tiny labels |
| `$fs-sm` | 1.2rem | 12px | Small text, widget labels |
| `$fs-base` | 1.5rem | 15px | Body text |
| `$fs-lg` | 1.8rem | 18px | Large body text |
| `$fs-xl` | 2.2rem | 22px | Medium headings |
| `$fs-xxl` | 2.6rem | 26px | Large headings |

### Spacing scale (8px grid)

| Variable | rem | px |
|---|---|---|
| `$sp-xs` | 0.4rem | 4px |
| `$sp-sm` | 0.8rem | 8px |
| `$sp-md` | 1.6rem | 16px |
| `$sp-lg` | 2.4rem | 24px |
| `$sp-xl` | 3.2rem | 32px |
| `$sp-xxl` | 4.8rem | 48px |

### Layout

| Variable | Value | Usage |
|---|---|---|
| `$sidebar-w` | `280px` | Fixed sidebar width |
| `$max-w` | `1280px` | Max container width |
| `$pad` | `7.6923%` | Horizontal content padding |
| `$bp-md` | `48em` (768px) | Tablet breakpoint |
| `$bp-lg` | `64em` (1024px) | Desktop breakpoint |
| `$terminal-border` | `1px solid $color-terminal-dim` | Terminal-themed border |

## Mixins

All mixins are defined in `assets/styles/_variables.scss`.

### `card($padding)`

Dark semi-transparent card container with terminal-themed border. Default padding: `$sp-md $pad $sp-lg`.

```scss
@include card;                              // default padding
@include card($padding: 0);                 // no padding (post-card)
@include card($padding: $sp-lg $pad);       // custom padding (home-intro)
```

Used by: `.post`, `.post-card`, `.page-content`, `.home-intro`

### `terminal-label`

Monospace uppercase label for terminal UI chrome.

```scss
@include terminal-label;
// font-family: $font-mono; font-size: $fs-xs; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
```

Used by: `.widget-title`, `.section-title`, `.form-field label`, `.post-navigation__label`, `.lang-switch`

### `label-caps`

Uppercase small-caps label style.

```scss
@include label-caps;
// font-size: $fs-sm; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
```

Used by: `.post-category`, `.btn`, `.share-btn`

### `btn-outline($radius)`

Outlined button. Fills with white background on hover. Default radius: `2px`.

```scss
@include btn-outline;           // radius 2px
@include btn-outline($radius: 0);  // square (pagination)
```

Used by: `.pagination-prev`, `.pagination-next`, `.read-more`

### `btn-solid`

Solid white-filled button. Inverts on hover (white bg → black bg).

```scss
@include btn-solid;
```

Used by: `.btn--primary`, `.cookie-banner__accept`

### `interactive-border`

Border-only interactive element. Border and text brighten on hover, no fill.

```scss
@include interactive-border;
```

Used by: `.tag-link`, `.share-btn`

### `image-hover-scale($scale)`

Applies a smooth scale transform on image hover. Default scale: `1.05`.

```scss
@include image-hover-scale;          // scale(1.05)
@include image-hover-scale(1.03);    // custom scale
```

Used by: `.post-featured-image`, `.post-card-image`, `.search-result__image`

## Components

All Twig components live in `templates/components/`. Each is an `{% include %}`-able partial.

| Template | Key variables |
|---|---|
| `navigation.html.twig` | `locale`, `app.request.pathInfo` |
| `language_switcher.html.twig` | `locale`, `content` (optional), `translation_map` (optional) |
| `sidebar_top.html.twig` | `sidebar` (object), `locale` — search + contact widgets |
| `sidebar_bottom.html.twig` | `sidebar` (object with `recentPosts`, `categories`, `tags`, `archiveMonths`), `locale` — recent posts, categories, tags, archive |
| `post_card.html.twig` | `post` (ContentItem), `locale`, `layout` (string, default `layout-right`), `featured` (bool), `lcp` (bool), `sizes` (string, optional — overrides `sizes` on the inner `responsive_img`; defaults: `layout-top` → `(max-width: 48em) 100vw, 660px`, all other layouts → `(max-width: 48em) 100vw, 300px`) |
| `post_card_mini.html.twig` | `post` (ContentItem), `locale` — compact card for related posts; entire element is `<a>` |
| `post_navigation.html.twig` | `prev_post` (?ContentItem), `next_post` (?ContentItem), `locale` — prev/next navigation below post |
| `responsive_img.html.twig` | `src`, `alt`, `sizes` (string), `loading` (default `lazy`), `width` (default `1280`), `height` (default `720`), `fetchpriority` (optional), `pagefind` (bool) — renders `<img>` with `srcset` (640w/960w/1280w); `width`/`height` prevent CLS |
| `pagination.html.twig` | `base_url`, `current_page`, `total_pages` |
| `share_buttons.html.twig` | `title` (optional), `app.request.pathInfo` |
| `featured_image.html.twig` | `item` (ContentItem), `pagefind` (bool, optional) — wraps `responsive_img`; adds `data-pagefind-meta` when `pagefind: true` |
| `breadcrumb.html.twig` | `content` (ContentItem with category), `locale` |
| `series_nav.html.twig` | `series_posts` (ContentItem[]), `series_current_part` (int), `content` (ContentItem — current post) |
| `cookie_banner.html.twig` | `privacy_url` (string) |
| `footer.html.twig` | `terminal_path` (raw HTML string), `privacy_url`, `home_url` — styleguide use; base.html.twig keeps footer inline due to `{% block terminal_path %}` override |
| `error_terminal.html.twig` | `status_code`, `status_text`, `home_url`, `home_label` |
| `coming_soon_terminal.html.twig` | `home_url`, `home_label`; optional: `title`, `publish_date`, `date_label` |
| `about_profile.html.twig` | `author` (object with `.name`), `role`, `headline` |
| `expertise_grid.html.twig` | `expertise` (array of `{title, desc, tags[]}`) |
| `skills_pills.html.twig` | `skills` (object `{category: string[]}`), `labels` (object `{category: string}`) |
| `opensource_grid.html.twig` | `projects` (array of `{url, name, role, desc}`) |
| `recommendation_card.html.twig` | `rec` (object with `quote`, `name`, `role`, `url`; optional `text`), `expand_label`, `collapse_label`, `via_label` |
| `about_cta.html.twig` | `text`, `url`, `label` |

## Implementation

| File | Purpose |
|---|---|
| `src/Controller/StyleguideController.php` | Dev-only controller; constructs dummy `ContentItem` objects for component demos |
| `templates/page/styleguide.html.twig` | Styleguide template extending `base.html.twig`; overrides `sidebar` block for full-width layout |
| `assets/styles/pages/_styleguide.scss` | Styleguide-specific layout styles (swatches, spacing bars, section separators) |
| `templates/components/navigation.html.twig` | Conditionally appends the Styleguide nav link when `app.environment is same as('dev')` |

## Conventions

- **Use real CSS classes** in component demos, not custom `sg-*` wrappers that duplicate existing selectors. Style changes in SCSS then automatically reflect in the styleguide without extra maintenance.
- `sg-*` classes are reserved for scaffolding with no real-page equivalent: section separators, color swatches, spacing bars, type scale specimens.
- When a new component is added to the codebase, add a matching `sg-section` to `styleguide.html.twig` and a row to the "What It Covers" table above. See AGENTS.md for the full update checklist.

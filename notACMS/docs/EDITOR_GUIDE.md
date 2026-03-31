# Editor Guide

How to add and edit content on holas.pl — blog posts, static pages, and translations.

---

## How it works

Content lives in Markdown files under `content/`. Each file has a YAML frontmatter block at the top followed by Markdown body. Blog posts and pages are co-located by directory with separate locale files (`pl.md` + `en.md`). URLs and categories are defined in frontmatter. The system reads these files and renders them to static HTML on `ddev build`.

No database. No CMS UI. Edit files, build, done.

---

## Directory structure

```
content/
├── _site.yaml              ← global site config (don't edit unless you know why)
├── blog/                   ← all blog posts and categories
│   ├── _index_en.md        ← /blog/ listing page (EN)
│   ├── _index_pl.md        ← /pl/wpisy/ listing page (PL)
│   ├── tips-and-tricks/
│   │   ├── _index_en.md    ← EN category index
│   │   ├── _index_pl.md    ← PL category index
│   │   └── my-post/        ← a blog post directory
│   │       ├── en.md       ← EN version
│   │       ├── pl.md       ← PL version
│   │       └── files/      ← images for this post
│   │           └── photo.webp
│   ├── tutorials/
│   ├── projects/
│   └── other/
└── pages/                  ← static pages
    ├── home/
    │   ├── en.md           ← EN homepage
    │   └── pl.md           ← PL homepage
    ├── about/
    │   ├── en.md           ← /about/ page
    │   └── pl.md           ← /pl/o-mnie/ page
    └── contact/
        ├── en.md           ← /contact/ page
        └── pl.md           ← /pl/kontakt/ page
```

**File types:**
- `en.md` / `pl.md` — locale-specific content (post or page). Both in the same directory = automatic translation link.
- `_index_en.md` / `_index_pl.md` — section/category index pages
- `files/` — images and assets co-located with content, served at `/media/{post-dir}/`

---

## Adding a blog post

### 1. Create the directory and files

Create a new directory in the appropriate category, with locale files inside:

```
content/blog/tips-and-tricks/my-new-post/
    en.md       ← EN version
    pl.md       ← PL version (optional — not all posts need both)
    files/      ← images for this post (optional)
        photo.webp
```

### 2. Write the frontmatter

**EN file** (`en.md`):
```yaml
---
pinned: false
title: "My post title"
slug: "blog/my-new-post"
date: 2026-03-15
category: tutorials
description: "One or two sentences that appear in listings and as the meta description."
tags: [php, symfony, linux]
image: /media/my-new-post/photo.webp
draft: false
---
```

**PL file** (`pl.md`):
```yaml
---
pinned: false
title: "Tytuł mojego wpisu"
slug: "wpisy/moj-nowy-wpis"
date: 2026-03-15
category: porady
description: "Jedno lub dwa zdania."
tags: [php, symfony, linux]
image: /media/my-new-post/photo.webp
draft: false
---
```

Then write the body in Markdown below the closing `---`.

### 3. Resulting URLs

| File | URL |
|---|---|
| `content/blog/tips-and-tricks/my-new-post/en.md` | `/blog/my-new-post/` |
| `content/blog/tips-and-tricks/my-new-post/pl.md` | `/pl/wpisy/moj-nowy-wpis/` |

The `slug` field in frontmatter defines the full URL path. EN blog posts use the `blog/` prefix (e.g. `blog/my-new-post`); PL blog posts use `wpisy/` (e.g. `wpisy/moj-nowy-wpis`).

### 4. Real example

```yaml
---
pinned: false
title: "Raspberry Pi 5: Migration to NVMe and service containerization"
slug: "blog/raspberry-pi-5-migration-to-nvme"
date: 2026-01-10
updated: 2026-01-11
category: tutorials
description: "How I migrated my home server from microSD to an NVMe drive and containerized services with Docker on Raspberry Pi 5."
tags: [raspberry-pi, docker, linux, homelab]
image: /media/raspberry-pi-5-migration-to-nvme/photo.webp
draft: false
---

My previous server had served its purpose for years...
```

---

## Adding a static page

Static pages live in `content/pages/` with locale files in the same directory.

### 1. Create the directory and files

```
content/pages/my-page/
    en.md       ← EN version
    pl.md       ← PL version
```

### 2. Write the frontmatter

**EN file** (`en.md`):
```yaml
---
title: "My Page"
slug: "my-page"
description: "What this page is about."
template: page/default
menu.weight: 50
menu.label: "My Page"
---
```

**PL file** (`pl.md`):
```yaml
---
title: "Moja strona"
slug: "pl/moja-strona"
description: "O czym jest ta strona."
template: page/default
menu.weight: 50
menu.label: "Moja strona"
---
```

### 3. Resulting URLs

| File | URL |
|---|---|
| `content/pages/my-page/en.md` | `/my-page/` |
| `content/pages/my-page/pl.md` | `/pl/moja-strona/` |

### 4. Add to navigation

Set `menu.weight` and `menu.label` in frontmatter. Lower weight = appears earlier. Existing weights for reference:

| Page | Weight |
|---|---|
| Home | 10 |
| Blog / Wpisy | 20 |
| About / O mnie | 40 |
| Contact / Kontakt | 60 |

If you don't want the page in the navigation menu, omit the `menu` fields entirely.

---

## Frontmatter reference

| Field | Type | Default | Required | Description |
|---|---|---|---|---|
| `title` | string | — | **yes** | Page/post title. Shown in `<h1>`, `<title>`, og:title. |
| `description` | string | — | recommended | One-two sentences. Used as meta description and in post cards. |
| `slug` | string | — | **yes** | Full URL path. Blog posts — EN: `blog/my-post`, PL: `wpisy/moj-wpis`. Pages — EN: `my-page`, PL: `moja-strona` (routing adds the `/pl/` prefix for PL pages automatically). |
| `date` | date (`YYYY-MM-DD`) | — | for posts | Publication date. Past or missing date = published. Future date = scheduled: excluded from listings/RSS/sitemap, but its URL renders a Coming Soon page (green terminal, `noindex`) — shows `[PLANNED]` badge in dev. |
| `updated` | date (`YYYY-MM-DD`) | — | no | Last meaningful update date. Shown on the single post page and triggers a **RECENTLY UPDATED** badge on post cards for 90 days. Set only for significant content changes — see note below. |
| `category` | string | — | for posts | Localized category slug (e.g. `tutorials` for EN, `porady` for PL). See "Choosing categories and tags" below. |
| `tags` | list | `[]` | no | Tag list. Each tag gets its own listing page. |
| `image` | string | — | no | Path to featured image, e.g. `/media/my-post/photo.webp`. Always WebP. |
| `image_alt` | string | title | **required with `image`** | Alt text for the featured image. Must visually describe the image — not repeat the post title. Improves accessibility (WCAG) and image SEO. |
| `draft` | bool | `false` | no | If `true`, the post is excluded from all listings and the static build. Shows only `[DRAFT]` badge in dev (suppresses all other badges). |
| `series` | string | — | no | Series key (kebab-case). Posts sharing this key form a series with prev/next nav. Must match in both locale files. |
| `series_order` | int | — | no | Position within the series (1-based). Determines display order in the series nav. |
| `featured` | bool | `false` | no | **Projects only.** If `true`, the post appears in the curated grid on the `/projects/` portfolio page. Has no effect on other post types. The grid should always show exactly **12 featured projects** — when adding a new project with `featured: true`, remove the flag from the least relevant existing one to keep the count at 12. |
| `pinned` | date or `false` | `false` | no | **Posts only.** Set to a `YYYY-MM-DD` date to pin until that date (inclusive). Post sorts to the top of all listings, gets the featured card + `[PINNED]` badge on homepage. Auto-unpins after the date passes. Stacks with `[NEW]` or `[RECENTLY UPDATED]`. |
| `dynamic` | bool | `false` | no | If `true`, the page is not pre-rendered -- always served live by Symfony. |
| `template` | string | `page/default` | no | Twig template to use (without `.html.twig`). |
| `menu.weight` | int | `50` | no | Navigation order. Lower = earlier. Page must have this to appear in nav. |
| `menu.label` | string | title | no | Navigation label. Defaults to `title`. |

#### When to set `updated:`

Set `updated:` only when the change is **meaningful to readers** — corrected facts, rewritten sections, added critical information, or updated commands/versions that affect how readers use the content.

**Do set `updated:`:**
- A tutorial command no longer works and you rewrote the relevant steps
- You corrected a technical error or outdated recommendation
- You added a substantial new section

**Do NOT set `updated:`:**
- Fixing a typo or grammar mistake
- Light wording tweaks or rephrasing
- Adding a "see also" link or a reference to a followup post
- Changing the featured image

The reason: `updated:` triggers a visible **RECENTLY UPDATED** badge on post cards for 90 days. Using it for minor edits makes the signal meaningless.

---

## Choosing categories and tags

### Categories

There are 3 categories. Pick the one that fits best:

| Directory | EN slug | PL slug | Use for |
|---|---|---|---|
| `content/blog/projects/` | `projects` | `realizacje` | Portfolio pieces — completed client or personal projects |
| `content/blog/tutorials/` | `tutorials` | `porady` | How-to guides, technical walkthroughs, setup posts, deep dives |
| `content/blog/community/` | `community` | `spolecznosc` | Meetups, events, non-technical posts |

### Tags

**Aim for 3–6 tags per post.** Prefer broad over specific. Tags must earn their place — they should help a reader find related content, not describe every technology mentioned in passing.

**Rules:**
- Use the broadest accurate tag: `security` not `csrf` + `captcha` + `csp` separately
- Tag a technology only if the post is substantially about it (e.g. `traefik` on a Traefik setup guide, not on a post that mentions it once)
- Merge specific tools into parent concepts when the tool is not the focus: `apache` → `security`/`linux`
- Use `ai` not `claude` + `mcp` + individual tool names — the concept matters, not the brand
- EN tags use English; PL tags translate general concepts (`security` → `bezpieczenstwo`) but keep proper nouns and tech names identical

**Approved tag list** (starting list — new tags can be proposed and added to this list when genuinely needed):

`php`, `symfony`, `wordpress`, `sylius`, `js`, `rwd`, `docker`, `linux`, `nginx`, `ddev`, `traefik`, `security`, `ssl`, `privacy`, `cloudflare`, `performance`, `seo`, `accessibility`, `static-site`, `architecture`, `homelab`, `self-hosted`, `raspberry-pi`, `ai`, `machine-learning`, `dev-tools`, `open-source`, `e-commerce`, `community`

**Example — Let's Encrypt + Docker post:**
- Good: `security`, `ssl`, `docker`, `linux`
- Bad: `security`, `ssl`, `docker`, `linux`, `https`, `apache`, `traefik` (if traefik is not the focus)

---

## Linking translations (PL ↔ EN)

Translations are linked **automatically** by co-location. Place both `en.md` and `pl.md` in the same directory:

```
content/blog/tips-and-tricks/my-post/
    en.md       ← EN version
    pl.md       ← PL version
```

This enables:
- Correct `hreflang` SEO tags on both pages
- The language switcher linking directly to the translated page instead of the other language's homepage

If a post has no translation (only one locale file exists), the language switcher will fall back to the other locale's homepage. No `translation_key` field is needed.

For adding a new language to the site, see [LOCALES.md](LOCALES.md).

---

## Images

Place images in a `files/` subdirectory alongside the content:

```
content/blog/tips-and-tricks/my-post/
    en.md
    pl.md
    files/
        photo.webp
        diagram.webp
```

**All images must be WebP.** Never commit JPG, PNG, or other formats. Convert before adding:

```bash
ddev exec convert input.jpg -quality 82 -strip -define webp:method=6 content/blog/<category>/<post-dir>/files/output.webp
```

Images are served at `/media/{post-dir}/filename`, e.g. `/media/my-post/photo.webp`.

Reference in frontmatter:
```yaml
image: /media/my-post/photo.webp
```

Reference in Markdown body:
```markdown
![Alt text](/media/my-post/diagram.webp)
```

The featured image is used as:
- Featured image on the post page
- Thumbnail in post cards on listings and homepage
- `og:image` for social sharing

**Recommended size:** 1280×720px, quality 82 (16:9, matches the featured image spec).

**Responsive variants** are generated automatically during `ddev build` — for every `.webp` image wider than 640px, the build creates `-640w.webp` and (if wider than 960px) `-960w.webp` variants. Templates use these variants via `srcset` to serve appropriately-sized images on mobile. You do not need to create these manually.

---

## Table of Contents

Blog posts with **3 or more headings** (h2/h3) automatically get a collapsible Table of Contents injected at the top of the post body. No frontmatter needed — it is generated client-side by `table-of-contents.js`.

- h2 headings become top-level entries; h3 headings are nested under their preceding h2
- The ToC is open by default; clicking the summary collapses it
- Posts with fewer than 3 headings do not show a ToC

To suppress the ToC on a long post (unusual), add `dynamic: true` and handle it server-side — there is no frontmatter toggle.

---

## Related posts

Each blog post automatically shows up to 3 related posts below the article. They are selected by algorithm: same category (+2 points) and shared tags (+1 point each). Posts with the highest score appear first; remaining slots are filled by recent posts.

**Manual override** — add `related:` to frontmatter with a list of post slugs (the last path segment of the URL, locale-independent):

```yaml
related:
  - ddev-sylius-boilerplate
  - lighthouse-perfect-score
  - why-i-left-wordpress
```

Manual entries fill slots first; the algorithm fills any remaining slots. So listing 2 slugs means 2 manual + 1 algorithm. Drafts and scheduled posts in the list are silently skipped — their slot is filled by the algorithm instead, and they appear automatically once published.

Both EN and PL files in the same directory should list their respective locale slugs — the system resolves them within the current locale automatically.

**External links open in a new tab automatically** — any link to an external domain (e.g. `[DDEV](https://ddev.readthedocs.io/)`) gets `target="_blank" rel="noopener noreferrer"` added by the markdown parser. Internal links (starting with `/` or relative) open in the same tab. No special syntax needed.

**Linking to unpublished posts** — if a post body references another post that isn't published yet, do not link to it inline (it would show a Coming Soon page). Instead, add the slug to `related:` and remove the inline link. The algorithm fills the gap until the post publishes, then it appears in the related section automatically.

---

## Series

Multi-part posts can be linked into a series. A collapsible **"Part X of Y"** navigation bar appears before the post body on every post in the series, collapsed by default.

### Frontmatter fields

Add two fields to each post in the series:

```yaml
series: "series-key"
series_order: 1
```

| Field | Type | Description |
|---|---|---|
| `series` | string | Shared key identifying the series. Use a short kebab-case string (e.g. `lets-encrypt`, `holas-pl`). Must be identical across all posts in the series — and in both `en.md` and `pl.md`. |
| `series_order` | int | Position within the series. Determines the display order. Start at `1`. |

### Example

For a 3-part series on Let's Encrypt, the frontmatter in each EN post:

```yaml
# Part 1
series: "lets-encrypt"
series_order: 1

# Part 2
series: "lets-encrypt"
series_order: 2

# Part 3
series: "lets-encrypt"
series_order: 3
```

The same `series` key and `series_order` values go into the corresponding `pl.md` files.

### Rules

- The series key is **locale-independent** — use the same value in both `en.md` and `pl.md`.
- **Draft and scheduled posts are excluded** from the series nav automatically, same as from all other listings.
- A series nav only renders when **2 or more published posts** share the same key. A lone post with a `series:` field shows no nav.
- There is no limit on series length, but keep series keys consistent once published — changing a key breaks the grouping.

---

## Drafts

Set `draft: true` to hide a post from all listings, the static build, RSS, and sitemap. In development the post appears in listings with a `[DRAFT]` badge (gray, dashed border). This badge suppresses all others — a draft post will never show `[PINNED]`, `[NEW]`, or `[RECENTLY UPDATED]`.

```yaml
draft: true
```

Remove `draft: true` (or set it to `false`) to publish.

---

## Scheduled posts

Set `date:` to a future date to schedule a post. It is automatically excluded from all listings, the static build, RSS, and sitemap until that date. The next `ddev build` run after the date passes will publish it.

```yaml
date: 2026-06-01
```

The post's URL is still accessible — it renders a **Coming Soon** page (green terminal style, `noindex, nofollow`) instead of a 404. If the publish date is within 14 days, the date is shown on the page. This page is pre-rendered as a static file by `ddev build`.

In development the post appears in listings with a `[PLANNED]` badge (yellow, dashed border). Use the **Scheduled** toggle in the Symfony toolbar to show/hide scheduled posts. This badge suppresses `[PINNED]`, `[NEW]`, and `[RECENTLY UPDATED]`.

---

## Pinned posts

Set `pinned:` to a `YYYY-MM-DD` date to pin a post until that date. The post sorts to the top of all listings and on the homepage gets the large featured card layout and a `[PINNED]` badge. After the date passes the post automatically reverts to its normal position — no manual action needed. Pinned stacks with `[NEW]` or `[RECENTLY UPDATED]` — both badges show simultaneously.

```yaml
pinned: 2026-06-01
```

Only pin one post at a time for a clean homepage. If multiple posts are pinned, they all appear at the top sorted by date descending.

---

## Build & preview

After adding or editing content:

```bash
# Development server (live, no build needed)
ddev start
# Visit https://holas-pl.ddev.site

# Full static build (what goes to production)
ddev build
```

In development (`ddev start`), all pages render dynamically — changes are visible immediately after a browser refresh. No build needed for content editing.

Run `ddev build` before deploying to check that the static build completes without errors.

---

## Writing for holas.pl

This section tells you *how* to write content that fits the site. Read it before drafting any post, page, or UI text.

### Who reads this site

Developers, technical decision-makers, and potential collaborators. They know what Symfony is. They know what PHPStan does. They don't need hand-holding through concepts — they need to quickly judge whether the content is worth their time.

Write for a senior developer who is scanning, not reading.

### Voice

**Specific and direct.** Say exactly what you mean with real names:

| Instead of | Write |
|---|---|
| "modern PHP framework" | "Symfony 7" |
| "e-commerce development" | "extending Sylius with custom subscription billing" |
| "code quality tools" | "PHPStan, PHP CS Fixer, Rector" |
| "many years of experience" | "14+ years" |
| "passionate developer" | *(omit — show it through specifics instead)* |

**No marketing language.** Avoid: passionate, innovative, cutting-edge, robust, seamless, leverage, synergy, solutions. If a word appears in agency brochures, don't use it.

**Credible, not boastful.** State facts ("Tech Lead at Droptica since 2019") rather than claims ("one of Poland's best PHP developers"). Let the specifics do the selling.

### Post titles

Good titles are specific and tell the reader exactly what they'll learn:

| Good | Bad |
|---|---|
| "Migrating Raspberry Pi 5 from microSD to NVMe with Docker" | "Upgrading my home server" |
| "PHPStan level 6: fixing the 10 most common errors" | "Getting started with static analysis" |
| "Sylius: adding subscription billing with Stripe" | "E-commerce with Sylius" |

Rules:
- Include the main technology name
- State what the reader will learn or do, not what you did
- No clickbait, no questions unless genuinely useful
- Keep it under 70 characters when possible (SEO)

### Descriptions (meta / listing excerpt)

One or two sentences. Appears in Google results and post cards. Write it as a standalone pitch for the post — someone who only reads this should understand why the post is worth clicking.

**Good:** "Step-by-step guide to migrating a Raspberry Pi 5 home server from microSD to NVMe, including Docker service containerization and a comparison of boot times."

**Bad:** "In this post I'll show you how I upgraded my server. It was an interesting process."

Rules:
- Lead with what the reader gets, not what you did
- Mention the key technology/tool names (good for SEO)
- No "In this post…" opener
- 120–160 characters ideal for meta description

### Post intros

First paragraph sets the context and makes the reader commit to reading. Get to the point in 2–3 sentences.

**Good:**
> My home server ran on a Raspberry Pi 4 with a 64GB microSD card for three years. After the card started throwing I/O errors, I used the Pi 5 upgrade as an opportunity to switch to NVMe storage and containerize everything with Docker.

**Bad:**
> Hello! Today I want to talk about something that has been on my mind for a while. I love tinkering with hardware and recently I decided to upgrade my home server setup. It was quite an adventure!

Rules:
- No "Hello!" or greeting opener
- State the problem or situation in sentence 1
- State what the post covers in sentence 2
- No teaser cliffhangers ("you won't believe what happened next")

### Body content

- Use headings to structure — readers scan before they read
- Code blocks for all commands, config snippets, and file contents
- When something didn't work, say so and explain what the fix was — failures + fixes are more valuable than polished success stories
- Link to official docs for tools/packages, not to third-party tutorials
- Keep paragraphs short (3–5 sentences max)
- Prefer numbered lists for steps, bullet lists for options/notes

### EN and PL parity

Both versions must be equal in quality and specificity. The Polish version is not a summary of the English one.

Rules:
- Same technical depth in both
- Do not omit examples, code blocks, or sections in the translation
- Technology names stay in English (`Symfony`, `Docker`, `PHPStan`) — do not translate them
- Polish grammar note: tool names are often treated as indeclinable nouns (`w Symfony`, `z Dockerem`, `używając PHPStana`)

### What makes a good post for this site

Topics that fit:
- Practical problem → solution with real commands/code (homelab, Symfony, Drupal, Docker)
- Deep dives into a specific Symfony/PHP pattern or tool
- Notes from production: what broke, why, how it was fixed
- Setup guides with actual configuration examples
- Opinions on tooling backed by concrete experience

Topics that don't fit:
- Generic "getting started" guides that could be on any blog
- News posts or link roundups
- Opinion pieces without technical substance
- Content that could have been a tweet

### Featured image

Every post **must** have a featured image. It is used in:
- The post header
- Post cards on listings and the homepage (all 4 card layout variants)
- `og:image` for social sharing

Without a featured image the post card renders incomplete and og:image is missing.

**Requirements:**
- 1280×720px, WebP, quality 82 (16:9 — matches the featured image spec in AGENTS.md)
- Place in `files/` subdirectory: `content/blog/{category}/{post-dir}/files/photo.webp`
- Reference in frontmatter: `image: /media/{post-dir}/photo.webp`
- Always add `image_alt:` with a descriptive visual description (what the image shows — not the post title)

If no real photo is available, generate one with Draw Things (see AGENTS.md → AI Image Generation) before publishing.

### AI image generation — preferred styles

These are **preferred styles**, not requirements. Always try something new — if it works, add it here.

**Always generate 8 images in parallel** — split as:
- **4 images** from one or more preferred styles (A, B, or a mix)
- **4 images** trying something new — different subject, composition, or mood, but still fitting the site's color palette (dark backgrounds, teal/blue + orange accents) and the post's content

This gives enough choice without being wasteful. The "something new" batch is how new preferred styles get discovered.

### Draw Things model selection

Two models are available. **Schnell is the default** for quick iteration; use **Klein 9B** for final quality generation.

**MCP tool limitation:** `sampler`, `shift`, `guidance_embed`, and `speed_up_with_guidance_embed` cannot be passed via the MCP API — set them in Draw Things directly. They persist in the app config and apply automatically when the model is selected.

#### FLUX.1 Schnell — `flux_1_schnell_q8p.ckpt`

**Use for:** quick iteration, prompt testing, any situation where speed matters.

Full parameters:
```
model=flux_1_schnell_q8p.ckpt
width=1024, height=576
steps=4
cfg_scale=4.5
sampler=Euler A Trailing
guidance_embed=3.5
seed=-1 (random)
```

#### FLUX.2 Klein 9B — `flux_2_klein_9b_q8p.ckpt`

**Use for:** final image generation where quality matters. q8 quantization at 9B parameters.

Full parameters:
```
model=flux_2_klein_9b_q8p.ckpt
width=1024, height=576
steps=4
cfg_scale=1.0
sampler=DDIM Trailing
shift=3
guidance_embed=3.5
speed_up_with_guidance_embed=true
seed=-1 (random)
```

**Model decision guide:**

| Situation | Model |
|---|---|
| Testing a prompt, quick iteration | Schnell |
| Final image, higher quality needed | Klein 9B |
| Unsure | Schnell |

After generating, aim for 1024×576, then crop/resize to production size with ImageMagick before committing to `files/`.

**After choosing a featured image:** always set `image_alt` in both EN and PL frontmatter before considering the article done.

#### Style A — Dark cinematic photorealistic

Used in: WordPress migration series (posts 1–5, 2026)

**Characteristics:**
- Dark, moody atmosphere — almost no ambient light
- Dominant color: deep blue / teal
- Accent: warm orange bokeh (background lights, lamps, city windows)
- Shallow depth of field — strong foreground/background separation
- Photorealistic rendering, film grain welcome
- Human presence works well: developer at desk, hands on keyboard, face lit by screen

**Example subjects:** developer leaning back with coffee watching code run, two Docker whales in a server corridor, robotic hand on keyboard in a data center

**Sample prompt structure:**
```
[subject], dark cinematic, moody blue teal atmosphere, orange bokeh background,
shallow depth of field, photorealistic, dramatic lighting, 16:9
```

**Negative prompt:** `cartoon, bright, daytime, white background`

#### Style B — Dark tech diagram / flat illustration

Used in: Let's Encrypt + Docker + Traefik post (2026)

**Characteristics:**
- Deep navy / dark blue background (near-black)
- Flat or semi-flat icon-style rendering — not photorealistic
- Glowing teal/cyan icons representing actual tools (Docker whale, database cylinders, config files)
- Dashed arrows showing flow or relationships between services
- Clean, minimal, diagram-like composition
- Works well when the post is about how multiple tools/services connect

**Example subjects:** Docker whale surrounded by glowing service icons with arrows, architecture diagram of nginx + php containers, SSL certificate flow diagram

**Sample prompt structure:**
```
[tool icons] connected by glowing arrows, dark navy background, flat tech illustration,
teal cyan glow, clean minimal diagram style, 16:9
```

**Negative prompt:** `photorealistic, photograph, people, bokeh, bright`

#### Style C — Neon outline on black

Used in: Lighthouse perfect score post (2026)

**Characteristics:**
- Pure black background — no ambient light, no gradient
- Subject rendered as glowing neon outline / wireframe traces, not filled solids
- Dominant outline color: teal / cyan (`#00FFCC` range)
- Accent: orange or amber for the focal light source (beacon, lamp, screen glow, fire)
- Reflection on a dark water or floor surface beneath the subject
- Centered, symmetrical composition — subject fills the vertical space
- Clean and graphic — architectural or mechanical subjects work best

**Example subjects:** lighthouse glowing on black ocean, server rack with neon-traced edges, mechanical clock with glowing gears, satellite dish in neon wireframe

**Sample prompt structure:**
```
[subject] rendered as neon outline wireframe, pure black background, teal cyan neon glow,
orange accent light at [focal point], dark water reflection below, centered composition, 16:9
```

**Negative prompt:** `photorealistic, photograph, filled colors, bright background, people, bokeh`

---

## Checklist for a new post

- [ ] Directory created in the correct category under `content/blog/`
- [ ] Locale file(s) created (`en.md` and/or `pl.md`)
- [ ] `title` and `description` filled in
- [ ] `slug` set — EN: `blog/my-post` → `/blog/my-post/`; PL: `wpisy/moj-wpis` → `/pl/wpisy/moj-wpis/` (routing adds the `pl/` prefix)
- [ ] `date` set
- [ ] `category` set with localized slug
- [ ] `tags` added
- [ ] `image` set — **required**, using `/media/` path, minimum 1200×630px
- [ ] `image_alt` set — **required with `image`**, describes the image visually (not the post title)
- [ ] Images placed in `files/` subdirectory
- [ ] `draft: false` (or removed)
- [ ] `ddev build` passes without errors

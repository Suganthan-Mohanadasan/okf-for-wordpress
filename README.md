# Open Knowledge Format

Turn your published WordPress content into an [Open Knowledge Format](https://suganthan.com/blog/open-knowledge-format/) bundle for AI agents, served automatically at `/okf/` and kept in sync as you publish.

Answer engines increasingly read the web through agents, not browsers. This plugin hands them a clean, linked, Markdown view of what your site knows, instead of leaving them to parse your theme, scripts, and navigation.

## What it does

- Generates an OKF v0.1 bundle from your published posts and pages
- Serves it live at `/okf/` with the correct `text/markdown` content type, plus a `?okf=` fallback for sites without pretty permalinks
- Gives every concept its own Markdown file with a YAML header (title, description, canonical URL, tags, timestamp)
- Rewrites internal links to point at sibling concept files, resolved through WordPress so they survive permalink changes
- Builds a concept graph and draws it as an interactive map in the admin, with pan, zoom, auto fit, and a node limit for large sites
- Regenerates automatically whenever you publish, update, trash, or delete content
- Reads your meta description from Rank Math or Yoast when present, falling back to the excerpt

## How it works

When content changes, the plugin rebuilds the bundle and stores it, then serves that stored copy. Visitors and agents read a cached result, so there is no per request cost. The bundle is `index.md` (a list of every concept), `log.md` (recent updates), and one Markdown file per concept.

## Install

1. Download the latest zip from the [releases](../../releases) page, or clone this repo into `wp-content/plugins/`.
2. Activate the plugin from the Plugins screen.
3. Open **OKF** in the admin to see your bundle and knowledge graph.
4. Open **OKF, Settings** to choose post types, exclude items, and set the bundle title and description.

For the clean `/okf/` address, enable pretty permalinks under **Settings, Permalinks**. Sites on plain permalinks can use the `?okf=index.md` address shown on the OKF screen.

## Settings

- **Content to include**: which public post types become concepts (post and page by default)
- **Exclude specific posts or pages**: leave items out by ID
- **Skip noindex content**: drops anything marked noindex in Rank Math or Yoast, so agents see only what search engines see (on by default)
- **Bundle title and description**: the heading and intro line in `index.md`
- **Graph node limit**: how many concepts the dashboard graph draws at once

## Requirements

- WordPress 6.0 or later
- PHP 7.4 or later

No external services. Everything is generated and served from your own site.

## Background

- [What is the Open Knowledge Format?](https://suganthan.com/blog/open-knowledge-format/)
- [How to make your website ready for AI agents](https://suganthan.com/blog/how-to-make-website-agent-ready/)
- [The OKF generator](https://suganthan.com/okf-generator/), the web version you can run on any URL

## License

GPL-2.0-or-later.

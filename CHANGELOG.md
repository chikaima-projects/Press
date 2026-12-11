# Changelog

## Unreleased

### Fresh installation

Press by C is a separate, self-hosted CMS and website builder built from the former Laravel starter kit’s codebase. It requires a fresh installation with a new database. The installation guide is available on the [Press by C website](https://press.chikaima.com).

Support and maintenance for the former Laravel starter kit have ended.

### Added

- An editable starter homepage and a setup wizard with business, blog, product, and portfolio templates.
- A block-based page and post editor with revisions, review, previews, scheduled publishing, and a shared media library.
- Theme presets, live design previews, and controls for site navigation, typography, and colours.
- Website search, reusable sections, forms, newsletter signups, and moderated blog comments.
- Website import and export tools for moving content between Press by C installations.
- The admin sidebar and browser tab use the configured site name and fall back to Press by C.
- The member area includes a dashboard, account settings, and billing screens.
- Extension points for add-on packages: a plan entitlements contract (`App\Extensions\Entitlements`, unlimited by default), admin panel extensions (`App\Extensions\AdminPanelExtensions`), and JSON-safe block type descriptions (`BlockRegistry::describe()`). Site Settings locks modules a plan does not include.
- Custom CSS hooks: every block renders a stable HTML ID (`#block-…`), `data-block-type` and optional CSS classes, and every page and post wraps the site in `#page-12` or `#post-7` with optional classes and a `data-view` attribute. Editors can replace any generated ID. HTML IDs must be unique on a page, and a cloned block now gets its own identifier instead of failing to save.

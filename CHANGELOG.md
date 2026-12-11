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
- One sign-in page (`/login`) with Sign in and Create account tabs; `/register` and the old magic link page open it. Site Settings › Features › Sign-in and registration toggles every method: passwords, a 6-digit code and link sent by email (for signing in and signing up), social sign-in, two-factor authentication, registration and a waiting list. Turning passwords off leaves email codes only; in production email sign-in needs a working email provider, and passwords stay on until there is one.
- Waiting list: with approval on, new accounts (password, email code or social) cannot sign in until an administrator approves them under Users, and they get an email when approved.
- Cloudflare Email Sending as an email provider (sending only), set under Site Settings › Email Clients.
- Maintenance mode shows an editable message bar at the top of every page, and paused member pages show a proper notice instead of a blank screen. "Remember me" on the sign-in form now works, signing in starts a fresh session, and new social accounts respect closed registration.
- Custom CSS hooks: every block renders a stable HTML ID (`#block-…`), `data-block-type` and optional CSS classes, and every page and post wraps the site in `#page-12` or `#post-7` with optional classes and a `data-view` attribute. Editors can replace any generated ID. HTML IDs must be unique on a page, and a cloned block now gets its own identifier instead of failing to save.

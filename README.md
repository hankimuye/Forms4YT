# Forms4YT (YT Forms)

![Forms4YT logo](branding/icon.svg)

A free, standalone WordPress plugin for building custom forms directly in YOOtheme Pro.

[**Download YT Forms 1.1.1 for WordPress**](https://github.com/hankimuye/Forms4YT/raw/main/downloads/YT_Forms_1.1.1.zip)

**New in 1.1.1** — The standalone newsletter form fits an email address and Subscribe button on one line when space permits. A single required checkbox sits beside **Details & privacy**. In narrow columns the button moves below the checkbox. Existing lists and saved labels stay in place.

**Newsletter integration** — Collect [newsletter subscriptions](docs/newsletter-candidate.md) with [YT News](https://github.com/hankimuye/YT-News) or offer an optional signup on a contact form. The builder, visitor prompts and built-in messages now also support German, French, Spanish and Portuguese for Portugal and Brazil.

## Features

- Dedicated Forms tab with a Blank Form and editable Contact Form starter.
- Newsletter Subscription and Contact + Newsletter presets with email confirmation through YT News.
- Configurable fields, layouts, conditional visibility and native submit-button icons.
- Owner notifications, confirmation emails, notification templates and same-origin redirects.
- Optional submission storage with retention, administrator-only inbox and CSV export.
- Restricted file attachments, local spam protection and optional Cloudflare Turnstile.
- English, Dutch, German, French, Spanish and Portuguese (Portugal and Brazil). The builder follows the WordPress user language. New forms use the site language. Saved content stays as written.
- Settings and Submissions shortcuts in the WordPress Plugins list.

## Installation

For standalone forms, use WordPress 6.1+, PHP 7.4+ with OpenSSL AES-256-GCM and YOOtheme Pro 5.0.58+. Newsletter signup also requires YT News 1.0.0 and its [system requirements](https://github.com/hankimuye/YT-News#readme).

1. Download the installable ZIP above. If upgrading, back up your site first.
2. In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, then select `YT_Forms_1.1.1.zip`.
3. Install and activate YT Forms, or replace the existing copy. Saved forms and submissions stay in place. Clear any page caches.
4. Open a YOOtheme page, add an element and select the **Forms** tab.

Stored submissions are available under Tools > YT Forms Submissions, or directly from
the Plugins list. Storage must be enabled per form.

- [Complete documentation, privacy and limitations](yt-forms/readme.txt)
- [Newsletter setup and upgrade guide](docs/newsletter-candidate.md)
- [Previous 1.1.0 release](https://github.com/hankimuye/Forms4YT/releases/tag/v1.1.0)
- [Previous 1.0.0 release](docs/release-1.0.md) · [1.0.0 installer](https://github.com/hankimuye/Forms4YT/raw/main/downloads/YT_Forms_1.0.0.zip)
- [GPL v3 licence](LICENSE)

The 1.1.1 signup layout was tested with YOOtheme Pro 5.0.59 and 5.0.60. Newer versions remain enabled. Test updates on staging.

## Build

From the repository root, compile the translations and package the `yt-forms/` directory, which already includes the license.

```sh
python3 scripts/compile-translations.py
python3 tests/translations-test.py
zip -qr YT_Forms_1.1.1.zip yt-forms
```

Upload the ZIP in WordPress > Plugins > Add New > Upload Plugin. Use a staging
page, save it and confirm email delivery outside the editor.

## Development tests

Run these checks from the repository root with PHP CLI (OpenSSL enabled), Node.js 18+ and Python 3.

```sh
find yt-forms -name '*.php' -exec php -l {} \;
php tests/compatibility-test.php
php tests/contact-test.php
php tests/actions-test.php
php tests/notification-export-test.php
php tests/copy-test.php
php tests/conditions-test.php
php tests/uploads-test.php
php tests/spam-test.php
php tests/turnstile-test.php
php tests/render-test.php
php tests/locale-test.php
php tests/newsletter-binding-test.php
php tests/newsletter-submit-test.php
php tests/subscription-render-test.php
node tests/editor-test.cjs
node tests/editor-locale-test.cjs
node tests/localized-defaults-test.cjs
node tests/subscription-editor-test.cjs
node tests/subscription-save-test.cjs
node tests/frontend-test.cjs
node tests/conditions-frontend-test.cjs
node tests/uploads-frontend-test.cjs
node tests/spam-frontend-test.cjs
node tests/turnstile-frontend-test.cjs
node tests/accessibility-frontend-test.cjs
python3 tests/translations-test.py
python3 tests/branding-test.py
# Optional actual Chromium accessibility fixture:
python3 tests/accessibility-browser-test.py
# Optional real-browser test (Playwright and Chromium required):
node tests/browser-submit-test.cjs
node tests/browser-subscription-test.cjs
node --check yt-forms/assets/contact.js
node --check yt-forms/assets/editor.js
YOOTHEME_PATH=/path/to/yootheme php tests/builder-test.php
```

The last test requires a local copy of YOOtheme Pro. We tested 5.0.59 and 5.0.60. That theme
is not included here. Other tests use stubs and do not replace live WordPress
testing or SMTP verification.

The repository's existing GNU GPL v3 license is retained. YOOtheme Pro is a
separate dependency and is not distributed with this plugin.

# Forms4YT (YT Forms)

![Forms4YT logo](branding/icon.svg)

A free, standalone WordPress plugin for building custom forms directly in YOOtheme Pro.

**Candidate 1.1.0-rc.3** adds German, French, Spanish and Portuguese for Portugal and Brazil, including [YT News subscription forms](docs/newsletter-candidate.md). The stable 1.0.0 release and its download are unchanged. Ordinary forms still require YOOtheme Pro 5.0.58 or newer.

[Download the installable ZIP (1.0.0)](https://github.com/hankimuye/Forms4YT/raw/main/downloads/YT_Forms_1.0.0.zip)

## Features

- Dedicated Forms tab with a Blank Form and editable Contact Form starter.
- Configurable fields, layouts, conditional visibility and native submit-button icons.
- Owner notifications, confirmation emails, notification templates and same-origin redirects.
- Optional submission storage with retention, administrator-only inbox and CSV export.
- Restricted file attachments, local spam protection and optional Cloudflare Turnstile.
- English, Dutch, German, French, Spanish and Portuguese (Portugal and Brazil). The builder follows the WordPress user language. New forms use the site language. Saved content stays as written.
- Settings and Submissions shortcuts in the WordPress Plugins list.

## Installation

Download the installable ZIP above (not the repository source archive). In WordPress,
choose Plugins > Add New Plugin > Upload Plugin, then install and activate or replace YT Forms.
Open a YOOtheme page, add an element and select the Forms tab.
Stored submissions are available under Tools > YT Forms Submissions, or directly from
the Plugins list. Storage must be enabled per form.

- [Complete documentation, privacy and limitations](yt-forms/readme.txt)
- [1.0.0 release record](docs/release-1.0.md)
- [GPL v3 licence](LICENSE)

Newer YOOtheme releases remain enabled. The last source-reviewed versions are 5.0.58
and 5.0.59; live testing on every future version is not implied. Test updates on staging.

## Build

From the repository root, copy the plugin directory and the repository LICENSE
into a temporary staging directory, then ZIP the `yt-forms/` directory itself.

```sh
stage="$(mktemp -d)"
cp -R yt-forms "$stage/"
cp LICENSE "$stage/yt-forms/"
output="$PWD/YT_Forms_1.0.0.zip"
(cd "$stage" && zip -qr "$output" yt-forms)
rm -r "$stage"
```

Upload the ZIP in WordPress > Plugins > Add New > Upload Plugin. Use a staging
page, save it and confirm email delivery outside the editor.

## Development tests

From the repository root with PHP (OpenSSL enabled) and Node.js installed:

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
node tests/editor-test.cjs
node tests/editor-locale-test.cjs
node tests/localized-defaults-test.cjs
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
node --check yt-forms/assets/contact.js
YOOTHEME_PATH=/path/to/yootheme php tests/builder-test.php
```

The last test requires a legitimate local copy of YOOtheme Pro 5.0.58 or 5.0.59. That theme
is not included here. Other tests use stubs and do not replace live WordPress
testing or SMTP verification.

The repository's existing GNU GPL v3 license is retained. YOOtheme Pro is a
separate dependency and is not distributed with this plugin.

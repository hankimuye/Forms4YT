# Forms4YT (YT Forms)

![Forms4YT logo](branding/icon.svg)

A standalone WordPress plugin that adds form-building elements to YOOtheme Pro.
**1.0.0-rc.5** requires YOOtheme Pro 5.0.58 or newer and includes a configurable field-by-field
Form Builder, editable Contact Form starter, and WordPress mail diagnostic.
The Forms4YT logo appears in WordPress settings and in the native builder element icons. The WordPress Plugins list provides Settings and Submissions shortcuts. The storage setting also explains where saved submissions appear. An optional submit-button icon with left/right placement uses YOOtheme’s native icon picker. This release candidate also adds WordPress locale-based English/Dutch visitor, builder and administrative UI localization, plus accessibility improvements. Optional Cloudflare Turnstile, local invisible tickets and arithmetic questions remain available. Restricted file uploads as owner email attachments remain available. Conditional field and layout-item visibility remains available. CSV export, dynamic notification templates and targeted builder diagnostics remain available. Confirmation emails, same-origin redirects and optional storage remain supported. This release candidate requires live staging acceptance before the stable release.

- Source: `yt-forms/`
- Installation, compatibility, security limitations and manual testing:
  [plugin readme](yt-forms/readme.txt)
- Tests: `tests/`
- Release checklist: [1.0 release candidate](docs/release-1.0-rc.2.md)
- Translation catalogue: `yt-forms/languages/` (POT, Dutch PO/MO).

Newer versions remain enabled; compatibility is reviewed upon release. The last source-reviewed versions are 5.0.58 and 5.0.59. Test updates on staging.

## Build

From the repository root, copy the plugin directory and the repository LICENSE
into a temporary staging directory, then ZIP the `yt-forms/` directory itself.

```sh
stage="$(mktemp -d)"
cp -R yt-forms "$stage/"
cp LICENSE "$stage/yt-forms/"
output="$PWD/YT_Forms_1.0.0-rc.5.zip"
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

# YT Forms · Newsletter integration

Install [YT Forms 1.1.1](https://github.com/hankimuye/Forms4YT/raw/main/downloads/YT_Forms_1.1.1.zip) and [YT News 1.0.0](https://github.com/hankimuye/YT-News) on the same site. For newsletter forms, follow the YT News requirements, including HTTPS, WordPress 7.0+, PHP 8.3+, OpenSSL, Sodium and YOOtheme Pro 5.0.59+. Ordinary contact forms work independently of YT News.

## Compact signup in 1.1.1

Replace YT Forms with the 1.1.1 ZIP and clear page caches. Leave YT News 1.0.0 active. A connected **Newsletter Subscription** uses the compact layout automatically. Keep the existing field mappings. The email field displays your placeholder or, when empty, the field label. It keeps an accessible label in either case.

The required checkbox starts empty. Open **Details & privacy** to see the approved notice, publisher, confirmation instructions and a link to the configured WordPress privacy policy. Opening it does not select the checkbox. Email confirmation is still required.

The default form puts Subscribe beside the input when the column is wide enough. A narrow column, a full-width button, a security question or Turnstile puts the button below the fields. **Contact + Newsletter** retains the optional checkbox and visible notice.

## Updating and choosing a language

The WordPress profile language controls the builder and admin interface. The site language supplies suggested labels for new forms in both the Elements and Forms tabs. English, Dutch, German, French, Spanish, European Portuguese and Brazilian Portuguese are available. Regional variants such as French (Canada) can use the bundled French translation.

Back up the site and replace the installed YT Forms plugin with the 1.1.1 ZIP. Upgrading preserves existing forms. To translate a saved form, edit its text in the builder and check any email placeholders that refer to field labels. YT News supplies each list’s notice and subscription confirmation email in the selected list language. Clear page caches after updating.

## Connect a newsletter form

1. In the YOOtheme page builder, open a published page and add **Newsletter Subscription**. Both **Elements** and **Forms** supply a required email address and a separate required checkbox.
2. Choose the **YT News mailing list**. A current consent notice and double opt-in setup are required. Save the page and wait for **Newsletter form connected.**
3. Open the published page as a visitor. Check the current consent notice under **Details & privacy**. Visitors must check the box and confirm by email.

If a form created with 1.1.0-rc.1 is missing its form key, select **Choose a mailing list**, then select the intended list again and save once. This repairs a missing form key while preserving existing fields. After a new notice is published, select the current list again. To recover from a failed save, resolve the editor warning and repeat the selection.

## What saves can change

The editor submits an authenticated request after YOOtheme confirms the page save. Forms checks the saved content hash, editing and audience permissions, explicit selection, unique form identity, actual saved fields and current notice. Opening a panel, visiting a page, copying a layout or saving unrelated content cannot connect a form. A changed field can refresh an existing editor connection only for the same page, instance, list and notice. Editing unrelated content or moving the same section within the page preserves the connection. A changed list or notice invalidates the old visitor token.

**Settings → Newsletter forms** remains available to disable or restore a form. A disabled connection stays off until explicitly restored there. A **Contact + Newsletter** form also sends contact messages and still requires a review of the recipient, optional checkbox, mapping and notice in Settings after publishing or editing the page. Existing manual approvals use the same review rules as RC1 until deliberately reconnected.

YT News automatically sends a confirmation email for eligible requests. The visitor must confirm within 48 hours. Opening the link alone leaves the request pending. Saving a form sends no email and grants no subscription.

Use a new preset for each instance. YT Forms checks the directly saved layout on a published, password-free page or post. It rejects a copied binding, a duplicate instance in the same document, stale cached markup and unsupported source layouts. Global templates and dynamic placements are unsupported. The rendered ticket expires after 24 hours. Set page cache lifetime below that interval.

## Behavior and privacy

The standalone preset accepts only two inputs. It sends no owner mail, stores no general contact submission and issues no redirect. Mixed forms retain the ordinary contact settings. A checked signup and a contact submission report results independently. Without a compatible News service, a previously authorized mixed form can continue as a contact form if its approved document and contact settings remain valid. Existing contact forms never invoke enrollment.

The bridge passes the validated mapped mailbox, an affirmative choice and scoped binding, notice and request identifiers. News stores a pending identity and two linked records in a single transaction. No contact body or file is sent to News. If local contact storage is enabled, review that copy separately under **Tools → YT Forms Submissions**.

## 1.1.1 verification

The 57 files in the installer match the approved 1.1.1-rc.1 build after accounting for the stable version number in plugin metadata, documentation and translation catalogs. The local suite passed against the unpacked ZIP. Both 1.1.0 and 1.1.1-rc.1 passed the cached form upgrade checks. The installer and its SHA-256 checksum are in [downloads](../downloads/).

The builder checks used YOOtheme Pro 5.0.59 and 5.0.60. Chromium and WebKit rendered the signup with both themes’ stylesheets at five widths from 320 to 960 pixels. Tests covered touch interaction, keyboard access, required consent, the privacy disclosure and the inactive editor button. Browser submissions were intercepted locally. No live email was sent.

## 1.1.0 verification

Local checks covered all 343 messages in each of six translation catalogs, the builder, newsletter and contact submissions, and cached contact forms from 1.0.0, 1.1.0-rc.2 and 1.1.0-rc.3. The upgrade checks used synthetic submissions and intercepted mail. The earlier RC3 checks also covered WordPress loading with YOOtheme Pro 5.0.59 and YT News RC7, different site and profile languages, both insertion paths, and Chromium feedback in all seven language settings. The five new catalogs still need native-speaker review.

## RC1 verification history

The candidate passed 140 offline checks, including registration with the YOOtheme Pro 5.0.59 Builder classes, authorization and revocation, field mapping, separate feedback, submission, editor and renderer tests, original JavaScript controller regressions and Dutch catalog checks. The News repository has the paired admission and recipient confirmation tests. All 28 PHP files passed syntax parsing. The installer has 44 files including the unchanged GPL license.

This initial run used WordPress doubles and a local recorder. The first PHP runtime lacked OpenSSL and Sodium. Subsequent runs covered native tokens, Chrome, WordPress and MySQL concurrency as recorded below.

Run the PHP tests in tests/ with PHP CLI and the JavaScript controller tests with Node. Set YOOTHEME_PATH to a licensed theme directory for builder-test.php and locale-test.php. No YOOtheme source is bundled.

Installer SHA-256

`46f9c62b7e5dc85c0e9ad0936bdb4373093887ef1c9dd790449e553f036eb064`

## RC1 regression update, 23 December 2026

The earlier limitations above describe the first run. The 44 files in the saved ZIP were matched to the candidate commit. Only the tests and this record have changed since that build.

The complete Forms PHP suite passed on two 32-bit WordPress Playground builds, PHP 8.3.0-dev and 7.4.31-dev, with the bundled OpenSSL extension. On each build, 15 scripts emitted 1,098 passes. Seven repeats of the same 90 contact assertions were removed from the count, leaving 468 checks. The 16 additional upgrade checks below bring each run to 484. The runs used the supplied YOOtheme Pro 5.0.59 Builder classes. PHP 7.4 required the str_contains compatibility function supplied by WordPress. The PHP 7.4 run covers Forms alone. News requires PHP 8.3 or newer.

The upgrade test issues synthetic contact and custom form tokens with the original released 1.0.0 code and consumes them in a separate RC1 process. It verifies expiry, configuration, issuing site, endpoint separation and explicit consent. Only two valid contact submissions reached the local recorder.

From a disposable checkout, with PHP CLI and OpenSSL, run the following commands in Bash.

```bash
set -euo pipefail
old=$(mktemp -d)
trap 'rm -rf -- "$old"' EXIT
printf '%s  %s\n' ac796a77b6c90a4dffaadedef59a21d82d209053ce84542fd7a90ad88e7539f7 downloads/YT_Forms_1.0.0.zip | sha256sum --check -
unzip -q downloads/YT_Forms_1.0.0.zip -d "$old"
php -d disable_functions=mail tests/upgrade/forms-upgrade.php issue "$old/yt-forms" |
    php -d disable_functions=mail tests/upgrade/forms-upgrade.php read yt-forms
```

An embedded Chromium 83 engine exercised the editor presets, rendered PHP templates and real contact.js against 11 intercepted newsletter requests. Standalone consent, unchecked contact, independent contact and signup outcomes, duplicate clicks, expiry, errors and resets passed. Two ordinary submissions and the Dutch keyboard and status checks also passed. The accessibility fixture previously assigned a JavaScript object to an HTML dataset property. It now serializes the translations as JSON, matching the renderer. The local browser used an offscreen adapter and synthetic responses. The subsequent GitHub run below exercised the Playwright launch path.

To repeat the Chrome tests, install Playwright and Chromium in the isolated test environment. Set CHROMIUM_PATH to the browser executable and run from the checkout root.

```bash
node tests/browser-submit-test.cjs
node tests/browser-subscription-test.cjs
python3 tests/accessibility-browser-test.py
```

## Native PHP, Chrome and WordPress verification

The [isolated qualification run](https://github.com/hankimuye/YT-News/actions/runs/51351670550) passed on 23 December 2026. The 44-file RC1 installer rebuilt with the original SHA-256. Native 64-bit PHP 8.3.6 with OpenSSL and Sodium passed 462 distinct Forms checks plus 16 compatibility checks against the released 1.0.0 archive. The six Builder checks used the licensed YOOtheme 5.0.59 files locally and were omitted on the public runner.

Chrome 158 passed the two conventional submissions, 11 intercepted newsletter requests, keyboard and Dutch status tests. On WordPress 7.0 and MySQL 8.0.46, both the fresh and upgraded installations passed 38 checks each. Independent database connections exercised simultaneous submissions. A valid request created one pending membership and no grant. Tests also covered suppression, replay, revocation, deactivation and reactivation.

The [extended run](https://github.com/hankimuye/YT-News/actions/runs/51352523455) repeated the original 38 paired checks and added 20. All 58 passed on each installation. The runner exercised both plugin load orders. An unchecked box left the newsletter tables unchanged. When the local recorder declined a contact notification, only the mapped newsletter address received a pending membership. The reply address remained outside the audience.

With News disabled, a cached combined form could still send to the local contact recorder. It created no subscription and reactivation replayed nothing. With Forms disabled, News retained its audience. Temporarily installing the verified Forms 1.0.0 ZIP removed the newsletter endpoint. Both legacy endpoints rejected cached newsletter submissions. Restoring RC1 preserved the pending membership without sending a message.

The public runner used a theme compatibility stub and intercepted mail. A full editing session in the licensed YOOtheme interface, live challenge providers and delivery to a real test inbox remain outside these checks. The plugin installers are unchanged. These results do not authorize a public release.

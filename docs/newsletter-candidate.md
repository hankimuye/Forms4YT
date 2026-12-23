# YT Forms 1.1.0-rc.1 · Newsletter integration

This development candidate pairs with YT News 0.1.0-alpha.117 on an isolated HTTPS WordPress 7.0+ site with PHP 8.3+, Sodium and YOOtheme Pro 5.0.59. The two original presets keep their existing behavior and platform requirements. YT Forms 1.0.0 remains the stable release.

## Configure a test page

1. In YT News, set up double opt-in and a public visitor contact page. Publish the current English or Dutch consent notice for one active mailing list.
2. In the YOOtheme **Forms** tab, choose **Newsletter Subscription** for a standalone request or **Contact + Newsletter** for a message with a separate optional checkbox. Select the mailing list. Check the field positions after editing. The mapped email must always be visible and required. The mapped checkbox must be visible, initially unchecked and required only for the standalone form.
3. Publish a WordPress page or post. Under **Settings → Newsletter forms**, enter its ID, review the list, notice, field names and any contact recipient, tick the authorization box and choose **Authorize form**. Clear page caches. A saved edit to the document requires fresh approval. A new notice requires selecting its current version and reviewing again.
4. Review pending requests under **YT News → Subscribers → All subscribers → Form requests awaiting review**. An administrator has 48 hours to review and issue a confirmation email. The resulting link has a separate 48-hour lifetime. Only explicit recipient confirmation can grant permission. The contact receipt is independent.
5. To stop intake, choose **Disable form** for the page ID. Remove new elements or replace them with ordinary forms before reverting to 1.0.0. Downgrading cannot convert a subscription into a contact message.

Use new presets for each instance. The candidate checks the directly saved layout on a published, password-free page or post. It rejects a copied binding, a duplicate instance in the same document, stale cached markup and unsupported source layouts. Global templates and dynamic placements remain outside the tested scope. The rendered ticket expires after 24 hours. Set page cache lifetime below that interval.

## Behavior and privacy

The standalone preset accepts only two inputs. It sends no owner mail, stores no general contact submission and issues no redirect. Mixed forms retain the ordinary contact settings. A checked signup and a contact submission report results independently. Without a compatible News service, a previously authorized mixed form can continue as a contact form if its approved document and contact settings remain valid. Existing contact forms never invoke enrollment.

The bridge passes the validated mapped mailbox, an affirmative choice and scoped binding, notice and request identifiers. News stores a pending identity and two linked records in a single transaction. No contact body or file is sent to News. If local contact storage is enabled, review that copy separately under **Tools → YT Forms Submissions**.

## Verification

The candidate passed 140 offline checks, including registration with the YOOtheme Pro 5.0.59 Builder classes, authorization and revocation, field mapping, separate feedback, submission, editor and renderer tests, original JavaScript controller regressions and Dutch catalog checks. The News repository has the paired admission and recipient confirmation tests. All 28 PHP files passed syntax parsing. The installer has 44 files including the unchanged GPL license.

The fixtures use WordPress doubles and a local recorder. The available PHP runtime lacks OpenSSL and Sodium. The original encrypted contact-token tests and production confirmation tokens still require a suitable PHP installation. Chromium, a running WordPress site, MySQL concurrency, real inboxes, and live challenge providers were outside this run. No live email or public release was made.

Run the PHP tests in tests/ with PHP CLI and the JavaScript controller tests with Node. Set YOOTHEME_PATH to a licensed theme directory for builder-test.php and locale-test.php. No YOOtheme source is bundled.

Installer SHA-256

`46f9c62b7e5dc85c0e9ad0936bdb4373093887ef1c9dd790449e553f036eb064`

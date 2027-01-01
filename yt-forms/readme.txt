=== YT Forms ===
Version: 1.1.1
Stable tag: 1.1.1
Requires WordPress: 6.1
Requires PHP: 7.4 (with OpenSSL AES-256-GCM)
Minimum theme: YOOtheme Pro WordPress 5.0.58

WHAT'S NEW IN 1.1.1
Newsletter Subscription shows the email field, Subscribe button and a single
consent checkbox. Open Details & privacy to read the approved list notice,
publisher and email confirmation instructions, plus the privacy policy when
available. Your existing list, labels and confirmation flow stay in place.
Contact + Newsletter keeps its separate optional subscription section.

WHAT'S NEW IN 1.1.0
Add a newsletter signup or offer an optional subscription on a contact
form with YT News. Contact forms work independently of YT News.
New languages include German, French, Spanish, Portuguese (Portugal)
and Portuguese (Brazil), alongside English and Dutch. The editor uses
the WordPress profile language. New forms use the site language.

UPDATING YT FORMS
Back up your site and upload YT_Forms_1.1.1.zip through Plugins > Add New
Plugin > Upload Plugin. Replace the installed copy and clear page caches.
Existing forms, saved text, field mappings and submissions stay in place.

NEWSLETTER FORMS
For Newsletter Subscription and Contact + Newsletter, install YT News
1.0.0 on the same site. Follow the YT News requirements, including
WordPress 7.0+, YOOtheme Pro 5.0.59+, PHP 8.3+, HTTPS and Sodium.

On a published page, insert Newsletter Subscription in YOOtheme. Choose
a mailing list with a current YT News consent notice and save the page.
Wait for “Newsletter form connected.” If an earlier signup form lacks a
connection, select “Choose a mailing list”, select its list and save once.
Both insertion tabs provide the required email and consent fields.
Keep both fields visible. Visitors must still confirm their subscription.

Changing other page content leaves this connection intact. If the list
or its consent notice changes, select the current list and save again.
Use a new element for each location. Duplicates, dynamic sources, drafts
and password-protected pages cannot use this connection.

For Contact + Newsletter, the checkbox stays optional. After publishing,
open Settings > Newsletter forms, review the page ID, contact recipient,
notice and mapping, then authorize. Repeat after changes to that page.
This screen also lets you disable or restore a form. Changing the mailing
list in the editor cannot switch a disabled form back on.
Clear cached pages as needed. Visitor tokens expire after 24 hours.

YT News automatically sends a confirmation email for eligible requests.
The recipient must confirm within 48 hours to receive newsletters.
Opening the link alone leaves the subscription pending.
Contact receipts are independent. Mixed contact storage, if enabled,
continues to use the separate YT Forms data retention policy.

Choose Disable form under Settings > Newsletter forms before removing or
downgrading this plugin. Replace new elements before reverting to 1.0.0.
Earlier releases do not recognize these elements or their tokens.

EARLIER VERSIONS
Version 1.0.0 was the first stable release, with final localization corrections and updated documentation.
Version 1.0.0-rc.5 adds the Forms4YT logo in WordPress settings and matching native-sized outline icons in the YOOtheme builder; field icons retain their own motif.
Version 1.0.0-rc.4 adds Settings and Submissions shortcuts directly beneath YT Forms in the WordPress Plugins list, and shows the storage location before storage is enabled. Both shortcuts are administrator-only and localized.
Version 1.0.0-rc.3 adds an optional native icon picker under form Settings → Button icon and Icon position (left/right). Existing buttons remain text-only. The icon is decorative; the text label and actual submit element are retained. The installed YOOtheme icon library is used, including registered third-party icons when available.
Version 1.0.0-rc.2 extends WordPress locale support to builder and administration; new presets use the site language.
Version 1.0.0-rc.1 added localizable visitor prompts, Dutch translations and accessible required-group and upload instructions.
Version 0.9.0-beta.1 added optional Cloudflare Turnstile verification; local verification and security questions remain available.
Version 0.7.2-beta.1 removed the upper version gate; 5.0.58 or newer is required.
Version 0.7.1-beta.1 enabled YOOtheme Pro 5.0.59 compatibility, retaining 5.0.58.
Version 0.7.0-beta.1 added PDF/JPEG/PNG uploads as owner email attachments.
Version 0.6.0-beta.1 added conditional visibility for input fields, headings
and descriptions, enforced on both frontend and server.
Version 0.5.1-beta.1 preserved the complete original submission in all owner
notifications and optionally includes it in visitor confirmations.
Version 0.5.0-beta.1 added administrator-only CSV export, dynamic notification
subjects and messages, and specific preview validation messages.
Version 0.4.0-beta.1 added optional confirmation emails, same-site redirects and
submission storage with retention and an administrator-only inbox.
Version 0.3.0-beta.1 added checkbox groups, time and URL fields, headings and
descriptions, inline choices, more field widths and configurable spacing.
The 0.2.1 fix for the submission URL is retained.

CONTACT AND CUSTOM FORMS
Create custom email forms directly in the native Forms tab.
Choose Blank Form or Contact Form (an editable starting layout). Add, edit,
duplicate, remove and drag fields in the Content tab using the native item list.
Field types: text, email, telephone, number, textarea, dropdown, radio buttons,
single checkbox, checkbox group, date, time and website URL. Add section
headings or plain-text descriptions to organize longer forms. Choose labels, placeholders (where applicable),
help text, required status, choices (one per line) and responsive field widths.
Quarter, third, half, two-thirds, three-quarters and full widths stack on phones.
Up to 20 input fields and 10 headings/descriptions; 12 distinct choices per
dropdown, radio group or checkbox group. Required checkbox groups need at least
one checked choice, not every choice. Headings and descriptions are not submitted. A blank form is disabled until fields are added.
The first populated email field is the Reply-To address; an email field is
not required. The original 0.1 Contact Form element still renders and submits
without migration. New Contact Form presets are fully editable Form Builder
instances; the older fixed element remains under Elements > Forms.

INSTALL AND VERIFY DELIVERY
1. Upload this ZIP through Plugins > Add New > Upload Plugin and activate YT Forms.
2. Go to Tools > YT Forms (or click Settings beneath YT Forms in Plugins) and click Send test email. Check the administration
   email inbox and spam folder. This tests WordPress independently of the form.
3. Open YOOtheme > Pages and open a test page in the Builder.
4. Add an element; select Forms (after My Presets), then Blank Form or Contact Form.
5. In Content, click Add Field, configure it, and drag it to reorder.
   Set recipient (one address; blank uses WordPress admin email), email subject,
   button label, messages and appearance. Existing contact forms can be tested too.
6. In Actions, optionally enable confirmation (requires an unconditional required email field),
   redirect to a page on the same origin, or save submissions with a retention
   period of 7, 30, 90 or 365 days (default 30). All are disabled by default.
   Test each option independently and together. View and delete saved messages
   through Tools > YT Forms Submissions or the Submissions shortcut beneath YT Forms in Plugins. Check both email inboxes.
7. Save, leave the editor, clear page cache and open the published page in a private window.
8. Test actual receipt, Reply-To, field validation, multiple checkbox selections, time, URL, the mobile
   layout, multiple forms, and preview (no submission).
9. If an error appears, note its YT Forms code. See Tools > YT Forms for the
   explanation. If the independent mail test fails, check hosting/mail service
   or configure an SMTP plugin. If the mail test succeeds and a form still fails,
   investigate its recipient, error code, request or server mail logs.
   The mail test does not guarantee delivery to other recipients.

DELIVERY AND PRIVACY
The visitor's email is Reply-To; sender is managed by WordPress/mail plugins.
Storage is opt-in per form. If enabled, sanitized submission text, form label,
UTC timestamps and mail action statuses are saved in a site-specific WordPress
database table (no visitor IP or token). Notification and confirmation content
are not encrypted in the database; secure your database and backups. Only users
with manage_options can access or delete stored messages through the plugin.
Expired rows are hidden and deleted by daily WP-Cron or when an administrator
opens the submissions page. Cleanup requires the plugin to remain active and
WP-Cron to run; backups and external mail systems may retain data longer.
Disabling storage does not erase existing records. No automatic deletion on
plugin deactivation or uninstall. Retention is set at the time of submission.
The primary notification is always attempted; confirmation uses a fixed
administrator-authored plain-text message and the first completed email field.
Confirmation is best-effort rate limited to two per destination per ten minutes.
If storage is enabled, saving is attempted before mail. A storage failure stops
delivery; if a message was saved but notification failed, or a confirmation
fails, the visitor receives a partial-success warning with no redirect. Do not
retry such a submission automatically. If storage is off and the notification
fails, the form reports failure. Redirects require all enabled actions to succeed
and are restricted to the site's origin.
Mail systems and installed plugins may independently log or retain mail.
Encrypted authenticated configuration prevents changing recipient and field
schema via POST. Basic spam defense: a hidden honeypot, server-side validation,
origin check when Origin is present and best-effort per-IP/site transient limits.
Counters use a salted hash and may race under load.
The contact form token is valid for up to 7 days, including after a row is
deleted or changed. Purge full-page caches after edits. Keep page caches
below 7 days for contact forms and below 24 hours for newsletter forms.
Token validity can be revoked site-wide by rotating WordPress auth salts
(which also invalidates existing sessions). Optional Cloudflare Turnstile is available; multipage forms are not included.
Previously issued tokens can continue using old action settings for up to 7 days;
clear page caches promptly when changing settings.
JavaScript is required for asynchronous submission; no sending in preview.
WordPress reporting wp_mail success is not a guarantee of actual inbox delivery.
Optional checkbox labels can describe privacy acknowledgement, but this is not
a legal compliance guarantee.

COMPATIBILITY
Requires 5.0.58 or newer with no upper version gate. New theme releases remain
enabled, but are not automatically certified compatible. Versions 5.0.58 and
5.0.59 are source-reviewed. Test updates on staging. Deactivation removes the
custom element renderer.
After updating, open a published form and verify that your own test
submission reaches the intended inbox. For newsletter forms, also check
that an address you control can complete the confirmation process.
Local form protection does not use external scripts or services. Optional Cloudflare
Turnstile loads Cloudflare JavaScript only for forms using that mode.

NOTIFICATION TEMPLATES AND CSV
In Form Builder > Content > Email delivery, enter a subject and optional
plain-text Notification message. Use {{First name}} or any exact unique
input label; label changes require updating placeholders. {{all_fields}}
is available once in the message (not in subjects). A blank notification
message sends all fields, as before. Templates support up to 20 placeholders.
Submitted values are substituted once and cannot set recipients or headers.
The original full submission is saved independently of the notification text.
The original full submission is automatically appended to customized owner
notifications unless {{all_fields}} is already in the template. In Actions >
Confirmation email, enable Include a copy of the submission to append all
submitted fields to the visitor confirmation. Disabled by default; only use
on forms that do not collect confidential or sensitive information, as the
visitor-provided email address is not verified. The subject and introductory
confirmation text remain administrator-configured plain text, and existing
rate limits continue to apply.
In Tools > YT Forms Submissions select Export all saved submissions (CSV).
The export contains non-expired records, one per row, with the original
submission in one multiline column (including historic records). Formula-like
cells are prefixed with an apostrophe to reduce spreadsheet formula injection
risk. Import columns as text and do not enable external content or formulas.
Downloads are not covered by database retention: handle them securely.
Redirect validation checks syntax and origin, not whether the page exists.

CONDITIONAL VISIBILITY
In any Form Builder field, open Conditional visibility and enable Show only
when a condition is met. Enter the exact label of an earlier dropdown, radio,
checkbox or checkbox group. The source must have a unique input label.
Select Matches / contains or Does not match / contain and enter the exact
choice text (Yes or No for a single checkbox). For dropdowns/radio/groups an
unanswered source never satisfies either operator. A hidden source never
satisfies a rule. Earlier conditional sources may themselves depend on earlier
choices; forward dependencies, cycles and invalid values disable the form
with a specific editor warning. Change the rule when source labels or choices
change. One rule per field or layout item is supported in this release.
The editor shows all fields to simplify editing; test rules on the published
page. Hidden controls are disabled and their values are excluded from submission,
validation, storage and email, including template placeholders (empty when
hidden). Values are retained locally while toggling visibility until reset.
The server rejects forged hidden-field data. Confirmation still requires at
least one unconditional required Email field so a valid recipient is always
available. Conditional visibility is not an authorization or confidentiality
mechanism: all form labels and choices are part of the public page.

FILE UPLOADS
Choose File upload as a field type. Select PDF only, JPEG/PNG images, or
both, and 1, 2 or 5 MiB maximum per field. One file per field, maximum three
file fields and five MiB total per submission. WordPress, PHP, host and mail
provider limits can be lower; PHP post_max_size must also accommodate the
multipart overhead. This feature requires PHP Fileinfo and a private writable
system temporary directory outside known public roots. Only allowed extensions,
verified MIME, size and basic image/PDF signatures are accepted; these checks
are not malware scanning and do not guarantee files are harmless. Use trusted
mail handling and endpoint protection, especially on public upload forms.
Files are staged with sanitized names in a private temporary directory and
attached to the owner notification only, then deleted after the synchronous
wp_mail call, even on failure. Asynchronous mail plugins must copy attachments
before returning or they may lose the file. The database, CSV and confirmation
email retain only the sanitized attachment filename and byte count, not the
file. If mail delivery fails after saving the submission, only metadata is
recoverable. Mail transport and recipient mailboxes may retain copies.
No upload to Media Library, no public download URLs, and no editable allowlist
of arbitrary extensions. Add web-server request size/rate limits in production:
application-level checks happen after PHP receives the upload.

SPAM PROTECTION
Actions > Spam protection > Protection level:
- Standard (default): existing honeypot, form token, validation, origin checks
  and best-effort rate limits. Existing forms continue working unchanged.
- Enhanced: additionally requires a dynamically issued, short-lived ticket.
  A two-second minimum age is enforced before submission; the browser waits
  automatically when needed. No visible challenge for visitors.
- Cloudflare Turnstile: uses an administrator-configured widget and server-side validation.
- Enhanced + security question: also requires a simple randomized arithmetic
  answer. Incorrect answers consume the ticket and require a new question.
Tickets are bound to the encrypted form token, expire after 20 minutes, and
are consumed before processing submission actions. The local modes use no external service, cookie or visitor fingerprint. Challenge state is stored temporarily
in WordPress transients and never included in the submission or emails.
Challenge issuance and verification attempts have separate per-IP and site
best-effort limits (20 per IP and 300 site-wide per ten-minute window),
in addition to existing submission and confirmation limits. If the cache
evicts a ticket it fails closed and the visitor can obtain a fresh ticket.
Replay prevention depends on the transient backend's deletion semantics.
These measures deter basic bots and duplicate ticket use, not sophisticated
automation; arithmetic is solvable by bots. Rate limits remain best-effort.
Test after enabling a mode and purge cached page HTML, as older cached form
tokens preserve their earlier settings until they expire. Keep WordPress
AJAX POST requests uncached. For high-volume abuse, add host/CDN/WAF controls.

CLOUDFLARE TURNSTILE (OPTIONAL)
1. Create a Managed widget for the published website hostname in the Cloudflare dashboard.
2. In WordPress Tools > YT Forms, enter the site key and secret key.
   The secret is stored in the WordPress database (not autoloaded), is never
   rendered, and can be changed or removed by a manage_options administrator.
3. Choose Cloudflare Turnstile under Actions > Spam protection for each form.
4. Save, purge page caches, and test the published form. The builder is preview-only.
Only selected forms load Cloudflare JavaScript. The form's encrypted configuration
token is bound to the returned verification via an opaque SHA-256 digest.
WordPress verifies the token at Siteverify before sending mail or storing messages:
success, expected hostname (home URL), action, and form binding must all match.
Requests do not include form field data or the visitor IP as an explicit parameter.
A missing, invalid, expired or reused verification is rejected, as is a network
or Cloudflare API failure. No automatic submission retry or fallback is performed.
The built-in honeypot and rate limits continue to apply. Separate best-effort
verification attempt limits are 20 per IP and 300 site-wide per ten-minute window.
Cloudflare dummy test keys are intentionally rejected. Use real staging keys for
an end-to-end test. Do not select this mode until the keys are configured.
Removing keys disables affected forms until keys are restored or the mode changes.
For privacy, disclose the external widget and its browser checks as applicable.
Old cached signed configurations keep their old mode until expiry; purge cache
when changing modes or keys. Existing forms default to Standard unless changed.

VISITOR TRANSLATIONS AND ACCESSIBILITY
The builder controls and administration pages follow the WordPress user
language. Built-in visitor prompts, validation messages, spam verification,
new form suggestions and generated email headings use the site language.
The included locales are de_DE, es_ES, fr_FR, nl_NL, pt_PT and pt_BR.
WordPress checks for an exact language pack first. Related regional
locales can use the bundled translations. English is the fallback.

You can edit field labels, button text, responses, placeholder text,
choices and email templates in the builder. Existing forms, submissions,
CSV headers, technical identifiers and condition values Yes/No stay as
saved. Match email placeholders to the actual field labels on your form.
YT News manages consent notices and newsletter confirmation emails.
YOOtheme and third-party widgets supply their own translations.
Translate the supplied POT/PO with a gettext editor and compile an MO named
yt-forms-<locale>.mo (WordPress translation directory or plugin languages).
The client uses the translation dictionary from its rendered form so cached
pages must be served by language. Clear page caches after a translation update.
Keyboard focus stays on the submit button while an in-flight guard blocks
duplicate submission. Required checkbox groups show an instruction, focus the
first choice on failure, and indicate invalid state until a choice is selected.
Upload hints and existing help are linked to their controls. The status area
announces sending and result messages. Test with keyboard and screen reader,
including mobile, chosen theme styles, conditional fields and Turnstile.
This is not a WCAG conformance claim; actual theme contrast and assistive
technology testing remain required.

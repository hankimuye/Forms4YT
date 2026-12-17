=== YT Forms ===
Version: 0.1.0-beta.1
Requires WordPress: 6.1
Requires PHP: 7.4 (with OpenSSL AES-256-GCM)
Target theme: YOOtheme Pro WordPress 5.0.58 only

First beta: a configurable native Contact Form builder element.
The Forms tab is appended to the three built-in element-library tabs via
YOOtheme's elementsModalTabs extension event. Contact Form is also available
in Elements > Forms as a fallback. No theme files are replaced or modified.

INSTALL AND TEST ON A STAGING SITE
1. Upload this ZIP through Plugins > Add New > Upload Plugin; activate YT Forms.
2. Open YOOtheme > Pages and open an existing or test page in the Builder.
3. Add an element; select Forms (after My Presets), then Contact Form.
4. Configure the recipient (one address; blank uses WordPress admin email),
   labels, optional subject/privacy acknowledgement, success/error text and
   layout/styling. Required email and message cannot be disabled in this release.
5. Save, leave the editor, and open the published page in a private window.
6. Send a test message. Verify actual receipt, including Reply-To, and test
   required fields, optional subject, privacy acknowledgement and a second form
   on the same page. Confirm the editor preview cannot submit.
7. Test on a mobile viewport and test both field layouts. If mail fails, check
   the site's SMTP/mail configuration and any spam filters.

DELIVERY AND PRIVACY
The visitor's email is Reply-To; sender is managed by WordPress/mail plugins.
The plugin does not retain message submissions in the WordPress database.
Mail systems and other installed plugins may independently log or retain mail.
Encrypted authenticated configuration prevents changing recipient via POST.
A hidden honeypot, server-side validation, same-origin check when Origin is
present, and best-effort per-IP/site transient limits provide basic spam defense.
The transient counters are keyed using a salted hash and may race under load.
The form token is valid for up to 7 days, including after a row is deleted or
changed. Purge full-page caches after edits and keep cache TTL below 7 days.
Token validity can be revoked site-wide by rotating WordPress auth salts
(which also invalidates existing sessions). No attachments, CAPTCHA, database
inbox, autoresponder, or arbitrary field ordering in this beta.
JavaScript is required for asynchronous submission; no sending in preview.
WordPress reporting wp_mail success is not a guarantee of actual inbox delivery.
The optional acknowledgement text is customizable; this is not a legal
compliance guarantee.

COMPATIBILITY
Targeted to 5.0.58; the extension fails closed on other YOOtheme versions.
Do not update YOOtheme on a production site relying on these forms until
the new version is qualified. Deactivation removes the custom element renderer.
Use a staging/test page before production. Editor and mail delivery are not
yet tested on a live WordPress installation. PHP syntax, mocked WordPress
submission, actual theme Builder registration, and simulated native editor
tab insertion have been tested. There are no external scripts or services.

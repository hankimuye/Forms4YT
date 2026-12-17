=== YT Forms ===
Version: 0.3.0-beta.1
Requires WordPress: 6.1
Requires PHP: 7.4 (with OpenSSL AES-256-GCM)
Target theme: YOOtheme Pro WordPress 5.0.58 only

Version 0.3.0-beta.1 adds checkbox groups, time and URL fields, headings and
descriptions, inline choices, more field widths and configurable spacing.
The 0.2.1 fix for the submission URL is retained.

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

INSTALL AND TEST ON A STAGING SITE
1. Upload this ZIP through Plugins > Add New > Upload Plugin; activate or replace YT Forms.
2. Go to Tools > YT Forms and click Send test email. Check the administration
   email inbox and spam folder. This tests WordPress independently of the form.
3. Open YOOtheme > Pages and open a test page in the Builder.
4. Add an element; select Forms (after My Presets), then Blank Form or Contact Form.
5. In Content, click Add Field, configure it, and drag it to reorder.
   Set recipient (one address; blank uses WordPress admin email), email subject,
   button label, messages and appearance. Existing contact forms can be tested too.
6. Save, leave the editor, clear page cache and open the published page in a private window.
7. Test actual receipt, Reply-To, field validation, multiple checkbox selections, time, URL, the mobile
   layout, multiple forms, and preview (no submission).
8. If an error appears, note its YT Forms code. See Tools > YT Forms for the
   explanation. If the independent mail test fails, check hosting/mail service
   or configure an SMTP plugin. If the mail test succeeds and a form still fails,
   investigate its recipient, error code, request or server mail logs.
   The mail test does not guarantee delivery to other recipients.

DELIVERY AND PRIVACY
The visitor's email is Reply-To; sender is managed by WordPress/mail plugins.
The plugin does not retain message submissions in the WordPress database.
Mail systems and installed plugins may independently log or retain mail.
Encrypted authenticated configuration prevents changing recipient and field
schema via POST. Basic spam defense: a hidden honeypot, server-side validation,
origin check when Origin is present and best-effort per-IP/site transient limits.
Counters use a salted hash and may race under load.
The form token is valid for up to 7 days, including after a row is deleted or
changed. Purge full-page caches after edits and keep cache TTL below 7 days.
Token validity can be revoked site-wide by rotating WordPress auth salts
(which also invalidates existing sessions). No attachments, CAPTCHA, database
inbox, autoresponder, conditional logic or multipage forms yet.
JavaScript is required for asynchronous submission; no sending in preview.
WordPress reporting wp_mail success is not a guarantee of actual inbox delivery.
Optional checkbox labels can describe privacy acknowledgement, but this is not
a legal compliance guarantee.

COMPATIBILITY
Targeted to 5.0.58; the extension fails closed on other YOOtheme versions.
Do not update YOOtheme on a production site relying on these forms until
the new version is qualified. Deactivation removes the custom element renderer.
Use staging before production. Editor and mail delivery are not yet tested on
a live site for this version. Tests cover PHP syntax, mocked WordPress
submission, actual theme Builder registration, simulated native editor tab
insertion, rendered form schema and controls, and frontend response handling.
There are no external scripts or services.

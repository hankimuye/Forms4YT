# Forms4YT 1.0.0-rc.2 — WordPress locale support

Retains the [release-candidate staging checklist](release-1.0-rc.1.md).
The plugin follows WordPress gettext and its current locale. Visitors see the
site/page language; admin users can use the site's default language or their
WordPress profile language. The YOOtheme serialization hook translates only
presentation metadata belonging to Forms4YT. New Blank/Contact Form presets
use the site's locale for explicit initial labels and messages. Generated
email headings and confirmation-copy text use the site locale. Saved content,
technical schema, choices and conditional values (including Yes/No), CSV
headers, and storage data are not migrated or translated automatically.

English source fallback and Dutch (nl_NL) PO/MO are bundled, plus a POT
template for additional translations. WordPress or its multilingual plugins
control locale and cache segmentation; the plugin does not override them.
YOOtheme and external widgets retain their own language handling.

## Additional live acceptance
- Set the site language to Nederlands and clear page and builder caches.
- Open the Forms tab (Formulieren), add a contact form, and inspect field and
  action labels, choices, new preset defaults, and the published runtime.
- Set an administrator's profile language to English while the site remains
  Dutch: administrative UI should follow WordPress, new preset content Dutch.
- Verify old saved forms, conditional rules and messages are unchanged.
- Verify submissions inbox, mail test, Turnstile screens and email headings.
- Switch to a language with no supplied catalogue: untranslated strings
  fall back to English, without affecting form actions.

Automated tests cover serialized YOOtheme event dispatch, dictionary handling,
admin rendering and regression suites. A live customizer and WordPress test
remain required; this is a release candidate, not stable 1.0.

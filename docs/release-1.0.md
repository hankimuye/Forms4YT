# Forms4YT 1.0.0 — first stable release

Released 17 December 2026 after the owner approved the final release candidate
(1.0.0-rc.5) and authorized version 1.0. The stable revision retains all existing
form types, settings, token compatibility, retention behavior and minimum
YOOtheme version. It completes localization of generated fallback strings and
notification headings, and corrects outdated Turnstile documentation.

## Compatibility and distribution

- WordPress plugin directory: yt-forms.
- Declared minimum WordPress 6.1 and PHP 7.4 with OpenSSL AES-256-GCM;
  file uploads additionally require Fileinfo and a private writable temp directory.
- YOOtheme Pro WordPress 5.0.58 minimum, no upper version restriction.
  Source-tested against 5.0.58 and 5.0.59; subsequent releases are not certified
  until reviewed.
- GPL v3; YOOtheme Pro is a separate dependency and is not included.
- Installable artifact: downloads/YT_Forms_1.0.0.zip, not the source archive.

## Acceptance and evidence

The owner tested the development versions and approved rc.5. Automated tests
cover submission validation, mail action behavior, storage and CSV, restricted
uploads, conditional visibility, spam modes, Turnstile API responses, editor
registration on both reviewed versions, rendering, accessibility behaviors,
translations and branding. Tests use actual YOOtheme Builder classes for
registration, WordPress stubs for submission logic and simulated browser behavior.
The final stable ZIP is compared with the plugin source and bundled GPL license.

This is not a claim of independent live WordPress/SMTP/browser testing of the
stable package, a complete security audit, or WCAG conformance. Actual Turnstile
with real keys, screen-reader testing, and the declared minimum WordPress/PHP
combinations are not independently verified. Test production-specific integrations
on staging; see the full [plugin readme](../yt-forms/readme.txt) and historical
[practical checklist](release-1.0-rc.1.md).

Storage remains opt-in, confirmation addresses are unverified, rate limits are
best-effort and uploads are not malware-scanned. No automatic update mechanism or
uninstall data deletion is bundled. Multi-step forms, webhooks and advanced
conditional actions are outside the 1.0 scope.

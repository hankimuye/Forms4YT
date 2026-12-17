# Forms4YT 1.0.0-rc.1 — Release acceptance

This candidate introduces no new form types or actions. It retains existing
token schema, plugin folder, storage schema, minimum YOOtheme version 5.0.58,
and unrestricted upper version policy. The plugin is GPL v3; YOOtheme Pro is
separate and not bundled.

## Changes
- WordPress gettext visitor UI: English fallback and Dutch (nl_NL) translation
  for runtime feedback, instructions, and arithmetic prompts. Existing
  configured labels, messages, templates and choice values remain unchanged.
  Builder/admin localization is not included in this candidate.
- Required checkbox group guidance, programmatic invalid state and focus.
- File input size/type guidance linked using aria-describedby.
- Busy state via aria-disabled with in-flight duplicate guard, retaining focus.
- User documentation and the following staging checklist.

## Candidate acceptance checklist (site owner)
- [ ] Upgrade from 0.9.0-beta.1 without deleting the old plugin; existing forms and submissions remain intact.
- [ ] On YOOtheme 5.0.59, open the editor, add Blank Form and Contact Form, save and reopen.
- [ ] Publish and test all relevant field types, including required and optional controls, conditional visibility and mobile layouts.
- [ ] Receive owner notifications and visitor confirmation copies; test Reply-To.
- [ ] Test successful redirect and rejection of an invalid redirect.
- [ ] Test optional storage, retention and CSV export as administrator.
- [ ] Upload a permitted file and reject a prohibited file or oversized attachment.
- [ ] Test Standard, Enhanced and Enhanced + security question.
- [ ] If using Turnstile, test with actual keys, both verification success and failure.
- [ ] Set WordPress site language to Nederlands; purge page caches; verify localized runtime prompts while authored content remains unchanged.
- [ ] Navigate using keyboard only and test failed required checkbox group, submission progress and error/success feedback with a screen reader.
- [ ] Confirm theme contrast/layout and focus visibility on desktop and mobile.
- [ ] Verify backward compatibility with a genuine 5.0.58 installation if available.

## Release gate

Stable 1.0 requires owner acceptance of live WordPress testing and review
of any remaining issues. Automated tests use PHP/JS stubs; they do not
prove live mail transport, Cloudflare integration or WCAG conformance.
No automatic updates, uninstall data deletion, or new external services
were introduced. Full administrative localization is future work.

---
id: arch-signing
type: arch
covers:
  - Civi/Api4/Waiver.php
  - Civi/Api4/WaiverVersion.php
  - Civi/Api4/Action/Waiver/*
  - Civi/Waivers/Signing.php
  - CRM/Waivers/Page/Sign.php
  - CRM/Waivers/Page/Copy.php
  - templates/CRM/Waivers/Page/Sign.tpl
  - templates/CRM/Waivers/Page/Copy.tpl
  - js/sign.js
  - xml/Menu/waivers.xml
see_also:
  - arch-records
---
# Signing, and the signed copy

`civicrm/waiver?name=<waiver>` shows the version in force and posts to
`Waiver.sign` through CiviCRM's API; `civicrm/waiver/copy?t=<token>` shows
a signature as signed. Sites that draw their own form call the same three
actions (`Waiver.text`, `Waiver.sign`, `Waiver.signatures`), so all checks
live in the API, never only in the browser. (`Waiver.purge`, for retention, is in
arch-records.)

## INVARIANT

- **A signature is made against a hash, not a version id.** The page sends
  the hash `Waiver.text` gave it (`hash`, or `guardian_hash` when signing
  for children); `sign` refuses any other. A version that took over while
  someone was reading refuses them with "the waiver changed", so nobody
  signs text they didn't see.
- **Every check is in `Civi\Waivers\Signing::check`**, which every way of
  signing goes through: initials on every clause (guardian
  ones too when there are children), the signer of age and each child not,
  the typed signature equal to the name (case and spaces aside), the
  agreement, the waiver's required fields, the child limit. `js/sign.js`
  only collects and shows messages.
- **Refusals are thrown with `show_detailed_error`**
  (`Signing::refuseUnless`). Without it CiviCRM's API shows a
  signer without "view debug output" only "Unknown error". The browser sees
  a 500 with the message; that's normal for APIv4 refusals.
- **The copy link is the only lock on the copy page.** The route is
  `*always allow*` (`xml/Menu/waivers.xml`); `CRM_Waivers_Page_Copy` accepts
  only a JWT with scope `waiver-copy` naming one activity of type
  `waiver_signature`. Rotating CiviCRM's JWT key breaks every link sent.
- **Everything printed from a record is escaped** (`|escape` in both
  templates, including `{ts}` parameters). Signers type it.
- **Templates are wrapped in `{crmScope extensionKey="waivers"}`.** Nothing
  sets an extension's translation domain for its templates otherwise, so
  `{ts}` would look only in core's translations (checked in CiviCRM
  6.21's `block.ts.php`, 2026-12-06).

## GOTCHA

- **The signer is matched by the site's unsupervised dedupe rule**
  (usually email). Someone typing another person's email attaches the
  signature to that contact. The record keeps what was typed, the
  existing contact's details are not changed, and the IP address and
  browser are kept if the waiver says so. Confirming by email first is a
  possible option, not built.
- **CSS and JS load through `extensionsURL`.** A site whose extensions
  directory isn't web-served at that URL gets a page whose submit does
  nothing. That is the site's setup to fix, not this extension's: every
  extension with assets needs it.
- `Waiver.signatures` returns at most `limit` rows (200 by default).

## VERIFY

    cv scr tests/e2e.php

signs, is refused for each rule, opens the copy by its link, edits a
record and sees it reported as changed, and checks old signatures still
verify after new wording takes over.

## SEE ALSO

- [arch-records.md](arch-records.md) - what `sign` writes and the rules
  that make its hashes permanent; `Waiver.text`'s numbering must match
  `Rules::clauses` or initials land on the wrong clauses.

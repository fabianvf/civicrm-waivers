---
id: arch-signing
type: arch
covers:
  - Civi/Api4/Waiver.php
  - Civi/Api4/WaiverVersion.php
  - Civi/Api4/Action/Waiver/*
  - Civi/Waivers/Signing.php
  - Civi/Waivers/AfformSigning.php
  - CRM/Waivers/Page/Copy.php
  - templates/CRM/Waivers/Page/Copy.tpl
  - ang/afformWaiverSign.aff.html
  - ang/afGuiWaivers.ang.php
  - ang/afGuiWaivers/*
  - xml/Menu/waivers.xml
see_also:
  - arch-records
  - arch-admin
---
# Signing, and the signed copy

People sign in a FormBuilder form: "Sign a waiver"
(`ang/afformWaiverSign`, at `civicrm/waiver?name=<waiver>`), or any form
with the two waiver elements, `<crm-waiver-text>` (the text and its
initials) and `<crm-waiver-sign>` (emergency contact, children with the
guardian clauses, signature, "I agree"). The signer is one of the form's
contacts, named by the sign element's `signer` (Individual1 by default),
so FormBuilder's contact fields and duplicate matching do that part. The
elements keep what they collect in the form's "extra" data, the way core's
reCAPTCHA element does, which is also how a waiver form gets a CAPTCHA.

On the server, `Civi\Waivers\AfformSigning` checks and records it. Sites
that draw their own form outside FormBuilder use `Waiver.text` and
`Waiver.sign` instead. Both ways go through `Civi\Waivers\Signing`.
`civicrm/waiver/copy?t=<token>` shows a signature as signed.

## INVARIANT

- **Every rule is in `Signing::check`**, which every way of signing goes
  through: the hash, initials on every clause (guardian ones too when
  there are children), the signer of age and each child not, the typed
  signature equal to the name (case and spaces aside), the agreement, the
  waiver's required details, the child limit. The browser components only
  collect.
- **A signature is made against a hash, not a version id.** The form sends
  the hash `Waiver.text` gave it (`hash`, or `guardian_hash` when signing
  for children; `crmWaiverState.updateHash`). A version that took over
  while someone was reading refuses them with "the waiver changed".
- **A refused form saves nothing.** `AfformSigning::validate` runs the
  rules on `civi.afform.validate`, before FormBuilder saves any entity, so
  a refusal leaves no contact behind. `submit` runs on `civi.afform.submit`
  at priority -100, after FormBuilder's own save (0), for the signer's
  entity only, and records the signature for the contact just saved. It
  then sets the response's redirect to the signed copy. `FormSignTest`
  checks both.
- **A form made for one waiver signs only that one**: a `waiver` attribute
  on the sign element wins over the name the browser sends.
- **Signing through the form and through the API are separate
  permissions.** "sign waivers" (anonymous) allows the form and
  `Waiver.text`, which the elements call; `Waiver.sign` needs "sign waivers
  through the API". With one permission, a CAPTCHA on the form was no use:
  anyone could call the API instead (found in review, 2026-12-06).
  `PermissionTest` checks it.
- **A field the waiver doesn't ask for must leave the form, not hide.**
  `crm-waiver-asks` (`ang/afWaivers/crmWaiverAsks.directive.js`) works like
  `ng-if`. Hiding (and even disabling) kept the field in AngularJS's
  validation, and a contact's phone is always required, so a waiver that
  asks no phone could not be submitted, with no message (2026-12-06).
- **Refusals are thrown with `show_detailed_error`**
  (`Signing::refuseUnless`). Through `Waiver.sign`, CiviCRM's API would
  otherwise show a signer without "view debug output" only "Unknown
  error". FormBuilder shows validate's messages in a dialog.
- **The copy link is the only lock on the copy page.** The route is
  `*always allow*` (`xml/Menu/waivers.xml`); `CRM_Waivers_Page_Copy` accepts
  only a JWT with scope `waiver-copy` naming one activity of type
  `waiver_signature`. Rotating CiviCRM's JWT key breaks every link sent.
- **Everything printed from a record is escaped**: `|escape` in the copy
  template (including `{ts}` parameters), Angular's `{{ }}` in the
  elements. Signers type it.
- **Templates are wrapped in `{crmScope extensionKey="waivers"}`.** Nothing
  sets an extension's translation domain for its templates otherwise, so
  `{ts}` would look only in core's translations (checked in CiviCRM
  6.21's `block.ts.php`, 2026-12-06).

## GOTCHA

- **Date inputs in AngularJS hold Date objects**, so a child's date of
  birth arrives as a midnight-UTC timestamp; `AfformSigning` trims it to
  the day. The signer's date of birth is FormBuilder's own field.
- **`Waiver.sign` matches the signer by the site's unsupervised dedupe
  rule** (usually email). Someone typing another person's email attaches
  the signature to that contact. The record keeps what was typed, and the
  IP address and browser if the waiver says so. The FormBuilder form
  matches the same way, through its `contact-dedupe`.
- **The waiver's name comes from the address**, `#?name=` or `?name=`,
  unless an element names it. Both are read, so old `?name=` links work.
- **CSS and JS load through `extensionsURL`** (the copy page's stylesheet).
  A site whose extensions directory isn't web-served there gets an
  unstyled copy. That is the site's setup to fix: every extension with
  assets needs it.
- `Waiver.signatures` returns at most `limit` rows (200 by default).

## DECISION

- **Signing is FormBuilder elements, not a page of our own** (Fabian,
  2026-12-06). The first signing page was a Smarty page with its own JS.
  As elements, the signer is a normal FormBuilder contact with its
  duplicate matching, the form can carry core's reCAPTCHA, and a waiver
  can sit inside another form. Two elements rather than one so the
  contact fields can sit between the text and the signature.

## VERIFY

    CIVICRM_UF=UnitTests vendor/bin/phpunit -c phpunit.headless.xml.dist

`SignTest` signs through the API and is refused for each rule, opens the
copy by its link, edits a record and sees it reported as changed, and
checks old signatures still verify after new wording takes over.
`FormSignTest` signs through the form, and checks a refused form leaves no
contact. Each test runs in a transaction rolled back after it, which
needs CiviCRM's PHPUnit listener, so PHPUnit 9.

## SEE ALSO

- [arch-records.md](arch-records.md) - what `Signing::record` writes and
  the rules that make its hashes permanent; `Waiver.text`'s numbering must
  match `Rules::clauses` or initials land on the wrong clauses.
- [arch-admin.md](arch-admin.md) - owns the `afWaivers` Angular module the
  signing elements live in, alongside the clause input type.

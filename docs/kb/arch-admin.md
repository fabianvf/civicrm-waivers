---
id: arch-admin
type: arch
covers:
  - ang/afformWaiver.aff.html
  - ang/afformWaiverVersion.aff.html
  - ang/afsearchWaivers.aff.html
  - ang/afsearchWaiverVersions.aff.html
  - ang/afsearchWaiverSignatures.aff.html
  - ang/afWaivers.ang.php
  - ang/afWaivers.js
  - ang/afWaivers/*
  - ang/afWaivers/inputType/*
  - afformEntities/*
  - managed/Admin.mgd.php
  - CRM/Waivers/Page/Version.php
  - templates/CRM/Waivers/Page/Version.tpl
see_also:
  - arch-records
---
# Administering waivers

Administer > Waivers (`civicrm/admin/waivers`) lists them. Everything an
admin edits is FormBuilder: a waiver's settings (`ang/afformWaiver`) and a
version's wording (`ang/afformWaiverVersion`), possible because
`afformEntities/` registers both entities. The lists of waivers, versions
and signatures are SearchKit displays in `managed/Admin.mgd.php`, shown by
the `afsearch*` pages. The one page that isn't FormBuilder is
`CRM_Waivers_Page_Version` (`civicrm/admin/waiver/version/view`): a version
read only, and "New version from this".

## INVARIANT

- **Clauses are a FormBuilder input type**, "Waiver clauses"
  (`WaiverClauses`, registered in `waivers.php` on
  `civi.afform.input_types`; the `afWaiverClauses` component in
  `ang/afWaivers/`). It edits the JSON list of `{title, text}` in place:
  add, reorder, remove. The list is saved with the rest of the version in
  one write, so a version published from this form is hashed with its
  clauses already there. Moving clauses into their own entity would split
  that write and break it.
- **The form never gets to change a published version.** The versions list
  links "Edit" only for drafts; published ones open read only, with
  "New version from this", which copies the wording into a new draft
  labelled "<version> draft" and opens it. If someone reaches the form
  with a published id anyway, the BAO refuses the save.
- **The signatures list is for "view waiver signatures"**, which shows every
  waiver's signers. A site that wants people to see only some waivers'
  signers builds that itself with `Waiver.signatures` (the CCC site does,
  per area).

## GOTCHA

- **FormBuilder search filters take their value from the URL's hash**
  (`#?waiver_id=3`). An `EntityRef` filter marked required ignored it and
  showed nothing; a `Select` works, which is why `WaiverVersion.waiver_id`
  has a pseudoconstant (2026-12-06).
- **`afWaivers` holds the signing elements too** (`crmWaiverText`,
  `crmWaiverSign`, and the `crmWaiverState` they share; see arch-signing).
  Its `exports` list is what makes FormBuilder load the module on a form
  that uses an element: a new element must be added there.
- **An input type needs both templates** (`template` and
  `admin_template`, `ang/afWaivers/inputType/`), and the extension needs
  the `ang-php` mixin for `ang/afWaivers.ang.php` to load.
- FormBuilder help text is HTML: `<name>` in it disappears.
- The admin lists are `'update' => 'unmodified'`, so a site's own changes
  to a display survive upgrades, and get no fixes from them either.

## DECISION

- **FormBuilder, not QuickForm** (Fabian, 2026-12-06). The first version
  form was a QuickForm with clauses typed as `## Title` blocks, chosen
  because FormBuilder couldn't edit a JSON list. A custom input type can,
  and keeps every admin form editable in FormBuilder, where CiviCRM is
  going. Rejected: clauses as their own entity, which would have made
  FormBuilder's repeating blocks work but split the publishing write.

## SEE ALSO

- [arch-records.md](arch-records.md) - the lock on published versions this
  form relies on, and why a start date (not a time) publishes.

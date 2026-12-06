---
id: arch-admin
type: arch
covers:
  - CRM/Waivers/Form/Version.php
  - templates/CRM/Waivers/Form/Version.tpl
  - Civi/Waivers/ClauseText.php
  - ang/*
  - afformEntities/Waiver.php
  - managed/Admin.mgd.php
see_also:
  - arch-records
---
# Administering waivers

Administer > Waivers (`civicrm/admin/waivers`) lists them. A waiver's
settings are a FormBuilder form (`ang/afformWaiver`, possible because
`afformEntities/Waiver.php` registers the entity). Versions are written in
a QuickForm, `CRM_Waivers_Form_Version` at `civicrm/admin/waiver/version`.
The lists of waivers, versions and signatures are SearchKit displays in
`managed/Admin.mgd.php`, shown by the `afsearch*` pages.

## INVARIANT

- **Clauses are typed as `## Title` blocks** (`Civi\Waivers\ClauseText`)
  and stored as JSON lists. A JSON textarea would be unusable for whoever
  writes the wording. `ClauseText` refuses text before the first title, a
  title without text and `##` without a title, so nothing typed is silently
  dropped. A line starting `##` inside a clause's text starts a new clause;
  `##` mid-line is fine.
- **The version form never offers what the BAO refuses.** A published
  version opens frozen, with its hashes and "New version from this one"
  (`?from=<id>`), which copies the wording into a new draft.
- **The signatures list is for "view waiver signatures"**, which shows every
  waiver's signers. A site that wants people to see only some waivers'
  signers builds that itself with `Waiver.signatures` (the CCC site does,
  per area).

## GOTCHA

- **FormBuilder search filters take their value from the URL's hash**
  (`#?waiver_id=3`). An `EntityRef` filter marked required ignored it and
  showed nothing; a `Select` works, which is why `WaiverVersion.waiver_id`
  has a pseudoconstant (2026-12-06).
- FormBuilder help text is HTML: `<name>` in it disappears.
- The admin lists are `'update' => 'unmodified'`, so a site's own changes
  to a display survive upgrades, and get no fixes from them either.

## SEE ALSO

- [arch-records.md](arch-records.md) - the lock on published versions this
  form relies on, and why a start date (not a time) publishes.

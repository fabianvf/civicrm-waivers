---
id: arch-records
type: arch
covers:
  - Civi/Waivers/Rules.php
  - schema/*
  - CRM/Waivers/BAO/*
  - CRM/Waivers/DAO/*
  - CRM/Waivers/Upgrader.php
  - managed/Signature.mgd.php
  - waivers.php
  - waivers.civix.php
  - info.xml
see_also:
  - arch-signing
  - arch-admin
---
# What a signature is, and why it can be trusted later

A waiver is a `Waiver` (what is signed, and the rules for signing it) with
`WaiverVersion`s of its wording. A signature is a "Waiver signed" activity
(`waiver_signature`) on the signer, whose custom fields hold the version
signed, the last day it is good for, the children signed for, the signed
record as JSON, and that JSON's SHA-256. Years later, anyone must be able to
show exactly what someone agreed to, and that nothing has changed since.

## FILES

| Path | Role |
|---|---|
| `Civi/Waivers/Rules.php` | The canonical text, its hash, the record's JSON and hash, expiry, ages. Plain PHP |
| `schema/Waiver.entityType.php` | A waiver's settings |
| `schema/WaiverVersion.entityType.php` | Its wording; `starts` empty is a draft |
| `CRM/Waivers/BAO/WaiverVersion.php` | Refuses changes to published versions; records the hashes; `current()` |
| `CRM/Waivers/BAO/Waiver.php` | Validates settings; `today()` in the waiver's time zone |
| `managed/Signature.mgd.php` | The activity type, its custom fields, the email to the signer |
| `CRM/Waivers/Upgrader.php` | A second reconcile on install, for the email |
| `waivers.php` | Permissions and the `{waiver.*}` tokens |

## INVARIANT

- **`Rules` decides what every hash means, forever.** The canonical text
  (heading with version, intro, numbered clauses, guardian clauses after
  the others, agreement, joined by blank lines) and the key-sorted record
  JSON are hashed by every site that has ever published a version or taken
  a signature. Change how either is built and every existing one stops
  verifying. `tests/unit/RulesTest.php` pins hashes computed with
  `shasum`, not by the code; if a change is ever needed it is a new
  `format` in the record, with the old one still readable.
- **A published version never changes.** `CRM_Waivers_BAO_WaiverVersion`
  refuses any edit or delete once `starts` is set, through every API and
  form, and sets `text_hash` and `guardian_text_hash` itself (it drops any
  passed in). The only way around it is SQL.
- **The hashes show changes made through CiviCRM, not by whoever holds the
  database**: nothing secret goes into them, so a record can be edited and
  its hash recomputed. What can't be rewritten is the copy outside the
  database: the signer's email carries the record's hash
  (`{waiver.recordHash}`, in `waivers.php`). Don't describe the hashes as
  more than that (the README did until 2026-12-06).
  `tests/e2e.php` deletes its own published versions with SQL for that
  reason.
- **The version in force is the latest whose `starts` is on or before
  today in the waiver's time zone.** Dates, not times: a version published
  from the command line with "now" was stamped in UTC and the web, in
  America/New_York, didn't see it for five hours (2026-12-06).
- **A signature's activity type is found by name** (`waiver_signature`).
  CiviCRM assigns its value. The one place that needs the value, the
  reminder's `entity_value`, looks it up when the managed file is read.

## GOTCHA

- **The reminder appears on the second reconcile.** On a fresh install the
  activity type doesn't exist yet when `managed/Signature.mgd.php` is first
  read, so the file leaves the reminder out; `CRM_Waivers_Upgrader::postInstall`
  reconciles again to add it. `entity_value:name` doesn't help: the
  reminder's options use values as names.
- **Declare `is_active` on the activity type.** Disabling the extension
  switches it off and enabling it again left it off (2026-12-06). Signing
  still worked, so nothing showed it but `tests/e2e.php`, which now checks.
- **Uninstalling keeps everything** (`'cleanup' => 'never'`): signatures
  are records someone may need in court. Their managed rows stay too, so a
  record deleted by hand isn't recreated until its row is removed.
- The DAO classes and `waivers.civix.php` are civix's. Regenerate with
  civix, don't edit.

## DECISION

- **The record is one JSON blob plus a hash, not a field per value**
  (2026-12-06). The hash has to cover exactly what was stored, and one
  canonical string is the simplest thing to hash and re-check. The fields
  people search on (version, expiry, children) are also separate fields.
- **Text lives once, in the version**, not copied into each signature
  (Fabian, 2026-12-06). The CCC's earlier code froze an HTML copy per
  signature; with versions that can't change, the copy is rebuilt from the
  version and checked against both hashes.
- **Ship no legal text.** Each organisation's wording is its own, with its
  lawyer. A release and an acknowledgment of risk differ only in wording,
  so there is no "mode" setting.

## SEE ALSO

- [arch-signing.md](arch-signing.md) - writes these records (`Waiver.sign`)
  and re-checks both hashes on the copy page; anything added to the record
  must go through its `Rules::recordJson` call.
- [arch-admin.md](arch-admin.md) - publishes versions through the BAO
  lock described here; its form must never offer an edit the BAO refuses.

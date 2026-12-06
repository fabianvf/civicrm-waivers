# waivers

A CiviCRM extension for online waivers: versioned wording that can't
change once published, and signatures kept as activities with a hash of
exactly what was signed. Start with `README.md` for what it does.

## Rules

- **Never change how a hash is computed** (`Civi/Waivers/Rules.php`). Every
  site that has published a version or taken a signature depends on the
  same text giving the same hash. See `docs/kb/arch-records.md`.
- **Never make a published version editable**, by any path. The whole point
  is that a signature points at text nobody can change.
- **Ship no legal text.** No sample wording, no jurisdiction presets: they
  read as advice and would need keeping current. Settings are neutral knobs.
- Every managed record is `'cleanup' => 'never'`. Signatures are records
  someone may need years later.
- Escape everything printed from a signature (`|escape`). Signers type it.
- civix owns `waivers.civix.php`, the DAO classes and the mixins: change
  them with civix, never by hand.
- Pin versions exactly (the composer lock, CI's action and tool versions).

## Tests

    tests/unit.sh             # PHPUnit, no CiviCRM needed
    cv scr tests/e2e.php      # on a site with the extension enabled

Run both before committing a change to signing or records. The end-to-end
script makes and deletes its own test data; never on a site with real
signers.

## Knowledge base

Implementation knowledge, decision rationale and cross-file invariants live in
`docs/kb/` - see `docs/kb/INDEX.md`.

**Read the relevant article BEFORE reading source code or making changes.** It
holds context that is not in the code: which files must change together, which
plausible edit has already broken something, and why the current shape was
chosen.

To find what to read, look the file up rather than grepping:

    kb owners Civi/Waivers/Rules.php

Before committing, run `kb fresh`. If it names articles, re-read every one of
them against the changed files, then run the exact command `kb fresh` told you
to run. Never record an article you did not open.

For long or multi-step work, `kb task start <slug> --goal "..."`, and
`kb task commit "..."` after a dead end or a rejected approach. `kb task context`
gets your place back after compaction. When you finish, `kb task finish` and the
kb-harvest skill.

## Changelog

`CHANGELOG.md`: add a line under Unreleased for any change a site running
this would notice. No tags or releases yet, while it is early.

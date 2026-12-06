# Changelog

What changes for a site running this extension. Nothing is released yet;
everything is under Unreleased until the first tag.

## Unreleased

### Changed

- `Waiver.sign` needs the new permission "sign waivers through the API";
  "sign waivers" now covers only the signing form, so a CAPTCHA on the form
  can't be got round. A site signing through the API must grant it.
- The signing form shows the date of birth and phone only for a waiver
  that asks for them (`crm-waiver-asks`).

### Added

- Waivers and their versions. A version can't change or be deleted once
  published, and the one in force is the latest that has started, by date
  in the waiver's time zone.
- Signing in FormBuilder: elements "Waiver: text and initials" and
  "Waiver: signature", and a form using them at
  `civicrm/waiver?name=<waiver>`. The signer is the form's contact; the
  form can carry FormBuilder's reCAPTCHA.
- `Waiver.text`, `Waiver.sign` and `Waiver.signatures`, for signing forms
  outside FormBuilder.
- Signatures as "Waiver signed" activities holding the signed record and
  its SHA-256; a signed copy at `civicrm/waiver/copy` that checks both
  hashes; an email to the signer with a link to it and the record's hash.
- Admin pages under Administer > Waivers: waivers, versions and
  signatures. Waivers and versions are FormBuilder forms; a "Waiver
  clauses" input type edits a version's clauses.
- Tokens `{waiver.copyUrl}`, `{waiver.goodThrough}` and `{waiver.recordHash}`.
- Retention: a waiver's "keep signatures for" (years), and a daily job
  that deletes signatures past it, counting from the later of expiry and
  the youngest child coming of age.
- Permissions "sign waivers", "view waiver signatures" and "administer
  waivers".

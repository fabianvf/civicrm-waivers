# Waivers for CiviCRM

Online waivers (releases, acknowledgments of risk, consent forms) that
people sign on your site, kept in CiviCRM.

- Each waiver has versions of its wording. A version can't be changed or
  deleted once it is published, so every signature points at exactly the
  text that was signed. New wording is a new version, and you can schedule
  when it takes over.
- Signers initial every clause, give their details, type their name and
  tick "I agree". A parent or guardian can sign for children, with extra
  clauses only they initial.
- Each signature is an activity on the signer's contact. It holds the whole
  signed record and a SHA-256 hash of it, and the version holds a hash of
  its text. The signed copy checks both, so a change made through CiviCRM
  shows.
- The signer is emailed a link to their signed copy and the signature's
  hash. Someone with access to the database could change a record and
  recompute its hash; they can't change the hash in the signer's inbox.
  The email is a scheduled reminder you can reword.
- Signatures can last forever, to the end of the year, to a date each year
  (like the end of a season), or for a period (like a year from signing).

It was written for the [Carolina Climbers Coalition](https://carolinaclimbers.org),
whose landowners need every climber to sign before they climb, and is
meant to be useful to anyone.

**This is not legal advice, and it ships no legal text.** The wording is
yours to write with your lawyer. Whether a waiver like this holds up, and
what it may say, depends on where you are: in many places a release from
liability for negligent injury isn't enforceable at all, and only an
acknowledgment of risk is. The extension is the signing process; the
wording and the settings are yours.

Status: alpha. Used on one site's test install so far.

## Requirements

CiviCRM 6.21 or later, with FormBuilder and SearchKit (both ship with
CiviCRM). PHP 8.1 or later. It only uses CiviCRM's own pages and forms,
so it should work the same on Drupal, WordPress, Joomla or Standalone. Its
tests run on CiviCRM Standalone; the signing form has been used in a
browser on Drupal 11.

## Install

Put this folder in your CiviCRM extensions directory as `waivers` and
enable it:

    cd <extensions directory>
    git clone https://github.com/fabianvf/civicrm-waivers.git waivers
    cv ext:enable waivers

Then give anonymous (and authenticated) users the permission
**Waivers: sign**, so the public can use the signing form.

## Use

**Administer > Waivers** lists your waivers.

1. **New waiver**: its title, a name for its address (the signing page is
   `civicrm/waiver?name=<name>`), and how signing works: the age of
   majority, how many children someone can sign for (0 for none), which
   details to ask, whether to keep the signer's IP address and browser,
   how long a signature lasts, the time zone dates are counted in, and how
   long to keep signatures (see "How long signatures are kept").
2. **Versions > New version**: the heading, an introduction, the clauses
   everyone initials, the clauses only a parent or guardian initials, and
   the agreement above the signature. Add, reorder and remove clauses as
   you go, and save it as a draft as often as you like. It's a FormBuilder
   form, so you can change its layout.
3. **Publish** by giving the version a start date. From then on it can't
   change. On that date it replaces the previous version; signatures made
   under the previous one keep pointing at it. **New version from this**
   starts a draft from a published version's wording.
4. Link people to the **signing page**. Once they sign, it takes them to
   their signed copy, which their email also links to.
5. **Signatures** lists who has signed, with when their signature runs
   out.

### The signing form

The signing page is a FormBuilder form, "Sign a waiver"
(`civicrm/waiver?name=<name>`). It has two waiver elements, with the
signer's contact fields between them:

- **Waiver: text and initials** shows the version in force with a box to
  initial each clause.
- **Waiver: signature** asks the emergency contact, the children signed
  for (with the clauses only a guardian initials), the typed name and
  "I agree".

The signer is the form's contact (Individual1, or whichever the
signature element's `signer` names), so FormBuilder's own duplicate
matching finds them. Their name, email, date of birth and phone are that
contact's fields. The date of birth and phone are wrapped in
`crm-waiver-asks="dob"` and `crm-waiver-asks="phone"`, so they appear only
for a waiver that asks for them. Submitting the form checks everything
again on the server and, if anything is wrong, saves nothing.

Because it is a FormBuilder form, you can copy it and change the layout,
make a form for one waiver (set `waiver="<name>"` on both elements), or put
the elements in another form, like an event registration.

**Spam.** A public form can be abused. Add FormBuilder's reCAPTCHA
element to the form (the reCAPTCHA extension ships with CiviCRM), and
consider an extension that limits requests, such as Firewall. Signing
through the API (`Waiver.sign`) needs its own permission, so a CAPTCHA on
the form can't be got round by calling the API.

Permissions:

- **Waivers: sign**: the signing form. Give it to anonymous users.
- **Waivers: sign through the API**: `Waiver.sign`, for a site with its
  own signing form. It has none of the form's spam protection.
- **Waivers: see who signed**.
- **Waivers: administer** (implied by "administer CiviCRM").

### How long signatures are kept

Forever, unless you set a waiver's **keep signatures for** a number of
years. Then the daily scheduled job "Delete old waiver signatures" deletes
each signature that many years after it runs out (after it was signed, if
it never runs out), or after the youngest child it covers comes of age, if
that is later. A child can usually bring a claim for some time after they
come of age, which is why their signatures are kept longer. The deletion
can't be undone; the signers' contacts stay.

How long you should keep them is a question for your lawyer: long enough
to defend a claim, and no longer than you need, which data protection law
may also require. `cv api3 Job.waiverpurge dry_run=1` shows how many each
waiver would delete today.

### What a signature records

The activity "Waiver signed" on the signer, with:

- the version signed and the last day the signature is good for,
- the children signed for,
- the signed record: the waiver, version and text hash, when it was signed
  (with the UTC offset), what the signer typed (name, email, date of
  birth, phone, emergency contact), each clause's initials, the typed
  signature, and, if the waiver keeps them, the IP address and browser,
- a SHA-256 hash of that record.

The signed copy page checks both hashes again and says if either the text
or the record has changed since signing. That catches changes made
through CiviCRM. It can't catch someone who edits the database and
recomputes the hash, which is why the signer's email carries the hash
too: compare it with the one on the copy.

The signer is matched to an existing contact by your site's unsupervised
dedupe rule, or added as a new one. An existing contact's details are left
as they are; what the signer typed is in the record.

### Email tokens

In messages about a signature: `{waiver.copyUrl}`, a link to the signed
copy (good for 25 years, signed with your site's key: rotating CiviCRM's
JWT key breaks the links already sent), `{waiver.goodThrough}`, and
`{waiver.recordHash}`, the signature's SHA-256.

### API

APIv4 entities `Waiver` and `WaiverVersion`, and these actions, for sites
that draw their own signing form outside FormBuilder and for scripts:

- `Waiver.text`: the version in force, with numbered clauses and the two
  hashes a signature must be made against (with and without the guardian
  clauses).
- `Waiver.sign`: records a signature, or refuses it with a message meant
  for the signer. It checks exactly what the signing form does, and
  matches the signer by your site's unsupervised dedupe rule.
- `Waiver.signatures`: who has signed, newest first.
- `Waiver.purge`: deletes what "keep signatures for" no longer keeps
  (`dryRun` to count).

## Development

Two PHPUnit suites (PHPUnit 9, which CiviCRM's test harness needs):

- **Unit tests**, `tests/unit/`: the hashing, expiry and retention rules,
  in plain PHP. `composer install && vendor/bin/phpunit`, or
  `tests/unit.sh` for a throwaway PHP container.
- **Headless tests**, `tests/phpunit/`: CiviCRM's standard extension tests.
  They install the extension on a scratch database the harness builds
  itself, and roll each test back. Signing through the API and through
  the FormBuilder form, every refusal, published versions refusing
  changes, the signed copy and its hashes, retention, and what installing
  sets up. They need a CiviCRM site with `cv`, and cv's `TEST_DB_DSN`
  pointing at an empty database (`cv vars:fill`, then edit it):

      CIVICRM_UF=UnitTests vendor/bin/phpunit -c phpunit.headless.xml.dist

  CI runs them on CiviCRM Standalone (`.github/workflows/test.yml`).

`AGENTS.md` and `docs/kb/` hold how it works and why.

## License

AGPL-3.0, like CiviCRM.

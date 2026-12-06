<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\Waiver;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Waivers\Rules;
use Civi\Waivers\Signing;
use CRM_Waivers_ExtensionUtil as E;

/**
 * Records a signature against the version in force.
 *
 * The hash must be that version's, so a signature is never made against
 * wording the signer didn't see. Every clause needs initials (the guardian
 * clauses too, when signing for children); the signer must be of age and
 * each child not; the typed signature must be the signer's name. The
 * signer is matched to a contact by the site's unsupervised dedupe rule,
 * or added.
 *
 * The signature is a "Waiver signed" activity holding the signed record as
 * JSON and that JSON's hash; its reminder emails the signer a link to
 * their copy. Returns the activity id, that link, and the last day the
 * signature is good for.
 *
 * @method $this setName(string $name)
 * @method $this setHash(string $hash)
 * @method $this setInitials(array $initials)
 * @method $this setSigner(array $signer)
 * @method $this setChildren(array $children)
 * @method $this setSignature(string $signature)
 * @method $this setAgree(bool $agree)
 */
class Sign extends AbstractAction {

  /**
   * The waiver's name.
   * @var string
   * @required
   */
  protected $name;

  /**
   * The hash of the text the signer saw: `hash` or `guardian_hash` from
   * Waiver.text.
   * @var string
   * @required
   */
  protected $hash;

  /**
   * Initials by clause number.
   * @var array
   */
  protected $initials = [];

  /**
   * name and email; dob (YYYY-MM-DD) if the waiver asks it, otherwise
   * of_age (TRUE); phone; emergency_name and emergency_phone.
   * @var array
   * @required
   */
  protected $signer;

  /**
   * Each child's name and dob (YYYY-MM-DD).
   * @var array
   */
  protected $children = [];

  /**
   * The signer's typed name.
   * @var string
   * @required
   */
  protected $signature;

  /**
   * @var bool
   */
  protected $agree = FALSE;

  public function _run(Result $result) {
    $w = Signing::waiver($this->name);
    $v = $w ? \CRM_Waivers_BAO_WaiverVersion::current((int) $w['id']) : NULL;
    Signing::check($v, E::ts('This waiver is not open for signing.'));
    $kids = array_values(array_filter(array_map(fn($k) => array_map(fn($x) => trim((string) $x), (array) $k), $this->children), fn($k) => ($k['name'] ?? '') !== ''));
    $withGuardian = (bool) $kids;
    Signing::check(hash_equals((string) $v[$withGuardian ? 'guardian_text_hash' : 'text_hash'], $this->hash),
      E::ts('The waiver changed while you were reading it. Reload the page and sign again.'));

    $today = \CRM_Waivers_BAO_Waiver::today($w);
    $adult = (int) $w['adult_age'];
    $s = array_map(fn($x) => is_bool($x) ? $x : trim((string) $x), $this->signer);
    Signing::check(($s['name'] ?? '') !== '' && filter_var($s['email'] ?? '', FILTER_VALIDATE_EMAIL), E::ts('Enter your name and email.'));
    if ($w['ask_dob']) {
      Signing::check(Rules::validDate($s['dob'] ?? '') && Rules::ageOn($s['dob'], $today) >= $adult,
        E::ts('You must be %1 or older to sign. A parent or guardian signs for anyone younger.', [1 => $adult]));
    }
    else {
      Signing::check(!empty($s['of_age']), E::ts('Confirm that you are %1 or older.', [1 => $adult]));
    }
    if ($w['ask_phone']) {
      Signing::check(($s['phone'] ?? '') !== '', E::ts('Enter your phone number.'));
    }
    if ($w['ask_emergency']) {
      Signing::check(($s['emergency_name'] ?? '') !== '' && ($s['emergency_phone'] ?? '') !== '', E::ts('Add an emergency contact.'));
    }
    Signing::check(count($kids) <= (int) $w['max_children'], $w['max_children']
      ? E::ts('You can sign for up to %1 children at once.', [1 => $w['max_children']])
      : E::ts('This waiver cannot be signed for children.'));
    foreach ($kids as $k) {
      Signing::check(Rules::validDate($k['dob'] ?? '') && Rules::ageOn($k['dob'], $today) < $adult,
        E::ts("Check %1's date of birth: children must be under %2.", [1 => $k['name'], 2 => $adult]));
    }
    $initials = [];
    foreach (Rules::clauses($v, $withGuardian) as $n => $c) {
      $initials[$n] = trim((string) ($this->initials[$n] ?? ''));
      Signing::check($initials[$n] !== '', E::ts('Initial "%1".', [1 => $c['title']]));
    }
    Signing::check(mb_strtolower(preg_replace('/\s+/', ' ', trim($this->signature))) === mb_strtolower(preg_replace('/\s+/', ' ', $s['name'])),
      E::ts('Type your full name, as above, to sign.'));
    Signing::check($this->agree, E::ts('Tick the box to agree.'));

    $tz = $w['timezone'] ?: \CRM_Core_Config::singleton()->userSystem->getTimeZoneString();
    $record = [
      'format' => 1,
      'waiver' => $w['name'],
      'version_id' => (int) $v['id'],
      'version' => $v['version'],
      'text_hash' => $this->hash,
      'signed_at' => (new \DateTimeImmutable('@' . \CRM_Utils_Time::time()))->setTimezone(new \DateTimeZone($tz))->format(DATE_ATOM),
      'signer' => array_intersect_key($s, array_flip(['name', 'email', 'dob', 'of_age', 'phone', 'emergency_name', 'emergency_phone'])),
      'children' => $kids,
      'initials' => $initials,
      'signature' => trim($this->signature),
      'agreed' => TRUE,
    ];
    if ($w['record_ip']) {
      $record['ip'] = \CRM_Utils_System::ipAddress();
      $record['user_agent'] = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    }
    $json = Rules::recordJson($record);
    $expires = Rules::expiresOn($w['expires'], $today);
    $cid = $this->contact($s);
    $activity = \Civi\Api4\Activity::create(FALSE)->setValues([
      'activity_type_id:name' => 'waiver_signature',
      'status_id:name' => 'Completed',
      'subject' => $w['title'],
      'source_contact_id' => $cid,
      'target_contact_id' => [$cid],
      'waiver_signature.version' => $v['id'],
      'waiver_signature.expires' => $expires,
      'waiver_signature.children' => implode("\n", array_map(fn($k) => "{$k['name']} ({$k['dob']})", $kids)),
      'waiver_signature.record' => $json,
      'waiver_signature.record_hash' => Rules::recordHash($json),
    ])->execute()->single();
    $result[] = ['id' => $activity['id'], 'copy_url' => \CRM_Waivers_Page_Copy::url((int) $activity['id']), 'expires' => $expires];
  }

  /**
   * The signer's contact: the match by the site's unsupervised dedupe rule,
   * or someone new. Details on an existing contact are left as they are;
   * what the signer typed is in the signed record.
   */
  private function contact(array $s): int {
    $parts = preg_split('/\s+/', $s['name']);
    $last = count($parts) > 1 ? array_pop($parts) : '';
    $values = ['first_name' => implode(' ', $parts), 'last_name' => $last, 'email_primary.email' => $s['email']];
    $match = \Civi\Api4\Contact::getDuplicates(FALSE)
      ->setDedupeRule('Individual.Unsupervised')
      ->setValues($values)
      ->execute()->first();
    if ($match) {
      return (int) $match['id'];
    }
    return (int) \Civi\Api4\Contact::create(FALSE)->setValues($values + array_filter([
      'contact_type' => 'Individual',
      'birth_date' => $s['dob'] ?? NULL,
      'phone_primary.phone' => $s['phone'] ?? NULL,
      'source' => E::ts('Waiver: %1', [1 => $this->name]),
    ]))->execute()->first()['id'];
  }

}

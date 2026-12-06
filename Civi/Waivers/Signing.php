<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use CRM_Waivers_ExtensionUtil as E;

/**
 * Signing a waiver, whichever way it comes in: the Waiver.sign API action,
 * or a FormBuilder form with the waiver elements (AfformSigning). check()
 * holds every rule and refuses with a message for the signer; record()
 * makes the "Waiver signed" activity for a contact.
 */
final class Signing {

  /**
   * An enabled waiver by name, or NULL.
   */
  public static function waiver(string $name): ?array {
    return \Civi\Api4\Waiver::get(FALSE)
      ->addWhere('name', '=', $name)
      ->addWhere('is_active', '=', TRUE)
      ->execute()->first();
  }

  /**
   * Checks a signature against the waiver's version in force, and returns
   * what record() needs.
   *
   * @param string $name
   *   The waiver's name.
   * @param array $in
   *   hash; initials (by clause number); signer: name, email, dob or
   *   of_age, phone, emergency_name, emergency_phone; children (name, dob);
   *   signature; agree.
   *
   * @throws \CRM_Core_Exception
   *   With a message meant for the signer.
   */
  public static function check(string $name, array $in): array {
    $w = self::waiver($name);
    $v = $w ? \CRM_Waivers_BAO_WaiverVersion::current($w) : NULL;
    self::refuseUnless($v, E::ts('This waiver is not open for signing.'));
    $kids = array_values(array_filter(array_map(fn($k) => array_map(fn($x) => trim((string) $x), (array) $k), (array) ($in['children'] ?? [])), fn($k) => ($k['name'] ?? '') !== ''));
    $withGuardian = (bool) $kids;
    self::refuseUnless(hash_equals((string) $v[$withGuardian ? 'guardian_text_hash' : 'text_hash'], (string) ($in['hash'] ?? '')),
      E::ts('The waiver changed while you were reading it. Reload the page and sign again.'));

    $today = \CRM_Waivers_BAO_Waiver::today($w);
    $adult = (int) $w['adult_age'];
    $s = array_map(fn($x) => is_bool($x) ? $x : trim((string) $x), (array) ($in['signer'] ?? []));
    self::refuseUnless(($s['name'] ?? '') !== '' && filter_var($s['email'] ?? '', FILTER_VALIDATE_EMAIL), E::ts('Enter your name and email.'));
    if ($w['ask_dob']) {
      self::refuseUnless(Rules::validDate($s['dob'] ?? '') && Rules::ageOn($s['dob'], $today) >= $adult,
        E::ts('You must be %1 or older to sign. A parent or guardian signs for anyone younger.', [1 => $adult]));
    }
    else {
      self::refuseUnless(!empty($s['of_age']), E::ts('Confirm that you are %1 or older.', [1 => $adult]));
    }
    if ($w['ask_phone']) {
      self::refuseUnless(($s['phone'] ?? '') !== '', E::ts('Enter your phone number.'));
    }
    if ($w['ask_emergency']) {
      self::refuseUnless(($s['emergency_name'] ?? '') !== '' && ($s['emergency_phone'] ?? '') !== '', E::ts('Add an emergency contact.'));
    }
    self::refuseUnless(count($kids) <= (int) $w['max_children'], $w['max_children']
      ? E::ts('You can sign for up to %1 children at once.', [1 => $w['max_children']])
      : E::ts('This waiver cannot be signed for children.'));
    foreach ($kids as $k) {
      self::refuseUnless(Rules::validDate($k['dob'] ?? '') && Rules::ageOn($k['dob'], $today) < $adult,
        E::ts("Check %1's date of birth: children must be under %2.", [1 => $k['name'], 2 => $adult]));
    }
    $initials = [];
    foreach (Rules::clauses($v, $withGuardian) as $n => $c) {
      $initials[$n] = trim((string) ($in['initials'][$n] ?? ''));
      self::refuseUnless($initials[$n] !== '', E::ts('Initial "%1".', [1 => $c['title']]));
    }
    $signature = trim((string) ($in['signature'] ?? ''));
    self::refuseUnless(mb_strtolower(preg_replace('/\s+/', ' ', $signature)) === mb_strtolower(preg_replace('/\s+/', ' ', $s['name'])),
      E::ts('Type your full name, as above, to sign.'));
    self::refuseUnless(!empty($in['agree']), E::ts('Tick the box to agree.'));

    return [
      'waiver' => $w,
      'version' => $v,
      'today' => $today,
      'signer' => array_intersect_key($s, array_flip(['name', 'email', 'dob', 'of_age', 'phone', 'emergency_name', 'emergency_phone'])),
      'children' => $kids,
      'initials' => $initials,
      'signature' => $signature,
      'hash' => (string) $in['hash'],
    ];
  }

  /**
   * Records a checked signature for a contact: the "Waiver signed"
   * activity with the signed record and its hash. Returns the activity id,
   * the link to the signed copy, and the last day it is good for.
   */
  public static function record(array $checked, int $contactId): array {
    $w = $checked['waiver'];
    $v = $checked['version'];
    $tz = $w['timezone'] ?: \CRM_Core_Config::singleton()->userSystem->getTimeZoneString();
    $record = [
      'format' => 1,
      'waiver' => $w['name'],
      'version_id' => (int) $v['id'],
      'version' => $v['version'],
      'text_hash' => $checked['hash'],
      'signed_at' => (new \DateTimeImmutable('@' . \CRM_Utils_Time::time()))->setTimezone(new \DateTimeZone($tz))->format(DATE_ATOM),
      'signer' => $checked['signer'],
      'children' => $checked['children'],
      'initials' => $checked['initials'],
      'signature' => $checked['signature'],
      'agreed' => TRUE,
    ];
    if ($w['record_ip']) {
      $record['ip'] = \CRM_Utils_System::ipAddress();
      $record['user_agent'] = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    }
    $json = Rules::recordJson($record);
    $expires = Rules::expiresOn($w['expires'], $checked['today']);
    $activity = \Civi\Api4\Activity::create(FALSE)->setValues([
      'activity_type_id:name' => 'waiver_signature',
      'status_id:name' => 'Completed',
      'subject' => $w['title'],
      'source_contact_id' => $contactId,
      'target_contact_id' => [$contactId],
      'waiver_signature.version' => $v['id'],
      'waiver_signature.expires' => $expires,
      'waiver_signature.children' => implode("\n", array_map(fn($k) => "{$k['name']} ({$k['dob']})", $checked['children'])),
      'waiver_signature.record' => $json,
      'waiver_signature.record_hash' => Rules::recordHash($json),
    ])->execute()->single();
    return ['id' => $activity['id'], 'copy_url' => \CRM_Waivers_Page_Copy::url((int) $activity['id']), 'expires' => $expires];
  }

  /**
   * Refuses with a message meant for the signer. show_detailed_error lets
   * it through CiviCRM's API to a signer without "view debug output", who
   * would otherwise see only "Unknown error".
   */
  public static function refuseUnless($ok, string $message): void {
    if (!$ok) {
      throw new \CRM_Core_Exception($message, 0, ['show_detailed_error' => TRUE]);
    }
  }

}

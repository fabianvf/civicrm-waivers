<?php
/**
 * End-to-end check against a real CiviCRM with the extension enabled. It
 * makes its own waiver and people (all named "Waivers E2E ..."), signs,
 * checks what is refused and what is kept, and deletes what it made.
 *
 *   cv scr tests/e2e.php
 *
 * Prints one line per check and ends with "ok", or stops at the first
 * failure. Never run it on a site with real signers: it deletes contacts
 * whose email ends in @waivers-e2e.invalid.
 */

use Civi\Api4\Waiver;
use Civi\Api4\WaiverVersion;
use Civi\Waivers\Rules;

$failures = 0;
$check = function (bool $ok, string $what) use (&$failures) {
  echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
  $failures += $ok ? 0 : 1;
};
$refused = function (callable $fn, string $message, string $what) use ($check) {
  try {
    $fn();
    $check(FALSE, "$what (was accepted)");
  }
  catch (\CRM_Core_Exception $e) {
    $check(str_contains($e->getMessage(), $message), "$what: " . $e->getMessage());
  }
};
$cleanup = function () {
  $ids = \Civi\Api4\Email::get(FALSE)->addSelect('contact_id')->addWhere('email', 'LIKE', '%@waivers-e2e.invalid')->execute()->column('contact_id');
  if ($ids) {
    \Civi\Api4\Contact::delete(FALSE)->addWhere('id', 'IN', $ids)->setUseTrash(FALSE)->execute();
  }
  $w = Waiver::get(FALSE)->addWhere('name', '=', 'waivers-e2e')->execute()->first();
  if ($w) {
    // Published versions refuse deletion through the API, by design.
    CRM_Core_DAO::executeQuery('DELETE FROM civicrm_waiver_version WHERE waiver_id = %1', [1 => [$w['id'], 'Integer']]);
    Waiver::delete(FALSE)->addWhere('id', '=', $w['id'])->execute();
  }
};
$cleanup();

$w = Waiver::create(FALSE)->setValues([
  'name' => 'waivers-e2e', 'title' => 'Waivers E2E crag', 'expires' => '03-31',
  'timezone' => 'America/New_York', 'max_children' => 2,
])->execute()->single();
$text = [
  'waiver_id' => $w['id'], 'version' => '1', 'title' => 'E2E crag release', 'intro' => 'For testing.',
  'clauses' => [['title' => 'Risk', 'text' => 'Climbing is dangerous.'], ['title' => 'Release', 'text' => 'I release them.']],
  'guardian_clauses' => [['title' => 'Children', 'text' => 'I sign for my children.']],
  'agreement' => 'Typing my name is my signature.',
];
$draft = WaiverVersion::create(FALSE)->setValues($text)->execute()->single();
$check(Waiver::text(FALSE)->setName('waivers-e2e')->execute()->count() === 0, 'a waiver with only a draft has nothing to sign');

WaiverVersion::update(FALSE)->addWhere('id', '=', $draft['id'])->addValue('starts', CRM_Waivers_BAO_Waiver::today($w))->execute();
$t = Waiver::text(FALSE)->setName('waivers-e2e')->execute()->single();
$check($t['hash'] === Rules::hash($text, FALSE) && $t['guardian_hash'] === Rules::hash($text, TRUE), 'publishing records the text hashes');
$check(array_column($t['guardian_clauses'], 'number') === [3], 'guardian clauses are numbered after the others');
$refused(fn() => WaiverVersion::update(FALSE)->addWhere('id', '=', $draft['id'])->addValue('intro', 'Changed')->execute(), 'cannot be changed', 'a published version');
$refused(fn() => WaiverVersion::delete(FALSE)->addWhere('id', '=', $draft['id'])->execute(), 'cannot be changed', 'deleting a published version');

$adultDob = (new DateTime('-30 years'))->format('Y-m-d');
$kidDob = (new DateTime('-8 years'))->format('Y-m-d');
$sign = fn(array $o = []) => Waiver::sign(FALSE)->setName('waivers-e2e')
  ->setHash($o['hash'] ?? $t['hash'])
  ->setInitials($o['initials'] ?? [1 => 'AB', 2 => 'AB'])
  ->setSigner(($o['signer'] ?? []) + ['name' => 'Waivers E2E Signer', 'email' => 'signer@waivers-e2e.invalid', 'dob' => $adultDob,
    'phone' => '555-0100', 'emergency_name' => 'Someone', 'emergency_phone' => '555-0101'])
  ->setChildren($o['children'] ?? [])
  ->setSignature($o['signature'] ?? 'Waivers E2E Signer')
  ->setAgree($o['agree'] ?? TRUE)
  ->execute()->single();

$refused(fn() => $sign(['hash' => str_repeat('0', 64)]), 'changed while you were reading', 'a signature against other text');
$refused(fn() => $sign(['initials' => [1 => 'AB']]), 'Initial "Release"', 'a missing initial');
$refused(fn() => $sign(['signer' => ['dob' => $kidDob]]), 'or older to sign', 'a child signing');
$refused(fn() => $sign(['signature' => 'Someone Else']), 'Type your full name', 'a signature that is not the name');
$refused(fn() => $sign(['agree' => FALSE]), 'Tick the box', 'not agreeing');
$refused(fn() => $sign(['children' => [['name' => 'Kid', 'dob' => $kidDob]]]), 'changed while you were reading', 'signing for children against the text without their clauses');
$refused(fn() => $sign(['hash' => $t['guardian_hash'], 'children' => [['name' => 'Kid', 'dob' => $kidDob]]]), 'Initial "Children"', 'signing for children without initialling their clause');
$refused(fn() => $sign(['hash' => $t['guardian_hash'], 'initials' => [1 => 'A', 2 => 'A', 3 => 'A'], 'children' => [['name' => 'Kid', 'dob' => $adultDob]]]), "Check Kid's date of birth", 'an adult signed for as a child');
$refused(fn() => $sign(['hash' => $t['guardian_hash'], 'initials' => [1 => 'A', 2 => 'A', 3 => 'A'], 'children' => array_fill(0, 3, ['name' => 'Kid', 'dob' => $kidDob])]), 'up to 2 children', 'too many children');

$s = $sign(['hash' => $t['guardian_hash'], 'initials' => [1 => 'AB', 2 => 'AB', 3 => 'AB'],
  'children' => [['name' => 'Waivers E2E Kid', 'dob' => $kidDob], ['name' => '', 'dob' => '']]]);
$today = CRM_Waivers_BAO_Waiver::today($w);
$check($s['expires'] === Rules::expiresOn('03-31', $today), "a signature lasts to the next March 31 ({$s['expires']})");

$copy = CRM_Waivers_Page_Copy::load((int) $s['id']);
$check($copy['record_intact'] && $copy['text_intact'], 'the signed copy verifies');
// The record is stored with its keys sorted (Rules::recordJson).
$check($copy['record']['children'] === [['dob' => $kidDob, 'name' => 'Waivers E2E Kid']], 'blank child rows are dropped');
$check(array_keys($copy['clauses']) === [1, 2, 3] && $copy['record']['initials'] === ['1' => 'AB', '2' => 'AB', '3' => 'AB'], 'the copy shows every clause with its initials');
$check(CRM_Waivers_Page_Copy::signature(parse_url(CRM_Waivers_Page_Copy::url((int) $s['id']), PHP_URL_QUERY) ? explode('=', parse_url(CRM_Waivers_Page_Copy::url((int) $s['id']), PHP_URL_QUERY), 2)[1] : '') !== NULL, 'the copy link opens the copy');
$check(CRM_Waivers_Page_Copy::signature('not-a-token') === NULL, 'a made-up link opens nothing');

$again = $sign();
$a = \Civi\Api4\Activity::get(FALSE)->addSelect('target_contact_id')->addWhere('id', 'IN', [$s['id'], $again['id']])->execute()->column('target_contact_id');
$check($a[0] === $a[1], 'signing again with the same email finds the same contact');

// The FormBuilder form: the signer is its Individual1, the rest is "extra".
$formSign = fn(array $waiver) => \Civi\Api4\Afform::submit(FALSE)->setName('afformWaiverSign')->setValues([
  'Individual1' => [['fields' => ['first_name' => 'Waivers E2E', 'last_name' => 'Former', 'birth_date' => $adultDob],
    'joins' => ['Email' => [['email' => 'former@waivers-e2e.invalid']], 'Phone' => [['phone' => '555-0102']]]]],
  'extra' => ['waiver' => $waiver + ['name' => 'waivers-e2e', 'hash' => $t['hash'], 'initials' => [1 => 'WF', 2 => 'WF'],
    'emergency_name' => 'Someone', 'emergency_phone' => '555-0103', 'signature' => 'Waivers E2E Former', 'agree' => TRUE]],
])->execute()->first();
$formerContacts = fn() => \Civi\Api4\Email::get(FALSE)->addWhere('email', '=', 'former@waivers-e2e.invalid')->execute()->count();
$refused(fn() => $formSign(['agree' => FALSE]), 'Tick the box', 'the form refuses a signature it would refuse through the API');
$check($formerContacts() === 0, 'a refused form leaves no contact behind');
$response = $formSign([]);
$formerId = \Civi\Api4\Email::get(FALSE)->addSelect('contact_id')->addWhere('email', '=', 'former@waivers-e2e.invalid')->execute()->first()['contact_id'] ?? 0;
$formerSigned = \Civi\Api4\Activity::get(FALSE)->addWhere('activity_type_id:name', '=', 'waiver_signature')
  ->addWhere('target_contact_id', 'CONTAINS', $formerId)->execute()->count();
$check($formerSigned === 1 && str_contains($response['redirect'] ?? '', 'civicrm/waiver/copy'), 'the form signs for the contact it saved, and sends them to their copy');

$list = Waiver::signatures(FALSE)->setName('waivers-e2e')->execute();
$check($list->count() === 3 && $list[0]['name'] === 'Waivers E2E Former' && $list[1]['id'] === $again['id'] && $list[2]['children'] === 1 && $list[0]['current'],
  'signatures lists all three, newest first');

$msg = CRM_Core_TokenSmarty::render(['text' => '{waiver.copyUrl}|{waiver.goodThrough}|{waiver.recordHash}'], ['activityId' => $s['id']]);
$check(str_contains($msg['text'], 'civicrm/waiver/copy') && str_contains($msg['text'], 'It is good through')
  && str_ends_with($msg['text'], '|' . $copy['record_hash']), 'the email tokens render, the hash the same as the copy\'s');

$record = \Civi\Api4\Activity::get(FALSE)->addSelect('waiver_signature.record')->addWhere('id', '=', $s['id'])->execute()->single()['waiver_signature.record'];
\Civi\Api4\Activity::update(FALSE)->addWhere('id', '=', $s['id'])->addValue('waiver_signature.record', str_replace('"AB"', '"XY"', $record))->execute();
$check(!CRM_Waivers_Page_Copy::load((int) $s['id'])['record_intact'], 'an edited signature shows as changed');

$tomorrow = (new DateTime(CRM_Waivers_BAO_Waiver::today($w)))->modify('+1 day')->format('Y-m-d');
WaiverVersion::create(FALSE)->setValues(['version' => 'later', 'starts' => $tomorrow] + $text)->execute();
$check(Waiver::text(FALSE)->setName('waivers-e2e')->execute()->single()['version'] === '1', 'a version starting tomorrow does not take over today');
$v2 = WaiverVersion::create(FALSE)->setValues(['version' => '2', 'intro' => 'New wording.', 'starts' => CRM_Waivers_BAO_Waiver::today($w)] + $text)->execute()->single();
$check(Waiver::text(FALSE)->setName('waivers-e2e')->execute()->single()['version'] === '2', 'a newer version takes over');
$refused(fn() => $sign(), 'changed while you were reading', 'a signature against the old version');
$check(CRM_Waivers_Page_Copy::load((int) $again['id'])['text_intact'], 'old signatures still verify against their own version');

// Retention. Both signatures ran out three years ago; $s covers an
// 8-year-old, who comes of age in 10 years, and $again covers nobody.
$purged = fn(bool $dry) => Waiver::purge(FALSE)->setDryRun($dry)->execute()->indexBy('waiver')['waivers-e2e']['deleted'] ?? NULL;
$check($purged(TRUE) === NULL, 'without "keep signatures for", nothing is a candidate');
$longAgo = (new DateTime(CRM_Waivers_BAO_Waiver::today($w)))->modify('-3 years')->format('Y-m-d');
\Civi\Api4\Activity::update(FALSE)->addWhere('id', 'IN', [$s['id'], $again['id']])->addValue('waiver_signature.expires', $longAgo)->execute();
Waiver::update(FALSE)->addWhere('id', '=', $w['id'])->addValue('keep_years', 2)->execute();
$check($purged(TRUE) === 1 && \Civi\Api4\Activity::get(FALSE)->addWhere('id', '=', $again['id'])->execute()->count() === 1, 'a dry run counts one and deletes nothing');
$check($purged(FALSE) === 1, 'purge deletes the one past its time');
$left = \Civi\Api4\Activity::get(FALSE)->addWhere('id', 'IN', [$s['id'], $again['id']])->execute()->column('id');
$check($left === [$s['id']], 'the signature covering a child stays until the child has come of age');
$job = civicrm_api3('Job', 'waiverpurge', ['dry_run' => 1]);
$check(!$job['is_error'], 'the scheduled job runs');

$cleanup();
echo $failures ? "$failures failed\n" : "ok\n";
exit($failures ? 1 : 0);

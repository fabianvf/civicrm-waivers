<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Activity;
use Civi\Api4\Waiver;

/**
 * Signing through Waiver.sign: every refusal, and what a signature keeps.
 *
 * @group headless
 */
final class SignTest extends HeadlessTestCase {

  public function refusals(): array {
    return [
      'other text' => [['hash' => str_repeat('0', 64)], 'changed while you were reading'],
      'a missing initial' => [['initials' => [2 => '']], 'Initial "Release"'],
      'a child signing' => [['signer' => ['dob' => 'CHILD']], 'or older to sign'],
      'no date of birth' => [['signer' => ['dob' => '']], 'or older to sign'],
      'no email' => [['signer' => ['email' => 'not-an-email']], 'name and email'],
      'no phone' => [['signer' => ['phone' => '']], 'phone number'],
      'no emergency contact' => [['signer' => ['emergency_phone' => '']], 'emergency contact'],
      'another name typed' => [['signature' => 'Someone Else'], 'Type your full name'],
      'not agreeing' => [['agree' => FALSE], 'Tick the box'],
    ];
  }

  /**
   * @dataProvider refusals
   */
  public function testRefusals(array $changes, string $message): void {
    if (($changes['signer']['dob'] ?? NULL) === 'CHILD') {
      $changes['signer']['dob'] = $this->dob(8);
    }
    $this->assertRefused(fn() => $this->sign($changes), $message);
  }

  public function testChildrenNeedTheirOwnTextAndInitials(): void {
    $kid = ['name' => 'Kid Signer', 'dob' => $this->dob(8)];
    $plain = Waiver::text(FALSE)->setName('test-crag')->execute()->single()['hash'];
    $this->assertRefused(fn() => $this->sign(['children' => [$kid], 'hash' => $plain]), 'changed while you were reading');
    $this->assertRefused(fn() => $this->sign(['children' => [$kid], 'initials' => [3 => '']]), 'Initial "Children"');
    $this->assertRefused(fn() => $this->sign(['children' => [['name' => 'Big Kid', 'dob' => $this->dob(30)]]]), "Check Big Kid's date of birth");
    $this->assertRefused(fn() => $this->sign(['children' => array_fill(0, 3, $kid)]), 'up to 2 children');
  }

  public function testASignatureKeepsWhatWasSigned(): void {
    $kid = ['name' => 'Kid Signer', 'dob' => $this->dob(8)];
    $s = $this->sign(['children' => [$kid, ['name' => '', 'dob' => '']]]);
    $this->assertSame(Rules::expiresOn('03-31', $this->day()), $s['expires']);

    $copy = \CRM_Waivers_Page_Copy::load((int) $s['id']);
    $this->assertTrue($copy['record_intact']);
    $this->assertTrue($copy['text_intact']);
    // Blank child rows are dropped; the record's keys are sorted.
    $this->assertSame([['dob' => $kid['dob'], 'name' => 'Kid Signer']], $copy['record']['children']);
    $this->assertSame(['1' => 'AB', '2' => 'AB', '3' => 'AB'], $copy['record']['initials']);
    $this->assertSame([1, 2, 3], array_keys($copy['clauses']));
  }

  public function testTheCopyOpensOnlyByItsLink(): void {
    $s = $this->sign();
    parse_str((string) parse_url($s['copy_url'], PHP_URL_QUERY), $query);
    $this->assertNotNull(\CRM_Waivers_Page_Copy::signature($query['t']));
    $this->assertNull(\CRM_Waivers_Page_Copy::signature('not-a-token'));
  }

  public function testAnEditedRecordShowsAsChanged(): void {
    $s = $this->sign();
    $record = Activity::get(FALSE)->addSelect('waiver_signature.record')->addWhere('id', '=', $s['id'])->execute()->single()['waiver_signature.record'];
    Activity::update(FALSE)->addWhere('id', '=', $s['id'])->addValue('waiver_signature.record', str_replace('"AB"', '"XY"', $record))->execute();
    $this->assertFalse(\CRM_Waivers_Page_Copy::load((int) $s['id'])['record_intact']);
  }

  public function testSigningAgainFindsTheSameContact(): void {
    $ids = [$this->sign()['id'], $this->sign()['id']];
    $targets = Activity::get(FALSE)->addSelect('target_contact_id')->addWhere('id', 'IN', $ids)->execute()->column('target_contact_id');
    $this->assertSame($targets[0], $targets[1]);
  }

  public function testOldSignaturesVerifyAfterNewWordingTakesOver(): void {
    $s = $this->sign();
    $this->publish(['version' => '2', 'intro' => 'New wording.'] + self::TEXT);
    $this->assertRefused(fn() => $this->sign(['hash' => $this->version['text_hash']]), 'changed while you were reading');
    $this->assertTrue(\CRM_Waivers_Page_Copy::load((int) $s['id'])['text_intact']);
  }

  public function testSignaturesListsNewestFirst(): void {
    $first = $this->sign(['children' => [['name' => 'Kid Signer', 'dob' => $this->dob(8)]]]);
    $second = $this->sign(['signer' => ['name' => 'Bea Signer', 'email' => 'bea@example.org'], 'signature' => 'Bea Signer']);
    $list = Waiver::signatures(FALSE)->setName('test-crag')->execute();
    $this->assertSame([$second['id'], $first['id']], $list->column('id'));
    $this->assertSame(1, $list[1]['children']);
    $this->assertTrue($list[0]['current']);
  }

  public function testSignaturesOfDeletedContactsKeepTheirName(): void {
    $s = $this->sign();
    $contactId = Activity::get(FALSE)->addSelect('target_contact_id')->addWhere('id', '=', $s['id'])->execute()->single()['target_contact_id'][0];
    \Civi\Api4\Contact::delete(FALSE)->addWhere('id', '=', $contactId)->setUseTrash(FALSE)->execute();
    $list = Waiver::signatures(FALSE)->setName('test-crag')->execute();
    $this->assertSame([$s['id']], $list->column('id'));
    $this->assertSame('Ann Signer', $list[0]['name']);
  }

  public function testTheEmailTokens(): void {
    $s = $this->sign();
    $copy = \CRM_Waivers_Page_Copy::load((int) $s['id']);
    $msg = \CRM_Core_TokenSmarty::render(['text' => '{waiver.copyUrl}|{waiver.goodThrough}|{waiver.recordHash}'], ['activityId' => $s['id']]);
    [$url, $through, $hash] = explode('|', $msg['text']);
    $this->assertStringContainsString('civicrm/waiver/copy', $url);
    $this->assertStringStartsWith('It is good through', $through);
    $this->assertSame($copy['record_hash'], $hash);
  }

}

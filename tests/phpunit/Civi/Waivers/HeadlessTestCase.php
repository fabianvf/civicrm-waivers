<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Waiver;
use Civi\Api4\WaiverVersion;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * The extension installed on a scratch CiviCRM, each test rolled back
 * after. Gives each test a waiver ("test-crag", signatures to the next
 * March 31, two children at most) with version 1 published today, and a
 * way to sign it.
 */
abstract class HeadlessTestCase extends TestCase implements HeadlessInterface, TransactionalInterface {

  protected const TEXT = [
    'version' => '1',
    'title' => 'Test crag release',
    'intro' => 'For testing.',
    'clauses' => [['title' => 'Risk', 'text' => 'Climbing is dangerous.'], ['title' => 'Release', 'text' => 'I release them.']],
    'guardian_clauses' => [['title' => 'Children', 'text' => 'I sign for my children.']],
    'agreement' => 'Typing my name is my signature.',
  ];

  protected array $waiver;

  protected array $version;

  public function setUpHeadless(): \Civi\Test\CiviEnvBuilder {
    return \Civi\Test::headless()
      ->install(['org.civicrm.afform', 'org.civicrm.search_kit'])
      ->installMe(__DIR__)
      ->apply();
  }

  protected function setUp(): void {
    parent::setUp();
    $this->waiver = Waiver::create(FALSE)->setValues([
      'name' => 'test-crag', 'title' => 'Test crag waiver', 'expires' => '03-31',
      'timezone' => 'America/New_York', 'max_children' => 2,
    ])->execute()->single();
    $this->version = $this->publish(self::TEXT);
  }

  /**
   * A version of the test waiver, published to start $starts days from
   * today, or a draft if $starts is NULL.
   */
  protected function publish(array $text, ?int $starts = 0): array {
    $values = ['waiver_id' => $this->waiver['id']] + $text;
    if ($starts !== NULL) {
      $values['starts'] = $this->day($starts);
    }
    $id = WaiverVersion::create(FALSE)->setValues($values)->execute()->single()['id'];
    return WaiverVersion::get(FALSE)->addWhere('id', '=', $id)->execute()->single();
  }

  /**
   * Today plus $days in the waiver's time zone, as YYYY-MM-DD.
   */
  protected function day(int $days = 0): string {
    return (new \DateTimeImmutable(\CRM_Waivers_BAO_Waiver::today($this->waiver)))->modify("$days days")->format('Y-m-d');
  }

  protected function dob(int $yearsAgo): string {
    return (new \DateTimeImmutable($this->day()))->modify("-$yearsAgo years")->format('Y-m-d');
  }

  /**
   * Signs through Waiver.sign as an adult, with $changes on top.
   */
  protected function sign(array $changes = []): array {
    $text = Waiver::text(FALSE)->setName('test-crag')->execute()->single();
    $input = array_replace_recursive([
      'hash' => empty($changes['children']) ? $text['hash'] : $text['guardian_hash'],
      'initials' => [1 => 'AB', 2 => 'AB'] + (empty($changes['children']) ? [] : [3 => 'AB']),
      'signer' => ['name' => 'Ann Signer', 'email' => 'ann@example.org', 'dob' => $this->dob(30),
        'phone' => '555-0100', 'emergency_name' => 'Someone', 'emergency_phone' => '555-0101'],
      'children' => [],
      'signature' => 'Ann Signer',
      'agree' => TRUE,
    ], $changes);
    return Waiver::sign(FALSE)->setName('test-crag')
      ->setHash($input['hash'])->setInitials($input['initials'])->setSigner($input['signer'])
      ->setChildren($input['children'])->setSignature($input['signature'])->setAgree($input['agree'])
      ->execute()->single();
  }

  /**
   * Asserts $fn is refused with a message containing $message.
   */
  protected function assertRefused(callable $fn, string $message): void {
    try {
      $fn();
    }
    catch (\CRM_Core_Exception $e) {
      $this->assertStringContainsString($message, $e->getMessage());
      return;
    }
    $this->fail("Not refused; expected \"$message\"");
  }

}

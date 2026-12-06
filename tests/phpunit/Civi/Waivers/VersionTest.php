<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Waiver;
use Civi\Api4\WaiverVersion;

/**
 * Versions: what publishing records, that a published one can't change,
 * and which one is in force.
 *
 * @group headless
 */
final class VersionTest extends HeadlessTestCase {

  public function testPublishingRecordsTheHashes(): void {
    $this->assertSame(Rules::hash(self::TEXT, FALSE), $this->version['text_hash']);
    $this->assertSame(Rules::hash(self::TEXT, TRUE), $this->version['guardian_text_hash']);
  }

  public function testADraftHasNoHashAndCanChange(): void {
    $draft = $this->publish(['version' => 'draft'] + self::TEXT, NULL);
    $this->assertNull($draft['text_hash']);
    WaiverVersion::update(FALSE)->addWhere('id', '=', $draft['id'])->addValue('intro', 'Changed.')->execute();
    WaiverVersion::delete(FALSE)->addWhere('id', '=', $draft['id'])->execute();
    $this->assertSame('1', Waiver::text(FALSE)->setName('test-crag')->execute()->single()['version']);
  }

  public function testAPublishedVersionCannotChange(): void {
    $this->assertRefused(fn() => WaiverVersion::update(FALSE)->addWhere('id', '=', $this->version['id'])->addValue('intro', 'Changed.')->execute(), 'cannot be changed');
    $this->assertRefused(fn() => WaiverVersion::delete(FALSE)->addWhere('id', '=', $this->version['id'])->execute(), 'cannot be changed');
  }

  public function testHashesCannotBePassedIn(): void {
    $v = $this->publish(['version' => '2', 'text_hash' => str_repeat('0', 64)] + self::TEXT);
    $this->assertSame(Rules::hash(['version' => '2'] + self::TEXT, FALSE), $v['text_hash']);
  }

  public function testOnlyStartedVersionsAreInForce(): void {
    $this->publish(['version' => 'tomorrow'] + self::TEXT, 1);
    $this->assertSame('1', Waiver::text(FALSE)->setName('test-crag')->execute()->single()['version']);
    $this->publish(['version' => '2'] + self::TEXT);
    $this->assertSame('2', Waiver::text(FALSE)->setName('test-crag')->execute()->single()['version']);
  }

  public function testAWaiverWithOnlyADraftHasNothingToSign(): void {
    $w = Waiver::create(FALSE)->setValues(['name' => 'drafty', 'title' => 'Drafty'])->execute()->single();
    WaiverVersion::create(FALSE)->setValues(['waiver_id' => $w['id']] + self::TEXT)->execute();
    $this->assertCount(0, Waiver::text(FALSE)->setName('drafty')->execute());
  }

  public function testTextNumbersGuardianClausesAfterTheOthers(): void {
    $text = Waiver::text(FALSE)->setName('test-crag')->execute()->single();
    $this->assertSame([1, 2], array_column($text['clauses'], 'number'));
    $this->assertSame([3], array_column($text['guardian_clauses'], 'number'));
  }

  public function testSettingsAreChecked(): void {
    $this->assertRefused(fn() => Waiver::update(FALSE)->addWhere('id', '=', $this->waiver['id'])->addValue('expires', 'soon')->execute(), 'Signatures last');
    $this->assertRefused(fn() => Waiver::update(FALSE)->addWhere('id', '=', $this->waiver['id'])->addValue('timezone', 'Mars/Olympus')->execute(), 'not a time zone');
    $this->assertRefused(fn() => Waiver::create(FALSE)->setValues(['name' => 'Bad Name', 'title' => 'x'])->execute(), 'lowercase');
  }

}

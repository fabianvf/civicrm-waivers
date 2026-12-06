<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The signing rules, without CiviCRM. The hashes here are fixed on purpose:
 * if one changes, every published version and signature on every site would
 * stop verifying.
 */
final class RulesTest extends TestCase {

  private const VERSION = [
    'version' => '2027-1',
    'title' => 'Example Crag: release of liability',
    'intro' => 'This covers Example Crag.',
    'clauses' => [
      ['title' => 'Climbing is dangerous', 'text' => 'I could be hurt.'],
      ['title' => 'I release the owners', 'text' => 'I will not sue them.'],
    ],
    'guardian_clauses' => [
      ['title' => 'Signing for my children', 'text' => 'I am their parent or guardian.'],
    ],
    'agreement' => 'Typing my name below is my signature.',
  ];

  public function testCanonicalText(): void {
    $this->assertSame(
      "Example Crag: release of liability (version 2027-1)\n\nThis covers Example Crag.\n\n"
      . "1. Climbing is dangerous\nI could be hurt.\n\n2. I release the owners\nI will not sue them.\n\n"
      . "Typing my name below is my signature.",
      Rules::canonicalText(self::VERSION, FALSE));
  }

  public function testGuardianClausesFollowTheOthers(): void {
    $text = Rules::canonicalText(self::VERSION, TRUE);
    $this->assertStringContainsString("2. I release the owners\nI will not sue them.\n\n3. Signing for my children\nI am their parent or guardian.\n\nTyping", $text);
    $this->assertSame([1, 2, 3], array_keys(Rules::clauses(self::VERSION, TRUE)));
  }

  public function testNoIntroLeavesNoGap(): void {
    $text = Rules::canonicalText(['intro' => ''] + self::VERSION, FALSE);
    $this->assertStringStartsWith("Example Crag: release of liability (version 2027-1)\n\n1. Climbing", $text);
  }

  public function testHashesAreFixed(): void {
    // Computed outside PHP: printf '<the canonical text>' | shasum -a 256
    $this->assertSame('24e7766225fe2d2e435f1a1843022748dc769d920bd8e64cde486a0c4b0e185f', Rules::hash(self::VERSION, FALSE));
    $this->assertSame('ae0ddf557cafde37fbdfbff798ab91929267c91759f06f99c60f22c9944fb51b', Rules::hash(self::VERSION, TRUE));
  }

  public function testRecordJsonIgnoresKeyOrder(): void {
    $a = Rules::recordJson(['b' => 1, 'a' => ['y' => 'é', 'x' => '/'], 'list' => ['z', 'a']]);
    $b = Rules::recordJson(['list' => ['z', 'a'], 'a' => ['x' => '/', 'y' => 'é'], 'b' => 1]);
    $this->assertSame($a, $b);
    $this->assertSame('{"a":{"x":"/","y":"é"},"b":1,"list":["z","a"]}', $a);
  }

  public static function expiries(): array {
    return [
      'never' => ['never', '2027-05-01', NULL],
      'year' => ['year', '2027-12-31', '2027-12-31'],
      'season, before its end' => ['03-31', '2027-01-15', '2027-03-31'],
      'season, on its last day' => ['03-31', '2027-03-31', '2027-03-31'],
      'season, after its end' => ['03-31', '2027-04-01', '2028-03-31'],
      'leap day in a common year' => ['02-29', '2027-01-01', '2027-02-28'],
      'leap day in a leap year' => ['02-29', '2028-01-01', '2028-02-29'],
      'a year from signing' => ['P1Y', '2027-03-03', '2028-03-02'],
      'thirty days' => ['P30D', '2027-01-31', '2027-03-01'],
    ];
  }

  #[DataProvider('expiries')]
  public function testExpiresOn(string $expires, string $signedOn, ?string $last): void {
    $this->assertTrue(Rules::validExpires($expires));
    $this->assertSame($last, Rules::expiresOn($expires, $signedOn));
  }

  public function testInvalidExpires(): void {
    foreach (['', 'soon', '13-01', '02-30', 'P', 'PX', '1Y'] as $bad) {
      $this->assertFalse(Rules::validExpires($bad), $bad);
    }
  }

  public function testDeletableFrom(): void {
    $this->assertNull(Rules::deletableFrom(NULL, '2027-05-01', '2027-12-31', [], 18), 'no setting keeps it forever');
    $this->assertSame('2034-01-01', Rules::deletableFrom(6, '2027-05-01', '2027-12-31', [], 18), 'counted from the day it runs out');
    $this->assertSame('2033-05-02', Rules::deletableFrom(6, '2027-05-01', NULL, [], 18), 'from signing if it never runs out');
    $this->assertSame('2041-03-02', Rules::deletableFrom(3, '2027-05-01', '2027-12-31', ['2010-01-01', '2020-03-01'], 18), 'from the youngest child coming of age');
    $this->assertSame('2034-01-01', Rules::deletableFrom(6, '2027-05-01', '2027-12-31', ['2009-01-01'], 18), 'an older child changes nothing');
  }

  public function testAgeOn(): void {
    $this->assertSame(17, Rules::ageOn('2010-06-02', '2028-06-01'));
    $this->assertSame(18, Rules::ageOn('2010-06-02', '2028-06-02'));
  }

  public function testValidDate(): void {
    $this->assertTrue(Rules::validDate('2028-02-29'));
    $this->assertFalse(Rules::validDate('2027-02-29'));
    $this->assertFalse(Rules::validDate('2027-2-1'));
  }

}

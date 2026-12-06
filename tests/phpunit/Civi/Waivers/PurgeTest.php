<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Activity;
use Civi\Api4\Waiver;

/**
 * Retention: Waiver.purge and the scheduled job.
 *
 * @group headless
 */
final class PurgeTest extends HeadlessTestCase {

  private function purged(bool $dryRun): ?int {
    return Waiver::purge(FALSE)->setDryRun($dryRun)->execute()->indexBy('waiver')['test-crag']['deleted'] ?? NULL;
  }

  public function testOnlyPastTheirTimeAndNeverWithoutTheSetting(): void {
    // Both ran out three years ago; one covers an 8-year-old, who comes of
    // age in 10 years.
    $withChild = $this->sign(['children' => [['name' => 'Kid Signer', 'dob' => $this->dob(8)]]]);
    $adultOnly = $this->sign(['signer' => ['name' => 'Bea Signer', 'email' => 'bea@example.org'], 'signature' => 'Bea Signer']);
    Activity::update(FALSE)->addWhere('id', 'IN', [$withChild['id'], $adultOnly['id']])
      ->addValue('waiver_signature.expires', $this->day(-3 * 365))->execute();

    $this->assertNull($this->purged(TRUE), 'without "keep signatures for", nothing is a candidate');
    Waiver::update(FALSE)->addWhere('id', '=', $this->waiver['id'])->addValue('keep_years', 2)->execute();
    $this->assertSame(1, $this->purged(TRUE));
    $this->assertSame(2, Activity::get(FALSE)->addWhere('id', 'IN', [$withChild['id'], $adultOnly['id']])->execute()->count(), 'a dry run deletes nothing');
    $this->assertSame(1, $this->purged(FALSE));
    $this->assertSame([$withChild['id']], Activity::get(FALSE)->addWhere('id', 'IN', [$withChild['id'], $adultOnly['id']])->execute()->column('id'));
  }

  public function testTheScheduledJob(): void {
    $job = civicrm_api3('Job', 'waiverpurge', ['dry_run' => 1]);
    $this->assertSame(0, $job['is_error']);
    $this->assertSame(1, \Civi\Api4\Job::get(FALSE)->addWhere('api_action', '=', 'waiverpurge')->addWhere('is_active', '=', TRUE)->execute()->count());
  }

}

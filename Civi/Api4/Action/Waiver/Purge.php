<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\Waiver;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Waivers\Rules;

/**
 * Deletes the signatures each waiver no longer keeps (its "keep signatures
 * for" setting, Rules::deletableFrom). Waivers without the setting keep
 * everything. The activities are deleted outright; the signers' contacts
 * stay. The scheduled job "Delete old waiver signatures" runs this daily.
 *
 * Returns, per waiver that has the setting, how many it deleted (or would,
 * with dryRun).
 *
 * @method $this setDryRun(bool $dryRun)
 */
class Purge extends AbstractAction {

  /**
   * Count what would be deleted without deleting it.
   * @var bool
   */
  protected $dryRun = FALSE;

  public function _run(Result $result) {
    $waivers = \Civi\Api4\Waiver::get(FALSE)->addWhere('keep_years', 'IS NOT NULL')->execute();
    foreach ($waivers as $w) {
      $today = \CRM_Waivers_BAO_Waiver::today($w);
      $signatures = \Civi\Api4\Activity::get(FALSE)
        ->addSelect('id', 'activity_date_time', 'waiver_signature.expires', 'waiver_signature.record')
        ->addWhere('activity_type_id:name', '=', 'waiver_signature')
        ->addWhere('waiver_signature.version.waiver_id', '=', $w['id'])
        ->execute();
      $ids = [];
      foreach ($signatures as $s) {
        $record = json_decode((string) $s['waiver_signature.record'], TRUE) ?: [];
        $from = Rules::deletableFrom((int) $w['keep_years'], substr($s['activity_date_time'], 0, 10),
          $s['waiver_signature.expires'] ? substr($s['waiver_signature.expires'], 0, 10) : NULL,
          array_column($record['children'] ?? [], 'dob'), (int) $w['adult_age']);
        if ($from !== NULL && $from <= $today) {
          $ids[] = $s['id'];
        }
      }
      if ($ids && !$this->dryRun) {
        \Civi\Api4\Activity::delete(FALSE)->addWhere('id', 'IN', $ids)->execute();
      }
      $result[] = ['waiver' => $w['name'], 'deleted' => count($ids), 'dry_run' => $this->dryRun];
    }
  }

}

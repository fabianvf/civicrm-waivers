<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\Waiver;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * Who has signed a waiver, newest first: the activity id, name, the date
 * signed, the last day it's good for, whether it still is, and how many
 * children it covers.
 *
 * @method $this setName(string $name)
 * @method $this setLimit(int $limit)
 */
class Signatures extends AbstractAction {

  /**
   * The waiver's name.
   * @var string
   * @required
   */
  protected $name;

  /**
   * @var int
   */
  protected $limit = 200;

  public function _run(Result $result) {
    $w = \Civi\Api4\Waiver::get(FALSE)->addWhere('name', '=', $this->name)->execute()->first();
    if (!$w) {
      return;
    }
    $today = \CRM_Waivers_BAO_Waiver::today($w);
    $rows = \Civi\Api4\Activity::get(FALSE)
      ->addSelect('id', 'activity_date_time', 'waiver_signature.expires', 'waiver_signature.children', 'target_contact_id', 'waiver_signature.record')
      ->addWhere('activity_type_id:name', '=', 'waiver_signature')
      ->addWhere('waiver_signature.version.waiver_id', '=', $w['id'])
      ->addOrderBy('activity_date_time', 'DESC')
      ->addOrderBy('id', 'DESC')
      ->setLimit($this->limit)
      ->execute();
    // A signer's contact can be deleted while the signature stays (with no
    // target); the name they typed is in the record.
    $names = \Civi\Api4\Contact::get(FALSE)
      ->addSelect('display_name')
      ->addWhere('id', 'IN', array_merge([0], ...array_map(fn($ids) => (array) $ids, array_column((array) $rows, 'target_contact_id'))))
      ->execute()->indexBy('id')->column('display_name');
    foreach ($rows as $r) {
      $expires = $r['waiver_signature.expires'] ? substr($r['waiver_signature.expires'], 0, 10) : NULL;
      $children = trim((string) $r['waiver_signature.children']);
      $result[] = [
        'id' => $r['id'],
        'name' => $names[$r['target_contact_id'][0] ?? 0] ?? (json_decode((string) $r['waiver_signature.record'], TRUE)['signer']['name'] ?? ''),
        'signed' => substr($r['activity_date_time'], 0, 10),
        'expires' => $expires,
        'current' => $expires === NULL || $expires >= $today,
        'children' => $children === '' ? 0 : count(explode("\n", $children)),
      ];
    }
  }

}

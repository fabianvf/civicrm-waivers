<?php
declare(strict_types = 1);

use Civi\Waivers\Rules;
use CRM_Waivers_ExtensionUtil as E;

/**
 * Keeps published versions fixed. A draft (no start date) can be edited and
 * deleted. Giving it a start date publishes it: the text is checked, its
 * hashes are recorded, and from then on any edit or delete is refused, by
 * whatever API or form it comes through.
 */
final class CRM_Waivers_BAO_WaiverVersion extends CRM_Waivers_DAO_WaiverVersion implements \Civi\Core\HookInterface {

  public static function self_hook_civicrm_pre(\Civi\Core\Event\PreEvent $event): void {
    $current = NULL;
    if (in_array($event->action, ['edit', 'delete'], TRUE)) {
      $current = \Civi\Api4\WaiverVersion::get(FALSE)->addWhere('id', '=', $event->id ?? $event->params['id'])->execute()->single();
      if ($current['starts']) {
        throw new \CRM_Core_Exception(E::ts('Version %1 is published and cannot be changed or deleted. Write a new version instead.', [1 => $current['version']]));
      }
    }
    if ($event->action === 'delete') {
      return;
    }
    // Hashes are only ever set here.
    unset($event->params['text_hash'], $event->params['guardian_text_hash']);
    $v = array_merge($current ?? [], $event->params);
    foreach (['clauses', 'guardian_clauses'] as $list) {
      if (is_string($v[$list] ?? NULL)) {
        $v[$list] = json_decode($v[$list], TRUE);
      }
      foreach ($v[$list] ?? [] as $c) {
        if (!is_array($c) || trim((string) ($c['title'] ?? '')) === '' || trim((string) ($c['text'] ?? '')) === '') {
          throw new \CRM_Core_Exception(E::ts('Every clause needs a title and text.'));
        }
      }
    }
    if (!empty($v['starts'])) {
      if (empty($v['clauses'])) {
        throw new \CRM_Core_Exception(E::ts('A version needs at least one clause to be published.'));
      }
      $event->params['text_hash'] = Rules::hash($v, FALSE);
      $event->params['guardian_text_hash'] = Rules::hash($v, TRUE);
    }
  }

  /**
   * The version of a waiver in force today, in the waiver's time zone: the
   * latest that has started. Dates rather than times, because the web and
   * the command line can run in different time zones.
   */
  public static function current(array $waiver): ?array {
    return \Civi\Api4\WaiverVersion::get(FALSE)
      ->addWhere('waiver_id', '=', $waiver['id'])
      ->addWhere('starts', '<=', CRM_Waivers_BAO_Waiver::today($waiver))
      ->addOrderBy('starts', 'DESC')
      ->addOrderBy('id', 'DESC')
      ->execute()->first();
  }

}

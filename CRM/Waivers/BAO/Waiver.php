<?php
declare(strict_types = 1);

use Civi\Waivers\Rules;
use CRM_Waivers_ExtensionUtil as E;

final class CRM_Waivers_BAO_Waiver extends CRM_Waivers_DAO_Waiver implements \Civi\Core\HookInterface {

  /**
   * Refuses settings the signing rules can't use.
   */
  public static function self_hook_civicrm_pre(\Civi\Core\Event\PreEvent $event): void {
    if ($event->action === 'delete') {
      return;
    }
    $p = $event->params;
    if (isset($p['expires']) && !Rules::validExpires((string) $p['expires'])) {
      throw new \CRM_Core_Exception(E::ts('"Signatures last" must be "never", "year", a date like "03-31", or a period like "P1Y".'));
    }
    if (!empty($p['timezone']) && !in_array($p['timezone'], \DateTimeZone::listIdentifiers(), TRUE)) {
      throw new \CRM_Core_Exception(E::ts('"%1" is not a time zone.', [1 => $p['timezone']]));
    }
    if (isset($p['name']) && !preg_match('/^[a-z0-9_-]+$/', (string) $p['name'])) {
      throw new \CRM_Core_Exception(E::ts('A waiver name can only have lowercase letters, numbers, - and _.'));
    }
  }

  /**
   * Today's date where the waiver is signed, as YYYY-MM-DD.
   */
  public static function today(array $waiver): string {
    $tz = $waiver['timezone'] ?: CRM_Core_Config::singleton()->userSystem->getTimeZoneString();
    return (new DateTimeImmutable('@' . CRM_Utils_Time::time()))->setTimezone(new DateTimeZone($tz))->format('Y-m-d');
  }

}

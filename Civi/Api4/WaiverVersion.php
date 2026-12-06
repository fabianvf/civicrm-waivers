<?php
declare(strict_types = 1);

namespace Civi\Api4;

/**
 * The wording of a waiver. A draft until it has a start date; published
 * versions can't be changed or deleted (CRM_Waivers_BAO_WaiverVersion).
 *
 * @searchable secondary
 * @package Civi\Api4
 */
class WaiverVersion extends Generic\DAOEntity {

  public static function permissions(): array {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['administer waivers'],
      'get' => [['administer waivers', 'view waiver signatures']],
    ];
  }

}

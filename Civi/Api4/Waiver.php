<?php
declare(strict_types = 1);

namespace Civi\Api4;

/**
 * A waiver people sign, and the rules for signing it. Its wording is in
 * WaiverVersion.
 *
 * Besides the usual actions: `text` (the version in force, to show a
 * signer), `sign`, `signatures` (who has signed), and `purge` (delete
 * signatures past the waiver's "keep signatures for").
 *
 * @searchable secondary
 * @package Civi\Api4
 */
class Waiver extends Generic\DAOEntity {

  public static function text($checkPermissions = TRUE): Action\Waiver\Text {
    return (new Action\Waiver\Text(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function sign($checkPermissions = TRUE): Action\Waiver\Sign {
    return (new Action\Waiver\Sign(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function signatures($checkPermissions = TRUE): Action\Waiver\Signatures {
    return (new Action\Waiver\Signatures(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function purge($checkPermissions = TRUE): Action\Waiver\Purge {
    return (new Action\Waiver\Purge(__CLASS__, __FUNCTION__))->setCheckPermissions($checkPermissions);
  }

  public static function permissions(): array {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['administer waivers'],
      'get' => [['administer waivers', 'view waiver signatures']],
      'text' => ['sign waivers'],
      // Not "sign waivers": the form's CAPTCHA would be no use if anyone
      // who can open the form could call this instead.
      'sign' => ['sign waivers through the API'],
      'signatures' => ['view waiver signatures'],
    ];
  }

}

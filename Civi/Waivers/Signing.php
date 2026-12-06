<?php
declare(strict_types = 1);

namespace Civi\Waivers;

/**
 * What the API actions share.
 */
final class Signing {

  /**
   * An enabled waiver by name, or NULL.
   */
  public static function waiver(string $name): ?array {
    return \Civi\Api4\Waiver::get(FALSE)
      ->addWhere('name', '=', $name)
      ->addWhere('is_active', '=', TRUE)
      ->execute()->first();
  }

  /**
   * Refuses with a message meant for the signer. show_detailed_error lets
   * it through CiviCRM's API to a signer without "view debug output", who
   * would otherwise see only "Unknown error".
   */
  public static function check($ok, string $message): void {
    if (!$ok) {
      throw new \CRM_Core_Exception($message, 0, ['show_detailed_error' => TRUE]);
    }
  }

}

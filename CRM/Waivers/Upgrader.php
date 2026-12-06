<?php
declare(strict_types = 1);
use CRM_Waivers_ExtensionUtil as E;

/**
 * Install and upgrade steps.
 */
final class CRM_Waivers_Upgrader extends \CRM_Extension_Upgrader_Base {

  /**
   * The signer's email (managed/Signature.mgd.php) needs the activity type
   * the first pass made, so reconcile once more.
   */
  public function postInstall(): void {
    \Civi\Api4\Managed::reconcile(FALSE)->setModules([E::LONG_NAME])->execute();
  }

}

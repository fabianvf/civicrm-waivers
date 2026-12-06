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

  /**
   * Waiver.keep_years, for sites installed before it. A new install makes
   * the column from schema/; each upgrade_NNNN runs once per site, in order.
   * Never edit one that has shipped: add the next number.
   */
  public function upgrade_1001(): bool {
    $schema = E::schema();
    if (!$schema->schemaFieldExists('Waiver', 'keep_years')) {
      $schema->alterSchemaField('Waiver', 'keep_years', [
        'title' => E::ts('Keep signatures for (years)'),
        'sql_type' => 'int unsigned',
        'input_type' => 'Number',
      ], 'AFTER expires');
    }
    return TRUE;
  }

}

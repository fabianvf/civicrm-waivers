<?php
declare(strict_types = 1);

namespace Civi\Waivers;

/**
 * What installing the extension sets up.
 *
 * @group headless
 */
final class InstallTest extends HeadlessTestCase {

  public function testTheActivityTypeIsEnabled(): void {
    $this->assertSame(1, \Civi\Api4\OptionValue::get(FALSE)
      ->addWhere('option_group_id:name', '=', 'activity_type')
      ->addWhere('name', '=', 'waiver_signature')
      ->addWhere('is_active', '=', TRUE)
      ->execute()->count());
  }

  /**
   * The reminder needs the activity type's value, which only exists after
   * the first reconcile (CRM_Waivers_Upgrader::postInstall).
   */
  public function testTheSignersEmailIsSetUp(): void {
    $reminder = \Civi\Api4\ActionSchedule::get(FALSE)->addWhere('name', '=', 'waiver_signature_copy')->execute()->single();
    $type = \CRM_Core_PseudoConstant::getKey('CRM_Activity_BAO_Activity', 'activity_type_id', 'waiver_signature');
    $this->assertEquals([$type], $reminder['entity_value']);
    $this->assertTrue($reminder['is_active']);
    $this->assertStringContainsString('{waiver.recordHash}', $reminder['body_html']);
  }

  public function testTheFormsAreThere(): void {
    $forms = \Civi\Api4\Afform::get(FALSE)->addWhere('name', 'IN', ['afformWaiverSign', 'afformWaiverVersion', 'afformWaiver'])->execute()->column('server_route', 'name');
    $this->assertSame('civicrm/waiver', $forms['afformWaiverSign']);
    $this->assertSame('civicrm/admin/waiver/version', $forms['afformWaiverVersion']);
  }

}

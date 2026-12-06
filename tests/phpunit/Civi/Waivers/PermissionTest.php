<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Waiver;

/**
 * Who may do what, through the API with permissions checked.
 *
 * @group headless
 */
final class PermissionTest extends HeadlessTestCase {

  private function grant(array $permissions): void {
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = $permissions;
  }

  public function testSigningThroughTheFormDoesNotOpenTheApi(): void {
    $this->grant(['sign waivers']);
    $this->assertCount(1, Waiver::text()->setName('test-crag')->execute());
    $this->expectException(\Civi\API\Exception\UnauthorizedException::class);
    Waiver::sign()->setName('test-crag')->setHash('x')->setSigner([])->setSignature('x')->execute();
  }

  public function testTheApiPermissionSigns(): void {
    $this->grant(['sign waivers through the API']);
    $hash = Waiver::text(FALSE)->setName('test-crag')->execute()->single()['hash'];
    $signed = Waiver::sign()->setName('test-crag')->setHash($hash)->setInitials([1 => 'A', 2 => 'A'])
      ->setSigner(['name' => 'Ann Signer', 'email' => 'ann@example.org', 'dob' => $this->dob(30), 'phone' => '1', 'emergency_name' => 'E', 'emergency_phone' => '2'])
      ->setSignature('Ann Signer')->setAgree(TRUE)->execute()->single();
    $this->assertNotEmpty($signed['id']);
  }

  public function testSignersCannotSeeWhoSignedOrChangeWaivers(): void {
    $this->grant(['sign waivers', 'sign waivers through the API']);
    $this->expectException(\Civi\API\Exception\UnauthorizedException::class);
    Waiver::signatures()->setName('test-crag')->execute();
  }

  public function testSignersCannotEditWaivers(): void {
    $this->grant(['sign waivers', 'sign waivers through the API']);
    $this->expectException(\Civi\API\Exception\UnauthorizedException::class);
    Waiver::update()->addWhere('id', '=', $this->waiver['id'])->addValue('title', 'Mine now')->execute();
  }

}

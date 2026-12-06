<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Api4\Activity;
use Civi\Api4\Afform;
use Civi\Api4\Email;
use Civi\Api4\Waiver;

/**
 * Signing through the FormBuilder form ("Sign a waiver"): the signer is
 * its Individual1, the rest is the form's "extra" data.
 *
 * @group headless
 */
final class FormSignTest extends HeadlessTestCase {

  private function submit(array $changes = []): array {
    $text = Waiver::text(FALSE)->setName('test-crag')->execute()->single();
    return (array) Afform::submit(FALSE)->setName('afformWaiverSign')->setValues([
      'Individual1' => [[
        'fields' => ['first_name' => 'Fay', 'last_name' => 'Former', 'birth_date' => $this->dob(30)],
        'joins' => ['Email' => [['email' => 'fay@example.org']], 'Phone' => [['phone' => '555-0102']]],
      ]],
      'extra' => ['waiver' => $changes + [
        'name' => 'test-crag', 'hash' => $text['hash'], 'initials' => [1 => 'FF', 2 => 'FF'],
        'emergency_name' => 'Someone', 'emergency_phone' => '555-0103', 'signature' => 'Fay Former', 'agree' => TRUE,
      ]],
    ])->execute()->first();
  }

  private function faysContacts(): array {
    return Email::get(FALSE)->addSelect('contact_id')->addWhere('email', '=', 'fay@example.org')->execute()->column('contact_id');
  }

  public function testARefusedFormSavesNothing(): void {
    $this->assertRefused(fn() => $this->submit(['agree' => FALSE]), 'Tick the box');
    $this->assertSame([], $this->faysContacts());
  }

  public function testTheFormSignsForTheContactItSaved(): void {
    $response = $this->submit();
    [$contactId] = $this->faysContacts();
    $signed = Activity::get(FALSE)->addSelect('waiver_signature.record')
      ->addWhere('activity_type_id:name', '=', 'waiver_signature')
      ->addWhere('target_contact_id', 'CONTAINS', $contactId)->execute()->single();
    $this->assertStringContainsString('civicrm/waiver/copy', $response['redirect'] ?? '');
    $record = json_decode($signed['waiver_signature.record'], TRUE);
    $this->assertSame('Fay Former', $record['signer']['name']);
    $this->assertSame($this->dob(30), $record['signer']['dob']);
  }

  public function testChildrensDatesFromDateInputs(): void {
    $text = Waiver::text(FALSE)->setName('test-crag')->execute()->single();
    $this->submit([
      'hash' => $text['guardian_hash'],
      'initials' => [1 => 'FF', 2 => 'FF', 3 => 'FF'],
      // What an AngularJS date input sends.
      'children' => [['name' => 'Kit Former', 'dob' => $this->dob(8) . 'T00:00:00.000Z']],
    ]);
    [$contactId] = $this->faysContacts();
    $children = Activity::get(FALSE)->addSelect('waiver_signature.children')
      ->addWhere('target_contact_id', 'CONTAINS', $contactId)->execute()->single()['waiver_signature.children'];
    $this->assertSame('Kit Former (' . $this->dob(8) . ')', $children);
  }

}

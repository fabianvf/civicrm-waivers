<?php
declare(strict_types = 1);

namespace Civi\Waivers;

use Civi\Afform\AHQ;
use Civi\Afform\Event\AfformSubmitEvent;
use Civi\Afform\Event\AfformValidateEvent;
use CRM_Waivers_ExtensionUtil as E;

/**
 * Signing in a FormBuilder form. A form signs a waiver when it has the
 * <crm-waiver-sign> element (ang/afWaivers/): the signer is one of the
 * form's contacts (its `signer` attribute, Individual1 by default), and the
 * element sends the initials, children, signature and agreement as the
 * form's "extra" data. Like core's reCAPTCHA element, which is how a
 * waiver form gets a CAPTCHA.
 *
 * validate() runs every rule (Signing::check) before FormBuilder saves
 * anything, so a refused signature leaves no contact behind. submit() runs
 * after FormBuilder has saved the signer, records the signature for that
 * contact, and sends the signer on to their signed copy.
 */
final class AfformSigning {

  /**
   * Checked signatures waiting for their contact, by form name. Validation
   * and saving happen in the same request.
   */
  private static array $checked = [];

  public static function validate(AfformValidateEvent $event): void {
    $tag = self::signElement($event->getAfform());
    if (!$tag) {
      return;
    }
    $signer = $tag['signer'] ?? 'Individual1';
    $data = $event->getApiRequest()->getValues()['extra']['waiver'] ?? [];
    // A form made for one waiver signs only that one.
    $name = $tag['waiver'] ?? (string) ($data['name'] ?? '');
    $record = $event->getSubmittedValues()[$signer][0] ?? [];
    $fields = $record['fields'] ?? [];
    try {
      self::$checked[$event->getAfform()['name']] = Signing::check($name, [
        'hash' => $data['hash'] ?? '',
        'initials' => (array) ($data['initials'] ?? []),
        'signer' => [
          'name' => trim(($fields['first_name'] ?? '') . ' ' . ($fields['last_name'] ?? '')),
          'email' => $record['joins']['Email'][0]['email'] ?? '',
          'dob' => substr((string) ($fields['birth_date'] ?? ''), 0, 10),
          'of_age' => !empty($data['of_age']),
          'phone' => $record['joins']['Phone'][0]['phone'] ?? '',
          'emergency_name' => $data['emergency_name'] ?? '',
          'emergency_phone' => $data['emergency_phone'] ?? '',
        ],
        // Date inputs send a midnight-UTC timestamp; the rules want the day.
        'children' => array_map(fn($k) => ['name' => (string) ($k['name'] ?? ''), 'dob' => substr((string) ($k['dob'] ?? ''), 0, 10)], (array) ($data['children'] ?? [])),
        'signature' => $data['signature'] ?? '',
        'agree' => !empty($data['agree']),
      ]);
    }
    catch (\CRM_Core_Exception $e) {
      $event->addError($e->getMessage());
    }
  }

  /**
   * After FormBuilder's own save (priority 0), once per entity; acts on the
   * signer's.
   */
  public static function submit(AfformSubmitEvent $event): void {
    $form = $event->getAfform();
    $tag = self::signElement($form);
    if (!$tag || $event->getEntityName() !== ($tag['signer'] ?? 'Individual1') || empty(self::$checked[$form['name']])) {
      return;
    }
    $contactId = (int) $event->getEntityId(0);
    if (!$contactId) {
      throw new \CRM_Core_Exception(E::ts('The signer could not be saved, so the waiver was not signed.'));
    }
    $signed = Signing::record(self::$checked[$form['name']], $contactId);
    unset(self::$checked[$form['name']]);
    $event->getApiRequest()->setResponseItem('redirect', $signed['copy_url']);
  }

  /**
   * The elements FormBuilder's editor offers.
   */
  public static function adminMetadata(\Civi\Core\Event\GenericHookEvent $event): void {
    $event->elements['waiverText'] = [
      'title' => E::ts('Waiver: text and initials'),
      'afform_type' => ['form'],
      'admin_tpl' => '~/afGuiWaivers/afGuiWaiverText.html',
      'element' => ['#tag' => 'crm-waiver-text'],
    ];
    $event->elements['waiverSign'] = [
      'title' => E::ts('Waiver: signature'),
      'afform_type' => ['form'],
      'admin_tpl' => '~/afGuiWaivers/afGuiWaiverSign.html',
      'element' => ['#tag' => 'crm-waiver-sign', 'signer' => 'Individual1'],
    ];
  }

  private static function signElement(array $afform): ?array {
    $layout = AHQ::makeRoot($afform['layout'] ?? []);
    return AHQ::getTags($layout, 'crm-waiver-sign')[0] ?? NULL;
  }

}

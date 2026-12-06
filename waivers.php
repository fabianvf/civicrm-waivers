<?php
declare(strict_types = 1);

// phpcs:disable PSR1.Files.SideEffects
require_once 'waivers.civix.php';
// phpcs:enable

use CRM_Waivers_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function waivers_civicrm_config(\CRM_Core_Config $config): void {
  _waivers_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function waivers_civicrm_install(): void {
  _waivers_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function waivers_civicrm_enable(): void {
  _waivers_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_permission().
 */
function waivers_civicrm_permission(array &$permissions): void {
  $permissions['sign waivers'] = [
    'label' => E::ts('Waivers: sign'),
    'description' => E::ts('Read the waivers in force and sign them. Give this to anonymous users for public signing.'),
  ];
  $permissions['view waiver signatures'] = [
    'label' => E::ts('Waivers: see who signed'),
    'description' => E::ts('See who has signed each waiver and when their signature runs out'),
    'implied_by' => ['administer waivers'],
  ];
  $permissions['administer waivers'] = [
    'label' => E::ts('Waivers: administer'),
    'description' => E::ts('Create waivers, write and publish their versions'),
    'implied_by' => ['administer CiviCRM'],
  ];
}

/**
 * Implements hook_civicrm_container(): the {waiver.*} tokens.
 */
function waivers_civicrm_container(\Symfony\Component\DependencyInjection\ContainerBuilder $container): void {
  $container->findDefinition('dispatcher')
    ->addMethodCall('addListener', ['civi.token.list', 'waivers_token_list'])
    ->addMethodCall('addListener', ['civi.token.eval', 'waivers_token_eval']);
}

/**
 * The {waiver.*} tokens, in messages about a signature (activity).
 */
function waivers_token_list(\Civi\Token\Event\TokenRegisterEvent $e): void {
  if (in_array('activityId', $e->getTokenProcessor()->getContextValues('schema')[0] ?? [], TRUE)) {
    $e->entity('waiver')
      ->register('copyUrl', E::ts('Link to the signed copy'))
      ->register('goodThrough', E::ts('"It is good through <date>." (empty if it never runs out)'));
  }
}

function waivers_token_eval(\Civi\Token\Event\TokenValueEvent $e): void {
  $used = $e->getTokenProcessor()->getMessageTokens()['waiver'] ?? [];
  if (!$used) {
    return;
  }
  foreach ($e->getRows() as $row) {
    $id = (int) ($row->context['activityId'] ?? 0);
    if (!$id) {
      continue;
    }
    if (in_array('copyUrl', $used, TRUE)) {
      $row->format('text/plain')->tokens('waiver', 'copyUrl', CRM_Waivers_Page_Copy::url($id));
      $row->format('text/html')->tokens('waiver', 'copyUrl', htmlspecialchars(CRM_Waivers_Page_Copy::url($id)));
    }
    if (in_array('goodThrough', $used, TRUE)) {
      $expires = \Civi\Api4\Activity::get(FALSE)->addSelect('waiver_signature.expires')->addWhere('id', '=', $id)
        ->execute()->first()['waiver_signature.expires'] ?? NULL;
      $text = $expires ? E::ts('It is good through %1.', [1 => CRM_Utils_Date::customFormat($expires, '%B %E, %Y')]) : '';
      $row->format('text/plain')->tokens('waiver', 'goodThrough', $text);
      $row->format('text/html')->tokens('waiver', 'goodThrough', htmlspecialchars($text));
    }
  }
}

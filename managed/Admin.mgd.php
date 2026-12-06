<?php

use CRM_Waivers_ExtensionUtil as E;

/**
 * The admin lists (shown by the afsearch* pages in ang/): waivers,
 * one waiver's versions, and signatures; and the menu item that leads
 * there.
 */

$search = fn(string $name, string $label, string $entity, array $params) => [
  'name' => "SavedSearch_$name",
  'entity' => 'SavedSearch',
  'cleanup' => 'always',
  'update' => 'unmodified',
  'params' => ['version' => 4, 'values' => [
    'name' => $name,
    'label' => $label,
    'api_entity' => $entity,
    'api_params' => ['version' => 4] + $params,
  ], 'match' => ['name']],
];
$table = fn(string $search, string $label, array $columns, array $settings = []) => [
  'name' => "SearchDisplay_{$search}_table",
  'entity' => 'SearchDisplay',
  'cleanup' => 'always',
  'update' => 'unmodified',
  'params' => ['version' => 4, 'values' => [
    'name' => "{$search}_table",
    'label' => $label,
    'saved_search_id.name' => $search,
    'type' => 'table',
    'settings' => $settings + [
      'columns' => $columns,
      'limit' => 50,
      'pager' => ['show_count' => TRUE],
      'classes' => ['table', 'table-striped'],
    ],
  ], 'match' => ['saved_search_id', 'name']],
];
$field = fn(string $key, string $label, array $extra = []) => ['type' => 'field', 'key' => $key, 'label' => $label, 'sortable' => TRUE] + $extra;
$link = fn(string $text, string $path, string $icon, array $extra = []) => ['path' => $path, 'text' => $text, 'icon' => $icon, 'style' => 'default'] + $extra;

return [
  $search('waivers', E::ts('Waivers'), 'Waiver', [
    'select' => ['id', 'title', 'name', 'expires', 'is_active'],
  ]),
  $table('waivers', E::ts('Waivers'), [
    $field('title', E::ts('Waiver')),
    $field('name', E::ts('Name')),
    $field('expires', E::ts('Signatures last')),
    $field('is_active', E::ts('Enabled')),
    ['type' => 'buttons', 'label' => '', 'size' => 'btn-xs', 'links' => [
      $link(E::ts('Settings'), 'civicrm/admin/waiver#?Waiver1=[id]', 'fa-gear'),
      $link(E::ts('Versions'), 'civicrm/admin/waiver/versions#?waiver_id=[id]', 'fa-file-contract'),
      $link(E::ts('Signatures'), 'civicrm/waiver/signatures#?waiver_signature.version.waiver_id=[id]', 'fa-list'),
      $link(E::ts('Signing page'), 'civicrm/waiver?name=[name]', 'fa-file-signature'),
    ]],
  ], ['sort' => [['title', 'ASC']], 'noResultsText' => E::ts('No waivers yet.')]),

  $search('waiver_versions', E::ts('Waiver versions'), 'WaiverVersion', [
    'select' => ['id', 'waiver_id', 'version', 'title', 'starts', 'created_date'],
  ]),
  $table('waiver_versions', E::ts('Waiver versions'), [
    $field('version', E::ts('Version')),
    $field('title', E::ts('Heading')),
    $field('starts', E::ts('In force from'), ['empty_value' => E::ts('Draft')]),
    $field('created_date', E::ts('Written'), ['format' => 'dateformatshortdate']),
    ['type' => 'buttons', 'label' => '', 'size' => 'btn-xs', 'links' => [
      $link(E::ts('Edit'), 'civicrm/admin/waiver/version?reset=1&id=[id]', 'fa-pencil', ['condition' => ['starts', 'IS EMPTY']]),
      $link(E::ts('Read'), 'civicrm/admin/waiver/version?reset=1&id=[id]', 'fa-eye', ['condition' => ['starts', 'IS NOT EMPTY']]),
      $link(E::ts('New version from this'), 'civicrm/admin/waiver/version?reset=1&waiver_id=[waiver_id]&from=[id]', 'fa-copy'),
    ]],
  ], ['sort' => [['starts', 'DESC'], ['id', 'DESC']], 'noResultsText' => E::ts('No versions yet.')]),

  $search('waiver_signatures', E::ts('Waiver signatures'), 'Activity', [
    'select' => ['id', 'activity_date_time', 'subject', 'Activity_ActivityContact_Contact_01.display_name', 'Activity_ActivityContact_Contact_01.id',
      'waiver_signature.version.version', 'waiver_signature.expires', 'waiver_signature.children'],
    'where' => [['activity_type_id:name', '=', 'waiver_signature']],
    'join' => [['Contact AS Activity_ActivityContact_Contact_01', 'INNER', 'ActivityContact',
      ['id', '=', 'Activity_ActivityContact_Contact_01.activity_id'],
      ['Activity_ActivityContact_Contact_01.record_type_id:name', '=', '"Activity Targets"']]],
  ]),
  $table('waiver_signatures', E::ts('Waiver signatures'), [
    $field('Activity_ActivityContact_Contact_01.display_name', E::ts('Signed by'), ['link' => ['entity' => 'Contact', 'action' => 'view', 'join' => 'Activity_ActivityContact_Contact_01']]),
    $field('subject', E::ts('Waiver')),
    $field('activity_date_time', E::ts('Signed'), ['format' => 'dateformatshortdate']),
    $field('waiver_signature.expires', E::ts('Good through'), ['empty_value' => E::ts('No end')]),
    $field('waiver_signature.children', E::ts('Children')),
    $field('waiver_signature.version.version', E::ts('Version')),
  ], ['sort' => [['activity_date_time', 'DESC']], 'noResultsText' => E::ts('Nobody has signed yet.')]),

  [
    'name' => 'Navigation_waivers',
    'entity' => 'Navigation',
    'cleanup' => 'always',
    'update' => 'unmodified',
    'params' => ['version' => 4, 'values' => [
      'name' => 'waivers',
      'label' => E::ts('Waivers'),
      'url' => 'civicrm/admin/waivers',
      'icon' => 'crm-i fa-file-signature',
      'permission' => ['administer waivers', 'view waiver signatures'],
      'permission_operator' => 'OR',
      'parent_id.name' => 'Administer',
      'is_active' => TRUE,
    ], 'match' => ['domain_id', 'name']],
  ],
];

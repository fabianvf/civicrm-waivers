<?php

use CRM_Waivers_ExtensionUtil as E;

/**
 * A signature is a "Waiver signed" activity on the signer. Its fields hold
 * the version signed, when it runs out, the children signed for, and the
 * whole signed record as JSON with that JSON's hash. The text itself stays
 * in the version, which can't change once published.
 *
 * The email to the signer is a scheduled reminder, so a site can reword it
 * (it isn't overwritten once edited).
 */
$records = [
  [
    'name' => 'ActivityType_waiver_signature',
    'entity' => 'OptionValue',
    'cleanup' => 'never',
    'update' => 'unmodified',
    'params' => ['version' => 4, 'values' => [
      'option_group_id.name' => 'activity_type',
      'name' => 'waiver_signature',
      'label' => E::ts('Waiver signed'),
      'icon' => 'fa-file-signature',
      'is_reserved' => TRUE,
      'is_active' => TRUE,
      'description' => E::ts('Signed a waiver online.'),
    ], 'match' => ['option_group_id', 'name']],
  ],
  [
    'name' => 'CustomGroup_waiver_signature',
    'entity' => 'CustomGroup',
    'cleanup' => 'never',
    'update' => 'unmodified',
    'params' => ['version' => 4, 'values' => [
      'name' => 'waiver_signature',
      'title' => E::ts('Waiver signature'),
      'extends' => 'Activity',
      'extends_entity_column_value:name' => ['waiver_signature'],
      'style' => 'Inline',
      'is_reserved' => TRUE,
      'is_active' => TRUE,
    ], 'match' => ['name']],
  ],
];

$fields = [
  // name => [label, data type, html type, extra]
  'version' => [E::ts('Version signed'), 'EntityReference', 'Autocomplete-Select', ['fk_entity' => 'WaiverVersion']],
  'expires' => [E::ts('Good through'), 'Date', 'Select Date', ['date_format' => 'yy-mm-dd']],
  'children' => [E::ts('Children signed for'), 'Memo', 'TextArea', []],
  'record' => [E::ts('Signed record'), 'Memo', 'TextArea', []],
  'record_hash' => [E::ts('Record hash (SHA-256)'), 'String', 'Text', []],
];
$weight = 0;
foreach ($fields as $name => [$label, $type, $html, $extra]) {
  $records[] = [
    'name' => "CustomField_waiver_signature_$name",
    'entity' => 'CustomField',
    'cleanup' => 'never',
    'update' => 'unmodified',
    'params' => ['version' => 4, 'values' => [
      'custom_group_id.name' => 'waiver_signature',
      'name' => $name,
      'label' => $label,
      'data_type' => $type,
      'html_type' => $html,
      'weight' => ++$weight,
      'is_view' => TRUE,
      'is_searchable' => in_array($name, ['version', 'expires'], TRUE),
      'is_active' => TRUE,
    ] + $extra, 'match' => ['custom_group_id', 'name']],
  ];
}

// A reminder names activity types by value, which CiviCRM only gives the
// type when it is made, above. So on install this is declared on the second
// pass (CRM_Waivers_Upgrader::postInstall runs it).
$type = CRM_Core_PseudoConstant::getKey('CRM_Activity_BAO_Activity', 'activity_type_id', 'waiver_signature');
if (!$type) {
  return $records;
}
$records[] = [
  'name' => 'ActionSchedule_waiver_signature_copy',
  'entity' => 'ActionSchedule',
  'cleanup' => 'never',
  'update' => 'unmodified',
  'params' => ['version' => 4, 'values' => [
    'name' => 'waiver_signature_copy',
    'title' => E::ts('Email signers their signed waiver'),
    'mapping_id:name' => 'activity_type',
    'entity_value' => [$type],
    'entity_status' => [CRM_Core_PseudoConstant::getKey('CRM_Activity_BAO_Activity', 'activity_status_id', 'Completed')],
    // The activity's target: the signer.
    'recipient' => '3',
    'limit_to' => 1,
    'start_action_date' => 'activity_date_time',
    'start_action_offset' => 0,
    'start_action_unit' => 'hour',
    'start_action_condition' => 'after',
    'mode' => 'Email',
    'subject' => E::ts('Your signed {activity.subject}'),
    'body_html' => '<p>' . E::ts('Hi %1,', [1 => '{contact.first_name}']) . '</p>'
      . '<p>' . E::ts('Thanks for signing. Keep this email: it links to your signed copy.') . '</p>'
      . '<p><a href="{waiver.copyUrl}">' . E::ts('Your signed %1', [1 => '{activity.subject}']) . '</a>. {waiver.goodThrough}</p>'
      . '<p><small>' . E::ts("Your signature's fingerprint (SHA-256): %1. The signed copy shows the same one; if they ever differ, the copy has been changed.", [1 => '{waiver.recordHash}']) . '</small></p>',
    'is_active' => TRUE,
  ], 'match' => ['name']],
];

return $records;

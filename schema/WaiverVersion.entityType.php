<?php
use CRM_Waivers_ExtensionUtil as E;

return [
  'name' => 'WaiverVersion',
  'table' => 'civicrm_waiver_version',
  'class' => 'CRM_Waivers_DAO_WaiverVersion',
  'getInfo' => fn() => [
    'title' => E::ts('WaiverVersion'),
    'title_plural' => E::ts('WaiverVersions'),
    'description' => E::ts('FIXME'),
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique WaiverVersion ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'contact_id' => [
      'title' => E::ts('Contact ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'description' => E::ts('FK to Contact'),
      'entity_reference' => [
        'entity' => 'Contact',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
  ],
  'getIndices' => fn() => [],
  'getPaths' => fn() => [],
];

<?php
use CRM_Waivers_ExtensionUtil as E;

/**
 * The wording of a waiver. A draft can be edited; once it has a start date
 * it is published and can never change or be deleted, so every signature
 * keeps pointing at exactly the text that was signed. New wording is a new
 * version.
 */
return [
  'name' => 'WaiverVersion',
  'table' => 'civicrm_waiver_version',
  'class' => 'CRM_Waivers_DAO_WaiverVersion',
  'getInfo' => fn() => [
    'title' => E::ts('Waiver Version'),
    'title_plural' => E::ts('Waiver Versions'),
    'description' => E::ts('The wording of a waiver, fixed once published'),
    'log' => TRUE,
    'icon' => 'fa-file-contract',
    'label_field' => 'version',
  ],
  'getIndices' => fn() => [
    'UI_waiver_version' => [
      'fields' => ['waiver_id' => TRUE, 'version' => TRUE],
      'unique' => TRUE,
    ],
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
    'waiver_id' => [
      'title' => E::ts('Waiver'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'required' => TRUE,
      'entity_reference' => [
        'entity' => 'Waiver',
        'key' => 'id',
        'on_delete' => 'RESTRICT',
      ],
      'pseudoconstant' => [
        'table' => 'civicrm_waiver',
        'key_column' => 'id',
        'name_column' => 'name',
        'label_column' => 'title',
      ],
    ],
    'version' => [
      'title' => E::ts('Version'),
      'sql_type' => 'varchar(64)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => E::ts('A label for this wording, like "2027-1"; part of the signed text'),
      'input_attrs' => ['maxlength' => 64],
    ],
    'title' => [
      'title' => E::ts('Heading'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'required' => TRUE,
      'input_attrs' => ['maxlength' => 255],
    ],
    'intro' => [
      'title' => E::ts('Introduction'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
    ],
    'clauses' => [
      'title' => E::ts('Clauses'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'required' => TRUE,
      'description' => E::ts('The clauses everyone initials, in order: a list of {title, text}'),
      'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
    ],
    'guardian_clauses' => [
      'title' => E::ts('Clauses for guardians'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'description' => E::ts('Added after the others, and initialled too, when someone signs for children: a list of {title, text}'),
      'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
    ],
    'agreement' => [
      'title' => E::ts('Agreement'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'required' => TRUE,
      'description' => E::ts('The closing statement signers agree to, above where they type their name'),
    ],
    'starts' => [
      'title' => E::ts('Starts'),
      'sql_type' => 'date',
      'input_type' => 'Select Date',
      'description' => E::ts("The day this wording takes over, in the waiver's time zone. Empty: a draft. Setting it publishes the version, which then cannot change."),
      'input_attrs' => ['format_type' => 'activityDate'],
    ],
    'text_hash' => [
      'title' => E::ts('Text hash'),
      'sql_type' => 'char(64)',
      'input_type' => 'Text',
      'readonly' => TRUE,
      'description' => E::ts('SHA-256 of the text as signed, set on publishing'),
    ],
    'guardian_text_hash' => [
      'title' => E::ts('Text hash with guardian clauses'),
      'sql_type' => 'char(64)',
      'input_type' => 'Text',
      'readonly' => TRUE,
      'description' => E::ts('SHA-256 of the text as signed for children, set on publishing'),
    ],
    'created_date' => [
      'title' => E::ts('Created'),
      'sql_type' => 'timestamp',
      'input_type' => NULL,
      'readonly' => TRUE,
      'default' => 'CURRENT_TIMESTAMP',
    ],
  ],
  'getPaths' => fn() => [],
];

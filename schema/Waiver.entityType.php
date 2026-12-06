<?php
use CRM_Waivers_ExtensionUtil as E;

/**
 * A waiver people sign: what it is for, and the rules for signing it. The
 * wording itself is in its versions (WaiverVersion); the one in force is the
 * latest that has started.
 */
return [
  'name' => 'Waiver',
  'table' => 'civicrm_waiver',
  'class' => 'CRM_Waivers_DAO_Waiver',
  'getInfo' => fn() => [
    'title' => E::ts('Waiver'),
    'title_plural' => E::ts('Waivers'),
    'description' => E::ts('A waiver people sign, and the rules for signing it'),
    'log' => TRUE,
    'icon' => 'fa-file-signature',
    'label_field' => 'title',
  ],
  'getIndices' => fn() => [
    'UI_name' => [
      'fields' => ['name' => TRUE],
      'unique' => TRUE,
    ],
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique Waiver ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'name' => [
      'title' => E::ts('Name'),
      'sql_type' => 'varchar(64)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => E::ts('Machine name, used in links and by other code'),
      'input_attrs' => ['maxlength' => 64],
    ],
    'title' => [
      'title' => E::ts('Title'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => E::ts('What signers see it called'),
      'input_attrs' => ['maxlength' => 255],
    ],
    'description' => [
      'title' => E::ts('Description'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'description' => E::ts('Shown above the waiver on the signing page. Not part of what is signed.'),
    ],
    'is_active' => [
      'title' => E::ts('Enabled'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
      'description' => E::ts('Can be signed'),
    ],
    'adult_age' => [
      'title' => E::ts('Age of majority'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'default' => 18,
      'description' => E::ts('Signers must be at least this old; anyone younger is a child, signed for by a parent or guardian'),
    ],
    'max_children' => [
      'title' => E::ts('Children per signature'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'default' => 6,
      'description' => E::ts('How many children a parent or guardian can sign for at once. 0: nobody signs for children.'),
    ],
    'ask_dob' => [
      'title' => E::ts('Ask date of birth'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
      'description' => E::ts('Ask signers their date of birth and check their age. Otherwise they confirm they are of age.'),
    ],
    'ask_phone' => [
      'title' => E::ts('Ask phone'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'ask_emergency' => [
      'title' => E::ts('Ask emergency contact'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'record_ip' => [
      'title' => E::ts('Record IP address'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
      'description' => E::ts("Keep the signer's IP address and browser with the signature, as evidence of who signed"),
    ],
    'expires' => [
      'title' => E::ts('Signatures last'),
      'sql_type' => 'varchar(32)',
      'input_type' => 'Text',
      'required' => TRUE,
      'default' => 'never',
      'description' => E::ts('"never"; "year" (to December 31); "MM-DD" (to the next such date, like "03-31"); or an ISO 8601 period from signing, like "P1Y"'),
      'input_attrs' => ['maxlength' => 32],
    ],
    'keep_years' => [
      'title' => E::ts('Keep signatures for (years)'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'description' => E::ts('Delete each signature this many years after it runs out, or after the youngest child signed for comes of age if that is later. Empty: keep them forever. Deleted signatures cannot be recovered.'),
      'add' => '0.1',
    ],
    'timezone' => [
      'title' => E::ts('Time zone'),
      'sql_type' => 'varchar(64)',
      'input_type' => 'Text',
      'description' => E::ts("The time zone dates are counted in, like America/New_York. Empty: the site's."),
      'input_attrs' => ['maxlength' => 64],
    ],
  ],
  'getPaths' => fn() => [],
];

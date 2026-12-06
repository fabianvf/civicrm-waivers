<?php

use CRM_Waivers_ExtensionUtil as E;

/**
 * Deletes, daily, the signatures each waiver no longer keeps. Waivers
 * without "keep signatures for" are never touched, so this does nothing
 * until someone sets it.
 */
return [
  [
    'name' => 'Job_waivers_purge',
    'entity' => 'Job',
    'cleanup' => 'always',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => E::ts('Delete old waiver signatures'),
        'description' => E::ts("Deletes the signatures each waiver's \"keep signatures for\" setting no longer keeps. Waivers without the setting are never touched."),
        'run_frequency' => 'Daily',
        'api_entity' => 'Job',
        'api_action' => 'waiverpurge',
        'parameters' => '',
        'is_active' => TRUE,
      ],
    ],
  ],
];

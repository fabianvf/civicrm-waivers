<?php

// The unit tests (tests/unit) need only Composer's autoloader. The headless
// ones (tests/phpunit, run with CIVICRM_UF=UnitTests) also boot CiviCRM
// through cv, with civix's bootstrap.
require_once __DIR__ . '/../vendor/autoload.php';
if (getenv('CIVICRM_UF') === 'UnitTests') {
  require_once __DIR__ . '/phpunit/bootstrap.php';
}

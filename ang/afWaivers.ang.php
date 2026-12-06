<?php

// The waivers extension's FormBuilder pieces: the signing elements
// (<crm-waiver-text>, <crm-waiver-sign>; Civi\Waivers\AfformSigning on the
// server) and the clause list input type (for WaiverVersion's clauses).
// Exporting the elements makes FormBuilder load this module on any form
// that uses them.
return [
  'js' => [
    'ang/afWaivers.js',
    'ang/afWaivers/*.js',
  ],
  'css' => ['css/waivers.css'],
  'partials' => ['ang/afWaivers'],
  'requires' => ['crmUi', 'crmUtil'],
  'exports' => [
    'af-waiver-clauses' => 'E',
    'crm-waiver-text' => 'E',
    'crm-waiver-sign' => 'E',
    'crm-waiver-asks' => 'A',
  ],
];

<?php

// The waivers extension's FormBuilder pieces: the clause list input type
// (for WaiverVersion's clause fields).
return [
  'js' => [
    'ang/afWaivers.js',
    'ang/afWaivers/*.js',
  ],
  'partials' => ['ang/afWaivers'],
  'requires' => ['crmUi', 'crmUtil'],
  'exports' => [
    'af-waiver-clauses' => 'E',
  ],
];

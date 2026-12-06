<?php
// Lets FormBuilder write versions (ang/afformWaiverVersion.aff.html). The
// BAO refuses to change a published one, whatever form it comes through.
return [
  'type' => 'primary',
  'defaults' => "{
    actions: {create: true, update: true}
  }",
  'boilerplate' => [
    ['#tag' => 'af-field', 'name' => 'version'],
  ],
];

<?php
// Lets FormBuilder edit waivers' settings (ang/afformWaiver.aff.html).
return [
  'type' => 'primary',
  'defaults' => "{
    actions: {create: true, update: true}
  }",
  'boilerplate' => [
    ['#tag' => 'af-field', 'name' => 'title'],
  ],
];

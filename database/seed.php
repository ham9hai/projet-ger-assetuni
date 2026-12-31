<?php
// Run once after the schema: php database/seed.php  (fictitious data only)
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../includes/app.php';
$hash = password_hash('Demo#Pass2026', PASSWORD_DEFAULT);
foreach ([['Amina Student','student'],['Yacine Student','student'],['Meriem Manager','manager'],['Adel Admin','admin']] as [$n,$r]) {
    q('INSERT INTO users(full_name,email,password_hash,role,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',
      [$n, strtolower(explode(' ', $n)[0]) . '@demo.test', $hash, $r]);
}
q("INSERT INTO laboratories(id,name,location) VALUES(1,'Electronics Lab','Block A, room 12'),(2,'Networks Lab','Block B, room 3')");
foreach ([
  ['ARD-001','Arduino Uno kit','Microcontrollers',1],
  ['ARD-002','Arduino Uno kit','Microcontrollers',1],
  ['OSC-001','Digital oscilloscope','Measurement',1],
  ['RPI-001','Raspberry Pi 4 kit','Computers',2],
  ['RTR-001','Training router','Networking',2],
  ['3DP-001','3D printer','Fabrication',1],
  ['LAP-001','Lab laptop','Computers',2],
  ['MIC-001','Digital microscope','Measurement',1],
  ['MLT-001','Digital multimeter','Measurement',1],
  ['SWT-001','Managed network switch','Networking',2],
  ['PRJ-001','Portable projector','Audiovisual',2],
] as $e) {
    q('INSERT INTO equipment(asset_code,name,category,lab_id,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())', $e);
}
echo "Seeded.\n";

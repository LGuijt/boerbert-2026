<?php
require __DIR__.'/lib.php';

foreach(FACILITIES as $id=>$f) q('INSERT IGNORE INTO facilities (id) VALUES (?)',[$id]);
foreach(UNITS as $g=>$u) for($i=0;$i<$u['n'];$i++) q('INSERT IGNORE INTO units (grp,nr) VALUES (?,?)',[$g,$i]);

q('INSERT IGNORE INTO users (username,name,role,password_hash,must_change) VALUES (?,?,?,?,1)',
  ['bert','Bert','admin',password_hash(OWNER_START_PW,PASSWORD_DEFAULT)]);
q('INSERT IGNORE INTO passes (nr,uid,pin_hash) VALUES (?,?,?)',['1001','A20E9451',password_hash('123456',PASSWORD_DEFAULT)]);
q('INSERT IGNORE INTO passes (nr,uid,pin_hash) VALUES (?,?,?)',['1002','92237F51',password_hash('567890',PASSWORD_DEFAULT)]);
echo 'Seeded.';
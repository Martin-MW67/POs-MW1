<?php
require __DIR__.'/db.php';
$pdo = db();

// Detectar columnas existentes
$cols = $pdo->query("PRAGMA table_info(cierres_caja)")->fetchAll(PDO::FETCH_ASSOC);
$names = array_map(fn($c)=>$c['name'], $cols);

if (!in_array('total_pagos',$names)) {
  $pdo->exec("ALTER TABLE cierres_caja ADD COLUMN total_pagos NUMERIC NOT NULL DEFAULT 0;");
  echo "✅ Agregada columna total_pagos\n";
}
if (!in_array('neto_dia',$names)) {
  $pdo->exec("ALTER TABLE cierres_caja ADD COLUMN neto_dia NUMERIC NOT NULL DEFAULT 0;");
  echo "✅ Agregada columna neto_dia\n";
}
echo "✔️ Migración lista\n";

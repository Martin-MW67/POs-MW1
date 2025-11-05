<?php
require_once __DIR__.'/functions.php';
require_login();
$u = current_user();

// KPIs del día
$ventas_hoy = total_ventas_hoy();
$pagos_hoy  = total_pagos_hoy();
$neto_hoy   = $ventas_hoy - $pagos_hoy;

// util
function tile($href,$emoji,$titulo,$desc,$adminOnly=false){
  $isAdmin = is_admin();
  if ($adminOnly && !$isAdmin) return '';
  return '
    <a class="tile" href="'.$href.'">
      <div class="tile-emoji">'.$emoji.'</div>
      <div class="tile-title">'.$titulo.'</div>
      <div class="tile-desc">'.$desc.'</div>
    </a>
  ';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>MexWare · Panel</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<div class="topbar">
  <div class="brand">MexWare</div>
  <nav>
    <a href="index.php" class="active">Panel</a>
    <a href="almacen.php">Almacén</a>
    <a href="ventas.php">Ventas</a>
    <?php if(is_admin()): ?>
      <a href="corte.php">Corte</a>
      <a href="pagos.php">Pagos</a>
      <a href="proveedores.php">Proveedores</a>
      <a href="reporte_ventas.php">Historial</a>
    <?php endif; ?>
    <a href="logout.php">Salir (<?=h($u['nombre'])?>)</a>
  </nav>
</div>

<div class="container">

  <div class="card kpis">
    <div>
      <div class="kpi-label">Ventas de hoy</div>
      <div class="kpi-value">$<?=number_format($ventas_hoy,2)?></div>
    </div>
    <div>
      <div class="kpi-label">Pagos a proveedor (hoy)</div>
      <div class="kpi-value">$<?=number_format($pagos_hoy,2)?></div>
    </div>
    <div>
      <div class="kpi-label">Neto del día</div>
      <div class="kpi-value <?=$neto_hoy<0?'neg':''?>">$<?=number_format($neto_hoy,2)?></div>
    </div>
    <div class="role-badge"><span class="badge">Rol: <?=h($u['role'])?></span></div>
  </div>

  <div class="grid tiles">
    <?= tile('almacen.php',        '📦', 'Almacén',      'Alta y edición de productos'); ?>
    <?= tile('compra.php',         '⬆️', 'Entrada',      'Sumar stock por SKU'); ?>
    <?= tile('ventas.php',         '🧾', 'Ventas',       'Carrito rápido por SKU'); ?>
    <?= tile('corte.php',          '🧮', 'Corte del día','Ventas · Pagos · Neto', true); ?>
    <?= tile('pagos.php',          '💸', 'Pagos',        'Registrar pagos a proveedores', true); ?>
    <?= tile('proveedores.php',    '🏭', 'Proveedores',  'Alta y listado de proveedores', true); ?>
    <?= tile('reporte_ventas.php', '📅', 'Historial',    'Ventas por rango de fechas', true); ?>
    <?php /* Si luego agregas usuarios:
           echo tile('usuarios.php','🛡️','Usuarios','Altas y roles', true); */ ?>
  </div>

</div>
</body>
</html>

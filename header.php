<?php require_once __DIR__.'/functions.php'; require_login(); $u=current_user();
$active = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="es"><head>
<meta charset="utf-8"><title>MexWare</title>
<link rel="stylesheet" href="assets/styles.css">
</head><body>
<div class="topbar">
  <div class="brand">MexWare</div>
  <nav>
    <a href="index.php"   class="<?= $active==='index.php'   ? 'active':'' ?>">Panel</a>
    <a href="almacen.php" class="<?= $active==='almacen.php' ? 'active':'' ?>">Almacén</a>
    <a href="ventas.php"  class="<?= $active==='ventas.php'  ? 'active':'' ?>">Ventas</a>
    <a href="corte.php">Corte</a>
    <a href="pagos.php">Pagos</a>
    <a href="proveedores.php">Proveedores</a>
    <a href="reporte_ventas.php">Historial</a>

    <a href="logout.php">Salir (<?=h($u['nombre'])?>)</a>
  </nav>
</div>
<div class="container">

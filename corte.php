<?php
require_once __DIR__.'/header.php';
// (opcional) Solo Admin:
if (!is_admin()) { echo "<p style='color:red'>Acceso solo para administradores.</p>"; exit; }

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='finalizar') {
  try{
    $tv = total_ventas_hoy();
    $tp = total_pagos_hoy();
    $uid = current_user()['id'] ?? null;
    $cierre_id = cierre_caja_crear($tv, $tp, $uid);
    $msg = "✅ Corte #$cierre_id registrado. Ventas: $".number_format($tv,2)." · Pagos: $".number_format($tp,2)." · Neto: $".number_format($tv-$tp,2);
  }catch(Throwable $e){ $msg = "❌ ".$e->getMessage(); }
}

// Datos para la vista
$ventas = ventas_listar_hoy();
$totalV = total_ventas_hoy();
$totalP = total_pagos_hoy();
$neto   = $totalV - $totalP;
$cierres = cierres_listar(7);
?>
<div class="card">
  <h2>Corte del día</h2>
  <?php if($msg): ?><p><?=$msg?></p><?php endif; ?>

  <table class="table">
    <thead><tr><th>Folio</th><th>Fecha</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach($ventas as $v): ?>
        <tr><td>#<?= (int)$v['id'] ?></td><td><?= h($v['fecha']) ?></td><td>$<?= number_format($v['total'],2) ?></td></tr>
      <?php endforeach; ?>
      <?php if(!$ventas): ?><tr><td colspan="3">No hay ventas hoy.</td></tr><?php endif; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="2" style="text-align:right">TOTAL VENTAS</th><th>$<?=number_format($totalV,2)?></th></tr>
      <tr><th colspan="2" style="text-align:right">TOTAL PAGOS A PROVEEDORES</th><th>$<?=number_format($totalP,2)?></th></tr>
      <tr><th colspan="2" style="text-align:right">NETO DEL DÍA</th><th>$<?=number_format($neto,2)?></th></tr>
    </tfoot>
  </table>

  <form method="post" class="mt-3" style="display:inline">
    <input type="hidden" name="action" value="finalizar">
    <button class="btn" <?= $totalV<=0 && $totalP<=0 ? 'disabled' : '' ?>>Finalizar día</button>
  </form>

  <!-- Exportar CSV con ventas/pagos/neto -->
  <form method="post" class="mt-3" style="display:inline">
    <input type="hidden" name="action" value="csv">
    <button class="btn secondary">Exportar CSV</button>
  </form>
</div>

<div class="card">
  <h3>Cierres recientes</h3>
  <table class="table">
    <thead><tr><th>ID</th><th>Fecha</th><th>Ventas</th><th>Pagos</th><th>Neto</th><th>Creado</th></tr></thead>
    <tbody>
      <?php foreach($cierres as $c): ?>
        <tr>
          <td>#<?= (int)$c['id'] ?></td>
          <td><?= h($c['fecha_corte']) ?></td>
          <td>$<?= number_format($c['total_ventas'],2) ?></td>
          <td>$<?= number_format($c['total_pagos'],2) ?></td>
          <td>$<?= number_format($c['neto_dia'],2) ?></td>
          <td><?= h($c['creado_en']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$cierres): ?><tr><td colspan="6">Sin cierres.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

</div></body></html>

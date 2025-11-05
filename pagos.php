<?php
require_once __DIR__.'/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='pagar') {
  $prov_id = (int)($_POST['proveedor_id'] ?? 0);
  $monto   = (float)($_POST['monto'] ?? 0);
  $nota    = trim($_POST['nota'] ?? '');
  try{
    if($prov_id<=0 || $monto<=0) throw new Exception('Datos inválidos');
    pago_proveedor_crear($prov_id,$monto,$nota);
    $msg = '✅ Pago registrado';
  }catch(Throwable $e){ $msg = '❌ '.$e->getMessage(); }
}

$proveedores = proveedores_listar();
$pagos_hoy   = pagos_proveedor_listar_hoy();
$total_hoy   = total_pagos_hoy();
?>
<div class="card">
  <h2>Pagos a proveedores</h2>
  <?php if($msg): ?><p><?=$msg?></p><?php endif; ?>
  <form method="post" class="grid cols-2">
    <input type="hidden" name="action" value="pagar">
    <label>Proveedor<br>
      <select class="input" name="proveedor_id" required>
        <option value="">-- Selecciona --</option>
        <?php foreach($proveedores as $p): ?>
          <option value="<?=$p['id']?>"><?=h($p['nombre'])?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Monto<br><input class="input" type="number" step="0.01" name="monto" required></label>
    <label class="cols-2">Nota (opcional)<br><input class="input" name="nota" placeholder="concepto, factura, etc."></label>
    <button class="btn">Registrar pago</button>
  </form>
</div>

<div class="card">
  <h3>Pagos de hoy</h3>
  <table class="table">
    <thead><tr><th>Hora</th><th>Proveedor</th><th>Monto</th><th>Nota</th></tr></thead>
    <tbody>
      <?php foreach($pagos_hoy as $p): ?>
        <tr>
          <td><?= h($p['fecha']) ?></td>
          <td><?= h($p['proveedor']) ?></td>
          <td>$<?= number_format($p['monto'],2) ?></td>
          <td><?= h($p['nota']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$pagos_hoy): ?><tr><td colspan="4">Sin pagos hoy.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><th colspan="2" style="text-align:right">TOTAL HOY</th><th>$<?=number_format($total_hoy,2)?></th><th></th></tr></tfoot>
  </table>
</div>

</div></body></html>

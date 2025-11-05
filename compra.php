<?php
require_once __DIR__.'/header.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $sku = trim($_POST['sku'] ?? '');
  $cant = max(1, (int)($_POST['cantidad'] ?? 1));
  $costo = (float)($_POST['costo'] ?? 0);
  $provNom = trim($_POST['proveedor'] ?? 'Proveedor Genérico');

  try{
    $p = producto_por_sku($sku);
    if(!$p) throw new Exception('SKU no encontrado');
    $prov = proveedor_por_nombre($provNom);
    $prov_id = $prov ? $prov['id'] : proveedor_crear($provNom);
    $compra_id = compra_crear(today(), $prov_id, [[ $p['id'], $cant, $costo ]]);
    $msg = "✅ Compra #$compra_id registrada. +$cant a {$p['nombre']}";
  }catch(Throwable $e){ $msg = '❌ '.$e->getMessage(); }
}
?>
<div class="card">
  <h2>Entrada a inventario</h2>
  <?php if($msg): ?><p><?=$msg?></p><?php endif; ?>
  <form method="post" class="grid">
    <label>SKU<br><input class="input" name="sku" required></label>
    <label>Cantidad<br><input class="input" type="number" name="cantidad" value="1" min="1" required></label>
    <label>Costo unit.<br><input class="input" type="number" step="0.01" name="costo" value="0"></label>
    <label>Proveedor<br><input class="input" name="proveedor" placeholder="Proveedor Genérico"></label>
    <button class="btn">Registrar entrada</button>
  </form>
</div>

<?php /* cierre layout */ ?>
</div></body></html>

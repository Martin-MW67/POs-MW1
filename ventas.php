<?php
require_once __DIR__.'/header.php';

if(!isset($_SESSION['cart'])) $_SESSION['cart'] = []; // cart: sku => [id,nombre,precio,cant,stock]

/* ========== Carrito / ventas ========== */
$msg = '';
$nota_cambio = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='add') {
  $sku = trim($_POST['sku'] ?? ''); 
  $cant = max(1,(int)($_POST['cantidad']??1));
  $p = producto_por_sku($sku);
  if(!$p){ 
    $msg = '❌ SKU no encontrado'; 
  } else {
    if(!isset($_SESSION['cart'][$sku])){
      $_SESSION['cart'][$sku] = [
        'id'=>$p['id'],'nombre'=>$p['nombre'],
        'precio'=>$p['precio'],'cant'=>0,'stock'=>$p['stock']
      ];
    }
    $_SESSION['cart'][$sku]['cant'] += $cant;
  }
}

if (($_GET['del'] ?? '') !== '') { unset($_SESSION['cart'][$_GET['del']]); }

$cart = $_SESSION['cart'];
$total = 0; foreach($cart as $it){ $total += $it['cant'] * $it['precio']; }

// Finalizar venta con efectivo y cambio
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='sell') {
  $efectivo = (float)($_POST['efectivo'] ?? 0);
  $total_venta = $total;

  if ($total_venta <= 0) {
    $msg = '❌ Carrito vacío';
  } elseif ($efectivo < $total_venta) {
    $msg = '❌ Efectivo insuficiente. Total: $'.number_format($total_venta,2).' · Recibido: $'.number_format($efectivo,2);
  } else {
    try{
      $items = [];
      foreach($cart as $sku=>$it){
        $items[] = [ $it['id'], (int)$it['cant'], (float)$it['precio'] ];
      }
      $venta_id = venta_crear(today(), $items);
      $_SESSION['cart'] = [];

      $cambio = $efectivo - $total_venta;
      $nota_cambio = "Cambio a entregar: <strong>$".number_format($cambio,2)."</strong>";
      $msg = "✅ Venta #$venta_id registrada. Total $".number_format($total_venta,2)." · Efectivo $".number_format($efectivo,2).".";
    }catch(Throwable $e){ $msg = '❌ '.$e->getMessage(); }
  }
}
?>
<div class="card">
  <h2>🧾 Ventas</h2>
  <?php if($msg): ?>
    <p class="alert <?=str_starts_with($msg,'✅')?'ok':'danger'?>">
      <?=$msg?><?php if($nota_cambio): ?><br><?=$nota_cambio?><?php endif; ?>
    </p>
  <?php endif; ?>

  <form method="post" class="grid" style="grid-template-columns:2fr 1fr 1fr auto;align-items:end;">
    <input type="hidden" name="action" value="add">
    <label>SKU<br><input class="input" name="sku" autofocus required></label>
    <label>Cantidad<br><input class="input" type="number" name="cantidad" value="1" min="1" required></label>
    <div></div>
    <button class="btn">Agregar</button>
  </form>
</div>

<div class="card">
  <h3>Carrito</h3>
  <table class="table">
    <thead><tr><th>SKU</th><th>Nombre</th><th>Precio</th><th>Cant</th><th>Subtotal</th><th></th></tr></thead>
    <tbody>
    <?php foreach($cart as $sku=>$it): ?>
      <tr>
        <td><?=h($sku)?></td>
        <td><?=h($it['nombre'])?></td>
        <td>$<?=number_format($it['precio'],2)?></td>
        <td><?= (int)$it['cant'] ?></td>
        <td>$<?=number_format($it['cant']*$it['precio'],2)?></td>
        <td><a class="btn secondary" href="?del=<?=h($sku)?>">Quitar</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if(!$cart): ?><tr><td colspan="6" class="empty">Carrito vacío</td></tr><?php endif; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="4" style="text-align:right">TOTAL</th><th>$<?=number_format($total,2)?></th><th></th></tr>
    </tfoot>
  </table>

  <form method="post" class="grid" style="grid-template-columns:1fr 1fr 1fr auto;align-items:end;margin-top:10px">
    <input type="hidden" name="action" value="sell">
    <div></div>
    <label>Efectivo recibido<br>
      <input class="input" type="number" step="0.01" min="0" name="efectivo" id="efectivo" required>
    </label>
    <label>Cambio<br>
      <input class="input" type="text" id="cambio" value="$0.00" readonly>
    </label>
    <button class="btn" <?= $total<=0?'disabled':'' ?>>Finalizar venta</button>
  </form>
</div>

<script>
(function(){
  const total = <?= json_encode(round($total, 2)) ?>;
  const $ef = document.getElementById('efectivo');
  const $ca = document.getElementById('cambio');
  function fmt(n){ return '$' + (Math.round(n*100)/100).toFixed(2); }
  function upd(){ 
    const val = parseFloat($ef.value||'0');
    const ch = val - total;
    $ca.value = fmt(ch>0 ? ch : 0);
  }
  if($ef){ $ef.addEventListener('input', upd); }
})();
</script>

</div></body></html>


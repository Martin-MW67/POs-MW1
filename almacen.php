<?php
require_once __DIR__.'/header.php';

// (Opcional) Solo admin puede crear/editar/eliminar
// if (!is_admin()) { echo "<p class='alert warn'>Acceso solo para administradores.</p></div></body></html>"; exit; }

$msg = '';

// Crear producto
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='crear') {
  $sku = trim($_POST['sku']); $nombre = trim($_POST['nombre']);
  $precio = (float)($_POST['precio'] ?? 0); $stock = (int)($_POST['stock'] ?? 0);
  try {
    if($sku && $nombre) { producto_crear($sku,$nombre,$precio,$stock); $msg='✅ Producto creado'; }
    else $msg='❌ Datos incompletos';
  } catch(Throwable $e){ $msg='❌ '.$e->getMessage(); }
}

// Actualizar producto
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='editar') {
  try {
    producto_actualizar((int)$_POST['id'], trim($_POST['nombre']), (float)$_POST['precio'], (int)$_POST['stock']);
    $msg = "✅ Producto actualizado";
  } catch(Throwable $e){ $msg = "❌ ".$e->getMessage(); }
}

// Eliminar producto
if (isset($_GET['del'])) {
  try {
    producto_eliminar((int)$_GET['del']);
    $msg = "🗑️ Producto eliminado";
  } catch(Throwable $e){ $msg = "❌ ".$e->getMessage(); }
}

$prods = producto_listar();

// Valor total (usa helper si existe)
$total_valor = function_exists('valor_total_almacen')
  ? (float)valor_total_almacen()
  : array_reduce($prods, fn($acc,$p)=>$acc + ($p['precio']*$p['stock']), 0.0);
?>
<div class="card">
  <h2>📦 Almacén</h2>
  <?php if($msg): ?>
    <p class="alert <?=str_starts_with($msg,'✅')?'ok':(str_starts_with($msg,'🗑️')?'ok':'danger')?>"><?=$msg?></p>
  <?php endif; ?>

  <form method="post" class="grid cols-2">
    <input type="hidden" name="action" value="crear">
    <label>SKU<br><input class="input" name="sku" required></label>
    <label>Nombre<br><input class="input" name="nombre" required></label>
    <label>Precio<br><input class="input" type="number" step="0.01" min="0" name="precio" required></label>
    <label>Stock inicial<br><input class="input" type="number" min="0" name="stock" required></label>
    <button class="btn">Guardar</button>
  </form>
</div>

<div class="card">
  <h3>Existencias</h3>
  <table class="table">
    <thead>
      <tr>
        <th>SKU</th><th>Nombre</th><th>Precio</th><th>Stock</th><th>Valor</th><th class="actions">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach($prods as $p): $valorFila = (float)$p['precio'] * (int)$p['stock']; ?>
      <tr>
        <form method="post">
          <input type="hidden" name="action" value="editar">
          <input type="hidden" name="id" value="<?=$p['id']?>">
          <td><?=h($p['sku'])?></td>
          <td><input class="input" name="nombre" value="<?=h($p['nombre'])?>"></td>
          <td><input class="input" type="number" step="0.01" min="0" name="precio" value="<?=h($p['precio'])?>"></td>
          <td><input class="input" type="number" min="0" name="stock" value="<?=h($p['stock'])?>"></td>
          <td>$<?=number_format($valorFila,2)?></td>
          <td class="actions">
            <button class="btn" title="Guardar cambios" style="padding:6px 10px">💾</button>
            <a class="btn secondary" href="?del=<?=$p['id']?>" onclick="return confirm('¿Eliminar este producto?')">🗑️</a>
          </td>
        </form>
      </tr>
    <?php endforeach; ?>
    <?php if(!$prods): ?>
      <tr><td colspan="6" class="empty">No hay productos registrados.</td></tr>
    <?php endif; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="4" style="text-align:right">💰 Valor total del almacén</th>
        <th colspan="2">$<?=number_format($total_valor,2)?></th>
      </tr>
    </tfoot>
  </table>
</div>

</div></body></html>

<?php
require_once __DIR__.'/header.php';

$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='crear') {
  $nom = trim($_POST['nombre'] ?? '');
  $tel = trim($_POST['telefono'] ?? '');
  $eml = trim($_POST['email'] ?? '');
  try{
    if(!$nom) throw new Exception('Nombre requerido');
    proveedor_crear($nom,$tel,$eml);
    $msg = '✅ Proveedor creado';
  }catch(Throwable $e){ $msg = '❌ '.$e->getMessage(); }
}
$lista = proveedores_listar();
?>
<div class="card">
  <h2>Proveedores</h2>
  <?php if($msg): ?><p><?=$msg?></p><?php endif; ?>
  <form method="post" class="grid cols-2">
    <input type="hidden" name="action" value="crear">
    <label>Nombre<br><input class="input" name="nombre" required></label>
    <label>Teléfono<br><input class="input" name="telefono"></label>
    <label class="cols-2">Email<br><input class="input" type="email" name="email"></label>
    <button class="btn">Guardar</button>
  </form>
</div>

<div class="card">
  <h3>Lista</h3>
  <table class="table">
    <thead><tr><th>Nombre</th><th>Teléfono</th><th>Email</th></tr></thead>
    <tbody>
      <?php foreach($lista as $p): ?>
        <tr>
          <td><?=h($p['nombre'])?></td>
          <td><?=h($p['telefono'])?></td>
          <td><?=h($p['email'])?></td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$lista): ?><tr><td colspan="3">Sin proveedores.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

</div></body></html>

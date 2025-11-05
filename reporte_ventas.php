<?php
require_once __DIR__.'/header.php';
if (!is_admin()) { echo "<p style='color:red'>Acceso solo para administradores.</p>"; exit; }

$fecha_ini = $_GET['ini'] ?? date('Y-m-01');   // primer día del mes
$fecha_fin = $_GET['fin'] ?? date('Y-m-d');    // hoy
$totalPeriodo = 0;
$ventas = [];

if (isset($_GET['filtrar'])) {
    $st = db()->prepare('SELECT id, fecha, total FROM ventas 
                         WHERE fecha BETWEEN ? AND ? ORDER BY fecha DESC');
    $st->execute([$fecha_ini,$fecha_fin]);
    $ventas = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach($ventas as $v){ $totalPeriodo += $v['total']; }
}

// Exportar CSV
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=reporte_ventas_'.date('Ymd').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Fecha','Total']);
    foreach($ventas as $v){ fputcsv($out, [$v['id'],$v['fecha'],$v['total']]); }
    fputcsv($out, []); fputcsv($out, ['TOTAL PERIODO',$totalPeriodo]);
    fclose($out); exit;
}
?>
<div class="card">
  <h2>📅 Historial de Ventas</h2>

  <form method="get" class="grid cols-2">
    <label>Desde<br><input class="input" type="date" name="ini" value="<?=h($fecha_ini)?>"></label>
    <label>Hasta<br><input class="input" type="date" name="fin" value="<?=h($fecha_fin)?>"></label>
    <button class="btn" name="filtrar" value="1">Filtrar</button>
    <?php if($ventas): ?>
      <button class="btn secondary" name="csv" value="1">Exportar CSV</button>
    <?php endif; ?>
  </form>
</div>

<?php if($ventas): ?>
<div class="card">
  <table class="table">
    <thead><tr><th>Folio</th><th>Fecha</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach($ventas as $v): ?>
        <tr>
          <td>#<?=$v['id']?></td>
          <td><?=$v['fecha']?></td>
          <td>$<?=number_format($v['total'],2)?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th colspan="2" style="text-align:right">TOTAL DEL PERIODO</th>
          <th>$<?=number_format($totalPeriodo,2)?></th></tr>
    </tfoot>
  </table>
</div>
<?php elseif(isset($_GET['filtrar'])): ?>
<div class="card"><p>No hay ventas en ese rango.</p></div>
<?php endif; ?>

</div></body></html>

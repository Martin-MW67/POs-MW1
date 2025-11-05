<?php
require_once __DIR__ . '/db.php';
session_start();

/* ========== Helpers sesión/rol ========== */
function current_user(){ return $_SESSION['user'] ?? null; }
function require_login(){ if(!current_user()){ header('Location: login.php'); exit; } }
function is_admin(){ return current_user() && (current_user()['role'] ?? '') === 'ADMIN'; }
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function today(){ return (new DateTime('now'))->format('Y-m-d'); }

/* ========== Productos ========== */
function producto_por_sku($sku){
  $st = db()->prepare('SELECT * FROM productos WHERE sku=?');
  $st->execute([$sku]);
  return $st->fetch(PDO::FETCH_ASSOC);
}

function producto_por_id($id){
  $st = db()->prepare('SELECT * FROM productos WHERE id=?');
  $st->execute([$id]);
  return $st->fetch(PDO::FETCH_ASSOC);
}

function producto_crear($sku,$nombre,$precio,$stock){
  $st = db()->prepare('INSERT INTO productos (sku,nombre,precio,stock) VALUES (?,?,?,?)');
  $st->execute([$sku,$nombre,$precio,$stock]);
}

function producto_listar(){
  return db()->query('SELECT * FROM productos ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
}

function producto_actualizar_stock($id,$delta){
  $st = db()->prepare('UPDATE productos SET stock = stock + ? WHERE id=?');
  $st->execute([$delta,$id]);
}

/* ========== Edición y eliminación de productos ========== */
function producto_actualizar($id,$nombre,$precio,$stock){
  $st = db()->prepare('UPDATE productos SET nombre=?, precio=?, stock=? WHERE id=?');
  $st->execute([$nombre,$precio,$stock,$id]);
}

function producto_eliminar($id){
  // evita eliminar si el producto tiene ventas o compras
  $pdo = db();
  $q1 = $pdo->prepare("SELECT COUNT(*) FROM venta_items  WHERE producto_id=?");
  $q2 = $pdo->prepare("SELECT COUNT(*) FROM compra_items WHERE producto_id=?");
  $q1->execute([$id]); $q2->execute([$id]);
  $usado = (int)$q1->fetchColumn() + (int)$q2->fetchColumn();
  if($usado>0) throw new Exception("No se puede eliminar: producto con registros de movimiento");
  $pdo->prepare('DELETE FROM productos WHERE id=?')->execute([$id]);
}

/* ========== Proveedores (básico para compras y pagos) ========== */
function proveedor_por_nombre($nombre){
  $st = db()->prepare('SELECT * FROM proveedores WHERE nombre=?');
  $st->execute([$nombre]);
  return $st->fetch(PDO::FETCH_ASSOC);
}

function proveedor_crear($nombre,$tel='',$email=''){
  $st = db()->prepare('INSERT INTO proveedores (nombre,telefono,email) VALUES (?,?,?)');
  $st->execute([$nombre,$tel,$email]);
  return db()->lastInsertId();
}

function proveedores_listar(){
  return db()->query('SELECT * FROM proveedores ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
}

/* ========== Compras (entrada a inventario) ========== */
function compra_crear($fecha,$proveedor_id,$items){ // items: [[producto_id,cantidad,costo_unit],...]
  $pdo = db(); $pdo->beginTransaction();
  try{
    $total = 0; foreach($items as $it){ $total += $it[1]*$it[2]; }
    $pdo->prepare('INSERT INTO compras (fecha,proveedor_id,total) VALUES (?,?,?)')
        ->execute([$fecha,$proveedor_id,$total]);
    $compra_id = $pdo->lastInsertId();

    $sti = $pdo->prepare('INSERT INTO compra_items (compra_id,producto_id,cantidad,costo_unit) VALUES (?,?,?,?)');
    foreach($items as $it){
      $sti->execute([$compra_id,$it[0],$it[1],$it[2]]);
      producto_actualizar_stock($it[0], $it[1]); // sube stock
    }

    $pdo->commit();
    return $compra_id;
  }catch(Exception $e){
    $pdo->rollBack(); throw $e;
  }
}

/* ========== Ventas (salida de inventario) ========== */
function venta_crear($fecha,$items){ // items: [[producto_id,cantidad,precio_unit],...]
  $pdo = db(); $pdo->beginTransaction();
  try{
    // validar stock
    foreach($items as $it){
      [$pid,$cant] = [$it[0],$it[1]];
      $p = producto_por_id($pid);
      if(!$p) throw new Exception("Producto $pid no existe");
      if($p['stock'] < $cant)
        throw new Exception("Stock insuficiente de {$p['nombre']} (disp: {$p['stock']})");
    }

    $total = 0; foreach($items as $it){ $total += $it[1]*$it[2]; }
    $pdo->prepare('INSERT INTO ventas (fecha,total) VALUES (?,?)')->execute([$fecha,$total]);
    $venta_id = $pdo->lastInsertId();

    $sti = $pdo->prepare('INSERT INTO venta_items (venta_id,producto_id,cantidad,precio_unit) VALUES (?,?,?,?)');
    foreach($items as $it){
      $sti->execute([$venta_id,$it[0],$it[1],$it[2]]);
      producto_actualizar_stock($it[0], -$it[1]); // baja stock
    }

    $pdo->commit();
    return $venta_id;
  }catch(Exception $e){
    $pdo->rollBack(); throw $e;
  }
}

/* ========== Reportes y Totales ========== */
function total_ventas_dia($fecha){
  $st = db()->prepare('SELECT COALESCE(SUM(total),0) FROM ventas WHERE fecha=?');
  $st->execute([$fecha]);
  return (float)$st->fetchColumn();
}

function total_pagos_dia($fecha){
  $st = db()->prepare('SELECT COALESCE(SUM(monto),0)
                       FROM pagos_proveedor
                       WHERE date(fecha)=?');
  $st->execute([$fecha]);
  return (float)$st->fetchColumn();
}

/* ===== Pagos a proveedor ===== */
function pago_proveedor_crear($proveedor_id,$monto,$nota=''){
  $st = db()->prepare('INSERT INTO pagos_proveedor (fecha, proveedor_id, monto, nota)
                       VALUES (datetime("now","localtime"), ?, ?, ?)');
  $st->execute([$proveedor_id,$monto,$nota]);
}

function pagos_proveedor_listar_hoy(){
  $st = db()->prepare('SELECT p.*, pr.nombre proveedor
                       FROM pagos_proveedor p
                       JOIN proveedores pr ON pr.id = p.proveedor_id
                       WHERE date(p.fecha)=date("now","localtime")
                       ORDER BY p.id DESC');
  $st->execute();
  return $st->fetchAll(PDO::FETCH_ASSOC);
}

function total_pagos_hoy(){
  $st = db()->query('SELECT COALESCE(SUM(monto),0)
                     FROM pagos_proveedor
                     WHERE date(fecha)=date("now","localtime")');
  return (float)$st->fetchColumn();
}

/* ===== Ventas / Corte ===== */
function ventas_listar_hoy(){
  $st = db()->prepare('SELECT id, fecha, total FROM ventas WHERE fecha=? ORDER BY id DESC');
  $st->execute([ (new DateTime('now'))->format('Y-m-d') ]);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}

function total_ventas_hoy(){
  $st = db()->prepare('SELECT COALESCE(SUM(total),0) FROM ventas WHERE fecha=?');
  $st->execute([ (new DateTime('now'))->format('Y-m-d') ]);
  return (float)$st->fetchColumn();
}

/* ===== Cierres de caja ===== */
function cierre_caja_crear($total_ventas, $usuario_id=null){
  $pdo = db();
  $total_pagos = total_pagos_hoy();
  $neto = $total_ventas - $total_pagos;
  $hoy = (new DateTime('now'))->format('Y-m-d');

  $st = $pdo->prepare('INSERT INTO cierres_caja (fecha_corte,total_ventas,total_pagos,neto_dia,usuario_id)
                       VALUES (?,?,?,?,?)');
  $st->execute([$hoy, $total_ventas, $total_pagos, $neto, $usuario_id]);
  return $pdo->lastInsertId();
}

function cierres_listar($limit=10){
  $st = db()->prepare('SELECT * FROM cierres_caja ORDER BY id DESC LIMIT ?');
  $st->bindValue(1, (int)$limit, PDO::PARAM_INT);
  $st->execute();
  return $st->fetchAll(PDO::FETCH_ASSOC);
}

// ===== Valor total del almacén =====
function valor_total_almacen(){
  $st = db()->query('SELECT SUM(precio * stock) AS total FROM productos');
  return (float)$st->fetchColumn();
}

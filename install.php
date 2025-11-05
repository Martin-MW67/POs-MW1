<?php
// install.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require __DIR__.'/db.php';
$pdo = db();

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS pagos_proveedor (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  fecha        TEXT NOT NULL,                 -- datetime local
  proveedor_id INTEGER NOT NULL,
  monto        NUMERIC NOT NULL CHECK(monto > 0),
  nota         TEXT,
  FOREIGN KEY (proveedor_id) REFERENCES proveedores(id)
);

CREATE TABLE IF NOT EXISTS cierres_caja (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  fecha_corte   TEXT NOT NULL,                -- 'YYYY-MM-DD'
  total_ventas  NUMERIC NOT NULL DEFAULT 0,
  usuario_id    INTEGER,
  creado_en     TEXT DEFAULT CURRENT_TIMESTAMP
);

SQL;

$pdo->exec($sql);

// Crear admin inicial
$cnt = (int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
if ($cnt === 0) {
  $st = $pdo->prepare("INSERT INTO usuarios (nombre,email,pass_hash,role) VALUES (?,?,?,?)");
  $st->execute(['Administrador','admin@mexware.com', password_hash('admin123', PASSWORD_DEFAULT), 'ADMIN']);
  $msg = "✅ Admin creado: admin@mexware.com / admin123";
} else {
  $msg = "ℹ️ Admin ya existía.";
}

// Mostrar resultado
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
echo "<pre>";
echo "Ruta DB: " . realpath(__DIR__.'/data/pos.sqlite') . PHP_EOL;
echo $msg . PHP_EOL;
echo "Tablas: " . implode(', ', $tables) . PHP_EOL;
echo "</pre>";

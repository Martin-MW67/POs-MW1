<?php
require __DIR__.'/db.php';
$pdo = db();

$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")
              ->fetchAll(PDO::FETCH_COLUMN);

if (in_array('compras_items', $tables) && !in_array('compra_items', $tables)) {
    $pdo->exec("ALTER TABLE compras_items RENAME TO compra_items;");
    echo "✅ Renombrada: compras_items → compra_items\n";
} else {
    echo "ℹ️ Nada que renombrar.\n";
}

// (opcional) vista de compatibilidad si alguna parte antigua usa el plural
$pdo->exec("CREATE VIEW IF NOT EXISTS compras_items AS SELECT * FROM compra_items;");
echo "✅ Vista 'compras_items' disponible.\n";

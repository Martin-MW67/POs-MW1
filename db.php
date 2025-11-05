<?php
// db.php — conexión SQLite
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $dataDir = __DIR__ . '/data';
        if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
        $dsn = 'sqlite:' . $dataDir . '/pos.sqlite';
        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }
    return $pdo;
}

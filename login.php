<?php
require_once __DIR__.'/db.php';
session_start();

// --- Bootstrap mínimo: crea tabla 'usuarios' y admin si no existen ---
function ensure_users_schema(PDO $pdo): void {
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS usuarios (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      nombre     TEXT NOT NULL,
      email      TEXT NOT NULL UNIQUE,
      pass_hash  TEXT NOT NULL,
      role       TEXT NOT NULL CHECK(role IN ('ADMIN','EMPLOYEE')),
      is_active  INTEGER NOT NULL DEFAULT 1,
      created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
  ");
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
  if ($cnt === 0) {
    $st = $pdo->prepare("INSERT INTO usuarios (nombre,email,pass_hash,role)
                         VALUES (?,?,?,?)");
    $st->execute([
      'Administrador',
      'admin@mexware.com',
      password_hash('admin123', PASSWORD_DEFAULT),
      'ADMIN'
    ]);
  }
}

$error = '';
$pdo = db();
ensure_users_schema($pdo);  // <-- asegura la tabla y el admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email=? AND is_active=1 LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($pass, $u['pass_hash'])) {
        $_SESSION['user'] = [
            'id'     => $u['id'],
            'nombre' => $u['nombre'],
            'email'  => $u['email'],
            'role'   => $u['role']
        ];
        header('Location: index.php'); exit;
    } else {
        $error = 'Credenciales inválidas.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>MexWare Login</title>
  <link rel="stylesheet" href="assets/styles.css"><!-- ajusta ruta si tu CSS está en otro lado -->
</head>
<body>
<div class="card" style="max-width:400px;margin:40px auto;">
  <h2>Iniciar sesión</h2>
  <?php if($error): ?><p style="color:red;"><?=htmlspecialchars($error)?></p><?php endif; ?>
  <form method="post">
    <label>Email<br><input class="input" type="email" name="email" required></label><br>
    <label>Contraseña<br><input class="input" type="password" name="password" required></label><br>
    <button class="btn" type="submit">Entrar</button>
  </form>
  <p style="margin-top:8px;">Admin inicial: <code>admin@mexware.com</code> / <code>admin123</code></p>
</div>
</body>
</html>

<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: ventas.php"); exit; }
require_once 'models/Usuario.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['entrar_invitado'])) {
        $_SESSION['id_usuario'] = 0;
        $_SESSION['nombre_usuario'] = 'Cliente Invitado';
        $_SESSION['correo_usuario'] = '';
        $_SESSION['rol_usuario'] = 'cliente';
        header("Location: ventas.php");
        exit;
    }

    $u = new Usuario();
    $user = $u->validarCredenciales($_POST['correo'] ?? '', $_POST['contrasena'] ?? '');
    if ($user) {
        $_SESSION['id_usuario'] = $user['id'];
        $_SESSION['nombre_usuario'] = $user['nombre'];
        $_SESSION['correo_usuario'] = $user['correo'];
        $_SESSION['rol_usuario'] = $user['rol'];
        header("Location: ventas.php");
        exit;
    }
    $error = "Credenciales inválidas.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - OUTFIT CONTROL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: #f4f5f7; }
        .panel-marca { background: linear-gradient(150deg, #1b1f24 0%, #2d343d 100%); color: #fff; }
        .acento-ambar { color: #f59e0b; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
<div class="card border-0 shadow overflow-hidden" style="max-width: 740px; width: 100%; border-radius: 14px;">
    <div class="row g-0">
        <div class="col-md-5 panel-marca p-4 d-flex align-items-center justify-content-center">
            <h2 class="fw-bold mb-0 text-center">OUTFIT <span class="acento-ambar">CONTROL</span></h2>
        </div>
        <div class="col-md-7 bg-white p-4 p-md-5">
            <h4 class="fw-bold mb-1">Iniciar sesión</h4>
            <p class="text-muted small mb-4">Ingresa tu correo y contraseña para continuar</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Correo electrónico</label>
                    <input type="email" name="correo" class="form-control" autocomplete="off" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Contraseña</label>
                    <input type="password" name="contrasena" class="form-control" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold py-2 mb-2">Entrar al sistema</button>
            </form>

            <div class="d-grid gap-2 mt-2">
                <a href="registro.php" class="btn btn-outline-dark btn-sm fw-semibold">Crear una cuenta nueva</a>
                <form method="POST" class="d-grid">
                    <button type="submit" name="entrar_invitado" class="btn btn-link btn-sm text-muted text-decoration-none">Entrar directo sin cuenta (Invitado)</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>

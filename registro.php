<?php
session_start();
if (isset($_SESSION['id_usuario'])) { header("Location: ventas.php"); exit; }
require_once 'models/Usuario.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $pass   = $_POST['contrasena'] ?? '';
    $pass2  = $_POST['confirmar_contrasena'] ?? '';

    if ($nombre === '' || $correo === '' || $pass === '') {
        $error = "Completa todos los campos.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } elseif ($pass !== $pass2) {
        $error = "Las contraseñas no coinciden.";
    } else {
        $u = new Usuario();
        if ($u->existeCorreo($correo)) {
            $error = "Ese correo ya está registrado. Inicia sesión.";
        } else {
            $nuevoId = $u->registrar($nombre, $correo, $pass, 'cliente');
            $_SESSION['id_usuario'] = $nuevoId;
            $_SESSION['nombre_usuario'] = $nombre;
            $_SESSION['correo_usuario'] = $correo;
            $_SESSION['rol_usuario'] = 'cliente';
            header("Location: ventas.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta - OUTFIT CONTROL</title>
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
            <h4 class="fw-bold mb-1">Crear cuenta</h4>
            <p class="text-muted small mb-3">Regístrate para realizar tus compras en el sistema</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nombre completo</label>
                    <input type="text" name="nombre" class="form-control form-control-sm" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required autofocus>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Correo electrónico</label>
                    <input type="email" name="correo" class="form-control form-control-sm" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Contraseña</label>
                    <input type="password" name="contrasena" class="form-control form-control-sm" autocomplete="new-password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Confirmar contraseña</label>
                    <input type="password" name="confirmar_contrasena" class="form-control form-control-sm" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold py-2 mb-2">Registrarme y entrar</button>
                <div class="text-center">
                    <a href="index.php" class="small text-decoration-none text-dark">¿Ya tienes cuenta? <strong>Inicia sesión</strong></a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>

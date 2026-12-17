<?php
session_start();
if (!isset($_SESSION['id_usuario']) || (int)$_SESSION['id_usuario'] <= 0) { header("Location: ventas.php"); exit; }
require_once 'config/Conexion.php';
require_once 'models/Usuario.php';

$pdo = Conexion::conectar();
$uModel = new Usuario();
$idU = (int)$_SESSION['id_usuario'];
$aviso = '';
$claseAviso = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_cuenta'])) {
    try {
        $uModel->actualizarAcceso($idU, $_POST['nombre'], $_POST['correo'], $_POST['nueva_contrasena'] ?? '');
        $_SESSION['nombre_usuario'] = trim($_POST['nombre']);
        $_SESSION['correo_usuario'] = trim($_POST['correo']);
        $aviso = "Credenciales guardadas.";
    } catch (PDOException $e) {
        $aviso = "El correo ya está en uso.";
        $claseAviso = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_yape'])) {
    $numLimpio = preg_replace('/\D/', '', (string)($_POST['numero_yape'] ?? ''));
    $tit = trim($_POST['titular_yape'] ?? '');

    if (!preg_match('/^9\d{8}$/', $numLimpio)) {
        $aviso = "El número de Yape debe tener 9 dígitos y empezar con 9 (ejemplo: 987654321).";
        $claseAviso = 'danger';
    } else {
        $act = $pdo->query("SELECT qr_yape FROM config_pagos WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        $qr = $act['qr_yape'] ?? null;

        if (isset($_FILES['qr_yape']) && $_FILES['qr_yape']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['qr_yape']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0777, true);
                $qr = 'yape_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['qr_yape']['tmp_name'], __DIR__ . '/uploads/' . $qr);
            }
        }

        $stmt = $pdo->prepare("UPDATE config_pagos SET numero_yape = ?, titular_yape = ?, qr_yape = ? WHERE id = 1");
        $stmt->execute([$numLimpio, $tit, $qr]);
        $aviso = "Datos de Yape actualizados.";
    }
}

$usuario = $uModel->obtenerPorId($idU);
$yape = $pdo->query("SELECT * FROM config_pagos WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil y Yape - OUTFIT CONTROL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f5f7; }
        .barra-top { background: #1b1f24; border-bottom: 3px solid #f59e0b; }
    </style>
</head>
<body>

<header class="barra-top text-white sticky-top shadow-sm">
    <div class="container py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold fs-5">OUTFIT <span style="color:#f59e0b;">CONTROL</span></span>
        <nav class="d-flex flex-wrap gap-2">
            <a href="ventas.php" class="btn btn-outline-light btn-sm">Caja / Ventas</a>
            <?php if ($_SESSION['rol_usuario'] === 'admin'): ?>
                <a href="productos.php" class="btn btn-outline-light btn-sm">Catálogo y Variantes</a>
            <?php endif; ?>
            <a href="historial.php" class="btn btn-outline-light btn-sm">Historial</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
        </nav>
    </div>
</header>

<main class="container my-4" style="max-width: 820px;">
    <?php if ($aviso): ?>
        <div class="alert alert-<?= $claseAviso ?> py-2 small"><?= htmlspecialchars($aviso) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Cuenta y Contraseña</h6>
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nombre</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Correo</label>
                            <input type="email" name="correo" class="form-control form-control-sm" value="<?= htmlspecialchars($usuario['correo']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">Nueva contraseña (opcional)</label>
                            <input type="password" name="nueva_contrasena" class="form-control form-control-sm" placeholder="Dejar en blanco si no cambia">
                        </div>
                        <button type="submit" name="guardar_cuenta" class="btn btn-warning w-100 btn-sm fw-bold">Guardar cuenta</button>
                    </form>
                </div>
            </div>
        </div>

        <?php if ($_SESSION['rol_usuario'] === 'admin'): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Datos de Yape</h6>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-2">
                            <label class="form-label small mb-1">Número Yape (9 dígitos, inicia con 9)</label>
                            <input type="text" name="numero_yape" class="form-control form-control-sm" maxlength="9" inputmode="numeric" value="<?= htmlspecialchars($yape['numero_yape'] ?? '') ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Titular</label>
                            <input type="text" name="titular_yape" class="form-control form-control-sm" value="<?= htmlspecialchars($yape['titular_yape'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">QR Yape (opcional)</label>
                            <input type="file" name="qr_yape" class="form-control form-control-sm" accept="image/*">
                            <?php if (!empty($yape['qr_yape'])): ?>
                                <img src="uploads/<?= htmlspecialchars($yape['qr_yape']) ?>" alt="QR" style="width:84px; height:84px; object-fit:contain;" class="mt-2 border rounded">
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="guardar_yape" class="btn btn-dark w-100 btn-sm fw-bold">Guardar Yape</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>

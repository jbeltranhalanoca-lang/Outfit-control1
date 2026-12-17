<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'admin') {
    header("Location: ventas.php");
    exit;
}
require_once 'models/Categoria.php';
require_once 'models/Producto.php';
require_once 'models/Variante.php';

$catModel = new Categoria();
$prodModel = new Producto();
$varModel = new Variante();

function guardarImagenPrenda($campo, $actual = null) {
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) return $actual;
    $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) return $actual;
    if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0777, true);
    $nombre = 'ropa_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($_FILES[$campo]['tmp_name'], __DIR__ . '/uploads/' . $nombre)) {
        if ($actual && file_exists(__DIR__ . '/uploads/' . $actual)) @unlink(__DIR__ . '/uploads/' . $actual);
        return $nombre;
    }
    return $actual;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_categoria'])) {
    $catModel->crear($_POST['nombre_cat'], $_POST['desc_cat'] ?? '');
    header("Location: productos.php?tab=cats&msg=ok");
    exit;
}

if (isset($_GET['borrar_prod'])) {
    $idB = (int)$_GET['borrar_prod'];
    $pB = $prodModel->obtenerPorId($idB);
    if ($pB && !empty($pB['imagen']) && file_exists(__DIR__ . '/uploads/' . $pB['imagen'])) @unlink(__DIR__ . '/uploads/' . $pB['imagen']);
    $prodModel->eliminar($idB);
    header("Location: productos.php?msg=ok");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_prenda'])) {
    $idP = (int)($_POST['id_producto'] ?? 0);
    $nombre = trim($_POST['nombre']);
    $desc = trim($_POST['descripcion'] ?? '');
    $idCat = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;
    $precio = (float)$_POST['precio'];
    $genero = trim($_POST['genero'] ?? 'Unisex');
    $codigo = trim($_POST['codigo'] ?? '');

    if ($idP > 0) {
        $act = $prodModel->obtenerPorId($idP);
        $img = guardarImagenPrenda('imagen', $act['imagen'] ?? null);
        $prodModel->editar($idP, $nombre, $desc, $idCat, $precio, $genero, $codigo, $img);
        header("Location: productos.php?tab=vars&id_prod=" . $idP . "&msg=ok");
    } else {
        $img = guardarImagenPrenda('imagen', null);
        $nuevo = $prodModel->crear($nombre, $desc, $idCat, $precio, $genero, $codigo, $img);
        header("Location: productos.php?tab=vars&id_prod=" . $nuevo . "&msg=ok");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_variante'])) {
    $idP = (int)$_POST['id_producto_var'];
    $varModel->guardarVariante($idP, $_POST['talla'], $_POST['color'], $_POST['stock']);
    header("Location: productos.php?tab=vars&id_prod=" . $idP . "&msg=ok");
    exit;
}

if (isset($_GET['borrar_var'])) {
    $idP = (int)($_GET['id_prod'] ?? 0);
    $varModel->eliminar((int)$_GET['borrar_var']);
    header("Location: productos.php?tab=vars&id_prod=" . $idP . "&msg=ok");
    exit;
}

$tab = $_GET['tab'] ?? 'prendas';
$editarProd = isset($_GET['editar']) ? $prodModel->obtenerPorId((int)$_GET['editar']) : null;
if ($editarProd) $tab = 'prendas';

$categorias = $catModel->listar();
$productos = $prodModel->listarTodoInventario();
$idProdVar = (int)($_GET['id_prod'] ?? ($productos[0]['id'] ?? 0));
$variantes = $idProdVar > 0 ? $varModel->listarPorProducto($idProdVar) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo y Variantes - OUTFIT CONTROL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f5f7; }
        .barra-top { background: #1b1f24; border-bottom: 3px solid #f59e0b; }
        .mini-foto { width: 46px; height: 46px; object-fit: cover; border-radius: 6px; }
    </style>
</head>
<body>

<header class="barra-top text-white sticky-top shadow-sm">
    <div class="container py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold fs-5">OUTFIT <span style="color:#f59e0b;">CONTROL</span></span>
        <nav class="d-flex flex-wrap gap-2">
            <a href="ventas.php" class="btn btn-outline-light btn-sm">Caja / Ventas</a>
            <a href="historial.php" class="btn btn-outline-light btn-sm">Historial</a>
            <a href="perfil.php" class="btn btn-outline-light btn-sm">Perfil / Yape</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
        </nav>
    </div>
</header>

<main class="container my-4">
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success py-2 small">Registro actualizado correctamente.</div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-3 gap-2">
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'prendas' ? 'active bg-dark' : 'bg-white text-dark' ?>" href="productos.php?tab=prendas">Prendas y Fotos</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'vars' ? 'active bg-dark' : 'bg-white text-dark' ?>" href="productos.php?tab=vars&id_prod=<?= $idProdVar ?>">Variantes (Talla + Color + Stock)</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab === 'cats' ? 'active bg-dark' : 'bg-white text-dark' ?>" href="productos.php?tab=cats">Categorías</a>
        </li>
    </ul>

    <?php if ($tab === 'prendas'): ?>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><?= $editarProd ? 'Editar prenda' : 'Nueva prenda' ?></h6>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_producto" value="<?= $editarProd['id'] ?? 0 ?>">
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nombre *</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" value="<?= htmlspecialchars($editarProd['nombre'] ?? '') ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Código</label>
                            <input type="text" name="codigo" class="form-control form-control-sm" value="<?= htmlspecialchars($editarProd['codigo'] ?? '') ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Categoría</label>
                            <select name="id_categoria" class="form-select form-select-sm">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= (($editarProd['id_categoria'] ?? '') == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col">
                                <label class="form-label small mb-1">Precio (S/) *</label>
                                <input type="number" step="0.01" name="precio" class="form-control form-control-sm" value="<?= $editarProd['precio'] ?? '' ?>" required>
                            </div>
                            <div class="col">
                                <label class="form-label small mb-1">Género</label>
                                <select name="genero" class="form-select form-select-sm">
                                    <?php foreach (['Unisex', 'Hombre', 'Mujer', 'Niño'] as $g): ?>
                                        <option value="<?= $g ?>" <?= (($editarProd['genero'] ?? 'Unisex') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Descripción</label>
                            <textarea name="descripcion" rows="2" class="form-control form-control-sm"><?= htmlspecialchars($editarProd['descripcion'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">Foto de la prenda</label>
                            <input type="file" name="imagen" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <button type="submit" name="guardar_prenda" class="btn btn-warning w-100 btn-sm fw-bold">
                            <?= $editarProd ? 'Guardar cambios' : 'Registrar prenda' ?>
                        </button>
                        <?php if ($editarProd): ?>
                            <a href="productos.php" class="btn btn-outline-secondary w-100 btn-sm mt-2">Cancelar</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Foto</th>
                                <th>Prenda</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $p): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($p['imagen'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($p['imagen']) ?>" class="mini-foto" alt="">
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">S/F</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($p['nombre']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($p['codigo'] ?: '-') ?> · <?= htmlspecialchars($p['categoria'] ?: 'General') ?></small>
                                </td>
                                <td>S/ <?= number_format($p['precio'], 2) ?></td>
                                <td><span class="badge bg-dark"><?= (int)$p['stock_total'] ?></span></td>
                                <td>
                                    <a href="productos.php?tab=vars&id_prod=<?= $p['id'] ?>" class="btn btn-sm btn-outline-dark">Variantes</a>
                                    <a href="productos.php?editar=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                                    <a href="productos.php?borrar_prod=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar prenda?')">Eliminar</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php elseif ($tab === 'vars'): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Administrar Variantes por Talla y Color</h6>
            <form method="POST" class="row g-2 align-items-end mb-4">
                <div class="col-md-4">
                    <label class="form-label small mb-1">Prenda</label>
                    <select name="id_producto_var" class="form-select form-select-sm" onchange="location.href='productos.php?tab=vars&id_prod='+this.value">
                        <?php foreach ($productos as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($idProdVar == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Talla *</label>
                    <input type="text" name="talla" class="form-control form-control-sm" placeholder="S, M, L, 32" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Color *</label>
                    <input type="text" name="color" class="form-control form-control-sm" placeholder="Negro, Azul" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Stock *</label>
                    <input type="number" name="stock" class="form-control form-control-sm" min="0" value="5" required>
                </div>
                <div class="col-md-1">
                    <button type="submit" name="guardar_variante" class="btn btn-warning btn-sm w-100 fw-bold">Guardar</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Talla</th>
                            <th>Color</th>
                            <th>Stock</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($variantes)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No hay variantes registradas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($variantes as $v): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($v['talla']) ?></td>
                                <td><?= htmlspecialchars($v['color']) ?></td>
                                <td><span class="badge <?= $v['stock'] <= 3 ? 'bg-warning text-dark' : 'bg-success' ?>"><?= (int)$v['stock'] ?> unid.</span></td>
                                <td class="text-end">
                                    <a href="productos.php?borrar_var=<?= $v['id'] ?>&id_prod=<?= $idProdVar ?>" class="btn btn-sm text-danger py-0">Quitar</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php else: ?>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Nueva categoría</h6>
                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nombre *</label>
                            <input type="text" name="nombre_cat" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">Descripción</label>
                            <input type="text" name="desc_cat" class="form-control form-control-sm">
                        </div>
                        <button type="submit" name="crear_categoria" class="btn btn-warning w-100 btn-sm fw-bold">Agregar categoría</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr><th>Categoría</th><th>Descripción</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($c['nombre']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($c['descripcion'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>
</body>
</html>

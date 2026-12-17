<?php
session_start();
if (!isset($_SESSION['id_usuario'])) { header("Location: index.php"); exit; }
require_once 'config/Conexion.php';
require_once 'models/Categoria.php';

$pdo = Conexion::conectar();
$categorias = (new Categoria())->listar();
$yape = $pdo->query("SELECT * FROM config_pagos WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
$numeroTiendaLimpio = preg_replace('/\D/', '', (string)($yape['numero_yape'] ?? '987654321'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caja y Carrito - OUTFIT CONTROL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f5f7; }
        .barra-top { background: #1b1f24; border-bottom: 3px solid #f59e0b; }
        .foto-caja { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; background: #e9ecef; }
        .sin-foto-caja { width: 64px; height: 64px; border-radius: 8px; background: #e9ecef; color: #495057; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; text-align: center; padding: 4px; }
        .recibo-yape { background: #6b1d7a; color: #fff; border-radius: 10px; padding: 12px; }
        .btn-qty { width: 24px; height: 24px; padding: 0; line-height: 1; font-weight: bold; }
    </style>
</head>
<body>

<header class="barra-top text-white sticky-top shadow-sm">
    <div class="container py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold fs-5">OUTFIT <span style="color:#f59e0b;">CONTROL</span></span>
            <span class="badge bg-secondary text-uppercase"><?= htmlspecialchars($_SESSION['rol_usuario']) ?></span>
        </div>
        <nav class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small text-light me-1 d-none d-md-inline"><?= htmlspecialchars($_SESSION['nombre_usuario']) ?></span>
            <?php if ($_SESSION['rol_usuario'] === 'admin'): ?>
                <a href="productos.php" class="btn btn-warning btn-sm fw-bold">Catálogo y Variantes</a>
            <?php endif; ?>
            <?php if ($_SESSION["rol_usuario"] !== "cliente"): ?><a href="historial.php" class="btn btn-outline-light btn-sm">Historial</a><?php endif; ?>
            <?php if ((int)$_SESSION["id_usuario"] > 0): ?><a href="perfil.php" class="btn btn-outline-light btn-sm">Perfil</a><?php endif; ?>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
        </nav>
    </div>
</header>

<main class="container my-4">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <input type="text" id="txt-buscar" class="form-control form-control-sm" placeholder="Filtrar por prenda, código o género...">
                </div>
                <div class="col-md-4">
                    <select id="sel-cat" class="form-select form-select-sm">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 text-md-end small text-muted">
                    Búsqueda: <strong id="lbl-tiempo">0.00s</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div id="lista-prendas" class="d-flex flex-column gap-2"></div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm sticky-top" style="top: 68px; border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                        <div>
                            <h6 class="fw-bold mb-0">Carrito de Compras</h6>
                            <small class="text-muted" id="lbl-resumen-carrito">0 prendas · 0 unidades</small>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge bg-warning text-dark fw-bold" id="lbl-items">0</span>
                            <button type="button" id="btn-vaciar" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size:11px; display:none;" onclick="vaciarCarrito()">Vaciar</button>
                        </div>
                    </div>

                    <div id="carrito-vacio" class="text-center text-muted small py-3 border rounded bg-light mb-3">
                        Tu carrito está vacío. Elige 1, 2, 3 o más prendas de la lista y presiona <strong>Agregar al carrito</strong>.
                    </div>

                    <div id="box-tabla-carrito" class="table-responsive mb-3" style="max-height: 240px; overflow-y: auto; display:none;">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Prenda</th>
                                    <th class="text-center">Cant.</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cuerpo-orden"></tbody>
                        </table>
                    </div>

                    <div class="bg-light rounded p-3 mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Subtotal</span>
                            <span>S/ <span id="val-subtotal">0.00</span></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span>IGV (18%)</span>
                            <span>S/ <span id="val-igv">0.00</span></span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mt-1">
                            <span>Total a pagar</span>
                            <span>S/ <span id="val-total">0.00</span></span>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Método de pago</label>
                        <select id="sel-pago" class="form-select form-select-sm" onchange="cambiarMetodoPago()">
                            <option value="efectivo">Efectivo</option>
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                            <option value="tarjeta">Tarjeta</option>
                        </select>
                    </div>

                    <div id="box-efectivo" class="mb-3">
                        <label class="form-label small mb-1">Efectivo recibido (S/)</label>
                        <input type="number" step="0.10" id="inp-efectivo" class="form-control form-control-sm" oninput="calcularVuelto()">
                        <div class="d-flex justify-content-between small fw-bold text-success mt-1">
                            <span>Vuelto:</span>
                            <span>S/ <span id="val-vuelto">0.00</span></span>
                        </div>
                    </div>

                    <div id="box-yape" class="recibo-yape mb-3" style="display:none;">
                        <div class="text-center">
                            <div class="small fw-bold">PAGO CON YAPE</div>
                            <div class="small">Celular de la tienda: <strong><?= htmlspecialchars($yape['numero_yape'] ?? '987654321') ?></strong></div>
                            <div class="small">Titular: <?= htmlspecialchars($yape['titular_yape'] ?? 'Outfit Control Store') ?></div>
                            <?php if (!empty($yape['qr_yape'])): ?>
                                <img src="uploads/<?= htmlspecialchars($yape['qr_yape']) ?>" alt="QR Yape" style="width:96px; height:96px; object-fit:contain; background:#fff; padding:4px; border-radius:6px;" class="mt-2">
                            <?php endif; ?>
                        </div>

                        <div class="mt-2 pt-2 border-top border-light border-opacity-25 text-start">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small mb-0 fw-semibold">Número Yape (9 dígitos, inicia con 9) *</label>
                                <button type="button" class="btn btn-sm btn-light py-0 px-2" style="font-size:11px;" onclick="usarNumeroTienda()">Usar tienda</button>
                            </div>
                            <input type="text" id="inp-yape-num" class="form-control form-control-sm" maxlength="9" inputmode="numeric" oninput="validarCampoYape()">
                            <div id="msg-yape" class="small mt-1" style="color:#fde68a;"></div>
                        </div>
                    </div>

                    <button type="button" onclick="procesarOrden()" class="btn btn-warning w-100 fw-bold">Confirmar Compra</button>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const NUMERO_TIENDA = "<?= htmlspecialchars($numeroTiendaLimpio) ?>";
let catalogo = [];
let orden = [];

async function buscarCatalogo() {
    const t0 = performance.now();
    const q = document.getElementById('txt-buscar').value;
    const cat = document.getElementById('sel-cat').value;
    const resp = await fetch(`controllers/VentaController.php?accion=buscar&q=${encodeURIComponent(q)}&cat=${encodeURIComponent(cat)}`);
    catalogo = await resp.json();
    const t1 = performance.now();
    document.getElementById('lbl-tiempo').innerText = `${((t1 - t0) / 1000).toFixed(2)}s`;

    const cont = document.getElementById('lista-prendas');
    cont.innerHTML = '';

    if (catalogo.length === 0) {
        cont.innerHTML = '<div class="card border-0 shadow-sm p-4 text-center text-muted">Sin resultados para el filtro actual.</div>';
        return;
    }

    catalogo.forEach(p => {
        const foto = p.imagen
            ? `<img src="uploads/${p.imagen}" class="foto-caja" alt="${p.nombre}">`
            : `<div class="sin-foto-caja">${p.codigo || 'PRENDA'}</div>`;

        const vars = p.variantes || [];
        const options = vars.length > 0
            ? vars.map(v => `<option value="${v.id}" data-stock="${v.stock}" data-talla="${v.talla}" data-color="${v.color}">${v.talla} · ${v.color} (${v.stock} disp.)</option>`).join('')
            : `<option value="">Agotado</option>`;
        const disabled = vars.length === 0 ? 'disabled' : '';

        cont.innerHTML += `
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 px-3">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        ${foto}
                        <div class="flex-grow-1" style="min-width: 170px;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold">${p.nombre}</span>
                                <span class="badge bg-light text-dark border">${p.categoria || 'General'}</span>
                            </div>
                            <div class="small text-muted">${p.descripcion || ''} ${p.genero ? '· ' + p.genero : ''}</div>
                            <div class="fw-bold mt-1">S/ ${parseFloat(p.precio).toFixed(2)}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select id="sel-v-${p.id}" class="form-select form-select-sm" style="width: 165px;" ${disabled}>${options}</select>
                            <input type="number" id="num-c-${p.id}" class="form-control form-control-sm text-center" value="1" min="1" style="width: 60px;" ${disabled} title="Cantidad">
                            <button class="btn btn-dark btn-sm fw-bold" ${disabled} onclick="sumarItem(${p.id})">+ Carrito</button>
                        </div>
                    </div>
                </div>
            </div>`;
    });
}

function sumarItem(idProd) {
    const prod = catalogo.find(x => x.id == idProd);
    const sel = document.getElementById(`sel-v-${idProd}`);
    const cantInp = document.getElementById(`num-c-${idProd}`);
    if (!prod || !sel || !sel.value) return alert('Selecciona una talla y color disponible.');

    const idVar = parseInt(sel.value, 10);
    const opt = sel.options[sel.selectedIndex];
    const maxStock = parseInt(opt.getAttribute('data-stock'), 10);
    const talla = opt.getAttribute('data-talla');
    const color = opt.getAttribute('data-color');
    const cant = parseInt(cantInp.value, 10) || 1;

    if (cant <= 0 || cant > maxStock) return alert(`Cantidad fuera de stock (disponible: ${maxStock}).`);

    const existe = orden.find(i => i.id_variante === idVar);
    const totalCant = (existe ? existe.cantidad : 0) + cant;
    if (totalCant > maxStock) return alert(`Stock máximo disponible para esta variante: ${maxStock}.`);

    if (existe) {
        existe.cantidad = totalCant;
        existe.maxStock = maxStock;
    } else {
        orden.push({
            id_variante: idVar,
            nombre: prod.nombre,
            talla,
            color,
            precio: parseFloat(prod.precio),
            cantidad: cant,
            maxStock: maxStock
        });
    }
    cantInp.value = 1;
    pintarOrden();
}

function cambiarCantidadCarrito(idx, delta) {
    const item = orden[idx];
    if (!item) return;
    const nuevaCant = item.cantidad + delta;
    if (nuevaCant <= 0) {
        orden.splice(idx, 1);
    } else if (nuevaCant > item.maxStock) {
        return alert(`Stock máximo disponible: ${item.maxStock} unidades.`);
    } else {
        item.cantidad = nuevaCant;
    }
    pintarOrden();
}

function quitarFila(i) {
    orden.splice(i, 1);
    pintarOrden();
}

function vaciarCarrito() {
    if (orden.length === 0) return;
    orden = [];
    pintarOrden();
}

function pintarOrden() {
    const tbody = document.getElementById('cuerpo-orden');
    const boxVacio = document.getElementById('carrito-vacio');
    const boxTabla = document.getElementById('box-tabla-carrito');
    const btnVaciar = document.getElementById('btn-vaciar');

    tbody.innerHTML = '';
    let bruto = 0;
    let totalUnidades = 0;

    if (orden.length === 0) {
        boxVacio.style.display = 'block';
        boxTabla.style.display = 'none';
        btnVaciar.style.display = 'none';
    } else {
        boxVacio.style.display = 'none';
        boxTabla.style.display = 'block';
        btnVaciar.style.display = 'inline-block';
    }

    orden.forEach((item, idx) => {
        const sub = item.precio * item.cantidad;
        bruto += sub;
        totalUnidades += item.cantidad;
        tbody.innerHTML += `
            <tr>
                <td>
                    <div class="small fw-semibold">${item.nombre}</div>
                    <div class="text-muted" style="font-size:11px;">${item.talla} / ${item.color} · S/ ${item.precio.toFixed(2)} c/u</div>
                </td>
                <td class="text-center">
                    <div class="d-inline-flex align-items-center gap-1">
                        <button type="button" class="btn btn-outline-secondary btn-qty" onclick="cambiarCantidadCarrito(${idx}, -1)">-</button>
                        <span class="fw-bold small px-1">${item.cantidad}</span>
                        <button type="button" class="btn btn-outline-secondary btn-qty" onclick="cambiarCantidadCarrito(${idx}, 1)">+</button>
                    </div>
                </td>
                <td class="text-end small fw-semibold">S/ ${sub.toFixed(2)}</td>
                <td class="text-end"><button type="button" class="btn btn-sm text-danger py-0 px-1" onclick="quitarFila(${idx})" title="Quitar">×</button></td>
            </tr>`;
    });

    const total = Math.round(bruto * 100) / 100;
    const subtotal = Math.round((total / 1.18) * 100) / 100;
    const igv = Math.round((total - subtotal) * 100) / 100;

    document.getElementById('lbl-items').innerText = `${totalUnidades} unid.`;
    document.getElementById('lbl-resumen-carrito').innerText = `${orden.length} ${orden.length === 1 ? 'tipo' : 'tipos'} · ${totalUnidades} ${totalUnidades === 1 ? 'unidad' : 'unidades'}`;
    document.getElementById('val-subtotal').innerText = subtotal.toFixed(2);
    document.getElementById('val-igv').innerText = igv.toFixed(2);
    document.getElementById('val-total').innerText = total.toFixed(2);
    calcularVuelto();
}

function cambiarMetodoPago() {
    const m = document.getElementById('sel-pago').value;
    document.getElementById('box-efectivo').style.display = (m === 'efectivo') ? 'block' : 'none';
    document.getElementById('box-yape').style.display = (m === 'yape') ? 'block' : 'none';
    if (m === 'yape') {
        validarCampoYape();
    }
}

function usarNumeroTienda() {
    const inp = document.getElementById('inp-yape-num');
    inp.value = NUMERO_TIENDA;
    validarCampoYape();
}

function validarCampoYape() {
    const inp = document.getElementById('inp-yape-num');
    const msg = document.getElementById('msg-yape');
    const soloDigitos = inp.value.replace(/\D/g, '').slice(0, 9);
    inp.value = soloDigitos;

    if (soloDigitos.length === 0) {
        msg.innerText = 'Escribe los 9 dígitos del número Yape (debe iniciar con 9).';
        return false;
    }
    if (!/^9\d{8}$/.test(soloDigitos)) {
        msg.innerText = 'Número no válido: en Perú debe tener 9 dígitos y empezar con 9.';
        return false;
    }
    msg.innerText = 'Número Yape válido.';
    return true;
}

function calcularVuelto() {
    const total = parseFloat(document.getElementById('val-total').innerText) || 0;
    const rec = parseFloat(document.getElementById('inp-efectivo').value) || 0;
    const vuelto = rec > total ? (rec - total) : 0;
    document.getElementById('val-vuelto').innerText = vuelto.toFixed(2);
}

async function procesarOrden() {
    if (orden.length === 0) return alert('Tu carrito está vacío. Agrega al menos una prenda.');
    const metodo_pago = document.getElementById('sel-pago').value;
    let numero_yape = '';

    if (metodo_pago === 'yape') {
        numero_yape = document.getElementById('inp-yape-num').value.replace(/\D/g, '');
        if (!/^9\d{8}$/.test(numero_yape)) {
            validarCampoYape();
            return alert('Ingresa un número Yape válido de 9 dígitos que empiece con 9.');
        }
    }

    const resp = await fetch('controllers/VentaController.php?accion=registrar_venta', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ carrito: orden, metodo_pago, numero_yape })
    });
    const res = await resp.json();

    if (res.ok) {
        alert(`Compra #${res.id_venta} registrada con éxito. Total: S/ ${parseFloat(res.total).toFixed(2)}`);
        orden = [];
        document.getElementById('inp-efectivo').value = '';
        document.getElementById('inp-yape-num').value = '';
        document.getElementById('msg-yape').innerText = '';
        pintarOrden();
        buscarCatalogo();
    } else {
        alert('Error: ' + res.mensaje);
    }
}

document.getElementById('txt-buscar').addEventListener('input', buscarCatalogo);
document.getElementById('sel-cat').addEventListener('change', buscarCatalogo);
buscarCatalogo();
pintarOrden();
</script>
</body>
</html>

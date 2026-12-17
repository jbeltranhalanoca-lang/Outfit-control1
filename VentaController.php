<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/Conexion.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Variante.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/DetalleVenta.php';

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no activa.']);
    exit;
}

$accion = $_GET['accion'] ?? '';

if ($accion === 'buscar') {
    $q = $_GET['q'] ?? '';
    $cat = $_GET['cat'] ?? '';
    $prod = new Producto();
    echo json_encode($prod->buscarConVariantes($q, $cat));
    exit;
}

if ($accion === 'registrar_venta') {
    $input = json_decode(file_get_contents('php://input'), true);
    $carrito = $input['carrito'] ?? [];
    $metodo_pago = strtolower(trim($input['metodo_pago'] ?? 'efectivo'));
    $numero_yape_raw = preg_replace('/\D/', '', (string)($input['numero_yape'] ?? ''));

    if (!in_array($metodo_pago, ['efectivo', 'tarjeta', 'yape', 'plin'])) {
        $metodo_pago = 'efectivo';
    }

    $numero_yape_guardar = null;
    if ($metodo_pago === 'yape') {
        if (!preg_match('/^9\d{8}$/', $numero_yape_raw)) {
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Ingresa un número de celular Yape válido de 9 dígitos que empiece con 9 (ejemplo: 987654321).'
            ]);
            exit;
        }
        $numero_yape_guardar = $numero_yape_raw;
    }

    if (empty($carrito)) {
        echo json_encode(['ok' => false, 'mensaje' => 'El carrito está vacío.']);
        exit;
    }

    $pdo = Conexion::conectar();
    try {
        $pdo->beginTransaction();

        $varModel = new Variante($pdo);
        $detModel = new DetalleVenta($pdo);
        $venModel = new Venta($pdo);

        $totalBruto = 0;
        $itemsOk = [];

        foreach ($carrito as $c) {
            $idVar = (int)($c['id_variante'] ?? 0);
            $cant  = (int)($c['cantidad'] ?? 0);
            if ($idVar <= 0 || $cant <= 0) {
                throw new Exception("Cantidad o variante inválida.");
            }
            $info = $varModel->obtenerPorId($idVar);
            if (!$info) {
                throw new Exception("La variante seleccionada no existe.");
            }
            if ($cant > (int)$info['stock']) {
                throw new Exception("Sin stock suficiente para {$info['nombre']} ({$info['talla']} / {$info['color']}).");
            }
            $precioUnit = (float)$info['precio'];
            $totalBruto += $detModel->calcularLinea($cant, $precioUnit);
            $itemsOk[] = ['id_variante' => $idVar, 'cantidad' => $cant, 'precio_unitario' => $precioUnit];
        }

        $totales = $venModel->calcularTotales($totalBruto);
        $idVenta = $venModel->crear(
            ((int)$_SESSION['id_usuario'] > 0 ? (int)$_SESSION['id_usuario'] : null),
            $totales['subtotal'],
            $totales['igv'],
            $totales['total'],
            $metodo_pago,
            $numero_yape_guardar
        );

        foreach ($itemsOk as $it) {
            $detModel->registrar($idVenta, $it['id_variante'], $it['cantidad'], $it['precio_unitario']);
            $varModel->descontar($it['id_variante'], $it['cantidad']);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'id_venta' => $idVenta, 'total' => $totales['total']]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
    }
    exit;
}

<?php
class Venta {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    public function calcularTotales($totalConIgv) {
        $total = round((float)$totalConIgv, 2);
        $subtotal = round($total / 1.18, 2);
        $igv = round($total - $subtotal, 2);
        return ['subtotal' => $subtotal, 'igv' => $igv, 'total' => $total];
    }

    public function crear($id_usuario, $subtotal, $igv, $total, $metodo_pago, $numero_yape = null) {
        $stmt = $this->db->prepare("INSERT INTO ventas (fecha, id_usuario, subtotal, igv, total, metodo_pago, numero_yape) VALUES (NOW(), ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_usuario, $subtotal, $igv, $total, $metodo_pago, $numero_yape]);
        return $this->db->lastInsertId();
    }

    public function obtenerPorId($id_venta) {
        $stmt = $this->db->prepare("SELECT v.*, u.nombre AS vendedor FROM ventas v LEFT JOIN usuarios u ON v.id_usuario = u.id WHERE v.id = ?");
        $stmt->execute([$id_venta]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function listarHistorial($fecha_desde = '', $fecha_hasta = '', $numero_venta = '') {
        $sql = "SELECT v.*, u.nombre AS vendedor FROM ventas v LEFT JOIN usuarios u ON v.id_usuario = u.id WHERE 1=1";
        $params = [];
        if ($numero_venta !== '') {
            $sql .= " AND v.id = :id_venta";
            $params[':id_venta'] = (int)$numero_venta;
        }
        if ($fecha_desde !== '') {
            $sql .= " AND DATE(v.fecha) >= :desde";
            $params[':desde'] = $fecha_desde;
        }
        if ($fecha_hasta !== '') {
            $sql .= " AND DATE(v.fecha) <= :hasta";
            $params[':hasta'] = $fecha_hasta;
        }
        $sql .= " ORDER BY v.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

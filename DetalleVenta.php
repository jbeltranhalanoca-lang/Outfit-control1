<?php
class DetalleVenta {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    public function calcularLinea($cantidad, $precio_unitario) {
        return round((int)$cantidad * (float)$precio_unitario, 2);
    }

    public function registrar($id_venta, $id_variante, $cantidad, $precio_unitario) {
        $subtotal_linea = $this->calcularLinea($cantidad, $precio_unitario);
        $stmt = $this->db->prepare("INSERT INTO detalle_ventas (id_venta, id_variante, cantidad, precio_unitario, subtotal_linea) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id_venta, $id_variante, $cantidad, $precio_unitario, $subtotal_linea]);
        return $subtotal_linea;
    }

    public function obtenerPorVenta($id_venta) {
        $stmt = $this->db->prepare("SELECT d.*, v.talla, v.color, p.nombre AS producto, p.codigo
                                    FROM detalle_ventas d
                                    INNER JOIN variantes_producto v ON d.id_variante = v.id
                                    INNER JOIN productos p ON v.id_producto = p.id
                                    WHERE d.id_venta = ?");
        $stmt->execute([$id_venta]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

<?php
require_once __DIR__ . '/../config/Conexion.php';

class Variante {
    private $db;

    public function __construct($pdo = null) {
        $this->db = $pdo ?: Conexion::conectar();
    }

    public function listarPorProducto($id_producto) {
        $stmt = $this->db->prepare("SELECT * FROM variantes_producto WHERE id_producto = ? ORDER BY id ASC");
        $stmt->execute([$id_producto]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id_variante) {
        $stmt = $this->db->prepare("SELECT v.*, p.nombre, p.precio, p.codigo
                                    FROM variantes_producto v
                                    INNER JOIN productos p ON v.id_producto = p.id
                                    WHERE v.id = ?");
        $stmt->execute([$id_variante]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function guardarVariante($id_producto, $talla, $color, $stock) {
        $talla = strtoupper(trim($talla));
        $color = trim($color);
        $stock = max(0, (int)$stock);

        $stmt = $this->db->prepare("SELECT id FROM variantes_producto WHERE id_producto = ? AND talla = ? AND color = ?");
        $stmt->execute([$id_producto, $talla, $color]);
        $existe = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existe) {
            $upd = $this->db->prepare("UPDATE variantes_producto SET stock = ? WHERE id = ?");
            return $upd->execute([$stock, $existe['id']]);
        }
        $ins = $this->db->prepare("INSERT INTO variantes_producto (id_producto, talla, color, stock) VALUES (?, ?, ?, ?)");
        return $ins->execute([$id_producto, $talla, $color, $stock]);
    }

    public function eliminar($id_variante) {
        $stmt = $this->db->prepare("DELETE FROM variantes_producto WHERE id = ?");
        return $stmt->execute([$id_variante]);
    }

    public function descontar($id_variante, $cantidad) {
        $cantidad = (int)$cantidad;
        $stmt = $this->db->prepare("UPDATE variantes_producto SET stock = stock - ? WHERE id = ? AND stock >= ?");
        $stmt->execute([$cantidad, $id_variante, $cantidad]);
        if ($stmt->rowCount() === 0) {
            throw new Exception("Stock insuficiente para descontar la variante.");
        }
    }
}

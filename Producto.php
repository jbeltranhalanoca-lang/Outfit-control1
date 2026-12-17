<?php
require_once __DIR__ . '/../config/Conexion.php';

class Producto {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function buscarConVariantes($termino = '', $id_categoria = '') {
        $sql = "SELECT p.*, c.nombre AS categoria
                FROM productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                WHERE (p.nombre LIKE :q OR p.codigo LIKE :q OR p.genero LIKE :q OR c.nombre LIKE :q)";
        $params = [':q' => "%$termino%"];
        if ($id_categoria !== '') {
            $sql .= " AND p.id_categoria = :cat";
            $params[':cat'] = (int)$id_categoria;
        }
        $sql .= " ORDER BY p.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $lista = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtVar = $this->db->prepare("SELECT id, talla, color, stock FROM variantes_producto WHERE id_producto = ? AND stock > 0 ORDER BY id ASC");
        foreach ($lista as &$item) {
            $stmtVar->execute([$item['id']]);
            $item['variantes'] = $stmtVar->fetchAll(PDO::FETCH_ASSOC);
        }
        return $lista;
    }

    public function listarTodoInventario() {
        $sql = "SELECT p.*, c.nombre AS categoria,
                COALESCE((SELECT SUM(v.stock) FROM variantes_producto v WHERE v.id_producto = p.id), 0) AS stock_total
                FROM productos p
                LEFT JOIN categorias c ON p.id_categoria = c.id
                ORDER BY p.id ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $descripcion, $id_categoria, $precio, $genero, $codigo, $imagen = null) {
        $stmt = $this->db->prepare("INSERT INTO productos (nombre, descripcion, id_categoria, precio, genero, codigo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nombre, $descripcion, $id_categoria, $precio, $genero, $codigo, $imagen]);
        return $this->db->lastInsertId();
    }

    public function editar($id, $nombre, $descripcion, $id_categoria, $precio, $genero, $codigo, $imagen = null) {
        $stmt = $this->db->prepare("UPDATE productos SET nombre = ?, descripcion = ?, id_categoria = ?, precio = ?, genero = ?, codigo = ?, imagen = ? WHERE id = ?");
        return $stmt->execute([$nombre, $descripcion, $id_categoria, $precio, $genero, $codigo, $imagen, $id]);
    }

    public function eliminar($id) {
        $stmt = $this->db->prepare("DELETE FROM productos WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

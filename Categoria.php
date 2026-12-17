<?php
require_once __DIR__ . '/../config/Conexion.php';

class Categoria {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function listar() {
        return $this->db->query("SELECT * FROM categorias ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($nombre, $descripcion = '') {
        $stmt = $this->db->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)");
        return $stmt->execute([trim($nombre), trim($descripcion)]);
    }
}

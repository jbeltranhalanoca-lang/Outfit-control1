<?php
require_once __DIR__ . '/../config/Conexion.php';

class Usuario {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function validarCredenciales($correo, $contrasena) {
        $stmt = $this->db->prepare("SELECT id, nombre, correo, rol FROM usuarios WHERE correo = ? AND contrasena = ?");
        $stmt->execute([trim($correo), $contrasena]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function existeCorreo($correo) {
        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $stmt->execute([trim($correo)]);
        return (bool)$stmt->fetch();
    }

    public function registrar($nombre, $correo, $contrasena, $rol = 'cliente') {
        $stmt = $this->db->prepare("INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute([trim($nombre), trim($correo), $contrasena, $rol]);
        return $this->db->lastInsertId();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT id, nombre, correo, contrasena, rol FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function actualizarAcceso($id, $nombre, $correo, $nuevaContrasena = '') {
        if ($nuevaContrasena !== '') {
            $stmt = $this->db->prepare("UPDATE usuarios SET nombre = ?, correo = ?, contrasena = ? WHERE id = ?");
            return $stmt->execute([trim($nombre), trim($correo), $nuevaContrasena, $id]);
        }
        $stmt = $this->db->prepare("UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ?");
        return $stmt->execute([trim($nombre), trim($correo), $id]);
    }
}

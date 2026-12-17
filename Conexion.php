<?php
class Conexion {
    private static $host = "localhost";
    private static $db   = "outfit_control";
    private static $user = "root";
    private static $pass = "";
    private static $pdo  = null;

    public static function conectar() {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    "mysql:host=" . self::$host . ";dbname=" . self::$db . ";charset=utf8mb4",
                    self::$user,
                    self::$pass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            } catch (PDOException $e) {
                die("Error de conexión a MySQL: " . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

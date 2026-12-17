CREATE DATABASE IF NOT EXISTS outfit_control CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE outfit_control;

CREATE TABLE categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    descripcion TEXT
);

INSERT INTO categorias (nombre, descripcion) VALUES
('Polos y Camisas', 'Prendas superiores casuales y formales'),
('Pantalones y Jeans', 'Denim, joggers y pantalones'),
('Vestidos y Faldas', 'Prendas de temporada'),
('Calzado', 'Zapatillas y calzado urbano');

CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    correo VARCHAR(100) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL
);

INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES
('Admin Outfit Control', 'admin@outfit.com', '1234', 'admin'),
('Vendedor Principal', 'vendedor@outfit.com', '1234', 'vendedor');

CREATE TABLE config_pagos (
    id INT PRIMARY KEY,
    numero_yape VARCHAR(20) NOT NULL,
    titular_yape VARCHAR(100) NOT NULL,
    qr_yape VARCHAR(255) DEFAULT NULL
);

INSERT INTO config_pagos (id, numero_yape, titular_yape, qr_yape) VALUES
(1, '987654321', 'Outfit Control Store', NULL);

CREATE TABLE productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    id_categoria INT,
    precio DECIMAL(10,2) NOT NULL,
    genero VARCHAR(20),
    codigo VARCHAR(30),
    imagen VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (id_categoria) REFERENCES categorias(id)
);

INSERT INTO productos (nombre, descripcion, id_categoria, precio, genero, codigo, imagen) VALUES
('Polo Boxy Fit Algodón', 'Algodón jersey 240 GSM', 1, 59.00, 'Unisex', 'POL-101', NULL),
('Camisa Lino Manga Larga', 'Tela fresca para uso diario', 1, 89.00, 'Hombre', 'CAM-102', NULL),
('Jean Recto Clásico', 'Denim rígido lavado azul', 2, 118.00, 'Mujer', 'JEA-103', NULL),
('Zapatilla Chunky Runner', 'Entresuela cómoda y ligera', 4, 169.00, 'Unisex', 'ZAP-104', NULL);

CREATE TABLE variantes_producto (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_producto INT NOT NULL,
    talla VARCHAR(10) NOT NULL,
    color VARCHAR(30) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE
);

INSERT INTO variantes_producto (id_producto, talla, color, stock) VALUES
(1, 'S', 'Negro', 9),
(1, 'M', 'Blanco', 7),
(1, 'L', 'Verde Oliva', 5),
(2, 'M', 'Beige', 6),
(2, 'L', 'Celeste', 4),
(3, '28', 'Azul Clásico', 6),
(3, '30', 'Negro', 5),
(4, '38', 'Blanco', 4),
(4, '40', 'Gris', 5);

CREATE TABLE ventas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_usuario INT,
    subtotal DECIMAL(10,2) NOT NULL,
    igv DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago VARCHAR(20) NOT NULL,
    numero_yape VARCHAR(15) DEFAULT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

CREATE TABLE detalle_ventas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_venta INT NOT NULL,
    id_variante INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal_linea DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (id_variante) REFERENCES variantes_producto(id)
);

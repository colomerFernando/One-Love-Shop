
CREATE DATABASE IF NOT EXISTS tienda_virtual
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tienda_virtual;

-- Categorías
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    estado TINYINT(1) DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    imagen VARCHAR(255),
    existencia INT DEFAULT 0,
    estado TINYINT(1) DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id)
        REFERENCES categorias(id)
        ON DELETE SET NULL
);

-- Variantes de precio por producto
CREATE TABLE producto_variantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    estado TINYINT(1) DEFAULT 1,
    UNIQUE KEY producto_variante_unica (producto_id, nombre),
    FOREIGN KEY (producto_id)
        REFERENCES productos(id)
        ON DELETE CASCADE
);

-- Pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) UNIQUE NOT NULL,
    cliente VARCHAR(150) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    metodo_pago ENUM('efectivo', 'transferencia') DEFAULT 'efectivo',
    comprobante_pago VARCHAR(255),
    estado_pago ENUM('pendiente', 'aprobado', 'rechazado', 'no_aplica')
        NOT NULL DEFAULT 'pendiente',
    subtotal DECIMAL(10,2) NOT NULL,
    descuento DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    estado ENUM(
        'recibido',
        'confirmado',
        'preparando',
        'listo',
        'entregado',
        'cancelado'
    ) DEFAULT 'recibido',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Detalles de cada pedido
CREATE TABLE detalle_pedido (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT,
    nombre_producto VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id)
        REFERENCES pedidos(id)
        ON DELETE CASCADE,
    FOREIGN KEY (producto_id)
        REFERENCES productos(id)
        ON DELETE SET NULL
);

-- Administradores
CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(80) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Usuarios de acceso a la tienda y al panel
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(25),
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'cliente') NOT NULL DEFAULT 'cliente',
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Administrador inicial: correo "admin", contraseña "AdminTienda2026"
INSERT INTO usuarios (nombre, correo, password, rol)
VALUES (
    'Administrador',
    'admin',
    '$2y$10$yV7KbpWkNUwWwqfRYylBYOVWq2ysJ.uM3jFgQuyWDLFrgl1RlsXbq',
    'admin'
);

-- Configuración del negocio
CREATE TABLE configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_negocio VARCHAR(150) DEFAULT 'ONE LOVE SHOP',
    telefono_whatsapp VARCHAR(25),
    datos_transferencia TEXT,
    whatsapp_phone_number_id VARCHAR(50) DEFAULT '1421361024402942',
    whatsapp_access_token TEXT,
    whatsapp_api_version VARCHAR(20) NOT NULL DEFAULT 'v23.0',
    whatsapp_template_name VARCHAR(100) NOT NULL DEFAULT 'nuevo_pedido',
    whatsapp_template_language VARCHAR(20) NOT NULL DEFAULT 'es',
    direccion TEXT,
    horario TEXT
);

-- Categorías iniciales
INSERT INTO categorias (nombre) VALUES
('Cervezas'),
('Rones'),
('Bebidas'),
('Comidas'),
('Otros');

-- Configuración inicial
INSERT INTO configuracion
(nombre_negocio, telefono_whatsapp, datos_transferencia, direccion, horario)
VALUES
('ONE LOVE SHOP', '', '', '', '');

-- Variantes de los productos de comida existentes
INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'Pequeño', 80.00 FROM productos
WHERE nombre = 'Arroz Chino'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'Pequeño'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'Mediano', 100.00 FROM productos
WHERE nombre = 'Arroz Chino'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'Mediano'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'Grande', 180.00 FROM productos
WHERE nombre = 'Arroz Chino'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'Grande'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 180', 180.00 FROM productos
WHERE nombre = 'Mixto'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 180'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 200', 200.00 FROM productos
WHERE nombre = 'Mixto'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 200'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 500', 500.00 FROM productos
WHERE nombre = 'Arroz Chino Familiar'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 500'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 1,000', 1000.00 FROM productos
WHERE nombre = 'Arroz Chino Familiar'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 1,000'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 100', 100.00 FROM productos
WHERE nombre = 'Chop Suey'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 100'
);

INSERT INTO producto_variantes (producto_id, nombre, precio)
SELECT id, 'L 200', 200.00 FROM productos
WHERE nombre = 'Chop Suey'
AND NOT EXISTS (
    SELECT 1 FROM producto_variantes
    WHERE producto_id = productos.id AND nombre = 'L 200'
);

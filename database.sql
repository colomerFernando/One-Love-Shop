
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

-- Pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) UNIQUE NOT NULL,
    cliente VARCHAR(150) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    hora_recogida DATETIME NOT NULL,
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
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Configuración del negocio
CREATE TABLE configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_negocio VARCHAR(150) DEFAULT 'Mi Tienda',
    telefono_whatsapp VARCHAR(25),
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
(nombre_negocio, telefono_whatsapp, direccion, horario)
VALUES
('Mi Tienda', '', '', '');

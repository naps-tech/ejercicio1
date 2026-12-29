-- =====================================================================
--  Sistema de Inventario y Ventas - "Comercial La Esquina Verde"
--  Base de datos MySQL / MariaDB (XAMPP)
--  Todos los datos son ficticios.
-- =====================================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS inventario_ventas;
CREATE DATABASE inventario_ventas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventario_ventas;

-- ---------------------------------------------------------------------
-- Usuarios del sistema (administradores y vendedores)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    usuario       VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol           ENUM('admin','vendedor') NOT NULL DEFAULT 'vendedor',
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE proveedores (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(120) NOT NULL,
    nit       VARCHAR(20)  NULL,
    telefono  VARCHAR(20)  NULL,
    correo    VARCHAR(120) NULL,
    direccion VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE productos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    codigo        VARCHAR(30)  NOT NULL UNIQUE,
    nombre        VARCHAR(120) NOT NULL,
    descripcion   VARCHAR(255) NULL,
    categoria_id  INT NOT NULL,
    proveedor_id  INT NULL,
    precio_compra DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta  DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock         INT NOT NULL DEFAULT 0,
    stock_minimo  INT NOT NULL DEFAULT 5,
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_prod_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    CONSTRAINT fk_prod_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores(id) ON DELETE SET NULL,
    CONSTRAINT chk_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(120) NOT NULL,
    nit       VARCHAR(20)  NOT NULL DEFAULT 'CF',
    telefono  VARCHAR(20)  NULL,
    correo    VARCHAR(120) NULL,
    direccion VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Entradas (compras a proveedores): aumentan el stock
-- ---------------------------------------------------------------------
CREATE TABLE entradas (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    proveedor_id  INT NOT NULL,
    usuario_id    INT NOT NULL,
    fecha         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total         DECIMAL(12,2) NOT NULL DEFAULT 0,
    observaciones VARCHAR(255) NULL,
    CONSTRAINT fk_ent_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores(id),
    CONSTRAINT fk_ent_usuario   FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_entrada (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    entrada_id     INT NOT NULL,
    producto_id    INT NOT NULL,
    cantidad       INT NOT NULL,
    costo_unitario DECIMAL(10,2) NOT NULL,
    subtotal       DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_de_entrada  FOREIGN KEY (entrada_id)  REFERENCES entradas(id) ON DELETE CASCADE,
    CONSTRAINT fk_de_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Ventas: disminuyen el stock
-- ---------------------------------------------------------------------
CREATE TABLE ventas (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    usuario_id INT NOT NULL,
    fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total      DECIMAL(12,2) NOT NULL DEFAULT 0,
    estado     ENUM('completada','anulada') NOT NULL DEFAULT 'completada',
    CONSTRAINT fk_ven_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    CONSTRAINT fk_ven_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_venta (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    venta_id        INT NOT NULL,
    producto_id     INT NOT NULL,
    cantidad        INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_dv_venta    FOREIGN KEY (venta_id)    REFERENCES ventas(id) ON DELETE CASCADE,
    CONSTRAINT fk_dv_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Kardex: historial de todos los movimientos de inventario
-- ---------------------------------------------------------------------
CREATE TABLE movimientos_inventario (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    usuario_id  INT NOT NULL,
    tipo        ENUM('entrada','salida','anulacion') NOT NULL,
    cantidad    INT NOT NULL,
    referencia  VARCHAR(60) NOT NULL,
    fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id),
    CONSTRAINT fk_mov_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- =====================================================================
--  DATOS DE PRUEBA (ficticios)
--  admin    / Admin123*
--  vendedor / Vendedor123*
-- =====================================================================
INSERT INTO usuarios (nombre, usuario, password_hash, rol) VALUES
('Marta Lucía Herrera', 'admin',    '$2y$10$.92EHfN22DmBvw3DvFB49OpDgpzpaoHe0oxxfz6k8mgcsRLIB2XBC', 'admin'),
('Julio César Ajú',     'vendedor', '$2y$10$sbKFSoGTnoJdLmGRfqxalOZ2vNhVUe2Jj2rX7Z1/BHqBAE5tzgdoa', 'vendedor');

INSERT INTO categorias (nombre, descripcion) VALUES
('Abarrotes', 'Granos básicos, enlatados y productos secos'),
('Bebidas', 'Aguas, jugos y gaseosas'),
('Limpieza', 'Productos de limpieza para el hogar'),
('Cuidado personal', 'Higiene y cuidado personal');

INSERT INTO proveedores (nombre, nit, telefono, correo, direccion) VALUES
('Distribuidora Los Volcanes, S.A.', '1234567-8', '2233-4455', 'ventas@losvolcanes.test', 'Zona 12, Ciudad Capital'),
('Bebidas del Altiplano',            '7654321-0', '7766-5544', 'pedidos@altiplano.test',  'Quetzaltenango'),
('Higiene Total',                    '1122334-5', '2299-8877', 'info@higienetotal.test',  'Mixco');

INSERT INTO productos (codigo, nombre, categoria_id, proveedor_id, precio_compra, precio_venta, stock, stock_minimo) VALUES
('ABR-001', 'Arroz blanco 1 lb',          1, 1,  4.50,  6.00, 120, 20),
('ABR-002', 'Frijol negro 1 lb',          1, 1,  6.00,  8.50,  80, 20),
('ABR-003', 'Aceite vegetal 750 ml',      1, 1, 14.00, 18.50,  40, 10),
('BEB-001', 'Agua pura 600 ml',           2, 2,  2.50,  4.00, 200, 30),
('BEB-002', 'Jugo de naranja 1 L',        2, 2,  9.00, 12.50,  35, 10),
('BEB-003', 'Gaseosa de limón 2 L',       2, 2, 11.00, 15.00,   8, 10),
('LIM-001', 'Detergente en polvo 1 kg',   3, 3, 18.00, 24.00,  25,  5),
('LIM-002', 'Cloro 1 galón',              3, 3, 12.00, 16.00,   4,  5),
('CUI-001', 'Jabón de tocador 3 pack',    4, 3, 10.00, 14.00,  50, 10),
('CUI-002', 'Pasta dental 100 ml',        4, 3,  8.50, 12.00,  30, 10);

INSERT INTO clientes (nombre, nit, telefono, correo, direccion) VALUES
('Consumidor Final',     'CF',        NULL,        NULL,                    'Ciudad'),
('Tienda Doña Rosita',   '4455667-1', '5544-3322', 'rosita@correo.test',    'San Lucas Sacatepéquez'),
('Pedro Pablo Xicará',   '9988776-5', '4433-2211', 'ppxicara@correo.test',  'Antigua Guatemala'),
('Comedor El Buen Sazón','3322110-9', '5566-7788', 'buensazon@correo.test', 'Chimaltenango');

-- Una venta de ejemplo (ya descontada del stock inicial de arriba)
INSERT INTO ventas (cliente_id, usuario_id, fecha, total) VALUES (2, 2, NOW(), 63.00);
INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 5, 6.00, 30.00),
(1, 5, 2, 12.50, 25.00),
(1, 4, 2, 4.00, 8.00);
INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia) VALUES
(1, 2, 'salida', 5, 'Venta #1'),
(5, 2, 'salida', 2, 'Venta #1'),
(4, 2, 'salida', 2, 'Venta #1');

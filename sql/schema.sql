-- =====================================================
-- MINI E-COMMERCE - Esquema de Base de Datos
-- Archivo: sql/schema.sql
-- =====================================================

CREATE DATABASE IF NOT EXISTS ecommerce_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ecommerce_db;

-- Categorías de productos
CREATE TABLE IF NOT EXISTS categorias (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  slug   VARCHAR(100) NOT NULL UNIQUE
);

-- Catálogo de productos
CREATE TABLE IF NOT EXISTS productos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT,
  nombre       VARCHAR(255)   NOT NULL,
  descripcion  TEXT,
  precio       DECIMAL(10,2)  NOT NULL CHECK (precio >= 0),
  stock        INT            DEFAULT 0 CHECK (stock >= 0),
  imagen_url   VARCHAR(500),
  activo       TINYINT(1)     DEFAULT 1,
  created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- Órdenes de compra
CREATE TABLE IF NOT EXISTS ordenes (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  cliente_nombre  VARCHAR(255)  NOT NULL,
  cliente_email   VARCHAR(255)  NOT NULL,
  total           DECIMAL(10,2) NOT NULL,
  metodo_pago     ENUM('tarjeta','transferencia') NOT NULL,
  estado          ENUM('pendiente','pagado','enviado','entregado','cancelado') DEFAULT 'pendiente',
  referencia_pago VARCHAR(100),
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Detalle de cada orden (productos comprados)
CREATE TABLE IF NOT EXISTS orden_items (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  orden_id     INT           NOT NULL,
  producto_id  INT           NOT NULL,
  cantidad     INT           NOT NULL CHECK (cantidad > 0),
  precio_unit  DECIMAL(10,2) NOT NULL,   -- Precio al momento de la compra
  FOREIGN KEY (orden_id)    REFERENCES ordenes(id),
  FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- ── Datos de prueba ──────────────────────────────────

INSERT INTO categorias (nombre, slug) VALUES
  ('Electrónica', 'electronica'),
  ('Ropa',        'ropa'),
  ('Hogar',       'hogar');

INSERT INTO productos (categoria_id, nombre, descripcion, precio, stock, imagen_url) VALUES
  (1, 'Auriculares Bluetooth',  'Sonido premium con cancelación de ruido activa y 30h de batería.',  1299.00, 50, 'img/auriculares.jpg'),
  (1, 'Teclado Mecánico',       'Switches Cherry MX Blue, retroiluminado RGB, layout TKL.',           899.00, 30, 'img/teclado.jpg'),
  (1, 'Mouse Inalámbrico',      'Sensor óptico 4000 DPI, batería recargable, diseño ergonómico.',     599.00, 45, 'img/mouse.jpg'),
  (1, 'Monitor 24" Full HD',    'Panel IPS 144Hz, 1ms, compatible con FreeSync y G-Sync.',           4500.00, 20, 'img/monitor.jpg'),
  (2, 'Camiseta Polo',          'Algodón 100% peinado, corte slim fit, disponible en varios colores.', 299.00,100, 'img/polo.jpg'),
  (2, 'Sudadera con Capucha',   'Felpa suave interior, bolsillo canguro, cordón ajustable.',          599.00, 60, 'img/sudadera.jpg'),
  (3, 'Lámpara LED Escritorio', 'Luz fría/caliente ajustable 12W, brazo articulado, puerto USB.',     399.00, 80, 'img/lampara.jpg'),
  (3, 'Cafetera de Cápsulas',   'Compatible con Nespresso, 19 bares, depósito 0.7L, calentamiento rápido.', 1099.00, 35, 'img/cafetera.jpg');

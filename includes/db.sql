-- ========================================================
-- SISTEMA FERRETERÍA PAUNA - BASE DE DATOS COMPLETA
-- ========================================================

CREATE DATABASE IF NOT EXISTS ferreteria_pauna
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE ferreteria_pauna;

-- Desactivar temporalmente revisión de claves foráneas para limpieza limpia
SET FOREIGN_KEY_CHECKS = 0;

-- 1. ELIMINAR TABLAS SI EXISTEN (En orden de dependencia)
DROP TABLE IF EXISTS fiador_comentarios;
DROP TABLE IF EXISTS venta_detalles;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS fiadores;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS usuarios;

-- Reactivar revisión de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

-- ========================================================
-- 2. TABLA: usuarios (Para el login)
-- ========================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Credencial inicial: usuario 'admin' / contraseña '456123'
INSERT INTO usuarios (usuario, password) 
VALUES ('admin', '$2y$10$eO.J4fM4rJ4Gq9xJ4.L5k.a9e/p8h1XmU0K/uV5m2s8g3A7n.Wp1e');

-- ========================================================
-- 3. TABLA: productos (Inventario general)
-- ========================================================
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    precio DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- 4. TABLA: ventas (Cabecera de factura)
-- ========================================================
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    responsable VARCHAR(100) NOT NULL DEFAULT 'Admin',
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- 5. TABLA: venta_detalles (Productos vendidos por factura)
-- ========================================================
CREATE TABLE venta_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    nombre_producto VARCHAR(255) NOT NULL,
    precio_base DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) GENERATED ALWAYS AS (cantidad * precio_unitario) STORED,
    CONSTRAINT fk_venta_detalle FOREIGN KEY (venta_id) 
        REFERENCES ventas(id) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- 6. TABLA: fiadores (Cuentas por cobrar / Fiados)
-- ========================================================
CREATE TABLE fiadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    whatsapp VARCHAR(20) NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado ENUM('PENDIENTE', 'PAGADO') NOT NULL DEFAULT 'PENDIENTE',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- 7. TABLA: fiador_comentarios (Historial de movimientos con Método de Pago)
-- ========================================================
CREATE TABLE fiador_comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fiador_id INT NOT NULL,
    comentario TEXT NOT NULL,
    metodo_pago VARCHAR(50) NOT NULL DEFAULT 'Ninguno',
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fiador_comentario FOREIGN KEY (fiador_id) 
        REFERENCES fiadores(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



ALTER TABLE fiador_comentarios 
ADD COLUMN abono DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER metodo_pago;

ALTER TABLE productos ADD COLUMN categoria VARCHAR(100) NOT NULL DEFAULT 'General' AFTER precio;
ALTER TABLE productos MODIFY COLUMN categoria VARCHAR(255) NOT NULL DEFAULT 'General';

CREATE TABLE IF NOT EXISTS configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



ALTER TABLE ventas ADD COLUMN metodo_pago VARCHAR(50) DEFAULT 'Efectivo' AFTER responsable;
ALTER TABLE ventas ADD COLUMN comprobante VARCHAR(255) NULL AFTER metodo_pago;


ALTER TABLE usuarios ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER password;

CREATE TABLE IF NOT EXISTS alquileres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_nombre VARCHAR(150) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    direccion_obra VARCHAR(255) NOT NULL,
    herramienta VARCHAR(200) NOT NULL,
    costo_mensual DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    fecha_inicio DATE NOT NULL,
    total_abonos DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado ENUM('ACTIVO', 'DEVUELTO') NOT NULL DEFAULT 'ACTIVO',
    fecha_devolucion DATE NULL,
    observaciones TEXT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS envios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NULL, -- Opcional, por si el envío no viene de una venta directa del POS
    cliente_nombre VARCHAR(150) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    direccion_entrega VARCHAR(255) NOT NULL,
    fecha_programada DATE NOT NULL,
    estado ENUM('PENDIENTE', 'EN_RUTA', 'ENTREGADO', 'CANCELADO') DEFAULT 'PENDIENTE',
    detalles_envio TEXT NOT NULL, -- Ej: "3 bultos de cemento, 10 varillas"
    observaciones TEXT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recibos_enviados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    documento VARCHAR(50) NOT NULL,
    tipo_cliente ENUM('NATURAL', 'EMPRESA') NOT NULL,
    fecha_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL UNIQUE,
    documento VARCHAR(50) NOT NULL,
    tipo ENUM('NATURAL', 'EMPRESA') DEFAULT 'NATURAL',
    direccion VARCHAR(255) NULL,
    ultima_compra TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Borrar la vieja columna "detalles_envio" si ya no la necesitas
ALTER TABLE envios DROP COLUMN detalles_envio;

-- Nueva tabla para los items de cada envío
CREATE TABLE IF NOT EXISTS envio_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    envio_id INT NOT NULL,
    nombre_producto VARCHAR(255) NOT NULL,
    cantidad_enviada INT NOT NULL,
    estado_item ENUM('PENDIENTE', 'ENVIADO') DEFAULT 'PENDIENTE',
    FOREIGN KEY (envio_id) REFERENCES envios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE envios ADD COLUMN detalles_envio TEXT NOT NULL AFTER estado;

ALTER TABLE ventas ADD COLUMN cliente_nombre VARCHAR(150) DEFAULT 'Anónimo' AFTER responsable;
ALTER TABLE ventas ADD COLUMN cliente_whatsapp VARCHAR(20) DEFAULT NULL AFTER cliente_nombre;

ALTER TABLE ventas ADD COLUMN descuento DECIMAL(12,2) DEFAULT 0.00 AFTER total;

ALTER TABLE envios MODIFY COLUMN estado ENUM('PENDIENTE', 'ALISTANDO', 'EN_RUTA', 'ENTREGADO', 'CANCELADO') DEFAULT 'PENDIENTE';

CREATE TABLE IF NOT EXISTS cotizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_nombre VARCHAR(150) DEFAULT 'Anónimo',
    cliente_whatsapp VARCHAR(20) DEFAULT NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cotizacion_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cotizacion_id INT NOT NULL,
    nombre_producto VARCHAR(255) NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE productos ADD COLUMN eliminado TINYINT(1) NOT NULL DEFAULT 0 AFTER categoria;


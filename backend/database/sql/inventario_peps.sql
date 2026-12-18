-- ============================================
-- SISTEMA DE CONTROL DE INVENTARIOS - PEPS
-- Base de datos para Tecnologia Web II
-- ============================================

CREATE DATABASE IF NOT EXISTS inventario_peps
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE inventario_peps;
-- ============================================
-- 1. TABLA USUARIOS
-- ============================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('ADMINISTRADOR', 'ALMACENERO') NOT NULL,
    estado BOOLEAN DEFAULT TRUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 2. TABLA PROVEEDORES
-- ============================================

CREATE TABLE proveedores (
    id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(150) NOT NULL,
    nit VARCHAR(20) UNIQUE,
    telefono VARCHAR(20),
    direccion VARCHAR(200),
    correo VARCHAR(100),
    estado BOOLEAN DEFAULT TRUE
);
-- ============================================
-- 3. TABLA CLIENTES
-- ============================================
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    documento VARCHAR(20) UNIQUE,
    telefono VARCHAR(20),
    direccion VARCHAR(200),
    correo VARCHAR(100)
);
-- ============================================
-- 4. TABLA PRODUCTOS
-- ============================================
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    unidad_medida VARCHAR(30) NOT NULL,
    stock_minimo DECIMAL(12,2) DEFAULT 0,
    estado BOOLEAN DEFAULT TRUE
);
-- ============================================
-- 5. TABLA COMPRAS
-- ============================================

CREATE TABLE compras (
    id_compra INT AUTO_INCREMENT PRIMARY KEY,
    id_proveedor INT NOT NULL,
    id_usuario INT NOT NULL,
    fecha_compra DATETIME NOT NULL,
    numero_documento VARCHAR(50),
    total DECIMAL(12,2) DEFAULT 0,
    estado ENUM('REGISTRADA','ANULADA') DEFAULT 'REGISTRADA',
    FOREIGN KEY (id_proveedor)
        REFERENCES proveedores(id_proveedor),

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
);
-- ============================================
-- 6. TABLA DETALLE_COMPRAS
-- Cada detalle representa un lote de ingreso PEPS
-- ============================================

CREATE TABLE detalle_compras (
    id_detalle_compra INT AUTO_INCREMENT PRIMARY KEY,
    id_compra INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL,
    costo_unitario DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,

    FOREIGN KEY (id_compra)
        REFERENCES compras(id_compra),

    FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto),
    CHECK (cantidad > 0),
    CHECK (costo_unitario >= 0)
);
-- ============================================
-- 7. TABLA VENTAS
-- ============================================
CREATE TABLE ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_usuario INT NOT NULL,
    fecha_venta DATETIME NOT NULL,
    numero_documento VARCHAR(50),
    total DECIMAL(12,2) DEFAULT 0,
    estado ENUM('REGISTRADA','ANULADA') DEFAULT 'REGISTRADA',
    FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente),

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
);
-- ============================================
-- 8. TABLA DETALLE_VENTAS
-- ============================================

CREATE TABLE detalle_ventas (
    id_detalle_venta INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL,
    precio_unitario DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,

    FOREIGN KEY (id_venta)
        REFERENCES ventas(id_venta),
    FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto),
    CHECK (cantidad > 0),
    CHECK (precio_unitario >= 0)
);
-- ============================================
-- 9. TABLA DETALLE_VENTA_PEPS
-- Relaciona las ventas con los lotes comprados
-- ============================================

CREATE TABLE detalle_venta_peps (
    id_consumo INT AUTO_INCREMENT PRIMARY KEY,
    id_detalle_venta INT NOT NULL,
    id_detalle_compra INT NOT NULL,
    cantidad_consumida DECIMAL(12,2) NOT NULL,
    costo_unitario DECIMAL(12,2) NOT NULL,
    subtotal_costo DECIMAL(12,2) NOT NULL,

    FOREIGN KEY (id_detalle_venta)
        REFERENCES detalle_ventas(id_detalle_venta),
    FOREIGN KEY (id_detalle_compra)
        REFERENCES detalle_compras(id_detalle_compra),
    CHECK (cantidad_consumida > 0),
    CHECK (costo_unitario >= 0),
    UNIQUE (id_detalle_venta, id_detalle_compra)
);
-- ============================================
-- 10. TABLA MOVIMIENTOS_INVENTARIO
-- ============================================
CREATE TABLE movimientos_inventario (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    tipo_movimiento ENUM(
        'ENTRADA',
        'SALIDA',
        'AJUSTE_ENTRADA',
        'AJUSTE_SALIDA',
        'DEVOLUCION'
    ) NOT NULL,
    fecha_movimiento DATETIME NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL,
    costo_unitario DECIMAL(12,2) DEFAULT 0,
    observacion VARCHAR(255),

    FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto),
    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario),
    CHECK (cantidad > 0)
);
-- ============================================
-- INDICES
-- ============================================
CREATE INDEX idx_compras_fecha
ON compras(fecha_compra);
CREATE INDEX idx_ventas_fecha
ON ventas(fecha_venta);
CREATE INDEX idx_detalle_compras_producto
ON detalle_compras(id_producto);
CREATE INDEX idx_detalle_ventas_producto
ON detalle_ventas(id_producto);
CREATE INDEX idx_movimientos_producto_fecha
ON movimientos_inventario(id_producto, fecha_movimiento);
-- ============================================
-- FIN DEL SCRIPT
-- ============================================
SHOW TABLES;

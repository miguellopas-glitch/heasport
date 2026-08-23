-- HeaSport: tablas para registrar pedidos de usuarios identificados.
-- Este script no modifica ni elimina las tablas existentes.

USE heasport;

CREATE TABLE IF NOT EXISTS pedidos (
    idPedido INT NOT NULL AUTO_INCREMENT,
    idUsuario INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'registrado',
    fechaPedido TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idPedido),
    KEY idx_pedidos_usuario (idUsuario),
    CONSTRAINT fk_pedidos_usuario
        FOREIGN KEY (idUsuario)
        REFERENCES usuarios (idUsuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS detalle_pedido (
    idDetalle INT NOT NULL AUTO_INCREMENT,
    idPedido INT NOT NULL,
    idProducto INT NOT NULL,
    nombreProducto VARCHAR(100) NOT NULL,
    precioUnitario DECIMAL(10,2) NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (idDetalle),
    UNIQUE KEY uk_detalle_pedido_producto (idPedido, idProducto),
    KEY idx_detalle_producto (idProducto),
    CONSTRAINT fk_detalle_pedido
        FOREIGN KEY (idPedido)
        REFERENCES pedidos (idPedido)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (idProducto)
        REFERENCES productos (idProducto)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
    idPago INT NOT NULL AUTO_INCREMENT,
    idPedido INT NOT NULL,
    metodo VARCHAR(20) NOT NULL,
    importe DECIMAL(10,2) NOT NULL,
    referencia VARCHAR(40) NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'simulado',
    fechaPago TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (idPago),
    UNIQUE KEY uk_pagos_pedido (idPedido),
    UNIQUE KEY uk_pagos_referencia (referencia),
    CONSTRAINT fk_pagos_pedido
        FOREIGN KEY (idPedido)
        REFERENCES pedidos (idPedido)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

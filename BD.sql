-- 1. Creación de la base de datos
CREATE DATABASE IF NOT EXISTS rifa_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE rifa_db;

-- 2. Tabla de Usuarios (Administradores y Vendedores)
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `usuario` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'vendedor') NOT NULL DEFAULT 'vendedor',
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabla de Configuración de la Rifa
CREATE TABLE IF NOT EXISTS configuracion (
    id INT PRIMARY KEY,
    titulo_rifa VARCHAR(255) NOT NULL,
    premio_principal TEXT NOT NULL,
    premios_anticipados TEXT,
    meta_boletos INT DEFAULT 0,
    valor_boleto DECIMAL(10,2) NOT NULL,
    cantidad_cifras INT NOT NULL,
    numeros_por_combo INT DEFAULT 1,
    fecha_sorteo DATE,
    loteria VARCHAR(100) DEFAULT 'Lotería del Valle'
) ENGINE=InnoDB;

-- 4. Tabla de Participantes (Boletas)
-- Nota: vendedor_id relaciona esta tabla con la tabla usuarios
CREATE TABLE IF NOT EXISTS participantes (
    id INT UNSIGNED PRIMARY KEY, -- El ID es el número de la boleta
    nombre VARCHAR(100),         -- Nombre del cliente
    telefono VARCHAR(20),       -- Teléfono del cliente
    pagado TINYINT(1) DEFAULT 0, -- 0 = Pendiente, 1 = Pagado
    vendedor_id INT(11),         -- ID del usuario que vendió la boleta
    fecha_reserva DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vendedor 
        FOREIGN KEY (vendedor_id) 
        REFERENCES usuarios(id) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB;

ALTER TABLE usuarios ADD COLUMN correo VARCHAR(255) NOT NULL;

SELECT p.id, p.nombre, u.nombre AS vendedor 
FROM participantes p 
LEFT JOIN usuarios u ON p.vendedor_id = u.id;

-- 5. Inserción de configuración inicial
INSERT IGNORE INTO configuracion (id, titulo_rifa, premio_principal, premios_anticipados, meta_boletos, valor_boleto, cantidad_cifras, numeros_por_combo, fecha_sorteo, loteria) 
VALUES (1, 'Gran Rifa Especial', 'Carro 0km', 'Bono de $500 semanal', 100, 40000, 2, 1, '2026-12-31', 'Lotería del Valle');


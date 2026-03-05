-- =====================================================
-- Sistema de Facturación con Conversión Multidivisa
-- Base de datos: facturas_db
-- =====================================================

CREATE DATABASE IF NOT EXISTS facturas_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE facturas_db;

-- =====================================================
-- Tabla: usuarios
-- Descripción: Usuarios del sistema (administradores)
-- =====================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL,
    activo TINYINT(1) DEFAULT 1,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: clientes
-- Descripción: Información de los clientes
-- =====================================================
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    empresa VARCHAR(150),
    direccion TEXT,
    notas TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) DEFAULT 1,
    INDEX idx_nombre (nombre),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: proyectos
-- Descripción: Proyectos/servicios con moneda base
-- =====================================================
CREATE TABLE proyectos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    moneda_base ENUM('EUR', 'USD') NOT NULL DEFAULT 'EUR',
    precio_total DECIMAL(12, 2) NOT NULL,
    monto_pagado DECIMAL(12, 2) DEFAULT 0.00,
    estado ENUM('pendiente', 'en_progreso', 'completado', 'cancelado') DEFAULT 'pendiente',
    fecha_inicio DATE,
    fecha_finalizacion DATE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    INDEX idx_cliente (cliente_id),
    INDEX idx_estado (estado),
    INDEX idx_moneda (moneda_base)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: tasas_cambio
-- Descripción: Historial de tasas de cambio
-- =====================================================
CREATE TABLE tasas_cambio (
    id INT AUTO_INCREMENT PRIMARY KEY,
    par_divisas VARCHAR(20) NOT NULL COMMENT 'Ej: EUR/VES, USD/VES, EUR/USD, USDT/USD',
    tasa DECIMAL(18, 6) NOT NULL,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT,
    fuente VARCHAR(50) COMMENT 'manual, api_bcv, api_binance, etc',
    activa TINYINT(1) DEFAULT 1 COMMENT '1 = tasa vigente, 0 = histórica',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_par_divisas (par_divisas),
    INDEX idx_fecha (fecha_actualizacion),
    INDEX idx_activa (activa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: pagos
-- Descripción: Registro de pagos en múltiples divisas
-- =====================================================
CREATE TABLE pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proyecto_id INT NOT NULL,
    tipo_divisa ENUM('VES', 'USD', 'USDT') NOT NULL,
    monto_original DECIMAL(18, 2) NOT NULL COMMENT 'Monto en la divisa de pago',
    monto_convertido DECIMAL(12, 2) NOT NULL COMMENT 'Monto en la moneda base del proyecto',
    tasa_utilizada DECIMAL(18, 6) NOT NULL,
    par_divisas_usado VARCHAR(20) NOT NULL COMMENT 'Par usado para conversión',
    referencia VARCHAR(100) COMMENT 'Número de referencia o comprobante',
    hash_transaccion VARCHAR(255) COMMENT 'Hash de transacción para USDT',
    fecha_pago DATE NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notas TEXT,
    FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
    INDEX idx_proyecto (proyecto_id),
    INDEX idx_tipo_divisa (tipo_divisa),
    INDEX idx_fecha_pago (fecha_pago)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla: facturas
-- Descripción: Facturas generadas y enviadas
-- =====================================================
CREATE TABLE facturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    pago_id INT NOT NULL,
    proyecto_id INT NOT NULL,
    cliente_id INT NOT NULL,
    ruta_pdf VARCHAR(255),
    fecha_generacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_envio TIMESTAMP NULL,
    email_enviado TINYINT(1) DEFAULT 0,
    email_destinatario VARCHAR(100),
    FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE CASCADE,
    FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    INDEX idx_codigo (codigo),
    INDEX idx_pago (pago_id),
    INDEX idx_proyecto (proyecto_id),
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Datos iniciales
-- =====================================================

-- Usuario administrador por defecto (password: admin123)
INSERT INTO usuarios (nombre, email, password) VALUES 
('Administrador', 'admin@facturas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Tasas de cambio iniciales (debes actualizarlas con valores reales)
INSERT INTO tasas_cambio (par_divisas, tasa, fuente, activa) VALUES
('EUR/VES', 50.00, 'manual', 1),
('USD/VES', 45.00, 'manual', 1),
('EUR/USD', 1.10, 'manual', 1),
('USDT/USD', 1.00, 'manual', 1);

-- =====================================================
-- Vistas útiles
-- =====================================================

-- Vista: Resumen de proyectos con información del cliente
CREATE OR REPLACE VIEW vista_proyectos_resumen AS
SELECT 
    p.id,
    p.nombre AS proyecto,
    c.nombre AS cliente,
    c.email AS cliente_email,
    p.moneda_base,
    p.precio_total,
    p.monto_pagado,
    (p.precio_total - p.monto_pagado) AS saldo_pendiente,
    ROUND((p.monto_pagado / p.precio_total) * 100, 2) AS porcentaje_pagado,
    p.estado,
    p.fecha_inicio,
    p.fecha_creacion
FROM proyectos p
INNER JOIN clientes c ON p.cliente_id = c.id
WHERE p.activo = 1;

-- Vista: Historial de pagos con detalles
CREATE OR REPLACE VIEW vista_pagos_detalle AS
SELECT 
    pag.id,
    pag.fecha_pago,
    c.nombre AS cliente,
    pr.nombre AS proyecto,
    pr.moneda_base,
    pag.tipo_divisa,
    pag.monto_original,
    pag.monto_convertido,
    pag.tasa_utilizada,
    pag.par_divisas_usado,
    pag.referencia,
    pag.fecha_registro
FROM pagos pag
INNER JOIN proyectos pr ON pag.proyecto_id = pr.id
INNER JOIN clientes c ON pr.cliente_id = c.id
ORDER BY pag.fecha_pago DESC;

-- Vista: Tasas de cambio actuales
CREATE OR REPLACE VIEW vista_tasas_actuales AS
SELECT 
    par_divisas,
    tasa,
    fecha_actualizacion,
    fuente
FROM tasas_cambio
WHERE activa = 1
ORDER BY par_divisas;

-- =====================================================
-- Triggers
-- =====================================================

-- Trigger: Actualizar monto_pagado en proyectos al insertar pago
DELIMITER $$
CREATE TRIGGER after_pago_insert
AFTER INSERT ON pagos
FOR EACH ROW
BEGIN
    UPDATE proyectos 
    SET monto_pagado = monto_pagado + NEW.monto_convertido
    WHERE id = NEW.proyecto_id;
    
    -- Actualizar estado si está completamente pagado
    UPDATE proyectos 
    SET estado = 'completado'
    WHERE id = NEW.proyecto_id 
    AND monto_pagado >= precio_total
    AND estado != 'completado';
END$$

-- Trigger: Desactivar tasas anteriores al insertar nueva tasa
CREATE TRIGGER before_tasa_insert
BEFORE INSERT ON tasas_cambio
FOR EACH ROW
BEGIN
    IF NEW.activa = 1 THEN
        UPDATE tasas_cambio 
        SET activa = 0 
        WHERE par_divisas = NEW.par_divisas AND activa = 1;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- Procedimientos almacenados
-- =====================================================

-- Procedimiento: Obtener tasa actual por par de divisas
DELIMITER $$
CREATE PROCEDURE sp_obtener_tasa_actual(IN p_par_divisas VARCHAR(20))
BEGIN
    SELECT tasa, fecha_actualizacion
    FROM tasas_cambio
    WHERE par_divisas = p_par_divisas AND activa = 1
    LIMIT 1;
END$$

-- Procedimiento: Calcular conversión de divisa
CREATE PROCEDURE sp_convertir_divisa(
    IN p_monto DECIMAL(18,2),
    IN p_divisa_origen VARCHAR(10),
    IN p_divisa_destino VARCHAR(10),
    OUT p_monto_convertido DECIMAL(18,2),
    OUT p_tasa_usada DECIMAL(18,6)
)
BEGIN
    DECLARE v_par_divisas VARCHAR(20);
    DECLARE v_tasa DECIMAL(18,6);
    
    -- Determinar el par de divisas
    SET v_par_divisas = CONCAT(p_divisa_origen, '/', p_divisa_destino);
    
    -- Obtener tasa
    SELECT tasa INTO v_tasa
    FROM tasas_cambio
    WHERE par_divisas = v_par_divisas AND activa = 1
    LIMIT 1;
    
    -- Si no existe el par directo, intentar inverso
    IF v_tasa IS NULL THEN
        SET v_par_divisas = CONCAT(p_divisa_destino, '/', p_divisa_origen);
        SELECT tasa INTO v_tasa
        FROM tasas_cambio
        WHERE par_divisas = v_par_divisas AND activa = 1
        LIMIT 1;
        
        IF v_tasa IS NOT NULL THEN
            SET v_tasa = 1 / v_tasa;
        END IF;
    END IF;
    
    -- Calcular conversión
    IF v_tasa IS NOT NULL THEN
        SET p_monto_convertido = p_monto / v_tasa;
        SET p_tasa_usada = v_tasa;
    ELSE
        SET p_monto_convertido = 0;
        SET p_tasa_usada = 0;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- Fin del script
-- =====================================================

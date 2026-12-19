-- ============================================================================
-- GastroCost ERP - Esquema de Base de Datos PostgreSQL 16 (Supabase)
-- Sistema de Gestión de Recetas, Costeo Dual (USD/Bs.), Inventario y Encargos
-- ============================================================================

SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Función trigger para actualizar automáticamente la columna updated_at
CREATE OR REPLACE FUNCTION fn_actualizar_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- 1. Tasas de Cambio (Dual USD -> Bs.)
CREATE TABLE IF NOT EXISTS tasas_cambio (
    id SERIAL PRIMARY KEY,
    fuente VARCHAR(50) NOT NULL DEFAULT 'BCV',
    valor_bs NUMERIC(14, 4) NOT NULL CHECK (valor_bs > 0),
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Garantiza que solo exista una tasa activa a la vez
CREATE UNIQUE INDEX IF NOT EXISTS idx_unica_tasa_activa
ON tasas_cambio (activa) WHERE (activa = TRUE);

-- 2. Unidades de Medida (factor_base respecto a g, ml o und)
CREATE TABLE IF NOT EXISTS unidades_medida (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    abreviatura VARCHAR(10) NOT NULL UNIQUE,
    tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('PESO', 'VOLUMEN', 'UNIDAD')),
    factor_base NUMERIC(14, 6) NOT NULL
);

-- 3. Categorías de Receta
CREATE TABLE IF NOT EXISTS categorias_receta (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    linea_negocio VARCHAR(30) NOT NULL CHECK (linea_negocio IN ('REPOSTERIA', 'NAVIDENA', 'SUB_RECETA')),
    descripcion TEXT
);

-- 4. Ingredientes e Insumos
CREATE TABLE IF NOT EXISTS ingredientes (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(30) UNIQUE,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    unidad_medida_id INT NOT NULL REFERENCES unidades_medida(id),
    stock_actual NUMERIC(14, 4) NOT NULL DEFAULT 0.0000,
    stock_minimo NUMERIC(14, 4) NOT NULL DEFAULT 0.0000,
    costo_promedio_usd NUMERIC(14, 6) NOT NULL DEFAULT 0.000000,
    porcentaje_merma NUMERIC(5, 2) NOT NULL DEFAULT 0.00 CHECK (porcentaje_merma >= 0 AND porcentaje_merma < 100),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_ingredientes_updated_at ON ingredientes;
CREATE TRIGGER trg_ingredientes_updated_at
BEFORE UPDATE ON ingredientes
FOR EACH ROW EXECUTE FUNCTION fn_actualizar_updated_at();

-- 5. Movimientos de Inventario (Kardex)
CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id SERIAL PRIMARY KEY,
    ingrediente_id INT NOT NULL REFERENCES ingredientes(id) ON DELETE RESTRICT,
    tipo_movimiento VARCHAR(30) NOT NULL CHECK (tipo_movimiento IN ('ENTRADA_COMPRA', 'SALIDA_PRODUCCION', 'AJUSTE_MERMA', 'AJUSTE_MANUAL')),
    cantidad NUMERIC(14, 4) NOT NULL,
    costo_unitario_usd NUMERIC(14, 6) NOT NULL DEFAULT 0,
    tasa_cambio_bs NUMERIC(14, 4) NOT NULL DEFAULT 1,
    referencia VARCHAR(150),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 6. Recetas y Sub-recetas
CREATE TABLE IF NOT EXISTS recetas (
    id SERIAL PRIMARY KEY,
    categoria_id INT NOT NULL REFERENCES categorias_receta(id),
    nombre VARCHAR(150) NOT NULL UNIQUE,
    descripcion TEXT,
    instrucciones TEXT,
    es_subreceta BOOLEAN NOT NULL DEFAULT FALSE,
    peso_neto_final_kg NUMERIC(10, 4) NOT NULL CHECK (peso_neto_final_kg > 0),
    cantidad_porciones INT NOT NULL DEFAULT 1 CHECK (cantidad_porciones > 0),
    porcentaje_cif NUMERIC(5, 2) NOT NULL DEFAULT 15.00,
    margen_ganancia_kg NUMERIC(6, 2) NOT NULL DEFAULT 40.00,
    margen_ganancia_porcion NUMERIC(6, 2) NOT NULL DEFAULT 50.00,
    imagen_path TEXT,
    storage_driver VARCHAR(20) DEFAULT 'supabase' CHECK (storage_driver IN ('local', 'supabase')),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_recetas_updated_at ON recetas;
CREATE TRIGGER trg_recetas_updated_at
BEFORE UPDATE ON recetas
FOR EACH ROW EXECUTE FUNCTION fn_actualizar_updated_at();

-- 7. Detalle de Escandallo (Ingredientes y Sub-recetas recursivas)
CREATE TABLE IF NOT EXISTS receta_detalles (
    id SERIAL PRIMARY KEY,
    receta_id INT NOT NULL REFERENCES recetas(id) ON DELETE CASCADE,
    ingrediente_id INT REFERENCES ingredientes(id) ON DELETE RESTRICT,
    subreceta_id INT REFERENCES recetas(id) ON DELETE RESTRICT,
    cantidad NUMERIC(14, 4) NOT NULL CHECK (cantidad > 0),
    unidad_medida_id INT NOT NULL REFERENCES unidades_medida(id),
    notas VARCHAR(150),
    CONSTRAINT chk_ingrediente_o_subreceta CHECK (
        (ingrediente_id IS NOT NULL AND subreceta_id IS NULL) OR
        (ingrediente_id IS NULL AND subreceta_id IS NOT NULL)
    ),
    CONSTRAINT chk_no_autoreferencia CHECK (receta_id <> subreceta_id)
);

-- 8. Órdenes de Producción
CREATE TABLE IF NOT EXISTS ordenes_produccion (
    id SERIAL PRIMARY KEY,
    codigo_lote VARCHAR(40) NOT NULL UNIQUE,
    receta_id INT NOT NULL REFERENCES recetas(id),
    multiplicador_receta NUMERIC(10, 4) NOT NULL DEFAULT 1.0000 CHECK (multiplicador_receta > 0),
    cantidad_producida_kg NUMERIC(10, 4) NOT NULL,
    porciones_producidas INT NOT NULL,
    costo_total_usd NUMERIC(14, 4) NOT NULL,
    tasa_cambio_bs NUMERIC(14, 4) NOT NULL,
    estado VARCHAR(25) NOT NULL DEFAULT 'COMPLETADA' CHECK (estado IN ('PLANIFICADA', 'COMPLETADA', 'ANULADA')),
    observaciones TEXT,
    fecha_produccion TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 9. Clientes
CREATE TABLE IF NOT EXISTS clientes (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    telefono VARCHAR(30),
    direccion TEXT,
    notas TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 10. Pedidos / Encargos Navideños y Repostería
CREATE TABLE IF NOT EXISTS pedidos (
    id SERIAL PRIMARY KEY,
    numero_pedido VARCHAR(30) NOT NULL UNIQUE,
    cliente_id INT NOT NULL REFERENCES clientes(id),
    fecha_pedido TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega TIMESTAMP WITH TIME ZONE NOT NULL,
    estado VARCHAR(25) NOT NULL DEFAULT 'PENDIENTE'
        CHECK (estado IN ('PENDIENTE', 'EN_PRODUCCION', 'LISTO', 'ENTREGADO', 'CANCELADO')),
    total_usd NUMERIC(14, 2) NOT NULL DEFAULT 0.00,
    abonado_usd NUMERIC(14, 2) NOT NULL DEFAULT 0.00,
    tasa_cambio_referencia NUMERIC(14, 4) NOT NULL,
    observaciones TEXT,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_pedidos_updated_at ON pedidos;
CREATE TRIGGER trg_pedidos_updated_at
BEFORE UPDATE ON pedidos
FOR EACH ROW EXECUTE FUNCTION fn_actualizar_updated_at();

-- 11. Detalle de Pedidos
CREATE TABLE IF NOT EXISTS pedido_detalles (
    id SERIAL PRIMARY KEY,
    pedido_id INT NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
    receta_id INT NOT NULL REFERENCES recetas(id),
    modalidad_venta VARCHAR(15) NOT NULL CHECK (modalidad_venta IN ('KILO', 'PORCION')),
    cantidad NUMERIC(10, 3) NOT NULL CHECK (cantidad > 0),
    precio_unitario_usd NUMERIC(14, 2) NOT NULL,
    subtotal_usd NUMERIC(14, 2) NOT NULL,
    personalizacion VARCHAR(200)
);

-- 12. Abonos y Pagos de Pedidos
CREATE TABLE IF NOT EXISTS pedido_pagos (
    id SERIAL PRIMARY KEY,
    pedido_id INT NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
    monto_usd NUMERIC(14, 2) NOT NULL CHECK (monto_usd > 0),
    monto_bs NUMERIC(14, 2) NOT NULL CHECK (monto_bs > 0),
    tasa_aplicada NUMERIC(14, 4) NOT NULL,
    metodo_pago VARCHAR(40) NOT NULL,
    referencia VARCHAR(80),
    fecha_pago TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Catálogos Base
INSERT INTO unidades_medida (nombre, abreviatura, tipo, factor_base) VALUES
    ('Kilogramo', 'kg', 'PESO', 1000.000000),
    ('Gramo', 'g', 'PESO', 1.000000),
    ('Litro', 'L', 'VOLUMEN', 1000.000000),
    ('Mililitro', 'ml', 'VOLUMEN', 1.000000),
    ('Unidad', 'und', 'UNIDAD', 1.000000)
ON CONFLICT (abreviatura) DO NOTHING;

INSERT INTO categorias_receta (nombre, linea_negocio, descripcion) VALUES
    ('Tortas y Ponqués', 'REPOSTERIA', 'Tortas decoradas, bizcochos y ponqués por kilo o porción'),
    ('Yogures Artesanales', 'REPOSTERIA', 'Yogur natural, griego y con frutas'),
    ('Enrollados y Brazos Gitanos', 'REPOSTERIA', 'Enrollados dulces rellenos'),
    ('Quesillos y Postres Fríos', 'REPOSTERIA', 'Quesillo tradicional, de coco, chocolate y similares'),
    ('Hallacas y Bollos', 'NAVIDENA', 'Hallacas tradicionales, de pollo, vegetarianas y bollos navideños'),
    ('Panadería Navideña', 'NAVIDENA', 'Pan de jamón tradicional, hojaldrado y de pavo'),
    ('Ensaladas Navideñas', 'NAVIDENA', 'Ensalada de gallina, pollo y papa por kilo'),
    ('Dulces Navideños', 'NAVIDENA', 'Dulce de lechosa, torta negra navideña y conservas'),
    ('Preparaciones Base', 'SUB_RECETA', 'Guiso de hallaca, crema pastelera, almíbares y masas base')
ON CONFLICT (nombre) DO NOTHING;

INSERT INTO tasas_cambio (fuente, valor_bs, activa) VALUES
    ('BCV', 50.0000, TRUE)
ON CONFLICT DO NOTHING;

-- Índices de rendimiento
CREATE INDEX IF NOT EXISTS idx_recetas_categoria ON recetas(categoria_id);
CREATE INDEX IF NOT EXISTS idx_receta_detalles_receta ON receta_detalles(receta_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_estado_entrega ON pedidos(estado, fecha_entrega);
CREATE INDEX IF NOT EXISTS idx_movimientos_ingrediente ON movimientos_inventario(ingrediente_id, created_at DESC);

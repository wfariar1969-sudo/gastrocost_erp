-- ============================================================================
-- GastroCost ERP - Datos Iniciales de Prueba (Repostería y Gastronomía Navideña)
-- Ejecutar después de 01_schema.sql
-- ============================================================================

SET client_encoding = 'UTF8';

BEGIN;

-- 1. Carga de 19 Ingredientes Base (en unidades base: g, ml, und)
INSERT INTO ingredientes (codigo, nombre, unidad_medida_id, stock_actual, stock_minimo, costo_promedio_usd, porcentaje_merma)
VALUES
    ('ING-001', 'Harina de Trigo Todo Uso', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 25000.0000, 5000.0000, 0.001400, 2.00),
    ('ING-002', 'Azúcar Refinada', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 15000.0000, 3000.0000, 0.001300, 1.00),
    ('ING-003', 'Huevos Frescos', (SELECT id FROM unidades_medida WHERE abreviatura = 'und'), 120.0000, 30.0000, 0.180000, 5.00),
    ('ING-004', 'Leche Condensada', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 8000.0000, 1500.0000, 0.004500, 2.00),
    ('ING-005', 'Leche Líquida Completa', (SELECT id FROM unidades_medida WHERE abreviatura = 'ml'), 12000.0000, 2000.0000, 0.001500, 1.00),
    ('ING-006', 'Mantequilla sin Sal', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 5000.0000, 1000.0000, 0.008500, 1.00),
    ('ING-007', 'Vainilla Líquida', (SELECT id FROM unidades_medida WHERE abreviatura = 'ml'), 1000.0000, 200.0000, 0.012000, 0.00),
    ('ING-008', 'Levadura Instantánea', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 1000.0000, 200.0000, 0.014000, 0.00),
    ('ING-009', 'Sal Fina', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 3000.0000, 500.0000, 0.000800, 0.00),
    ('ING-010', 'Jamón Ahumado', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 6000.0000, 1500.0000, 0.009500, 3.00),
    ('ING-011', 'Tocineta Ahumada', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 3000.0000, 800.0000, 0.011000, 5.00),
    ('ING-012', 'Aceitunas Verdes Rellenas', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 2500.0000, 500.0000, 0.007500, 4.00),
    ('ING-013', 'Uvas Pasas', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 2500.0000, 500.0000, 0.006500, 1.00),
    ('ING-014', 'Papelón / Panela Rallada', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 4000.0000, 1000.0000, 0.002800, 2.00),
    ('ING-015', 'Carne de Res Pulpa Negra', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 8000.0000, 2000.0000, 0.007800, 12.00),
    ('ING-016', 'Pechuga de Pollo', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 6000.0000, 1500.0000, 0.006200, 15.00),
    ('ING-017', 'Cebolla Blanca', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 5000.0000, 1000.0000, 0.001800, 10.00),
    ('ING-018', 'Pimentón Rojo', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 3000.0000, 800.0000, 0.002500, 12.00),
    ('ING-019', 'Harina de Maíz Precocida', (SELECT id FROM unidades_medida WHERE abreviatura = 'g'), 10000.0000, 2000.0000, 0.001500, 1.00)
ON CONFLICT (nombre) DO NOTHING;

-- 2. Receta 1: Quesillo Tradicional (Repostería)
INSERT INTO recetas (categoria_id, nombre, descripcion, instrucciones, es_subreceta, peso_neto_final_kg, cantidad_porciones, porcentaje_cif, margen_ganancia_kg, margen_ganancia_porcion)
VALUES (
    (SELECT id FROM categorias_receta WHERE nombre = 'Quesillos y Postres Fríos'),
    'Quesillo Tradicional',
    'Quesillo cremoso artesanal con caramelo de azúcar, ideal para venta entero o en porciones.',
    '1. Preparar caramelo con azúcar y cubrir el molde. 2. Licuar huevos, leche condensada, leche líquida y vainilla. 3. Hornear a baño de María a 170°C por 55 minutos. 4. Refrigerar mínimo 4 horas antes de desmoldar.',
    FALSE,
    1.2500,
    10,
    15.00,
    45.00,
    55.00
) ON CONFLICT (nombre) DO NOTHING;

INSERT INTO receta_detalles (receta_id, ingrediente_id, cantidad, unidad_medida_id, notas)
SELECT r.id, i.id, v.cantidad, u.id, v.notas
FROM (VALUES
    ('Leche Condensada', 395.0000, 'g', '1 lata estándar'),
    ('Leche Líquida Completa', 400.0000, 'ml', 'Medida equivalente a la lata'),
    ('Huevos Frescos', 5.0000, 'und', 'Enteros a temperatura ambiente'),
    ('Azúcar Refinada', 180.0000, 'g', 'Para el caramelo del molde'),
    ('Vainilla Líquida', 10.0000, 'ml', 'Esencia al gusto')
) AS v(ing_nombre, cantidad, abrev, notas)
JOIN recetas r ON r.nombre = 'Quesillo Tradicional'
JOIN ingredientes i ON i.nombre = v.ing_nombre
JOIN unidades_medida u ON u.abreviatura = v.abrev
WHERE NOT EXISTS (
    SELECT 1 FROM receta_detalles rd WHERE rd.receta_id = r.id
);

-- 3. Receta 2: Pan de Jamón Tradicional (Navideña)
INSERT INTO recetas (categoria_id, nombre, descripcion, instrucciones, es_subreceta, peso_neto_final_kg, cantidad_porciones, porcentaje_cif, margen_ganancia_kg, margen_ganancia_porcion)
VALUES (
    (SELECT id FROM categorias_receta WHERE nombre = 'Panadería Navideña'),
    'Pan de Jamón Tradicional',
    'Pan de jamón navideño suave con jamón ahumado, tocineta, aceitunas rellenas y pasas.',
    '1. Activar levadura con leche tibia y azúcar. 2. Amasar harina, huevo, mantequilla, sal y papelón hasta lograr masa lisa. 3. Fermentar 45 min. 4. Estirar, rellenar con jamón, tocineta, aceitunas y pasas, enrollar y fermentar 30 min. 5. Hornear a 180°C por 35 minutos.',
    FALSE,
    1.1000,
    12,
    18.00,
    40.00,
    50.00
) ON CONFLICT (nombre) DO NOTHING;

INSERT INTO receta_detalles (receta_id, ingrediente_id, cantidad, unidad_medida_id, notas)
SELECT r.id, i.id, v.cantidad, u.id, v.notas
FROM (VALUES
    ('Harina de Trigo Todo Uso', 500.0000, 'g', 'Base de masa'),
    ('Leche Líquida Completa', 220.0000, 'ml', 'Tibia para fermentación'),
    ('Mantequilla sin Sal', 60.0000, 'g', 'Pomada'),
    ('Huevos Frescos', 2.0000, 'und', '1 en masa + 1 para barnizar'),
    ('Azúcar Refinada', 50.0000, 'g', 'En masa'),
    ('Levadura Instantánea', 10.0000, 'g', 'Seca instantánea'),
    ('Sal Fina', 8.0000, 'g', 'En masa'),
    ('Jamón Ahumado', 350.0000, 'g', 'Feteado fino'),
    ('Tocineta Ahumada', 100.0000, 'g', 'Pre-cocida ligeramente'),
    ('Aceitunas Verdes Rellenas', 70.0000, 'g', 'En hilera'),
    ('Uvas Pasas', 60.0000, 'g', 'Distribuidas uniformemente'),
    ('Papelón / Panela Rallada', 30.0000, 'g', 'Melado para barniz final')
) AS v(ing_nombre, cantidad, abrev, notas)
JOIN recetas r ON r.nombre = 'Pan de Jamón Tradicional'
JOIN ingredientes i ON i.nombre = v.ing_nombre
JOIN unidades_medida u ON u.abreviatura = v.abrev
WHERE NOT EXISTS (
    SELECT 1 FROM receta_detalles rd WHERE rd.receta_id = r.id
);

-- 4. Sub-receta de ejemplo: Guiso de Hallaca Tradicional + Receta Padre: Hallaca Tradicional
INSERT INTO recetas (categoria_id, nombre, descripcion, instrucciones, es_subreceta, peso_neto_final_kg, cantidad_porciones, porcentaje_cif, margen_ganancia_kg, margen_ganancia_porcion)
VALUES (
    (SELECT id FROM categorias_receta WHERE nombre = 'Preparaciones Base'),
    'Guiso de Hallaca Tradicional',
    'Sub-receta base de guiso cocido de res y pollo con vegetales y papelón para ensamblaje de hallacas.',
    '1. Sofreír cebolla y pimentón finamente picados. 2. Incorporar carne de res y pollo en cubos pequeños. 3. Cocinar a fuego lento con papelón, aceitunas y pasas hasta espesar.',
    TRUE,
    3.5000,
    25,
    12.00,
    0.00,
    0.00
) ON CONFLICT (nombre) DO NOTHING;

INSERT INTO receta_detalles (receta_id, ingrediente_id, cantidad, unidad_medida_id, notas)
SELECT r.id, i.id, v.cantidad, u.id, v.notas
FROM (VALUES
    ('Carne de Res Pulpa Negra', 1500.0000, 'g', 'Picada en cuadros pequeños'),
    ('Pechuga de Pollo', 1000.0000, 'g', 'Picada en cuadros pequeños'),
    ('Cebolla Blanca', 500.0000, 'g', 'Brunoise'),
    ('Pimentón Rojo', 350.0000, 'g', 'Brunoise'),
    ('Papelón / Panela Rallada', 120.0000, 'g', 'Toque dulce tradicional'),
    ('Aceitunas Verdes Rellenas', 150.0000, 'g', 'Alcaparras/aceitunas al guiso'),
    ('Uvas Pasas', 100.0000, 'g', 'Al guiso'),
    ('Sal Fina', 35.0000, 'g', 'Al gusto')
) AS v(ing_nombre, cantidad, abrev, notas)
JOIN recetas r ON r.nombre = 'Guiso de Hallaca Tradicional'
JOIN ingredientes i ON i.nombre = v.ing_nombre
JOIN unidades_medida u ON u.abreviatura = v.abrev
WHERE NOT EXISTS (
    SELECT 1 FROM receta_detalles rd WHERE rd.receta_id = r.id
);

INSERT INTO recetas (categoria_id, nombre, descripcion, instrucciones, es_subreceta, peso_neto_final_kg, cantidad_porciones, porcentaje_cif, margen_ganancia_kg, margen_ganancia_porcion)
VALUES (
    (SELECT id FROM categorias_receta WHERE nombre = 'Hallacas y Bollos'),
    'Hallaca Tradicional (Tanda 25 und)',
    'Hallaca navideña con masa de maíz amarillo, guiso tradicional y adornos clásicos.',
    '1. Preparar masa suave con harina de maíz. 2. Extender sobre hoja, colocar porción de guiso, adornos (tocineta, aceitunas, pasas, pimentón). 3. Envolver, amarrar y hervir 45 minutos.',
    FALSE,
    6.2500,
    25,
    18.00,
    40.00,
    55.00
) ON CONFLICT (nombre) DO NOTHING;

INSERT INTO receta_detalles (receta_id, ingrediente_id, subreceta_id, cantidad, unidad_medida_id, notas)
SELECT
    r.id,
    NULL,
    sr.id,
    3.5000,
    (SELECT id FROM unidades_medida WHERE abreviatura = 'kg'),
    'Guiso completo de la tanda'
FROM recetas r, recetas sr
WHERE r.nombre = 'Hallaca Tradicional (Tanda 25 und)'
  AND sr.nombre = 'Guiso de Hallaca Tradicional'
  AND NOT EXISTS (
      SELECT 1 FROM receta_detalles rd WHERE rd.receta_id = r.id AND rd.subreceta_id = sr.id
  );

INSERT INTO receta_detalles (receta_id, ingrediente_id, cantidad, unidad_medida_id, notas)
SELECT r.id, i.id, v.cantidad, u.id, v.notas
FROM (VALUES
    ('Harina de Maíz Precocida', 2000.0000, 'g', 'Para masa de 25 hallacas'),
    ('Tocineta Ahumada', 250.0000, 'g', 'Tiras de adorno'),
    ('Aceitunas Verdes Rellenas', 200.0000, 'g', '2 por hallaca'),
    ('Uvas Pasas', 150.0000, 'g', 'Adorno'),
    ('Pimentón Rojo', 200.0000, 'g', 'Tiras de adorno')
) AS v(ing_nombre, cantidad, abrev, notas)
JOIN recetas r ON r.nombre = 'Hallaca Tradicional (Tanda 25 und)'
JOIN ingredientes i ON i.nombre = v.ing_nombre
JOIN unidades_medida u ON u.abreviatura = v.abrev
WHERE NOT EXISTS (
    SELECT 1 FROM receta_detalles rd WHERE rd.receta_id = r.id AND rd.ingrediente_id = i.id
);

-- 5. Cliente y Encargo Navideño de Prueba
INSERT INTO clientes (nombre, telefono, direccion, notas)
SELECT 'María Fernanda González', '+58 414-555-0199', 'Urb. Los Naranjos, Caracas', 'Cliente frecuente de Navidad'
WHERE NOT EXISTS (
    SELECT 1 FROM clientes WHERE nombre = 'María Fernanda González'
);

INSERT INTO pedidos (numero_pedido, cliente_id, fecha_entrega, estado, total_usd, abonado_usd, tasa_cambio_referencia, observaciones)
SELECT
    'ENC-2026-001',
    (SELECT id FROM clientes WHERE nombre = 'María Fernanda González' LIMIT 1),
    CURRENT_TIMESTAMP + INTERVAL '5 days',
    'PENDIENTE',
    48.00,
    20.00,
    50.0000,
    'Entregar bien horneados, empaque para regalo.'
WHERE NOT EXISTS (
    SELECT 1 FROM pedidos WHERE numero_pedido = 'ENC-2026-001'
);

INSERT INTO pedido_detalles (pedido_id, receta_id, modalidad_venta, cantidad, precio_unitario_usd, subtotal_usd, personalizacion)
SELECT
    p.id,
    r.id,
    'PORCION',
    2.000,
    24.00,
    48.00,
    '2 Panes de Jamón enteros (sin pasas en 1 de ellos)'
FROM pedidos p, recetas r
WHERE p.numero_pedido = 'ENC-2026-001'
  AND r.nombre = 'Pan de Jamón Tradicional'
  AND NOT EXISTS (
      SELECT 1 FROM pedido_detalles pd WHERE pd.pedido_id = p.id
  );

INSERT INTO pedido_pagos (pedido_id, monto_usd, monto_bs, tasa_aplicada, metodo_pago, referencia)
SELECT
    p.id,
    20.00,
    1000.00,
    50.0000,
    'Pago Móvil',
    'REF-884210'
FROM pedidos p
WHERE p.numero_pedido = 'ENC-2026-001'
  AND NOT EXISTS (
      SELECT 1 FROM pedido_pagos pp WHERE pp.pedido_id = p.id
  );

COMMIT;

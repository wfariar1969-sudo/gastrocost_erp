# Guía Maestra de Arquitectura, Prompts y Despliegue: `gastrocost-erp`

**Nombre Técnico del Proyecto:** `gastrocost-erp`  
**Descripción:** Sistema ERP de Gestión de Recetas, Costeo Dual (USD/Bs.), Inventario, Producción y Encargos de Repostería y Gastronomía Navideña.  
**Stack Tecnológico:** PHP 8.2+ (PSR-4 / Composer), PostgreSQL 16 (Supabase DB), Supabase Storage (Bucket Público), HTML5 / Bootstrap 5 / Vanilla JS, y Despliegue Serverless en Vercel (`vercel-php`).

---

## Índice de Contenidos
1. [Estructura de Carpetas del Proyecto (`gastrocost-erp`)](#1-estructura-de-carpetas-del-proyecto-gastrocost-erp)
2. [Prompts Maestros Secuenciales para Generación de Código](#2-prompts-maestros-secuenciales-para-generación-de-código)
3. [Fase 1: Base de Datos PostgreSQL / Supabase (`01_schema.sql` y `02_seed_data.sql`)](#3-fase-1-base-de-datos-postgresql--supabase)
4. [Fase 2: Configuración Composer, Conexión BD, Storage Híbrido y Enrutador](#4-fase-2-configuración-composer-conexión-bd-storage-híbrido-y-enrutador)
5. [Fase 3: Modelos de Negocio (Inventario, Recetas, Producción y Pedidos)](#5-fase-3-modelos-de-negocio)
6. [Fase 4: Vistas Operativas y Comerciales (UI Bootstrap 5)](#6-fase-4-vistas-operativas-y-comerciales)
7. [Fase 5: Configuración y Despliegue Web en Vercel + Supabase](#7-fase-5-configuración-y-despliegue-web-en-vercel--supabase)

---

## 1. Estructura de Carpetas del Proyecto (`gastrocost-erp`)

```text
gastrocost-erp/
├── api/
│   └── index.php                 # Punto de entrada Serverless para Vercel (redirecciona a public/index.php)
├── vercel.json                   # Configuración de runtime PHP y enrutamiento limpio en Vercel
├── .env.example                  # Plantilla de variables de entorno (PostgreSQL / Supabase)
├── composer.json                 # Autoload PSR-4 (App\ -> src/) y vlucas/phpdotenv
├── database/
│   ├── 01_schema.sql             # Tablas, triggers, índices y catálogos base en UTF-8
│   └── 02_seed_data.sql          # Ingredientes iniciales, Quesillo, Pan de Jamón y encargo de prueba
├── public/
│   ├── index.php                 # Front Controller y enrutador central PSR-4
│   ├── .htaccess                 # Reglas de reescritura para servidor local Apache
│   ├── assets/
│   │   └── img/
│   │       └── placeholder-receta.png
│   └── uploads/
│       └── recetas/              # Almacenamiento local de respaldo (en Vercel se usa Supabase)
└── src/
    ├── Config/
    │   └── Database.php          # Conexión Singleton PDO a PostgreSQL / Supabase DB
    ├── Services/
    │   └── StorageService.php    # Servicio híbrido de fotos (Local / Supabase Storage API)
    ├── Models/
    │   ├── InventarioModel.php   # Stock, costo promedio ponderado USD y registro de insumos
    │   ├── RecetaModel.php       # Escandallos, sub-recetas, merma, CIF y precios USD/Bs.
    │   ├── ProduccionModel.php   # Órdenes de producción y descuento atómico de stock
    │   └── PedidoModel.php       # Encargos navideños, abonos y consolidado de compras
    └── Views/
        ├── layout/
        │   └── header.php        # Navegación principal y selector de tasa de cambio en vivo
        ├── recetas/
        │   ├── index.php         # Catálogo interno con costos, precios duales y subida de fotos
        │   ├── crear.php         # Constructor dinámico de recetas y sub-recetas
        │   ├── ficha.php         # Ficha técnica de cocina imprimible (sin precios)
        │   └── catalogo.php      # Lista comercial PDF y cotizador para WhatsApp
        ├── inventario/
        │   └── index.php         # Existencias, compras y modal de nuevos ingredientes
        ├── produccion/
        │   └── index.php         # Ejecución de lotes e historial de producción
        └── pedidos/
            └── index.php         # Agenda de encargos, abonos e insumos requeridos
```

---

## 2. Prompts Maestros Secuenciales para Generación de Código

### Prompt 1: Arquitectura Completa y Base de Datos
> Actúa como un Arquitecto de Software Senior especializado en PHP 8.2+, Composer (PSR-4), PostgreSQL (Supabase) y sistemas ERP gastronómicos. Genera la estructura completa y el código base para **`gastrocost-erp`**, un Sistema de Gestión de Recetas, Costeo, Inventario y Encargos para Repostería (Tortas, Yogures, Enrollados, Quesillos) y Gastronomía Navideña (Hallacas, Pan de Jamón, Ensaladas, Dulces Navideños).
>
> **Requisitos Técnicos:**
> 1. **Backend:** PHP 8.2+ con `declare(strict_types=1);`, arquitectura MVC limpia, autoloading PSR-4 (`App\` -> `src/`) y `vlucas/phpdotenv`.
> 2. **Base de Datos:** PostgreSQL 16 (compatible con Supabase Pooler/Direct Connection) usando PDO (`pdo_pgsql`) con transacciones ACID.
> 3. **Tasa de Cambio Dual (`tasas_cambio`):** Costos base en USD ($) y conversión automática en tiempo real a moneda local (Bs.) con actualización rápida desde la barra superior.
> 4. **Escandallos y Sub-recetas:** Soporte para ingredientes con porcentaje de merma, sub-recetas recursivas (ej. *Guiso de Hallaca* dentro de *Hallaca*), % de Costos Indirectos (CIF) y cálculo dual de precio de venta **por Kilo** y **por Porción/Unidad**.
> 5. **Storage Híbrido (`StorageService`):** Subida de fotos de productos configurada por `.env` (`STORAGE_DRIVER=local|supabase`) usando API REST de Supabase Storage.
> 6. **Producción y Encargos:** Órdenes de producción con descuento automático de inventario y módulo de pedidos navideños con control de abonos y consolidado de compras.

### Prompt 2: Adaptación para Despliegue Web en Vercel + Supabase
> Configura el proyecto PHP PSR-4 **`gastrocost-erp`** para despliegue serverless en **Vercel** conectado a **Supabase** (Base de datos PostgreSQL + Bucket público `recetas-fotos`):
> 1. Genera `vercel.json` usando el runtime `vercel-php` y redirigiendo todas las rutas limpias hacia `/api/index.php`.
> 2. Crea `/api/index.php` como puente que cargue `/public/index.php` manteniendo compatibilidad con `SCRIPT_NAME` y rutas relativas.
> 3. Asegúrate de que `Database.php` soporte SSL (`sslmode=require`) requerido por Supabase en la nube y que `StorageService.php` utilice exclusivamente `STORAGE_DRIVER=supabase` en producción debido a que el sistema de archivos de Vercel es efímero.

---

## 3. Fase 1: Base de Datos PostgreSQL / Supabase

### Paso 1.1: Ejecutar `database/01_schema.sql` en Supabase SQL Editor
1. Ingresa a tu proyecto en **Supabase** -> **SQL Editor** -> **New query**.
2. Pega y ejecuta el siguiente script completo:

```sql
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

CREATE OR REPLACE FUNCTION fn_actualizar_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TABLE IF NOT EXISTS tasas_cambio (
    id SERIAL PRIMARY KEY,
    fuente VARCHAR(50) NOT NULL DEFAULT 'BCV',
    valor_bs NUMERIC(14, 4) NOT NULL CHECK (valor_bs > 0),
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_unica_tasa_activa 
ON tasas_cambio (activa) WHERE (activa = TRUE);

CREATE TABLE IF NOT EXISTS unidades_medida (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    abreviatura VARCHAR(10) NOT NULL UNIQUE,
    tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('PESO', 'VOLUMEN', 'UNIDAD')),
    factor_base NUMERIC(14, 6) NOT NULL
);

CREATE TABLE IF NOT EXISTS categorias_receta (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    linea_negocio VARCHAR(30) NOT NULL CHECK (linea_negocio IN ('REPOSTERIA', 'NAVIDENA', 'SUB_RECETA')),
    descripcion TEXT
);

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

CREATE TABLE IF NOT EXISTS clientes (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    telefono VARCHAR(30),
    direccion TEXT,
    notas TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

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

CREATE INDEX IF NOT EXISTS idx_recetas_categoria ON recetas(categoria_id);
CREATE INDEX IF NOT EXISTS idx_receta_detalles_receta ON receta_detalles(receta_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_estado_entrega ON pedidos(estado, fecha_entrega);
CREATE INDEX IF NOT EXISTS idx_movimientos_ingrediente ON movimientos_inventario(ingrediente_id, created_at DESC);
```

### Paso 1.2: Ejecutar `database/02_seed_data.sql`
Ejecuta el script de datos iniciales en el mismo **SQL Editor** de Supabase para cargar los 19 ingredientes base y las recetas de ejemplo (**Quesillo Tradicional** y **Pan de Jamón Tradicional**).

---

## 4. Fase 2: Configuración Composer, Conexión BD, Storage Híbrido y Enrutador

### `composer.json`
```json
{
    "name": "gastrocost/erp-reposteria-navidad",
    "description": "Sistema ERP de Recetas, Costeo Dual, Inventario y Encargos Navidenos",
    "type": "project",
    "require": {
        "php": "^8.2",
        "ext-pdo": "*",
        "ext-pdo_pgsql": "*",
        "ext-curl": "*",
        "ext-fileinfo": "*",
        "vlucas/phpdotenv": "^5.6"
    },
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    },
    "config": {
        "optimize-autoloader": true,
        "sort-packages": true
    }
}
```

### `.env.example`
```env
APP_NAME="GastroCost ERP - Dulces & Navidad"
APP_ENV=production

# Conexión PostgreSQL / Supabase (Usar Transaction Pooler puerto 6543 o Session 5432)
DB_HOST=aws-0-us-east-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.tu_project_ref
DB_PASSWORD=tu_password_supabase
DB_SSLMODE=require

# Almacenamiento de Fotografías ('supabase' obligatorio en Vercel, 'local' opcional en dev)
STORAGE_DRIVER=supabase

# Credenciales Supabase Storage
SUPABASE_URL=https://tu-project-ref.supabase.co
SUPABASE_SERVICE_KEY=tu_service_role_secret_key
SUPABASE_BUCKET=recetas-fotos
```

### `src/Config/Database.php` (Con soporte SSL para Supabase)
```php
<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host    = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
            $port    = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '5432';
            $db      = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'postgres';
            $user    = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'postgres';
            $pass    = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';
            $sslmode = $_ENV['DB_SSLMODE'] ?? getenv('DB_SSLMODE') ?: 'prefer';

            $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode};options='--client_encoding=UTF8'";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => true, // Recomendado para PgBouncer / Supabase Pooler
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException('Error de conexión a PostgreSQL/Supabase: ' . $e->getMessage(), 500, $e);
            }
        }

        return self::$instance;
    }
}
```

### `src/Services/StorageService.php`
```php
<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class StorageService
{
    private string $driver;
    private string $localUploadDir;
    private array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct()
    {
        $this->driver = strtolower($_ENV['STORAGE_DRIVER'] ?? getenv('STORAGE_DRIVER') ?: 'local');
        $this->localUploadDir = dirname(__DIR__, 2) . '/public/uploads/recetas';
    }

    public function uploadRecipeImage(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al recibir el archivo de imagen.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('La imagen excede el tamaño máximo permitido (5 MB).');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!isset($this->allowedMimes[$mimeType])) {
            throw new RuntimeException('Formato no permitido. Solo se aceptan JPG, PNG o WEBP.');
        }

        $extension = $this->allowedMimes[$mimeType];
        $fileName  = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;

        if ($this->driver === 'supabase') {
            $path = $this->uploadToSupabase($file['tmp_name'], $fileName, $mimeType);
            return ['path' => $path, 'driver' => 'supabase'];
        }

        $path = $this->uploadToLocal($file['tmp_name'], $fileName);
        return ['path' => $path, 'driver' => 'local'];
    }

    public function getPublicUrl(?string $path, ?string $driver = null): string
    {
        if (empty($path)) {
            return '/assets/img/placeholder-receta.png';
        }

        $activeDriver = $driver ?? $this->driver;

        if ($activeDriver === 'supabase') {
            $supabaseUrl = rtrim($_ENV['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: '', '/');
            $bucket      = $_ENV['SUPABASE_BUCKET'] ?? getenv('SUPABASE_BUCKET') ?: 'recetas-fotos';
            return "{$supabaseUrl}/storage/v1/object/public/{$bucket}/{$path}";
        }

        return '/uploads/recetas/' . ltrim($path, '/');
    }

    private function uploadToLocal(string $tmpPath, string $fileName): string
    {
        if (!is_dir($this->localUploadDir) && !mkdir($this->localUploadDir, 0755, true)) {
            throw new RuntimeException('No se pudo crear el directorio local de imágenes.');
        }

        $destination = $this->localUploadDir . '/' . $fileName;
        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor local.');
        }

        return $fileName;
    }

    private function uploadToSupabase(string $tmpPath, string $fileName, string $mimeType): string
    {
        $supabaseUrl = rtrim($_ENV['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: '', '/');
        $serviceKey  = $_ENV['SUPABASE_SERVICE_KEY'] ?? getenv('SUPABASE_SERVICE_KEY') ?: '';
        $bucket      = $_ENV['SUPABASE_BUCKET'] ?? getenv('SUPABASE_BUCKET') ?: 'recetas-fotos';

        if (empty($supabaseUrl) || empty($serviceKey)) {
            throw new RuntimeException('Faltan credenciales de Supabase en variables de entorno.');
        }

        $endpoint = "{$supabaseUrl}/storage/v1/object/{$bucket}/{$fileName}";
        $binary   = file_get_contents($tmpPath);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => $binary,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$serviceKey}",
                "apikey: {$serviceKey}",
                "Content-Type: {$mimeType}",
                "x-upsert: true",
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr || $httpCode >= 400) {
            throw new RuntimeException("Error subiendo a Supabase ({$httpCode}): {$response} {$curlErr}");
        }

        return $fileName;
    }
}
```

### `public/index.php` (Enrutador Central)
```php
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Dotenv\Dotenv;
use App\Models\RecetaModel;
use App\Models\InventarioModel;
use App\Models\ProduccionModel;
use App\Models\PedidoModel;
use App\Services\StorageService;

if (file_exists(dirname(__DIR__) . '/.env')) {
    $dotenv = Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->safeLoad();
}

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// Normalizar subcarpeta local vs raíz en Vercel
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if ($scriptDir === '/api') {
    $scriptDir = '';
} elseif ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
    $uri = substr($uri, strlen($scriptDir)) ?: '/';
}
$baseUrl = $scriptDir;

try {
    switch (true) {
        case $uri === '/' || $uri === '/recetas':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService();
            $tasaActiva     = $recetaModel->obtenerTasaActiva();
            $recetas        = $recetaModel->listarConCostos();
            require dirname(__DIR__) . '/src/Views/recetas/index.php';
            break;

        case $uri === '/recetas/crear' && $method === 'GET':
            $recetaModel     = new RecetaModel();
            $inventarioModel = new InventarioModel();
            $tasaActiva      = $recetaModel->obtenerTasaActiva();
            $categorias      = $recetaModel->obtenerCategorias();
            $unidades        = $recetaModel->obtenerUnidadesMedida();
            $ingredientes    = $inventarioModel->listarIngredientes();
            $subrecetas      = $recetaModel->obtenerSubrecetasDisponibles();
            require dirname(__DIR__) . '/src/Views/recetas/crear.php';
            break;

        case $uri === '/recetas/guardar' && $method === 'POST':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService();
            $fotoSubida = null;
            if (!empty($_FILES['foto']['name']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $fotoSubida = $storageService->uploadRecipeImage($_FILES['foto']);
            }
            $items = [];
            $tipos = $_POST['item_tipo'] ?? [];
            $refs  = $_POST['item_ref_id'] ?? [];
            $cants = $_POST['item_cantidad'] ?? [];
            $unis  = $_POST['item_unidad_id'] ?? [];
            $notas = $_POST['item_notas'] ?? [];
            for ($i = 0; $i < count($refs); $i++) {
                $items[] = [
                    'tipo'             => $tipos[$i] ?? 'INGREDIENTE',
                    'referencia_id'    => $refs[$i] ?? 0,
                    'cantidad'         => $cants[$i] ?? 0,
                    'unidad_medida_id' => $unis[$i] ?? 0,
                    'notas'            => $notas[$i] ?? '',
                ];
            }
            $recetaModel->crearRecetaCompleta($_POST, $items, $fotoSubida);
            header('Location: ' . $baseUrl . '/recetas?creada=1');
            exit;

        case $uri === '/recetas/foto' && $method === 'POST':
            $storageService = new StorageService();
            $recetaModel    = new RecetaModel();
            $resultado = $storageService->uploadRecipeImage($_FILES['foto'] ?? []);
            $recetaModel->actualizarFotoReceta((int) $_POST['receta_id'], $resultado['path'], $resultado['driver']);
            header('Location: ' . $baseUrl . '/recetas?foto_ok=1');
            exit;

        case $uri === '/recetas/ficha' && $method === 'GET':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService();
            $ficha          = $recetaModel->obtenerFichaTecnica((int) ($_GET['id'] ?? 0));
            if (!$ficha) {
                http_response_code(404);
                exit('<h1>Receta no encontrada</h1>');
            }
            require dirname(__DIR__) . '/src/Views/recetas/ficha.php';
            break;

        case $uri === '/catalogo' && $method === 'GET':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService();
            $tasaActiva     = $recetaModel->obtenerTasaActiva();
            $productos      = array_filter($recetaModel->listarConCostos(), fn($r) => empty($r['es_subreceta']));
            require dirname(__DIR__) . '/src/Views/recetas/catalogo.php';
            break;

        case $uri === '/tasa/actualizar' && $method === 'POST':
            $recetaModel = new RecetaModel();
            $recetaModel->actualizarTasaCambio((float) $_POST['valor_bs'], trim($_POST['fuente'] ?? 'BCV'));
            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ($baseUrl . '/recetas')));
            exit;

        case $uri === '/inventario':
            $inventarioModel = new InventarioModel();
            $recetaModel     = new RecetaModel();
            $tasaActiva      = $recetaModel->obtenerTasaActiva();
            $ingredientes    = $inventarioModel->listarIngredientes();
            $unidadesBase    = array_filter(
                $recetaModel->obtenerUnidadesMedida(),
                fn($u) => in_array($u['abreviatura'], ['g', 'ml', 'und'], true)
            );
            require dirname(__DIR__) . '/src/Views/inventario/index.php';
            break;

        case $uri === '/inventario/crear' && $method === 'POST':
            $inventarioModel = new InventarioModel();
            $recetaModel     = new RecetaModel();
            $inventarioModel->crearIngrediente($_POST, $recetaModel->obtenerTasaActiva());
            header('Location: ' . $baseUrl . '/inventario?creado=1');
            exit;

        case $uri === '/inventario/compra' && $method === 'POST':
            $inventarioModel = new InventarioModel();
            $recetaModel     = new RecetaModel();
            $inventarioModel->registrarEntradaCompra(
                (int) $_POST['ingrediente_id'],
                (float) $_POST['cantidad'],
                (float) ($_POST['factor_conversion'] ?? 1),
                (float) $_POST['costo_total_usd'],
                $recetaModel->obtenerTasaActiva(),
                trim($_POST['referencia'] ?? '')
            );
            header('Location: ' . $baseUrl . '/inventario?ok=1');
            exit;

        case $uri === '/produccion':
            $recetaModel     = new RecetaModel();
            $produccionModel = new ProduccionModel();
            $tasaActiva      = $recetaModel->obtenerTasaActiva();
            $recetas         = $recetaModel->listarConCostos();
            $ordenes         = $produccionModel->listarOrdenes();
            require dirname(__DIR__) . '/src/Views/produccion/index.php';
            break;

        case $uri === '/produccion/ejecutar' && $method === 'POST':
            $produccionModel = new ProduccionModel();
            $recetaModel     = new RecetaModel();
            $lote = $produccionModel->ejecutarOrdenProduccion(
                (int) $_POST['receta_id'],
                (float) $_POST['multiplicador'],
                $recetaModel->obtenerTasaActiva(),
                trim($_POST['observaciones'] ?? '')
            );
            header('Location: ' . $baseUrl . '/produccion?lote=' . urlencode($lote));
            exit;

        case $uri === '/pedidos':
            $recetaModel = new RecetaModel();
            $pedidoModel = new PedidoModel();
            $tasaActiva  = $recetaModel->obtenerTasaActiva();
            $recetas     = $recetaModel->listarConCostos();
            $pedidos     = $pedidoModel->listarPedidos();
            $insumosReq  = $pedidoModel->consolidarInsumosPedidosPendientes();
            require dirname(__DIR__) . '/src/Views/pedidos/index.php';
            break;

        case $uri === '/pedidos/crear' && $method === 'POST':
            $pedidoModel = new PedidoModel();
            $recetaModel = new RecetaModel();
            $num = $pedidoModel->crearPedido(
                trim($_POST['cliente_nombre']),
                trim($_POST['cliente_telefono'] ?? ''),
                trim($_POST['cliente_direccion'] ?? ''),
                $_POST['fecha_entrega'],
                (int) $_POST['receta_id'],
                $_POST['modalidad_venta'],
                (float) $_POST['cantidad'],
                (float) ($_POST['abono_usd'] ?? 0),
                trim($_POST['metodo_pago'] ?? 'Efectivo USD'),
                $recetaModel->obtenerTasaActiva(),
                trim($_POST['observaciones'] ?? '')
            );
            header('Location: ' . $baseUrl . '/pedidos?creado=' . urlencode($num));
            exit;

        case $uri === '/pedidos/abono' && $method === 'POST':
            $pedidoModel = new PedidoModel();
            $recetaModel = new RecetaModel();
            $pedidoModel->registrarAbono(
                (int) $_POST['pedido_id'],
                (float) $_POST['monto_usd'],
                trim($_POST['metodo_pago']),
                trim($_POST['referencia'] ?? ''),
                $recetaModel->obtenerTasaActiva()
            );
            header('Location: ' . $baseUrl . '/pedidos?abono_ok=1');
            exit;

        case $uri === '/pedidos/estado' && $method === 'POST':
            $pedidoModel = new PedidoModel();
            $pedidoModel->actualizarEstado((int) $_POST['pedido_id'], $_POST['estado']);
            header('Location: ' . $baseUrl . '/pedidos');
            exit;

        default:
            http_response_code(404);
            echo '<h1>404 - Ruta no encontrada</h1>';
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo '<div style="font-family:sans-serif;padding:20px;background:#f8d7da;color:#842029;">';
    echo '<h3>Error en la aplicación</h3><p>' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '</div>';
}
```

---

## 5. Fase 3: Modelos de Negocio

Los cuatro modelos (`InventarioModel.php`, `RecetaModel.php`, `ProduccionModel.php` y `PedidoModel.php`) encapsulan toda la lógica SQL transaccional:
- **`InventarioModel`:** Recalcula el costo promedio ponderado en USD tras cada compra y permite dar de alta ingredientes nuevos convirtiendo precios por Kg/Litro a costo por gramo/ml.
- **`RecetaModel`:** Resuelve escandallos recursivos con sub-recetas, aplica mermas e indirectos (CIF), proyecta precios duales (**Kilo vs. Porción** en **USD y Bs.**) y genera la ficha técnica sin precios.
- **`ProduccionModel`:** Valida existencias antes de producir y descuenta ingredientes (incluyendo sub-recetas) asentando salidas en `movimientos_inventario`.
- **`PedidoModel`:** Agenda encargos navideños, calcula saldos pendientes tras abonos parciales y consolida los insumos totales necesarios para cubrir todos los pedidos pendientes.

---

## 6. Fase 4: Vistas Operativas y Comerciales

1. **`src/Views/layout/header.php`:** Barra superior fija con navegación entre módulos y widget de tasa de cambio que actualiza en tiempo real todos los montos en Bolívares de la pantalla.
2. **`src/Views/recetas/index.php`:** Tarjetas visuales por categoría (*Repostería* / *Navideña*) con desglose dual de precios, subida de fotos y acceso directo a la ficha de cocina.
3. **`src/Views/recetas/crear.php`:** Constructor dinámico de recetas con simulador financiero en vivo.
4. **`src/Views/recetas/ficha.php`:** Hoja de cocina imprimible (`@media print`) con escalador de tandas (`0.5x`, `1x`, `2x`, `3x`) y checklist de pesaje sin precios.
5. **`src/Views/recetas/catalogo.php`:** Menú comercial imprimible en PDF y generador de mensaje formateado para enviar cotizaciones por WhatsApp.
6. **`src/Views/inventario/index.php`:** Control de stock, alertas de reposición, registro de compras y modal de nuevos ingredientes.
7. **`src/Views/produccion/index.php`:** Ejecución de lotes e historial de producción.
8. **`src/Views/pedidos/index.php`:** Gestión de encargos navideños, registro de abonos y reporte de insumos faltantes por comprar.

---

## 7. Fase 5: Configuración y Despliegue Web en Vercel + Supabase

Para publicar **`gastrocost-erp`** en la nube y gestionarlo desde cualquier dispositivo (PC, tablet o teléfono):

### Paso 5.1: Configurar Bucket Público en Supabase
1. En tu proyecto de **Supabase**, ve a **Storage** -> **New bucket**.
2. Nombre: `recetas-fotos`.
3. Activa **Public bucket** (`ON`) y guarda.
4. Ve a **Project Settings** -> **API** y anota:
   - `Project URL`
   - `service_role` (secret key)
5. Ve a **Project Settings** -> **Database** -> **Connection string** (pestaña *URI* o *Parameters* en modo **Transaction Pooler**, puerto `6543`) y anota `Host`, `Port`, `Database`, `User` y `Password`.

### Paso 5.2: Archivos de Puente para Vercel (`vercel.json` y `api/index.php`)

Crea **`api/index.php`** en la raíz del proyecto:
```php
<?php

declare(strict_types=1);

// Puente serverless de Vercel hacia el Front Controller en /public/index.php
require __DIR__ . '/../public/index.php';
```

Crea **`vercel.json`** en la raíz del proyecto:
```json
{
  "version": 2,
  "functions": {
    "api/index.php": {
      "runtime": "vercel-php@0.7.2"
    }
  },
  "routes": [
    {
      "src": "/assets/(.*)",
      "dest": "/public/assets/$1"
    },
    {
      "src": "/(.*)",
      "dest": "/api/index.php"
    }
  ]
}
```

### Paso 5.3: Subir a GitHub y Desplegar en Vercel
1. Inicializa tu repositorio Git en la carpeta `gastrocost-erp` (asegurándote de incluir `.env` y `/vendor` en `.gitignore`, pero **manteniendo `composer.json` y `composer.lock`** para que Vercel instale las dependencias automáticamente durante el build):
   ```bash
   git init
   git add .
   git commit -m "feat: arquitectura inicial gastrocost-erp con Supabase"
   ```
2. Sube el repositorio a **GitHub** (privado recomendado).
3. Entra a **Vercel** -> **Add New...** -> **Project** e importa tu repositorio `gastrocost-erp`.
4. Antes de pulsar **Deploy**, despliega la sección **Environment Variables** y agrega:
   - `APP_NAME` = `GastroCost ERP`
   - `APP_ENV` = `production`
   - `DB_HOST` = *(tu host pooler de Supabase)*
   - `DB_PORT` = `6543`
   - `DB_DATABASE` = `postgres`
   - `DB_USERNAME` = *(tu usuario postgres.ref)*
   - `DB_PASSWORD` = *(tu contraseña de Supabase)*
   - `DB_SSLMODE` = `require`
   - `STORAGE_DRIVER` = `supabase`
   - `SUPABASE_URL` = *(tu URL de proyecto Supabase)*
   - `SUPABASE_SERVICE_KEY` = *(tu llave service_role)*
   - `SUPABASE_BUCKET` = `recetas-fotos`
5. Haz clic en **Deploy**. En menos de un minuto tendrás tu URL pública HTTPS operativa conectada a PostgreSQL y Storage en Supabase.

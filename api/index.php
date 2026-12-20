<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Dotenv\Dotenv;
use App\Models\RecetaModel;
use App\Models\InventarioModel;
use App\Models\ProduccionModel;
use App\Models\PedidoModel;
use App\Services\StorageService;

// Cargar variables de entorno si existe .env local (en Vercel se inyectan directamente)
if (file_exists(dirname(__DIR__) . '/.env')) {
    $dotenv = Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->safeLoad();
}

$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Normalizar subcarpeta local vs raíz en Vercel (en Vercel siempre corre en '/')
$isVercel   = !empty($_ENV['VERCEL']) || !empty($_SERVER['VERCEL']) || getenv('VERCEL') !== false;
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir  = '';

if (!$isVercel && str_ends_with($scriptName, '.php')) {
    $scriptDir = rtrim(dirname($scriptName), '/');
    if ($scriptDir === '/api') {
        $scriptDir = '';
    } elseif ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
        $uri = substr($uri, strlen($scriptDir)) ?: '/';
    }
}

// Quitar prefijo /api/index.php o /index.php si el servidor lo incluye en REQUEST_URI
foreach (['/api/index.php', '/index.php'] as $prefix) {
    if (str_starts_with($uri, $prefix)) {
        $uri = substr($uri, strlen($prefix)) ?: '/';
        break;
    }
}

// Normalizar barra final (excepto en la raíz '/')
if ($uri !== '/') {
    $uri = rtrim($uri, '/') ?: '/';
}

$baseUrl = $scriptDir;

// Servir archivos estáticos de public/ si el servidor web o rewrite redirige aquí
if ($method === 'GET' && (str_starts_with($uri, '/assets/') || str_starts_with($uri, '/uploads/'))) {
    $publicDir  = realpath(dirname(__DIR__) . '/public');
    $targetFile = $publicDir !== false ? realpath($publicDir . $uri) : false;

    if ($publicDir !== false && $targetFile !== false && str_starts_with($targetFile, $publicDir) && is_file($targetFile)) {
        $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($targetFile));
        header('Cache-Control: public, max-age=86400');
        readfile($targetFile);
        exit;
    }

    http_response_code(404);
    exit;
}

try {
    switch (true) {
        case $uri === '/' || $uri === '/recetas':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService($baseUrl);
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
            $storageService = new StorageService($baseUrl);
            $tasaActiva     = $recetaModel->obtenerTasaActiva();
            $ficha          = $recetaModel->obtenerFichaTecnica((int) ($_GET['id'] ?? 0));
            if (!$ficha) {
                http_response_code(404);
                exit('<h1>Receta no encontrada</h1>');
            }
            require dirname(__DIR__) . '/src/Views/recetas/ficha.php';
            break;

        case $uri === '/catalogo' && $method === 'GET':
            $recetaModel    = new RecetaModel();
            $storageService = new StorageService($baseUrl);
            $tasaActiva     = $recetaModel->obtenerTasaActiva();
            $productos      = array_filter($recetaModel->listarConCostos(), fn(array $r): bool => empty($r['es_subreceta']));
            require dirname(__DIR__) . '/src/Views/recetas/catalogo.php';
            break;

        case $uri === '/tasa/actualizar' && $method === 'POST':
            $recetaModel = new RecetaModel();
            $valorBsRaw  = str_replace(',', '.', (string) ($_POST['valor_bs'] ?? '0'));
            $recetaModel->actualizarTasaCambio((float) $valorBsRaw, trim((string) ($_POST['fuente'] ?? 'BCV')));
            $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
            $destino = ($referer !== '' && !str_contains($referer, '/tasa/actualizar'))
                ? $referer
                : ($baseUrl . '/recetas');
            header('Location: ' . $destino);
            exit;

        case $uri === '/tasa/actualizar' && $method === 'GET':
            header('Location: ' . $baseUrl . '/recetas');
            exit;

        case $uri === '/inventario':
            $inventarioModel = new InventarioModel();
            $recetaModel     = new RecetaModel();
            $tasaActiva      = $recetaModel->obtenerTasaActiva();
            $ingredientes    = $inventarioModel->listarIngredientes();
            $unidadesBase    = array_filter(
                $recetaModel->obtenerUnidadesMedida(),
                fn(array $u): bool => in_array($u['abreviatura'], ['g', 'ml', 'und'], true)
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
                trim((string) ($_POST['referencia'] ?? ''))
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
                trim((string) ($_POST['observaciones'] ?? ''))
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
                trim((string) $_POST['cliente_nombre']),
                trim((string) ($_POST['cliente_telefono'] ?? '')),
                trim((string) ($_POST['cliente_direccion'] ?? '')),
                (string) $_POST['fecha_entrega'],
                (int) $_POST['receta_id'],
                (string) $_POST['modalidad_venta'],
                (float) $_POST['cantidad'],
                (float) ($_POST['abono_usd'] ?? 0),
                trim((string) ($_POST['metodo_pago'] ?? 'Efectivo USD')),
                $recetaModel->obtenerTasaActiva(),
                trim((string) ($_POST['observaciones'] ?? ''))
            );
            header('Location: ' . $baseUrl . '/pedidos?creado=' . urlencode($num));
            exit;

        case $uri === '/pedidos/abono' && $method === 'POST':
            $pedidoModel = new PedidoModel();
            $recetaModel = new RecetaModel();
            $pedidoModel->registrarAbono(
                (int) $_POST['pedido_id'],
                (float) $_POST['monto_usd'],
                trim((string) $_POST['metodo_pago']),
                trim((string) ($_POST['referencia'] ?? '')),
                $recetaModel->obtenerTasaActiva()
            );
            header('Location: ' . $baseUrl . '/pedidos?abono_ok=1');
            exit;

        case $uri === '/pedidos/estado' && $method === 'POST':
            $pedidoModel = new PedidoModel();
            $pedidoModel->actualizarEstado((int) $_POST['pedido_id'], (string) $_POST['estado']);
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

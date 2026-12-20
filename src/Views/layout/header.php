<?php
$tasaValor = (float) ($tasaActiva['valor_bs'] ?? 50.0);
$tasaFuente = (string) ($tasaActiva['fuente'] ?? 'BCV');
$rutaActual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'GastroCost ERP - Repostería & Navidad') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .navbar-brand { font-weight: 700; letter-spacing: 0.3px; }
        .card-receta-media {
            height: 190px;
            overflow: hidden;
            background-color: #e9ecef;
        }
        .card-receta-media img,
        .card-receta img {
            width: 100%;
            height: 190px;
            object-fit: cover;
            display: block;
        }
        .card-catalogo-media {
            height: 170px;
            overflow: hidden;
            background-color: #e9ecef;
        }
        .card-catalogo-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .badge-reposteria { background-color: #d63384; }
        .badge-navidena { background-color: #198754; }
        .badge-subreceta { background-color: #6f42c1; }
        @media print {
            .no-print { display: none !important; }
            body { background-color: #fff; }
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm no-print">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-warning" href="<?= $baseUrl ?>/recetas">
            <i class="bi bi-cake2-fill me-1"></i> GastroCost ERP
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPrincipal">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($rutaActual, '/recetas') || $rutaActual === '/' ? 'active' : '' ?>" href="<?= $baseUrl ?>/recetas">
                        <i class="bi bi-journal-richtext me-1"></i> Recetas y Costos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($rutaActual, '/catalogo') ? 'active' : '' ?>" href="<?= $baseUrl ?>/catalogo">
                        <i class="bi bi-shop me-1"></i> Catálogo WhatsApp
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($rutaActual, '/inventario') ? 'active' : '' ?>" href="<?= $baseUrl ?>/inventario">
                        <i class="bi bi-box-seam me-1"></i> Inventario
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($rutaActual, '/produccion') ? 'active' : '' ?>" href="<?= $baseUrl ?>/produccion">
                        <i class="bi bi-fire me-1"></i> Producción
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($rutaActual, '/pedidos') ? 'active' : '' ?>" href="<?= $baseUrl ?>/pedidos">
                        <i class="bi bi-calendar2-check me-1"></i> Encargos Navideños
                    </a>
                </li>
            </ul>

            <!-- Widget de Tasa de Cambio en vivo -->
            <form action="<?= $baseUrl ?>/tasa/actualizar" method="POST" class="d-flex align-items-center gap-2 bg-secondary bg-opacity-25 px-3 py-1 rounded">
                <span class="text-light small fw-semibold"><i class="bi bi-currency-exchange text-warning"></i> Tasa:</span>
                <input type="text" name="fuente" id="inputFuenteTasa" value="<?= htmlspecialchars($tasaFuente) ?>" class="form-control form-control-sm bg-dark text-white border-secondary" style="width: 72px;" title="Fuente (BCV, Paralelo, etc.)">
                <div class="input-group input-group-sm" style="width: 145px;">
                    <span class="input-group-text bg-dark text-warning border-secondary">Bs.</span>
                    <input type="number" step="0.01" min="0.01" name="valor_bs" id="inputTasaGlobal"
                           value="<?= number_format($tasaValor, 2, '.', '') ?>"
                           class="form-control bg-dark text-white border-secondary fw-bold">
                </div>
                <button type="submit" class="btn btn-warning btn-sm fw-semibold" title="Guardar tasa en base de datos">
                    <i class="bi bi-check-lg"></i>
                </button>
            </form>
        </div>
    </div>
</nav>
<main class="container-fluid px-4 py-4">

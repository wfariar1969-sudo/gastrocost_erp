<?php
$pageTitle = 'Recetas y Escandallos - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="mb-0 fw-bold"><i class="bi bi-journal-richtext text-primary me-2"></i>Recetas, Escandallos y Costos</h2>
        <p class="text-muted mb-0">Costos base en USD con conversión instantánea a Bolívares (Tasa <span data-tasa-fuente><?= htmlspecialchars($tasaFuente) ?></span>: Bs. <span data-tasa-valor><?= number_format($tasaValor, 2) ?></span>)</p>
    </div>
    <a href="<?= $baseUrl ?>/recetas/crear" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Nueva Receta / Sub-receta
    </a>
</div>

<?php if (!empty($_GET['creada'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Receta guardada y costeada correctamente.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['foto_ok'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Fotografía actualizada correctamente.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($recetas as $r): ?>
        <?php
        $badgeClass = match ($r['linea_negocio']) {
            'REPOSTERIA' => 'badge-reposteria',
            'NAVIDENA'   => 'badge-navidena',
            default      => 'badge-subreceta',
        };
        $imgUrl = $storageService->getPublicUrl($r['imagen_path'] ?? null, $r['storage_driver'] ?? null);
        $placeholderUrl = $storageService->getPlaceholderUrl();
        ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 shadow-sm border-0 card-receta">
                <div class="position-relative card-receta-media">
                    <img src="<?= htmlspecialchars($imgUrl) ?>"
                         class="card-img-top"
                         alt="<?= htmlspecialchars($r['nombre']) ?>"
                         onerror="this.onerror=null; this.src='<?= htmlspecialchars($placeholderUrl) ?>';">
                    <span class="badge <?= $badgeClass ?> position-absolute top-0 start-0 m-2">
                        <?= htmlspecialchars($r['categoria_nombre']) ?>
                    </span>
                    <?php if (!empty($r['es_subreceta'])): ?>
                        <span class="badge bg-dark position-absolute top-0 end-0 m-2">SUB-RECETA</span>
                    <?php endif; ?>
                </div>
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($r['nombre']) ?></h5>
                    <p class="text-muted small mb-3">
                        Rendimiento: <strong><?= number_format((float) $r['peso_neto_final_kg'], 2) ?> kg</strong>
                        | <strong><?= (int) $r['cantidad_porciones'] ?> porciones</strong>
                        | CIF: <?= number_format((float) $r['porcentaje_cif'], 1) ?>%
                    </p>

                    <div class="bg-light rounded p-2 mb-3 small">
                        <div class="d-flex justify-content-between">
                            <span>Costo MP + CIF:</span>
                            <span>
                                <strong class="text-danger">$<?= number_format((float) $r['costo_total_usd'], 2) ?></strong>
                                <span class="text-muted ms-1" data-usd="<?= number_format((float) $r['costo_total_usd'], 2, '.', '') ?>">
                                    Bs. <?= number_format((float) $r['costo_total_bs'], 2, ',', '.') ?>
                                </span>
                            </span>
                        </div>
                        <?php if (empty($r['es_subreceta'])): ?>
                            <hr class="my-1">
                            <div class="d-flex justify-content-between">
                                <span>PVP por Kilo (<?= number_format((float) $r['margen_ganancia_kg'], 0) ?>%):</span>
                                <span>
                                    <strong class="text-success">$<?= number_format((float) $r['precio_kilo_usd'], 2) ?></strong>
                                    <span class="text-muted ms-1" data-usd="<?= number_format((float) $r['precio_kilo_usd'], 2, '.', '') ?>">
                                        Bs. <?= number_format((float) $r['precio_kilo_bs'], 2, ',', '.') ?>
                                    </span>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>PVP por Porción (<?= number_format((float) $r['margen_ganancia_porcion'], 0) ?>%):</span>
                                <span>
                                    <strong class="text-primary">$<?= number_format((float) $r['precio_porcion_usd'], 2) ?></strong>
                                    <span class="text-muted ms-1" data-usd="<?= number_format((float) $r['precio_porcion_usd'], 2, '.', '') ?>">
                                        Bs. <?= number_format((float) $r['precio_porcion_bs'], 2, ',', '.') ?>
                                    </span>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-auto d-flex flex-wrap gap-2">
                        <a href="<?= $baseUrl ?>/recetas/ficha?id=<?= (int) $r['id'] ?>" class="btn btn-outline-dark btn-sm flex-grow-1">
                            <i class="bi bi-printer me-1"></i> Ficha Cocina
                        </a>
                        <button type="button" class="btn btn-outline-primary btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalFoto"
                                onclick="document.getElementById('fotoRecetaId').value='<?= (int) $r['id'] ?>'; document.getElementById('fotoRecetaNombre').textContent='<?= htmlspecialchars(addslashes($r['nombre'])) ?>';">
                            <i class="bi bi-camera"></i> Foto
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal para actualizar fotografía -->
<div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= $baseUrl ?>/recetas/foto" method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Subir Foto: <span id="fotoRecetaNombre" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="receta_id" id="fotoRecetaId">
                <label class="form-label">Selecciona imagen (JPG, PNG o WEBP, máx 5 MB)</label>
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Foto</button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

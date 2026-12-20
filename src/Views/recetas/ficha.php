<?php
// Ficha técnica operativa de cocina (sin precios ni costos)
$pageTitle = 'Ficha de Cocina: ' . ($ficha['nombre'] ?? 'Receta');
$tasaActiva = $tasaActiva ?? ['fuente' => 'BCV', 'valor_bs' => 50];
require dirname(__DIR__) . '/layout/header.php';
$imgUrl = $storageService->getPublicUrl($ficha['imagen_path'] ?? null, $ficha['storage_driver'] ?? null);
$placeholderUrl = $storageService->getPlaceholderUrl();
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <a href="<?= $baseUrl ?>/recetas" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver a Recetas</a>
    <div class="d-flex align-items-center gap-2">
        <span class="small fw-semibold">Escalar Tanda:</span>
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-dark" onclick="escalarFicha(0.5)">0.5x</button>
            <button type="button" class="btn btn-dark active" onclick="escalarFicha(1)">1x</button>
            <button type="button" class="btn btn-outline-dark" onclick="escalarFicha(2)">2x</button>
            <button type="button" class="btn btn-outline-dark" onclick="escalarFicha(3)">3x</button>
        </div>
        <button type="button" class="btn btn-primary btn-sm ms-2" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Imprimir Ficha
        </button>
    </div>
</div>

<div class="card shadow-sm border-0 p-4">
    <div class="row align-items-center border-bottom pb-3 mb-4">
        <div class="col-md-8">
            <span class="badge bg-secondary mb-2"><?= htmlspecialchars($ficha['categoria_nombre']) ?></span>
            <h2 class="fw-bold mb-1"><?= htmlspecialchars($ficha['nombre']) ?></h2>
            <p class="text-muted mb-0">
                Rendimiento base: <strong id="pesoBase" data-base="<?= (float) $ficha['peso_neto_final_kg'] ?>"><?= number_format((float) $ficha['peso_neto_final_kg'], 2) ?></strong> kg
                | <strong id="porcBase" data-base="<?= (int) $ficha['cantidad_porciones'] ?>"><?= (int) $ficha['cantidad_porciones'] ?></strong> porciones
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <img src="<?= htmlspecialchars($imgUrl) ?>"
                 alt="Foto"
                 class="rounded"
                 style="width: 100%; max-width: 180px; height: 110px; object-fit: cover; background-color: #e9ecef;"
                 onerror="this.onerror=null; this.src='<?= htmlspecialchars($placeholderUrl) ?>';">
        </div>
    </div>

    <h5 class="fw-bold mb-3"><i class="bi bi-list-check me-2"></i>Checklist de Pesaje e Ingredientes</h5>
    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px;">Ok</th>
                    <th>Ingrediente / Sub-receta</th>
                    <th class="text-end">Cantidad</th>
                    <th>Unidad</th>
                    <th>Notas de Cocina</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ficha['detalles'] as $d): ?>
                    <tr>
                        <td class="text-center"><input type="checkbox" class="form-check-input"></td>
                        <td class="fw-semibold">
                            <?php if (!empty($d['subreceta_id'])): ?>
                                <span class="badge bg-info text-dark me-1">SUB</span>
                                <a href="<?= $baseUrl ?>/recetas/ficha?id=<?= (int) $d['subreceta_id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($d['subreceta_nombre']) ?>
                                </a>
                            <?php else: ?>
                                <?= htmlspecialchars($d['ingrediente_nombre']) ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-bold cantidad-ficha" data-base="<?= (float) $d['cantidad'] ?>">
                            <?= number_format((float) $d['cantidad'], 2) ?>
                        </td>
                        <td><?= htmlspecialchars($d['unidad_abrev']) ?></td>
                        <td class="text-muted small"><?= htmlspecialchars($d['notas'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h5 class="fw-bold mb-2"><i class="bi bi-clipboard-check me-2"></i>Procedimiento de Preparación</h5>
    <div class="p-3 bg-light rounded border">
        <?= nl2br(htmlspecialchars($ficha['instrucciones'] ?: 'Sin instrucciones registradas.')) ?>
    </div>
</div>

<script>
function escalarFicha(mult) {
    document.querySelectorAll('.cantidad-ficha').forEach((el) => {
        const base = parseFloat(el.getAttribute('data-base')) || 0;
        el.textContent = (base * mult).toFixed(2);
    });
    const peso = document.getElementById('pesoBase');
    const porc = document.getElementById('porcBase');
    peso.textContent = (parseFloat(peso.dataset.base) * mult).toFixed(2);
    porc.textContent = Math.round(parseFloat(porc.dataset.base) * mult);
}
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

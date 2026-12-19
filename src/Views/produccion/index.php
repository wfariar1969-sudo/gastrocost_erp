<?php
$pageTitle = 'Órdenes de Producción - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-fire text-danger me-2"></i>Órdenes de Producción</h2>
    <p class="text-muted mb-0">Ejecuta tandas de cocina con descuento automático e indivisible de inventario (incluye sub-recetas y merma).</p>
</div>

<?php if (!empty($_GET['lote'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Producción ejecutada exitosamente. Lote generado: <strong><?= htmlspecialchars($_GET['lote']) ?></strong>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold">Nueva Orden de Producción</div>
            <div class="card-body">
                <form action="<?= $baseUrl ?>/produccion/ejecutar" method="POST" class="d-flex flex-column gap-3">
                    <div>
                        <label class="form-label">Receta / Sub-receta *</label>
                        <select name="receta_id" class="form-select" required>
                            <?php foreach ($recetas as $r): ?>
                                <option value="<?= (int) $r['id'] ?>">
                                    <?= htmlspecialchars($r['nombre']) ?> (<?= number_format((float) $r['peso_neto_final_kg'], 2) ?> kg | $<?= number_format((float) $r['costo_total_usd'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Multiplicador de Tanda *</label>
                        <input type="number" step="0.25" min="0.25" name="multiplicador" value="1" class="form-control" required>
                        <small class="text-muted">Ej: 1 = 1 tanda base, 2 = doble tanda.</small>
                    </div>
                    <div>
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" rows="2" class="form-control" placeholder="Turno mañana, lote navideño..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 fw-semibold">
                        <i class="bi bi-play-circle me-1"></i> Ejecutar y Descontar Stock
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Historial de Lotes Producidos</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Lote</th>
                            <th>Receta</th>
                            <th class="text-end">Tanda</th>
                            <th class="text-end">Peso / Porc.</th>
                            <th class="text-end">Costo USD</th>
                            <th class="text-end">Costo Bs.</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ordenes as $o): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($o['codigo_lote']) ?></td>
                                <td>
                                    <?= htmlspecialchars($o['receta_nombre']) ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($o['categoria_nombre']) ?></small>
                                </td>
                                <td class="text-end"><?= number_format((float) $o['multiplicador_receta'], 2) ?>x</td>
                                <td class="text-end">
                                    <?= number_format((float) $o['cantidad_producida_kg'], 2) ?> kg
                                    <br><small class="text-muted"><?= (int) $o['porciones_producidas'] ?> porc.</small>
                                </td>
                                <td class="text-end fw-semibold">$<?= number_format((float) $o['costo_total_usd'], 2) ?></td>
                                <td class="text-end text-muted" data-usd="<?= number_format((float) $o['costo_total_usd'], 2, '.', '') ?>">
                                    Bs. <?= number_format((float) $o['costo_total_usd'] * $tasaValor, 2, ',', '.') ?>
                                </td>
                                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime((string) $o['fecha_produccion'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

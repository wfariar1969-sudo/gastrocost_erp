<?php
$pageTitle = 'Inventario de Insumos - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-box-seam text-primary me-2"></i>Inventario y Costo Promedio</h2>
        <p class="text-muted mb-0">Existencias en unidades base (g, ml, und) con alertas de reposición y cálculo ponderado en USD.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoIngrediente">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Ingrediente
    </button>
</div>

<?php if (!empty($_GET['ok'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Compra registrada y costo promedio recalculado.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['creado'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Ingrediente agregado al catálogo.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Ingrediente</th>
                            <th class="text-end">Stock Actual</th>
                            <th class="text-end">Mínimo</th>
                            <th class="text-end">Merma</th>
                            <th class="text-end">Costo Base USD</th>
                            <th class="text-end">Costo Base Bs.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ingredientes as $ing): ?>
                            <tr class="<?= !empty($ing['alerta_stock_bajo']) ? 'table-warning' : '' ?>">
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($ing['nombre']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($ing['codigo'] ?? '') ?></small>
                                    <?php if (!empty($ing['alerta_stock_bajo'])): ?>
                                        <span class="badge bg-danger ms-1">Stock Bajo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold">
                                    <?= number_format((float) $ing['stock_actual'], 2) ?> <?= htmlspecialchars($ing['unidad_abrev']) ?>
                                </td>
                                <td class="text-end text-muted">
                                    <?= number_format((float) $ing['stock_minimo'], 2) ?> <?= htmlspecialchars($ing['unidad_abrev']) ?>
                                </td>
                                <td class="text-end"><?= number_format((float) $ing['porcentaje_merma'], 1) ?>%</td>
                                <td class="text-end text-success fw-semibold">$<?= number_format((float) $ing['costo_promedio_usd'], 4) ?></td>
                                <td class="text-end text-muted" data-usd="<?= number_format((float) $ing['costo_promedio_usd'], 4, '.', '') ?>">
                                    Bs. <?= number_format((float) $ing['costo_promedio_usd'] * $tasaValor, 2, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold">
                <i class="bi bi-cart-plus me-1 text-warning"></i> Registrar Compra de Insumos
            </div>
            <div class="card-body">
                <form action="<?= $baseUrl ?>/inventario/compra" method="POST" class="d-flex flex-column gap-3">
                    <div>
                        <label class="form-label">Ingrediente *</label>
                        <select name="ingrediente_id" class="form-select" required>
                            <?php foreach ($ingredientes as $ing): ?>
                                <option value="<?= (int) $ing['id'] ?>"><?= htmlspecialchars($ing['nombre']) ?> (<?= htmlspecialchars($ing['unidad_abrev']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Cantidad Comprada *</label>
                            <input type="number" step="0.01" min="0.01" name="cantidad" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Presentación *</label>
                            <select name="factor_conversion" class="form-select">
                                <option value="1">Unidad base (g/ml/und)</option>
                                <option value="1000" selected>Kilogramo / Litro (x1000)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Costo Total Pagado (USD) *</label>
                        <input type="number" step="0.01" min="0" name="costo_total_usd" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Referencia / Factura</label>
                        <input type="text" name="referencia" class="form-control" placeholder="Ej. Mayorista Central">
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Cargar Stock y Recalcular
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nuevo Ingrediente -->
<div class="modal fade" id="modalNuevoIngrediente" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= $baseUrl ?>/inventario/crear" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar Nuevo Ingrediente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-8">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="col-4">
                    <label class="form-label">Código</label>
                    <input type="text" name="codigo" class="form-control" placeholder="ING-020">
                </div>
                <div class="col-6">
                    <label class="form-label">Unidad Base *</label>
                    <select name="unidad_medida_id" class="form-select" required>
                        <?php foreach ($unidadesBase as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= htmlspecialchars($u['nombre']) ?> (<?= htmlspecialchars($u['abreviatura']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label">Datos ingresados por:</label>
                    <select name="factor_presentacion" class="form-select">
                        <option value="1">Unidad base (g / ml / und)</option>
                        <option value="1000">Por Kilo o Litro (x1000)</option>
                    </select>
                </div>
                <div class="col-4">
                    <label class="form-label">Stock Inicial</label>
                    <input type="number" step="0.01" min="0" name="stock_inicial" value="0" class="form-control">
                </div>
                <div class="col-4">
                    <label class="form-label">Stock Mínimo</label>
                    <input type="number" step="0.01" min="0" name="stock_minimo" value="0" class="form-control">
                </div>
                <div class="col-4">
                    <label class="form-label">% Merma</label>
                    <input type="number" step="0.1" min="0" max="99" name="porcentaje_merma" value="0" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Costo de la Presentación (USD) *</label>
                    <input type="number" step="0.01" min="0" name="costo_presentacion_usd" value="0" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Ingrediente</button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

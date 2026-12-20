<?php
$pageTitle = 'Encargos Navideños y Pedidos - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-calendar2-check text-success me-2"></i>Encargos Navideños y Repostería</h2>
        <p class="text-muted mb-0">Control de entregas, abonos parciales en USD/Bs. y consolidado automático de compras.</p>
    </div>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalNuevoPedido">
        <i class="bi bi-plus-circle me-1"></i> Nuevo Encargo
    </button>
</div>

<?php if (!empty($_GET['creado'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Encargo registrado: <strong><?= htmlspecialchars($_GET['creado']) ?></strong><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($_GET['abono_ok'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Abono registrado correctamente.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Agenda de Pedidos</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>Pedido / Cliente</th>
                            <th>Detalle</th>
                            <th>Entrega</th>
                            <th class="text-end">Total / Saldo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($p['numero_pedido']) ?></strong>
                                    <div><?= htmlspecialchars($p['cliente_nombre']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($p['cliente_telefono'] ?? '') ?></small>
                                </td>
                                <td><?= htmlspecialchars($p['resumen_items']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime((string) $p['fecha_entrega'])) ?></td>
                                <td class="text-end">
                                    <div>
                                        Total: <strong>$<?= number_format((float) $p['total_usd'], 2) ?></strong>
                                        <span class="text-muted ms-1" data-usd="<?= number_format((float) $p['total_usd'], 2, '.', '') ?>">
                                            Bs. <?= number_format((float) $p['total_usd'] * $tasaValor, 2, ',', '.') ?>
                                        </span>
                                    </div>
                                    <div class="text-success">
                                        Abono: $<?= number_format((float) $p['abonado_usd'], 2) ?>
                                        <span class="text-muted ms-1" data-usd="<?= number_format((float) $p['abonado_usd'], 2, '.', '') ?>">
                                            Bs. <?= number_format((float) $p['abonado_usd'] * $tasaValor, 2, ',', '.') ?>
                                        </span>
                                    </div>
                                    <div class="text-danger fw-bold">
                                        Saldo: $<?= number_format((float) $p['saldo_usd'], 2) ?>
                                        <span class="d-block text-muted fw-normal" data-usd="<?= number_format((float) $p['saldo_usd'], 2, '.', '') ?>">
                                            Bs. <?= number_format((float) $p['saldo_usd'] * $tasaValor, 2, ',', '.') ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <form action="<?= $baseUrl ?>/pedidos/estado" method="POST">
                                        <input type="hidden" name="pedido_id" value="<?= (int) $p['id'] ?>">
                                        <select name="estado" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <?php foreach (['PENDIENTE', 'EN_PRODUCCION', 'LISTO', 'ENTREGADO', 'CANCELADO'] as $est): ?>
                                                <option value="<?= $est ?>" <?= $p['estado'] === $est ? 'selected' : '' ?>><?= $est ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <?php if ((float) $p['saldo_usd'] > 0.01): ?>
                                        <button type="button" class="btn btn-outline-success btn-sm"
                                                data-bs-toggle="modal" data-bs-target="#modalAbono"
                                                onclick="document.getElementById('abonoPedidoId').value='<?= (int) $p['id'] ?>'; document.getElementById('abonoPedidoNum').textContent='<?= htmlspecialchars($p['numero_pedido']) ?>';">
                                            <i class="bi bi-cash-coin"></i> Abonar
                                        </button>
                                    <?php else: ?>
                                        <span class="badge bg-success">Pagado</span>
                                    <?php endif; ?>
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
            <div class="card-header bg-dark text-warning fw-bold">
                <i class="bi bi-cart-check me-1"></i> Consolidado de Compras (Pendientes)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Insumo</th>
                                <th class="text-end">Req.</th>
                                <th class="text-end">Falta</th>
                                <th class="text-end">Est. $</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($insumosReq)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Sin pedidos pendientes.</td></tr>
                            <?php else: ?>
                                <?php foreach ($insumosReq as $ins): ?>
                                    <tr class="<?= $ins['faltante'] > 0 ? 'table-danger' : '' ?>">
                                        <td><?= htmlspecialchars($ins['nombre']) ?></td>
                                        <td class="text-end"><?= number_format((float) $ins['requerido'], 1) ?> <?= htmlspecialchars($ins['unidad_abrev']) ?></td>
                                        <td class="text-end fw-bold"><?= number_format((float) $ins['faltante'], 1) ?> <?= htmlspecialchars($ins['unidad_abrev']) ?></td>
                                        <td class="text-end">
                                            <div>$<?= number_format((float) $ins['costo_faltante_usd'], 2) ?></div>
                                            <small class="text-muted" data-usd="<?= number_format((float) $ins['costo_faltante_usd'], 2, '.', '') ?>">
                                                Bs. <?= number_format((float) $ins['costo_faltante_usd'] * $tasaValor, 2, ',', '.') ?>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nuevo Encargo -->
<div class="modal fade" id="modalNuevoPedido" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= $baseUrl ?>/pedidos/crear" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar Nuevo Encargo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-7">
                    <label class="form-label">Nombre del Cliente *</label>
                    <input type="text" name="cliente_nombre" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Teléfono</label>
                    <input type="text" name="cliente_telefono" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Dirección de Entrega</label>
                    <input type="text" name="cliente_direccion" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Fecha y Hora de Entrega *</label>
                    <input type="datetime-local" name="fecha_entrega" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Producto *</label>
                    <select name="receta_id" class="form-select" required>
                        <?php foreach ($recetas as $r): if (!empty($r['es_subreceta'])) continue; ?>
                            <option value="<?= (int) $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Modalidad *</label>
                    <select name="modalidad_venta" class="form-select">
                        <option value="PORCION">Porción / Unidad</option>
                        <option value="KILO">Por Kilo</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Cantidad *</label>
                    <input type="number" step="0.5" min="0.5" name="cantidad" value="1" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Abono Inicial (USD)</label>
                    <input type="number" step="0.01" min="0" name="abono_usd" value="0" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Método de Pago</label>
                    <input type="text" name="metodo_pago" value="Pago Móvil" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Observaciones</label>
                    <textarea name="observaciones" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success">Guardar Encargo</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Registrar Abono -->
<div class="modal fade" id="modalAbono" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= $baseUrl ?>/pedidos/abono" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registrar Abono - <span id="abonoPedidoNum" class="text-success"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <input type="hidden" name="pedido_id" id="abonoPedidoId">
                <div class="col-6">
                    <label class="form-label">Monto en USD *</label>
                    <input type="number" step="0.01" min="0.01" name="monto_usd" class="form-control" required>
                </div>
                <div class="col-6">
                    <label class="form-label">Método de Pago *</label>
                    <input type="text" name="metodo_pago" value="Pago Móvil" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Referencia</label>
                    <input type="text" name="referencia" class="form-control" placeholder="Nro. de operación">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success">Registrar Pago</button>
            </div>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

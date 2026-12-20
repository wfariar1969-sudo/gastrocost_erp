<?php
$pageTitle = 'Constructor de Recetas - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-plus-square text-primary me-2"></i>Constructor de Recetas y Sub-recetas</h2>
    <a href="<?= $baseUrl ?>/recetas" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver</a>
</div>

<form action="<?= $baseUrl ?>/recetas/guardar" method="POST" enctype="multipart/form-data" class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold">1. Información General</div>
            <div class="card-body row g-3">
                <div class="col-md-7">
                    <label class="form-label">Nombre de la Receta *</label>
                    <input type="text" name="nombre" class="form-control" placeholder="Ej. Torta Negra Navideña" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Categoría *</label>
                    <select name="categoria_id" class="form-select" required>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">[<?= htmlspecialchars($c['linea_negocio']) ?>] <?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Peso Neto Final (Kg) *</label>
                    <input type="number" step="0.001" min="0.01" name="peso_neto_final_kg" id="pesoKg" value="1.000" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Porciones / Unidades *</label>
                    <input type="number" min="1" name="cantidad_porciones" id="cantPorciones" value="10" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">% CIF (Gas, Luz, Empaque)</label>
                    <input type="number" step="0.1" min="0" name="porcentaje_cif" id="pctCif" value="15.0" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">% Margen por Kilo</label>
                    <input type="number" step="0.5" min="0" name="margen_ganancia_kg" id="margenKg" value="40.0" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">% Margen por Porción</label>
                    <input type="number" step="0.5" min="0" name="margen_ganancia_porcion" id="margenPorc" value="50.0" class="form-control">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="es_subreceta" value="1" id="chkSubreceta">
                        <label class="form-check-label fw-semibold" for="chkSubreceta">Es una Sub-receta base</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Fotografía del Producto (Opcional)</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Descripción comercial</label>
                    <textarea name="descripcion" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Instrucciones de preparación (Cocina)</label>
                    <textarea name="instrucciones" rows="3" class="form-control"></textarea>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold">2. Escandallo (Ingredientes y Sub-recetas)</span>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary" onclick="agregarFila('INGREDIENTE')"><i class="bi bi-plus"></i> Ingrediente</button>
                    <button type="button" class="btn btn-outline-success" onclick="agregarFila('SUBRECETA')"><i class="bi bi-layers"></i> Sub-receta</button>
                </div>
            </div>
            <div class="card-body">
                <div id="contenedorItems" class="d-flex flex-column gap-2"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm border-0 sticky-top" style="top: 80px;">
            <div class="card-header bg-dark text-warning fw-bold">
                <i class="bi bi-calculator me-1"></i> Simulador Financiero en Vivo
            </div>
            <div class="card-body">
                <p class="text-muted small">El cálculo final exacto (con mermas y sub-recetas) se ejecutará en PostgreSQL al guardar.</p>
                <div class="d-flex justify-content-between mb-2">
                    <span>Costo Estimado Materia Prima:</span>
                    <span>
                        <strong id="simMpUsd">$0.00</strong>
                        <small class="text-muted ms-1" id="simMpBs" data-usd="0">Bs. 0,00</small>
                    </span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Costos Indirectos (CIF):</span>
                    <span>
                        <strong id="simCifUsd">$0.00</strong>
                        <small class="text-muted ms-1" id="simCifBs" data-usd="0">Bs. 0,00</small>
                    </span>
                </div>
                <div class="d-flex justify-content-between mb-3 fs-5 border-top pt-2">
                    <span>Costo Total Receta:</span>
                    <span>
                        <strong class="text-danger" id="simTotalUsd">$0.00</strong>
                        <small class="text-muted fs-6 ms-1" id="simTotalBs" data-usd="0">Bs. 0,00</small>
                    </span>
                </div>
                <div class="bg-light p-3 rounded mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>PVP Sugerido / Kilo:</span>
                        <span>
                            <strong class="text-success" id="simPvpKg">$0.00</strong>
                            <small class="text-muted ms-1" id="simPvpKgBs" data-usd="0">Bs. 0,00</small>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>PVP Sugerido / Porción:</span>
                        <span>
                            <strong class="text-primary" id="simPvpPorc">$0.00</strong>
                            <small class="text-muted ms-1" id="simPvpPorcBs" data-usd="0">Bs. 0,00</small>
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">
                    <i class="bi bi-save me-1"></i> Guardar Receta en ERP
                </button>
            </div>
        </div>
    </div>
</form>

<script>
const ingredientesData = <?= json_encode($ingredientes, JSON_UNESCAPED_UNICODE) ?>;
const subrecetasData = <?= json_encode($subrecetas, JSON_UNESCAPED_UNICODE) ?>;
const unidadesData = <?= json_encode($unidades, JSON_UNESCAPED_UNICODE) ?>;

function agregarFila(tipo) {
    const cont = document.getElementById('contenedorItems');
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center border rounded p-2 bg-light item-fila';

    let opcionesRef = '';
    if (tipo === 'INGREDIENTE') {
        opcionesRef = ingredientesData.map(i =>
            `<option value="${i.id}" data-costo="${i.costo_promedio_usd}" data-merma="${i.porcentaje_merma}">${i.nombre} (${i.unidad_abrev})</option>`
        ).join('');
    } else {
        opcionesRef = subrecetasData.map(s =>
            `<option value="${s.id}" data-costo="0" data-merma="0">[SUB] ${s.nombre} (${s.peso_neto_final_kg} kg)</option>`
        ).join('');
    }

    const opcionesUnidad = unidadesData.map(u =>
        `<option value="${u.id}" data-factor="${u.factor_base}">${u.abreviatura}</option>`
    ).join('');

    row.innerHTML = `
        <input type="hidden" name="item_tipo[]" value="${tipo}">
        <div class="col-md-5">
            <select name="item_ref_id[]" class="form-select form-select-sm sel-ref" onchange="recalcularSimulador()">${opcionesRef}</select>
        </div>
        <div class="col-md-2">
            <input type="number" step="0.001" min="0.001" name="item_cantidad[]" class="form-control form-control-sm inp-cant" placeholder="Cant." value="100" oninput="recalcularSimulador()" required>
        </div>
        <div class="col-md-2">
            <select name="item_unidad_id[]" class="form-select form-select-sm sel-uni" onchange="recalcularSimulador()">${opcionesUnidad}</select>
        </div>
        <div class="col-md-2">
            <input type="text" name="item_notas[]" class="form-control form-control-sm" placeholder="Nota">
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.item-fila').remove(); recalcularSimulador();"><i class="bi bi-trash"></i></button>
        </div>
    `;
    cont.appendChild(row);
    recalcularSimulador();
}

function recalcularSimulador() {
    let costoMp = 0;
    document.querySelectorAll('.item-fila').forEach((fila) => {
        const tipo = fila.querySelector('input[name="item_tipo[]"]').value;
        if (tipo === 'INGREDIENTE') {
            const selRef = fila.querySelector('.sel-ref');
            const opt = selRef.options[selRef.selectedIndex];
            const costoBase = parseFloat(opt?.dataset.costo || 0);
            const merma = parseFloat(opt?.dataset.merma || 0);
            const cant = parseFloat(fila.querySelector('.inp-cant').value || 0);
            const selUni = fila.querySelector('.sel-uni');
            const factor = parseFloat(selUni.options[selUni.selectedIndex]?.dataset.factor || 1);
            const cantReal = (cant * factor) / (1 - (merma / 100));
            costoMp += cantReal * costoBase;
        }
    });

    const pctCif = parseFloat(document.getElementById('pctCif').value || 0);
    const cif = costoMp * (pctCif / 100);
    const total = costoMp + cif;
    const pesoKg = Math.max(0.001, parseFloat(document.getElementById('pesoKg').value || 1));
    const porciones = Math.max(1, parseInt(document.getElementById('cantPorciones').value || 1));
    const margenKg = parseFloat(document.getElementById('margenKg').value || 0);
    const margenPorc = parseFloat(document.getElementById('margenPorc').value || 0);

    const pvpKg = (total / pesoKg) * (1 + margenKg / 100);
    const pvpPorc = (total / porciones) * (1 + margenPorc / 100);

    document.getElementById('simMpUsd').textContent = '$' + costoMp.toFixed(2);
    document.getElementById('simCifUsd').textContent = '$' + cif.toFixed(2);
    document.getElementById('simTotalUsd').textContent = '$' + total.toFixed(2);
    document.getElementById('simPvpKg').textContent = '$' + pvpKg.toFixed(2);
    document.getElementById('simPvpPorc').textContent = '$' + pvpPorc.toFixed(2);

    document.getElementById('simMpBs').setAttribute('data-usd', costoMp.toFixed(2));
    document.getElementById('simCifBs').setAttribute('data-usd', cif.toFixed(2));
    document.getElementById('simTotalBs').setAttribute('data-usd', total.toFixed(2));
    document.getElementById('simPvpKgBs').setAttribute('data-usd', pvpKg.toFixed(2));
    document.getElementById('simPvpPorcBs').setAttribute('data-usd', pvpPorc.toFixed(2));

    if (typeof window.recalcularPreciosBs === 'function') {
        window.recalcularPreciosBs();
    }
}

['pesoKg', 'cantPorciones', 'pctCif', 'margenKg', 'margenPorc'].forEach(id => {
    document.getElementById(id).addEventListener('input', recalcularSimulador);
});

document.addEventListener('DOMContentLoaded', () => agregarFila('INGREDIENTE'));
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

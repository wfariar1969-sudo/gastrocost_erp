<?php
$pageTitle = 'Catálogo Comercial - GastroCost ERP';
require dirname(__DIR__) . '/layout/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 no-print gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-shop text-success me-2"></i>Catálogo Comercial y Cotizador WhatsApp</h2>
        <p class="text-muted mb-0">Lista de precios duales lista para imprimir en PDF o copiar para clientes.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-success" onclick="copiarCatalogoWhatsApp()">
            <i class="bi bi-whatsapp me-1"></i> Copiar Lista WhatsApp
        </button>
        <button type="button" class="btn btn-outline-dark" onclick="window.print()">
            <i class="bi bi-file-earmark-pdf me-1"></i> Imprimir / PDF
        </button>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($productos as $p): ?>
        <?php
        $imgUrl = $storageService->getPublicUrl($p['imagen_path'] ?? null, $p['storage_driver'] ?? null);
        $placeholderUrl = $storageService->getPlaceholderUrl();
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-catalogo-media">
                    <img src="<?= htmlspecialchars($imgUrl) ?>"
                         class="card-img-top"
                         alt="<?= htmlspecialchars($p['nombre']) ?>"
                         onerror="this.onerror=null; this.src='<?= htmlspecialchars($placeholderUrl) ?>';">
                </div>
                <div class="card-body">
                    <span class="badge bg-secondary mb-1"><?= htmlspecialchars($p['categoria_nombre']) ?></span>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($p['nombre']) ?></h5>
                    <p class="small text-muted mb-2"><?= htmlspecialchars($p['descripcion'] ?: 'Elaboración artesanal bajo pedido.') ?></p>
                    <div class="border-top pt-2 small">
                        <div class="d-flex justify-content-between">
                            <span>Por Kilo:</span>
                            <span>
                                <strong class="text-success">$<?= number_format((float) $p['precio_kilo_usd'], 2) ?></strong>
                                <span class="text-muted ms-1" data-usd="<?= number_format((float) $p['precio_kilo_usd'], 2, '.', '') ?>">
                                    Bs. <?= number_format((float) $p['precio_kilo_bs'], 2, ',', '.') ?>
                                </span>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Por Porción / Unidad:</span>
                            <span>
                                <strong class="text-primary">$<?= number_format((float) $p['precio_porcion_usd'], 2) ?></strong>
                                <span class="text-muted ms-1" data-usd="<?= number_format((float) $p['precio_porcion_usd'], 2, '.', '') ?>">
                                    Bs. <?= number_format((float) $p['precio_porcion_bs'], 2, ',', '.') ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function copiarCatalogoWhatsApp() {
    const tasa = parseFloat(document.getElementById('inputTasaGlobal')?.value || <?= $tasaValor ?>);
    const productos = <?= json_encode(array_values($productos), JSON_UNESCAPED_UNICODE) ?>;
    let texto = "*CATÁLOGO ARTESANAL - REPOSTERÍA Y NAVIDAD*\n";
    texto += `_Tasa referencial: Bs. ${tasa.toFixed(2)}_\n\n`;

    productos.forEach(p => {
        const kgUsd = parseFloat(p.precio_kilo_usd).toFixed(2);
        const porUsd = parseFloat(p.precio_porcion_usd).toFixed(2);
        texto += `✨ *${p.nombre}*\n`;
        texto += `   • Kilo: $${kgUsd} (Bs. ${(kgUsd * tasa).toFixed(2)})\n`;
        texto += `   • Porción/Und: $${porUsd} (Bs. ${(porUsd * tasa).toFixed(2)})\n\n`;
    });

    navigator.clipboard.writeText(texto).then(() => {
        alert('¡Catálogo copiado al portapapeles! Pégalo directamente en WhatsApp.');
    });
}
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

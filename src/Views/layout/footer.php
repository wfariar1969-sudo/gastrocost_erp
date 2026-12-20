</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Actualiza en tiempo real todos los elementos con atributo data-usd y las etiquetas de tasa al modificar la barra superior
    document.addEventListener('DOMContentLoaded', () => {
        const inputTasa = document.getElementById('inputTasaGlobal');
        const inputFuente = document.getElementById('inputFuenteTasa');
        if (!inputTasa) return;

        const recalcularBs = () => {
            const tasa = parseFloat(String(inputTasa.value).replace(',', '.')) || 0;
            const fuente = (inputFuente?.value || 'BCV').trim() || 'BCV';

            document.querySelectorAll('[data-usd]').forEach((el) => {
                const usd = parseFloat(el.getAttribute('data-usd')) || 0;
                const bs = (usd * tasa).toLocaleString('es-VE', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                el.textContent = 'Bs. ' + bs;
            });

            document.querySelectorAll('[data-tasa-valor]').forEach((el) => {
                el.textContent = tasa.toFixed(2);
            });

            document.querySelectorAll('[data-tasa-fuente]').forEach((el) => {
                el.textContent = fuente;
            });
        };

        window.recalcularPreciosBs = recalcularBs;
        inputTasa.addEventListener('input', recalcularBs);
        inputTasa.addEventListener('change', recalcularBs);
        if (inputFuente) {
            inputFuente.addEventListener('input', recalcularBs);
        }
    });
</script>
</body>
</html>

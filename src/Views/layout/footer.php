</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Actualiza en tiempo real todos los elementos con atributo data-usd al modificar la tasa en la barra superior
    document.addEventListener('DOMContentLoaded', () => {
        const inputTasa = document.getElementById('inputTasaGlobal');
        if (!inputTasa) return;

        const recalcularBs = () => {
            const tasa = parseFloat(inputTasa.value) || 0;
            document.querySelectorAll('[data-usd]').forEach((el) => {
                const usd = parseFloat(el.getAttribute('data-usd')) || 0;
                const bs = (usd * tasa).toLocaleString('es-VE', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                el.textContent = 'Bs. ' + bs;
            });
        };

        inputTasa.addEventListener('input', recalcularBs);
    });
</script>
</body>
</html>

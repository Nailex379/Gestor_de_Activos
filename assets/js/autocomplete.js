function setupAutocomplete({ inputId, tabla, columna, contenedorId }) {
    const input = document.getElementById(inputId);
    const contenedor = document.getElementById(contenedorId);

    if (!input || !contenedor) return;

    input.addEventListener('input', function () {
        const query = this.value.trim();
        if (query.length === 0) {
            contenedor.innerHTML = '';
            return;
        }

        fetch(`includes/buscar_autocomplete.php?tabla=${encodeURIComponent(tabla)}&columna=${encodeURIComponent(columna)}&q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                contenedor.innerHTML = '';
                if (data.error) return;
                data.forEach(valor => {
                    const div = document.createElement('div');
                    div.textContent = valor;
                    div.onclick = () => {
                        input.value = valor;
                        contenedor.innerHTML = '';
                    };
                    contenedor.appendChild(div);
                });
            });
    });

    document.addEventListener('click', e => {
        if (!contenedor.contains(e.target) && !input.contains(e.target)) {
            contenedor.innerHTML = '';
        }
    });
}

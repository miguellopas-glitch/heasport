document.addEventListener('DOMContentLoaded', function () {
    const opcionesPago = document.querySelectorAll(
        'input[name="metodo_pago"]'
    );

    const gruposCampos = document.querySelectorAll(
        '[data-campos-pago]'
    );

    function mostrarCamposPago() {
        const opcionSeleccionada = document.querySelector(
            'input[name="metodo_pago"]:checked'
        );

        if (!opcionSeleccionada) {
            return;
        }

        gruposCampos.forEach(function (grupo) {
            const activo =
                grupo.dataset.camposPago === opcionSeleccionada.value;

            grupo.hidden = !activo;

            grupo.querySelectorAll('input').forEach(function (campo) {
                campo.required = activo;
            });
        });
    }

    opcionesPago.forEach(function (opcion) {
        opcion.addEventListener('change', mostrarCamposPago);
    });

    mostrarCamposPago();
});
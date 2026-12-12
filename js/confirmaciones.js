// Confirmaciones con SweetAlert reutilizables en todas las páginas de gestión.

// Muestra un SweetAlert de confirmación y solo envía el formulario si se pulsa "Confirmar".
// formulario.submit() envía sin volver a ejecutar el onsubmit, así no se pregunta dos veces.
// colorBoton es opcional: verde por defecto, rojo para eliminar.
function confirmarEnvio(formulario, titulo, texto, textoBoton, colorBoton) {
    Swal.fire({
        icon: 'warning',
        title: titulo,
        text: texto,
        showCancelButton: true,
        confirmButtonText: textoBoton,
        cancelButtonText: 'Volver',
        confirmButtonColor: colorBoton || '#27785f',
        cancelButtonColor: '#5d716d',
        reverseButtons: true
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            formulario.submit();
        }
    });
}

// Formularios de eliminar: llevan la clase form-confirmar y el mensaje en data-confirmar.
// Opcionalmente, data-titulo, data-boton y data-color cambian el título, el botón y su color (rojo por defecto).
function confirmarEliminar(evento) {
    evento.preventDefault();
    var titulo = this.dataset.titulo || '¿Seguro que quieres eliminarlo?';
    var boton = this.dataset.boton || 'Sí, eliminar';
    var color = this.dataset.color || '#b5544f';
    confirmarEnvio(this, titulo, this.dataset.confirmar, boton, color);
}

var objetosFormularioConfirmar = document.querySelectorAll('.form-confirmar');
for (var i = 0; i < objetosFormularioConfirmar.length; i++) {
    objetosFormularioConfirmar[i].onsubmit = confirmarEliminar;
}

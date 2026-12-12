// Validación en el navegador de los formularios de recursos (salas, módulos y sitios de juego).
// Son las mismas reglas que las validaciones en PHP: el servidor vuelve a comprobarlas.
// Cada formulario solo se valida si existe en la página que se está viendo.

// ---------- Funciones comunes ----------

// Marca en rojo el campo con error (clase campo-error en el CSS)
function marcarCampoRecurso(objetoCampo, mensaje) {
    if (mensaje === '') {
        objetoCampo.classList.remove('campo-error');
    } else {
        objetoCampo.classList.add('campo-error');
    }
}

// Recorre la lista [campo, mensaje], marca los campos y devuelve los errores encontrados
function revisarCampos(campos) {
    var errores = [];
    for (var i = 0; i < campos.length; i++) {
        marcarCampoRecurso(campos[i][0], campos[i][1]);
        if (campos[i][1] !== '') {
            errores.push(campos[i][1]);
        }
    }
    return errores;
}

// Muestra todos los errores juntos en un SweetAlert
function mostrarErroresRecurso(errores) {
    var lista = document.createElement('ul');
    lista.style.textAlign = 'left';
    for (var i = 0; i < errores.length; i++) {
        var elemento = document.createElement('li');
        elemento.textContent = errores[i];
        lista.appendChild(elemento);
    }
    Swal.fire({
        icon: 'error',
        title: 'Revisa el formulario',
        html: lista.outerHTML,
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#27785f'
    });
}

// Devuelve true si el formulario es de modificación (accion = actualizar)
function esModificacion(objetoFormulario) {
    return objetoFormulario.querySelector('input[name="accion"]').value === 'actualizar';
}

// ---------- Formulario de salas ----------

var objetoFormularioSala = document.getElementById('form-sala');

if (objetoFormularioSala) {
    var objetoNombreSala = document.getElementById('nom');
    var objetoTipoSala = document.getElementById('tipus');
    var objetoFotoSala = document.getElementById('foto');

    var validarNombreSala = function () {
        var valor = objetoNombreSala.value.trim();
        if (valor === '') {
            return 'El nombre de la sala es obligatorio.';
        }
        if (valor.length > 30) {
            return 'El nombre de la sala no puede tener más de 30 caracteres.';
        }
        return '';
    };

    var validarTipoSala = function () {
        if (objetoTipoSala.value === '') {
            return 'Selecciona un tipo de sala.';
        }
        return '';
    };

    // La imagen es opcional. Si se elige, se comprueba el tipo y que no pese más de 2 MB.
    var validarFotoSala = function () {
        if (objetoFotoSala.files.length === 0) {
            return '';
        }
        var archivo = objetoFotoSala.files[0];
        var tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (tiposPermitidos.indexOf(archivo.type) === -1) {
            return 'La imagen tiene que ser JPG, PNG, WEBP o GIF.';
        }
        if (archivo.size > 2 * 1024 * 1024) {
            return 'La imagen no puede pesar más de 2 MB.';
        }
        return '';
    };

    objetoNombreSala.onblur = function () { marcarCampoRecurso(objetoNombreSala, validarNombreSala()); };
    objetoTipoSala.onchange = function () { marcarCampoRecurso(objetoTipoSala, validarTipoSala()); };
    objetoFotoSala.onchange = function () { marcarCampoRecurso(objetoFotoSala, validarFotoSala()); };

    objetoFormularioSala.onsubmit = function (evento) {
        var errores = revisarCampos([
            [objetoNombreSala, validarNombreSala()],
            [objetoTipoSala, validarTipoSala()],
            [objetoFotoSala, validarFotoSala()]
        ]);

        if (errores.length > 0) {
            evento.preventDefault();
            mostrarErroresRecurso(errores);
            return;
        }

        // Modificación (UPDATE): se pide confirmación antes de enviar (confirmarEnvio está en confirmaciones.js)
        if (esModificacion(objetoFormularioSala)) {
            evento.preventDefault();
            var texto = 'Se modificarán los datos de ' + objetoNombreSala.value.trim() + '.';
            if (objetoFotoSala.files.length > 0) {
                texto += ' La imagen actual se sustituirá por ' + objetoFotoSala.files[0].name + '.';
            }
            confirmarEnvio(objetoFormularioSala, '¿Guardar los cambios?', texto, 'Sí, guardar');
        }
    };
}

// ---------- Formulario de módulos ----------

var objetoFormularioModulo = document.getElementById('form-modulo');

if (objetoFormularioModulo) {
    var objetoSalaModulo = objetoFormularioModulo.querySelector('#sala_id');
    var objetoNombreModulo = objetoFormularioModulo.querySelector('#nom');
    var objetoTipoModulo = objetoFormularioModulo.querySelector('#tipus');

    var validarSalaModulo = function () {
        return objetoSalaModulo.value === '' ? 'Selecciona la sala del módulo.' : '';
    };

    var validarNombreModulo = function () {
        var valor = objetoNombreModulo.value.trim();
        if (valor === '') {
            return 'El nombre del módulo es obligatorio.';
        }
        if (valor.length > 40) {
            return 'El nombre del módulo no puede tener más de 40 caracteres.';
        }
        return '';
    };

    var validarTipoModulo = function () {
        return objetoTipoModulo.value === '' ? 'Selecciona el tipo de módulo.' : '';
    };

    objetoSalaModulo.onchange = function () { marcarCampoRecurso(objetoSalaModulo, validarSalaModulo()); };
    objetoNombreModulo.onblur = function () { marcarCampoRecurso(objetoNombreModulo, validarNombreModulo()); };
    objetoTipoModulo.onchange = function () { marcarCampoRecurso(objetoTipoModulo, validarTipoModulo()); };

    objetoFormularioModulo.onsubmit = function (evento) {
        var errores = revisarCampos([
            [objetoSalaModulo, validarSalaModulo()],
            [objetoNombreModulo, validarNombreModulo()],
            [objetoTipoModulo, validarTipoModulo()]
        ]);

        if (errores.length > 0) {
            evento.preventDefault();
            mostrarErroresRecurso(errores);
            return;
        }

        // Modificación (UPDATE): se pide confirmación antes de enviar
        if (esModificacion(objetoFormularioModulo)) {
            evento.preventDefault();
            var sala = objetoSalaModulo.options[objetoSalaModulo.selectedIndex].text;
            confirmarEnvio(objetoFormularioModulo, '¿Guardar los cambios?',
                'El módulo quedará como ' + objetoNombreModulo.value.trim() + ' (' + objetoTipoModulo.value + ') en la ' + sala + '.',
                'Sí, guardar');
        }
    };
}

// ---------- Formulario de sitios de juego ----------

var objetoFormularioSitio = document.getElementById('form-sitio');

if (objetoFormularioSitio) {
    var objetoNombreSitio = objetoFormularioSitio.querySelector('#nom');
    var objetoTipoSitio = objetoFormularioSitio.querySelector('#tipus');
    var objetoModuloSitio = objetoFormularioSitio.querySelector('#modulo_id');

    var validarNombreSitio = function () {
        var valor = objetoNombreSitio.value.trim();
        if (valor === '') {
            return 'El nombre del sitio es obligatorio.';
        }
        // Letras, números y guiones (ej. PC-41)
        if (!/^[A-Za-z0-9-]{1,50}$/.test(valor)) {
            return 'El nombre solo puede tener letras sin tilde, números y guiones (ej. PC-41).';
        }
        return '';
    };

    var validarTipoSitio = function () {
        return objetoTipoSitio.value === '' ? 'Selecciona el tipo de sitio.' : '';
    };

    objetoNombreSitio.onblur = function () { marcarCampoRecurso(objetoNombreSitio, validarNombreSitio()); };
    objetoTipoSitio.onchange = function () { marcarCampoRecurso(objetoTipoSitio, validarTipoSitio()); };

    objetoFormularioSitio.onsubmit = function (evento) {
        var errores = revisarCampos([
            [objetoNombreSitio, validarNombreSitio()],
            [objetoTipoSitio, validarTipoSitio()]
        ]);

        if (errores.length > 0) {
            evento.preventDefault();
            mostrarErroresRecurso(errores);
            return;
        }

        // Modificación (UPDATE): se pide confirmación antes de enviar
        if (esModificacion(objetoFormularioSitio)) {
            evento.preventDefault();
            var opcion = objetoModuloSitio.options[objetoModuloSitio.selectedIndex];
            var destino = objetoModuloSitio.value === '' ? 'sin asignar en el inventario' : 'en el módulo ' + opcion.text + ' (' + opcion.parentNode.label + ')';
            confirmarEnvio(objetoFormularioSitio, '¿Guardar los cambios?',
                objetoNombreSitio.value.trim().toUpperCase() + ' quedará ' + destino + '.',
                'Sí, guardar');
        }
    };
}

// ---------- Añadir un sitio del inventario a un módulo (gamemaster) ----------

function validarAsignarSitio(evento) {
    var objetoModulo = this.querySelector('select[name="modulo_id"]');

    if (objetoModulo.value === '') {
        evento.preventDefault();
        marcarCampoRecurso(objetoModulo, 'Elige el módulo al que quieres añadir el sitio.');
        mostrarErroresRecurso(['Elige el módulo al que quieres añadir el sitio.']);
    }
}

var objetosFormularioAsignar = document.querySelectorAll('.form-asignar');
for (var a = 0; a < objetosFormularioAsignar.length; a++) {
    objetosFormularioAsignar[a].onsubmit = validarAsignarSitio;
}

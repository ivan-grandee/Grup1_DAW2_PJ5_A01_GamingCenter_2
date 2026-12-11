// Validación en el navegador del formulario de personal.
// Son las mismas reglas que validaciones/validar_personal.php: el servidor vuelve a comprobarlas.

var objetoFormularioPersonal = document.getElementById('form-personal');
var objetoNombre = document.getElementById('nom');
var objetoApellido = document.getElementById('cognom');
var objetoUsername = document.getElementById('username');
var objetoPassword = document.getElementById('password');
var objetoRol = document.getElementById('rol');

// Si la acción es 'crear' es un usuario nuevo y la contraseña es obligatoria
var esAlta = objetoFormularioPersonal.querySelector('input[name="accion"]').value === 'crear';

// Cada función devuelve '' si el campo es correcto o el texto del error
function validarNombre() {
    var valor = objetoNombre.value.trim();
    if (valor === '') {
        return 'El nombre es obligatorio.';
    }
    if (valor.length > 50) {
        return 'El nombre no puede tener más de 50 caracteres.';
    }
    return '';
}

function validarApellido() {
    if (objetoApellido.value.trim().length > 50) {
        return 'Los apellidos no pueden tener más de 50 caracteres.';
    }
    return '';
}

function validarUsername() {
    var valor = objetoUsername.value.trim();
    if (valor === '') {
        return 'El usuario es obligatorio.';
    }
    // De 3 a 30 caracteres: letras sin tilde, números, punto y guion bajo
    if (!/^[a-zA-Z0-9._]{3,30}$/.test(valor)) {
        return 'El usuario debe tener de 3 a 30 caracteres: letras sin tilde, números, punto o guion bajo.';
    }
    return '';
}

function validarPassword() {
    var valor = objetoPassword.value;
    // Al editar, si se deja vacía se mantiene la contraseña actual
    if (!esAlta && valor === '') {
        return '';
    }
    if (valor === '') {
        return 'La contraseña es obligatoria.';
    }
    if (valor.length < 8 || !/[A-Z]/.test(valor) || !/[a-z]/.test(valor) || !/[0-9]/.test(valor)) {
        return 'La contraseña debe tener al menos 8 caracteres, con una mayúscula, una minúscula y un número.';
    }
    return '';
}

function validarRol() {
    if (objetoRol.value === '') {
        return 'Selecciona un rol.';
    }
    return '';
}

// Marca en rojo el campo con error (clase campo-error en el CSS)
function marcarCampo(objetoCampo, mensaje) {
    if (mensaje === '') {
        objetoCampo.classList.remove('campo-error');
    } else {
        objetoCampo.classList.add('campo-error');
    }
}

function validarFormularioPersonal(evento) {
    var campos = [
        [objetoNombre, validarNombre()],
        [objetoApellido, validarApellido()],
        [objetoUsername, validarUsername()],
        [objetoPassword, validarPassword()],
        [objetoRol, validarRol()]
    ];
    var errores = [];

    for (var i = 0; i < campos.length; i++) {
        marcarCampo(campos[i][0], campos[i][1]);
        if (campos[i][1] !== '') {
            errores.push(campos[i][1]);
        }
    }

    if (errores.length > 0) {
        // Si hay errores no se envía el formulario y se muestran todos juntos en un SweetAlert
        evento.preventDefault();
        var lista = document.createElement('ul');
        lista.style.textAlign = 'left';
        for (var j = 0; j < errores.length; j++) {
            var elemento = document.createElement('li');
            elemento.textContent = errores[j];
            lista.appendChild(elemento);
        }
        Swal.fire({
            icon: 'error',
            title: 'Revisa el formulario',
            html: lista.outerHTML,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#27785f'
        });
        return;
    }

    // Si los datos son correctos y es una modificación (UPDATE), se pide confirmación antes de enviar.
    // confirmarEnvio está en js/confirmaciones.js
    if (!esAlta) {
        evento.preventDefault();
        confirmarEnvio(
            objetoFormularioPersonal,
            '¿Guardar los cambios?',
            'Se modificarán los datos de ' + objetoNombre.value.trim() + ' (' + objetoUsername.value.trim() + ').',
            'Sí, guardar'
        );
    }
}

// Al salir de cada campo se marca en rojo si está mal
objetoNombre.onblur = function () { marcarCampo(objetoNombre, validarNombre()); };
objetoApellido.onblur = function () { marcarCampo(objetoApellido, validarApellido()); };
objetoUsername.onblur = function () { marcarCampo(objetoUsername, validarUsername()); };
objetoPassword.onblur = function () { marcarCampo(objetoPassword, validarPassword()); };
objetoRol.onchange = function () { marcarCampo(objetoRol, validarRol()); };
objetoFormularioPersonal.onsubmit = validarFormularioPersonal;

// ELIMINAR CON REASIGNACIÓN: si la persona tiene ocupaciones en curso o reservas,
// se elige en el SweetAlert a qué gamemaster pasan antes de eliminarla.
function eliminarConReasignacion(evento) {
    evento.preventDefault();
    var formulario = this;
    var idEliminar = formulario.querySelector('input[name="id"]').value;

    // Copia las opciones de la lista oculta de gamemasters, menos la persona que se elimina.
    // Se usa un Map para que SweetAlert respete el orden por nombre.
    var opciones = new Map();
    var listaGamemasters = document.getElementById('lista-gamemasters').options;
    for (var i = 0; i < listaGamemasters.length; i++) {
        if (listaGamemasters[i].value !== idEliminar) {
            opciones.set(listaGamemasters[i].value, listaGamemasters[i].textContent);
        }
    }

    if (opciones.size === 0) {
        Swal.fire({
            icon: 'error',
            title: 'No se puede eliminar',
            text: 'Tiene ocupaciones en curso o reservas y no hay otro gamemaster al que pasarlas.',
            confirmButtonColor: '#27785f'
        });
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: '¿Seguro que quieres eliminarlo?',
        text: formulario.dataset.nombre + ' tiene ' + formulario.dataset.activas + ' ocupación(es) en curso o reservada(s). Elige a qué gamemaster pasan. Su histórico finalizado se conserva.',
        input: 'select',
        inputOptions: opciones,
        inputPlaceholder: 'Selecciona un gamemaster',
        inputValidator: function (valor) {
            if (!valor) {
                return 'Tienes que elegir un gamemaster.';
            }
        },
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#b5544f',
        cancelButtonColor: '#5d716d',
        reverseButtons: true
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            // Guarda el gamemaster elegido en el campo oculto y envía el formulario
            formulario.querySelector('input[name="reasignar_a"]').value = resultado.value;
            formulario.submit();
        }
    });
}

var objetosFormularioReasignar = document.querySelectorAll('.form-reasignar');
for (var k = 0; k < objetosFormularioReasignar.length; k++) {
    objetosFormularioReasignar[k].onsubmit = eliminarConReasignacion;
}

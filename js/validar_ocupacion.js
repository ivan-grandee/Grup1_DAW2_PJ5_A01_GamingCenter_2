// Devuelve la hora actual en formato HH:MM para compararla con la del input type="time"
function horaActual() {
    var ahora = new Date();
    var horas = String(ahora.getHours()).padStart(2, '0');
    var minutos = String(ahora.getMinutes()).padStart(2, '0');
    return horas + ':' + minutos;
}

function validarJugadores(objetoJugadores) {
    var cantidad = Number(objetoJugadores.value);
    var capacidad = Number(objetoJugadores.max);

    if (objetoJugadores.value.trim() === '' || isNaN(cantidad) || cantidad < 1 || Math.floor(cantidad) !== cantidad) {
        return 'Indica un número entero de jugadores mayor que cero.';
    }
    if (cantidad > capacidad) {
        return 'El número de jugadores supera la capacidad del módulo (' + capacidad + ').';
    }
    return '';
}

// Las horas HH:MM se pueden comparar como texto porque tienen siempre dos cifras
function validarHoraFin(objetoHoraFin) {
    var valor = objetoHoraFin.value;

    if (valor === '') {
        return 'Indica la hora de fin de la ocupación.';
    }
    if (valor <= horaActual()) {
        return 'La hora de fin tiene que ser posterior a la hora actual.';
    }
    if (objetoHoraFin.max !== '' && objetoHoraFin.max !== '23:59' && valor > objetoHoraFin.max) {
        return 'El módulo tiene una reserva a las ' + objetoHoraFin.max + ': la ocupación tiene que acabar antes.';
    }
    return '';
}

// Pone el campo en rojo y escribe el mensaje debajo del formulario
function marcarCampoOcupacion(objetoCampo, error) {
    var mensaje = objetoCampo.form.querySelector('.error-jugadores');

    if (error !== '') {
        objetoCampo.classList.add('campo-error');
    } else {
        objetoCampo.classList.remove('campo-error');
    }
    mensaje.textContent = error;
}

function validarFormularioOcupacion(evento) {
    var objetoJugadores = this.querySelector('input[name="num_jugadores"]');
    var objetoHoraFin = this.querySelector('input[name="hora_fin"]');
    var errores = [];

    var errorJugadores = validarJugadores(objetoJugadores);
    var errorHora = validarHoraFin(objetoHoraFin);
    marcarCampoOcupacion(objetoJugadores, errorJugadores);
    if (errorJugadores !== '') {
        errores.push(errorJugadores);
    }
    marcarCampoOcupacion(objetoHoraFin, errorHora);
    if (errorHora !== '') {
        errores.push(errorHora);
    }
    // El span muestra el primer error, el SweetAlert los muestra todos
    this.querySelector('.error-jugadores').textContent = errores.length > 0 ? errores[0] : '';

    if (errores.length > 0) {
        evento.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'No se puede ocupar el módulo',
            html: '<ul style="text-align:left">' + errores.map(function (error) { return '<li>' + error + '</li>'; }).join('') + '</ul>',
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#27785f'
        });
    }
}

var objetosFormularioOcupacion = document.querySelectorAll('.form-ocupacion');
for (var i = 0; i < objetosFormularioOcupacion.length; i++) {
    var objetoFormularioOcupacion = objetosFormularioOcupacion[i];

    objetoFormularioOcupacion.querySelector('input[name="num_jugadores"]').onblur = function () {
        marcarCampoOcupacion(this, validarJugadores(this));
    };
    objetoFormularioOcupacion.querySelector('input[name="hora_fin"]').onblur = function () {
        marcarCampoOcupacion(this, validarHoraFin(this));
    };
    objetoFormularioOcupacion.onsubmit = validarFormularioOcupacion;
}

// ---------- Formulario de reserva (página de reservas) ----------

// Devuelve la fecha de hoy en formato AAAA-MM-DD, como el input type="date"
function fechaHoy() {
    var hoy = new Date();
    return hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
}

var objetoFormularioReserva = document.getElementById('form-reserva');

if (objetoFormularioReserva) {
    var objetoModuloReserva = objetoFormularioReserva.querySelector('#modulo_id');
    var objetoJugadoresReserva = objetoFormularioReserva.querySelector('#num_jugadores');
    var objetoFechaReserva = objetoFormularioReserva.querySelector('#fecha');
    var objetoInicioReserva = objetoFormularioReserva.querySelector('#hora_inicio');
    var objetoFinReserva = objetoFormularioReserva.querySelector('#hora_fin');

    var validarModuloReserva = function () {
        return objetoModuloReserva.value === '' ? 'Selecciona el módulo que quieres reservar.' : '';
    };

    // La capacidad sale del atributo data-capacidad de la opción elegida
    var validarJugadoresReserva = function () {
        var cantidad = Number(objetoJugadoresReserva.value);
        if (objetoJugadoresReserva.value.trim() === '' || isNaN(cantidad) || cantidad < 1 || Math.floor(cantidad) !== cantidad) {
            return 'Indica un número entero de jugadores mayor que cero.';
        }
        if (objetoModuloReserva.value !== '') {
            var capacidad = Number(objetoModuloReserva.options[objetoModuloReserva.selectedIndex].dataset.capacidad);
            if (cantidad > capacidad) {
                return 'El módulo elegido solo tiene capacidad para ' + capacidad + ' jugadores.';
            }
        }
        return '';
    };

    var validarFechaReserva = function () {
        if (objetoFechaReserva.value === '') {
            return 'Indica el día de la reserva.';
        }
        if (objetoFechaReserva.value < fechaHoy()) {
            return 'No se puede reservar un día que ya ha pasado.';
        }
        return '';
    };

    var validarInicioReserva = function () {
        if (objetoInicioReserva.value === '') {
            return 'Indica la hora de inicio.';
        }
        if (objetoFechaReserva.value === fechaHoy() && objetoInicioReserva.value <= horaActual()) {
            return 'La hora de inicio ya ha pasado.';
        }
        return '';
    };

    var validarFinReserva = function () {
        if (objetoFinReserva.value === '') {
            return 'Indica la hora de fin.';
        }
        if (objetoInicioReserva.value !== '' && objetoFinReserva.value <= objetoInicioReserva.value) {
            return 'La hora de fin tiene que ser posterior a la de inicio.';
        }
        return '';
    };

    var camposReserva = [
        [objetoModuloReserva, validarModuloReserva],
        [objetoJugadoresReserva, validarJugadoresReserva],
        [objetoFechaReserva, validarFechaReserva],
        [objetoInicioReserva, validarInicioReserva],
        [objetoFinReserva, validarFinReserva]
    ];

    // Al salir de cada campo se marca en rojo si tiene error
    for (var j = 0; j < camposReserva.length; j++) {
        camposReserva[j][0].onblur = (function (campo, validar) {
            return function () {
                if (validar() !== '') {
                    campo.classList.add('campo-error');
                } else {
                    campo.classList.remove('campo-error');
                }
            };
        })(camposReserva[j][0], camposReserva[j][1]);
    }

    objetoFormularioReserva.onsubmit = function (evento) {
        var errores = [];
        for (var k = 0; k < camposReserva.length; k++) {
            var error = camposReserva[k][1]();
            if (error !== '') {
                camposReserva[k][0].classList.add('campo-error');
                errores.push(error);
            } else {
                camposReserva[k][0].classList.remove('campo-error');
            }
        }

        if (errores.length > 0) {
            evento.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Revisa la reserva',
                html: '<ul style="text-align:left">' + errores.map(function (texto) { return '<li>' + texto + '</li>'; }).join('') + '</ul>',
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#27785f'
            });
        }
    };
}

<?php
function validarDatosOcupacion($modulId, $numJugadores, $capacidad)
{
    if (!is_scalar($modulId) || filter_var($modulId, FILTER_VALIDATE_INT) === false || $modulId < 1) {
        return 'Selecciona un módulo válido.';
    }

    if (!is_scalar($numJugadores) || filter_var($numJugadores, FILTER_VALIDATE_INT) === false || $numJugadores < 1) {
        return 'El número de jugadores debe ser un entero mayor que cero.';
    }

    if ($numJugadores > $capacidad) {
        return 'El módulo no tiene capacidad para tantos jugadores.';
    }

    return '';
}

function validarIdOcupacion($ocupacionId)
{
    return is_scalar($ocupacionId) && filter_var($ocupacionId, FILTER_VALIDATE_INT) !== false && $ocupacionId > 0;
}

// Comprueba que la hora tenga el formato HH:MM de un input type="time"
function validarHora($hora)
{
    return is_string($hora) && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $hora) === 1;
}

// Comprueba que la fecha tenga el formato AAAA-MM-DD de un input type="date" y que exista (no vale el 31 de febrero)
function validarFecha($fecha)
{
    if (!is_string($fecha) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
        return false;
    }
    $partes = explode('-', $fecha);
    return checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
}

<?php

// Valida los datos de un módulo.
// Devuelve '' si todo es correcto o el código del error (se muestra en vistas/modulos.php).
function validarDatosModulo($salaId, $nombre, $tipo)
{
    if (!is_string($nombre) || !is_string($tipo)) {
        return 'datos';
    }

    if (filter_var($salaId, FILTER_VALIDATE_INT) === false || (int) $salaId < 1) {
        return 'sala';
    }

    $nombre = trim($nombre);
    if ($nombre === '' || mb_strlen($nombre) > 40) {
        return 'nombre';
    }

    if (!in_array($tipo, obtenerTiposModulo(), true)) {
        return 'tipo';
    }

    return '';
}

// Valida los datos de un sitio de juego (vistas/sitios.php).
// $moduloId puede ser '' si el sitio se deja sin asignar en el inventario.
function validarDatosSitio($nombre, $tipo, $moduloId)
{
    if (!is_string($nombre) || !is_string($tipo) || !is_string($moduloId)) {
        return 'datos';
    }

    // Nombre: de 1 a 50 caracteres, letras, números y guiones (ej. PC-41, MND-13)
    if (!preg_match('/^[A-Za-z0-9-]{1,50}$/', trim($nombre))) {
        return 'nombre';
    }

    if (!in_array($tipo, obtenerTiposSitio(), true)) {
        return 'tipo';
    }

    if ($moduloId !== '' && (filter_var($moduloId, FILTER_VALIDATE_INT) === false || (int) $moduloId < 1)) {
        return 'modulo';
    }

    return '';
}

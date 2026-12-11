<?php

// Valida los datos del formulario de personal.
// Devuelve '' si todo es correcto o el código del error (se muestra en vistas/personal.php).
// $esAlta indica si es un usuario nuevo: en ese caso la contraseña es obligatoria.
function validarDatosPersonal($nombre, $apellido, $username, $password, $rol, $esAlta)
{
    if (!is_string($nombre) || !is_string($apellido) || !is_string($username) || !is_string($password) || !is_string($rol)) {
        return 'datos';
    }

    // Nombre obligatorio, máximo 50 caracteres (mb_strlen cuenta bien las letras con tilde)
    $nombre = trim($nombre);
    if ($nombre === '' || mb_strlen($nombre) > 50) {
        return 'nombre';
    }

    // Apellidos opcionales, máximo 50 caracteres
    if (mb_strlen(trim($apellido)) > 50) {
        return 'apellido';
    }

    // Usuario: de 3 a 30 caracteres, solo letras sin tilde, números, punto y guion bajo
    if (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', trim($username))) {
        return 'username';
    }

    // Contraseña: obligatoria al crear. Al modificar, si se deja vacía se mantiene la actual.
    if ($esAlta || $password !== '') {
        // Mínimo 8 caracteres, con al menos una mayúscula, una minúscula y un número
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'password';
        }
    }

    // El rol tiene que ser uno de la lista única de roles
    if (!array_key_exists($rol, obtenerRoles())) {
        return 'rol';
    }

    return '';
}

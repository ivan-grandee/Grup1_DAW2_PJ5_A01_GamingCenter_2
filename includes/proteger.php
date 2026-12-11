<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/funciones.php');

// Si no hay sesión iniciada, vuelve al login
if (!isset($_SESSION['personal_id']) || !isset($_SESSION['rol'])) {
    header('Location: ../vistas/login.php');
    exit();
}

// Solo deja seguir si el rol del usuario está en la lista de roles permitidos.
// Si no, lo envía a su página de inicio con un aviso.
function requerirRol($rolesPermitidos)
{
    if (!in_array($_SESSION['rol'], $rolesPermitidos, true)) {
        header('Location: ../vistas/' . paginaInicioRol($_SESSION['rol']) . '?error=acceso');
        exit();
    }
}

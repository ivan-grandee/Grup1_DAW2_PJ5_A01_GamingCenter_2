<?php

// Previene la ejecucion de scripts u otrsos elementos de codigo
function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); // convierte elementos html en texto plano
}

// Lista única de roles: la usan el login, la protección de rutas y el CRUD de personal
function obtenerRoles()
{
    return array(
        'admin' => 'Administrador',
        'gamemaster' => 'Gamemaster',
        'gerente' => 'Gerente',
        'mantenimiento' => 'Personal de mantenimiento'
    );
}

// Página a la que va cada rol después de hacer login
function paginaInicioRol($rol)
{
    if ($rol === 'admin') {
        return 'personal.php';
    }
    if ($rol === 'gamemaster' || $rol === 'gerente') {
        return 'bienvenida.php';
    }
    return 'mantenimiento.php';
}

function obtenerTokenCsrf()
{
    if (!isset($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_csrf'];
}

function validarTokenCsrf($token)
{
    return is_string($token)
        && isset($_SESSION['token_csrf'])
        && hash_equals($_SESSION['token_csrf'], $token);
}

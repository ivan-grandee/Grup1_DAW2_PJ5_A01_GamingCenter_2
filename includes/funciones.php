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

// Lista única de tipos de sala (los mismos que el ENUM de la tabla salas)
function obtenerTiposSala()
{
    return array('PC Standard', 'Simuladores/Consolas', 'VIP');
}

// Lista única de tipos de módulo
function obtenerTiposModulo()
{
    return array('Squad', 'Dúo', 'Solo', 'Party', 'Dúo VR', 'Solo VR', 'Squad VIP', 'Dúo VIP');
}

// Lista única de tipos de sitio de juego
function obtenerTiposSitio()
{
    return array('PC', 'PC VIP', 'Mando', 'Simulador', 'Realidad virtual');
}

// Comprueba si a un módulo se le pueden quitar $cantidad sitios operativos.
// No se puede si después quedarían menos sitios que jugadores en una ocupación en curso o en una reserva futura.
function moduloPuedePerderSitios($conn, $moduloId, $cantidad)
{
    $stmt = $conn->prepare("SELECT COUNT(*) FROM modulos_sitios ms
                            INNER JOIN sitios_juego sj ON sj.id = ms.sitio_id
                            WHERE ms.modulo_id = :modulo_id AND sj.estado = 'Operativo'");
    $stmt->execute(array(':modulo_id' => $moduloId));
    $capacidad = (int) $stmt->fetchColumn();

    // El máximo de jugadores entre las ocupaciones que todavía no han acabado
    $stmt = $conn->prepare('SELECT COALESCE(MAX(num_jugadors), 0) FROM ocupaciones
                            WHERE modulo_id = :modulo_id AND data_fi > NOW()');
    $stmt->execute(array(':modulo_id' => $moduloId));
    $maxJugadores = (int) $stmt->fetchColumn();

    return $capacidad - $cantidad >= $maxJugadores;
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

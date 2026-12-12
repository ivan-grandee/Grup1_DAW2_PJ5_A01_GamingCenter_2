<?php
// Cabecera y menú común. Antes de incluirlo, cada vista define $tituloPagina.
// Solo se muestran los enlaces que el rol del usuario puede usar.
$rolActual = $_SESSION['rol'];
$rolesNombre = obtenerRoles();

$enlaces = array();
if ($rolActual === 'admin') {
    $enlaces['personal.php'] = 'Personal';
    $enlaces['salas.php'] = 'Salas';
    $enlaces['modulos.php'] = 'Módulos';
    $enlaces['sitios.php'] = 'Sitios de juego';
    $enlaces['historico.php'] = 'Histórico';
} elseif ($rolActual === 'gamemaster') {
    $enlaces['bienvenida.php'] = 'Estado de las salas';
    $enlaces['reservas.php'] = 'Reservas';
    $enlaces['sitios.php'] = 'Inventario';
    $enlaces['historico.php'] = 'Histórico';
} elseif ($rolActual === 'gerente') {
    $enlaces['bienvenida.php'] = 'Estado de las salas';
    $enlaces['historico.php'] = 'Histórico';
} elseif ($rolActual === 'mantenimiento') {
    $enlaces['mantenimiento.php'] = 'Mantenimiento';
}
?>
<header>
    <h1><?php echo escapar($tituloPagina); ?></h1>
    <p>
        Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)
        · <?php echo escapar($rolesNombre[$rolActual] ?? $rolActual); ?>
    </p>
    <nav>
        <?php foreach ($enlaces as $pagina => $texto) { ?>
            <a href="<?php echo escapar($pagina); ?>"><?php echo escapar($texto); ?></a>
        <?php } ?>
        <a href="../procesos/logout.php">Cerrar sesión</a>
    </nav>
</header>
<?php if (isset($_GET['error']) && $_GET['error'] === 'acceso') { ?>
    <p role="alert">No tienes permiso para acceder a esa página.</p>
<?php } ?>

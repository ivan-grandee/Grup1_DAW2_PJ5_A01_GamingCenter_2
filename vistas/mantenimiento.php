<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('mantenimiento'));

$tituloPagina = 'Mantenimiento de sitios de juego';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <section class="admin-section">
        <h2>Sitios de juego</h2>
        <p>Aquí se podrán marcar los sitios de juego como averiados o reparados (Bloque 6).</p>
    </section>
</body>
</html>

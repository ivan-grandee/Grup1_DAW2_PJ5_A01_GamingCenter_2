<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));
$tituloPagina = 'Reservas y ocupaciones';

$sql = 'SELECT o.id, s.nom AS sala, m.nom AS modulo, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, o.personal_nombre,
               CASE
                   WHEN o.data_inici > NOW() THEN \'Reservado\'
                   WHEN o.data_fi > NOW() THEN \'Ocupado\'
                   ELSE \'Finalizado\'
               END AS estado
        FROM ocupaciones o
        INNER JOIN modulos m ON m.id = o.modulo_id
        INNER JOIN salas s ON s.id = m.sala_id
        ORDER BY o.data_inici DESC';
$stmt = $conn->query($sql);
$reservas = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <section class="admin-section">
        <h2>Actividad del Gaming Center</h2>
        <p>Consulta las ocupaciones actuales y anteriores, ordenadas de más reciente a más antigua.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Sala</th>
                        <th>Módulo</th>
                        <th>Tipo</th>
                        <th>Jugadores</th>
                        <th>Gamemaster</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $reserva) { ?>
                        <tr>
                            <td><?php echo escapar($reserva['sala']); ?></td>
                            <td><?php echo escapar($reserva['modulo']); ?></td>
                            <td><?php echo escapar($reserva['tipus']); ?></td>
                            <td><?php echo escapar($reserva['num_jugadors']); ?></td>
                            <td><?php echo escapar($reserva['personal_nombre']); ?></td>
                            <td><?php echo escapar($reserva['data_inici']); ?></td>
                            <td><?php echo escapar($reserva['data_fi']); ?></td>
                            <td><?php echo escapar($reserva['estado']); ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (count($reservas) === 0) { ?>
                        <tr><td colspan="8">Todavía no hay reservas ni ocupaciones registradas.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</body>
</html>
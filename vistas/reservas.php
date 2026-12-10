<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

$sql = 'SELECT o.id, s.nom AS sala, m.nom AS modulo, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, g.username
        FROM ocupacions o
        INNER JOIN moduls m ON m.id = o.modul_id
        INNER JOIN sales s ON s.id = m.sala_id
        INNER JOIN personals g ON g.id = o.personal_id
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
    <header>
        <h1>Reservas y ocupaciones</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="bienvenida.php">Inicio</a>
            <a href="salas.php">Salas</a>
            <a href="personal.php">Personal</a>
            <a href="historico.php">Histórico</a>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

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
                        <th>personal</th>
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
                            <td><?php echo escapar($reserva['username']); ?></td>
                            <td><?php echo escapar($reserva['data_inici']); ?></td>
                            <td><?php echo $reserva['data_fi'] === null ? 'En curso' : escapar($reserva['data_fi']); ?></td>
                            <td><?php echo $reserva['data_fi'] === null ? 'Ocupada' : 'Finalizada'; ?></td>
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
<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster', 'gerente'));

// Solo el gamemaster puede ocupar y liberar, el gerente solo consulta
$puedeGestionar = $_SESSION['rol'] === 'gamemaster';
$tituloPagina = 'Estado de las salas';

//aqui fem el select de les sales per poder tindreles en la taula
$sql = 'SELECT id, nom, foto_sala_ruta, tipus FROM salas ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$salas = $stmt->fetchAll();

$mensajes = array(
    'ocupado' => 'El módulo ya está ocupado o reservado en esa franja. Si tiene una reserva, la ocupación tiene que acabar antes de que empiece.',
    'hora' => 'Indica una hora de fin válida.',
    'hora_pasada' => 'La hora de fin tiene que ser posterior a la hora actual.',
    'permiso' => 'Este módulo ha sido registrado por otro gamemaster, no se puede editar.',
    'datos' => 'Revisa el módulo y el número de jugadores.',
    'modulo' => 'El módulo indicado no existe.',
    'ocupacion' => 'La ocupación indicada no es válida.',
    'finalizada' => 'Esa ocupación ya ha terminado.'
);
$mensaje = '';
if (isset($_GET['ok']) && $_GET['ok'] === 'ocupado') {
    $mensaje = 'El módulo se ha marcado como ocupado.';
} elseif (isset($_GET['ok']) && $_GET['ok'] === 'liberado') {
    $mensaje = 'El módulo se ha liberado.';
} elseif (isset($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <?php if ($mensaje !== '') { ?>
    <p role="status"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <?php foreach ($salas as $sala) { ?>
        <section>
            <h2><?php echo escapar($sala['nom']); ?>: <?php echo escapar($sala['tipus']); ?></h2>
            <?php if ($sala['foto_sala_ruta'] !== null) { ?>
                <img class="foto-sala" src="../<?php echo escapar($sala['foto_sala_ruta']); ?>" alt="Foto de <?php echo escapar($sala['nom']); ?>">
            <?php } ?>

            <!-- Módulos de la sala. La capacidad es el número de sitios operativos que tiene asignados -->
            <?php
            $salaId = $sala['id'];
            $sql = "SELECT m.id, m.nom, m.tipus, COUNT(sj.id) AS capacitat
                    FROM modulos m
                    LEFT JOIN modulos_sitios ms ON ms.modulo_id = m.id
                    LEFT JOIN sitios_juego sj ON sj.id = ms.sitio_id AND sj.estado = 'Operativo'
                    WHERE m.sala_id = :sala_id
                    GROUP BY m.id, m.nom, m.tipus
                    ORDER BY m.id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
            $stmt->execute();
            $modulos = $stmt->fetchAll();

            $capacidadTotal = 0;
            $modulosOcupados = 0;
            $modulosReservados = 0;
            ?>

            <!-- table-wrap: en pantallas estrechas la tabla se desplaza en horizontal sin salirse de la página -->
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Módulo</th>
                        <th>Tipo</th>
                        <th>Capacidad</th>
                        <th>Estado</th>
                        <?php if ($puedeGestionar) { ?>
                            <th>Acción</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modulos as $modulo) { ?>

                        <!-- Ocupación actual: la que ha empezado y todavía no ha acabado -->
                        <?php
                        $moduloId = $modulo['id'];
                        $capacidadTotal = $capacidadTotal + $modulo['capacitat'];
                        $sql = 'SELECT id, num_jugadors, personal_id, personal_nombre, data_fi
                                FROM ocupaciones
                                WHERE modulo_id = :modulo_id AND data_inici <= NOW() AND data_fi > NOW()';
                        $stmt = $conn->prepare($sql);
                        $stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
                        $stmt->execute();
                        $ocupacion = $stmt->fetch();

                        // Si no está ocupado, buscamos la próxima reserva de hoy (empieza más tarde y todavía es el mismo día)
                        $reserva = false;
                        if (!$ocupacion) {
                            $sql = 'SELECT personal_nombre, num_jugadors, data_inici, data_fi
                                    FROM ocupaciones
                                    WHERE modulo_id = :modulo_id AND data_inici > NOW() AND DATE(data_inici) = CURDATE()
                                    ORDER BY data_inici
                                    LIMIT 1';
                            $stmt = $conn->prepare($sql);
                            $stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
                            $stmt->execute();
                            $reserva = $stmt->fetch();
                        }

                        if ($ocupacion) {
                            $modulosOcupados = $modulosOcupados + 1;
                        } elseif ($reserva) {
                            $modulosReservados = $modulosReservados + 1;
                        }

                        // Hora de fin para ocupar: como máximo las 23:59 o el inicio de la próxima reserva de hoy.
                        // Por defecto se propone una hora más (sin pasar del máximo).
                        $finMaximo = strtotime('today 23:59');
                        if ($reserva) {
                            $finMaximo = strtotime($reserva['data_inici']);
                        }
                        $horaMaxima = date('H:i', $finMaximo);
                        $horaDefecto = date('H:i', min(time() + 3600, $finMaximo));
                        ?>

                        <tr>
                            <td data-label="Módulo"><?php echo escapar($modulo['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($modulo['tipus']); ?></td>
                            <td data-label="Capacidad"><?php echo escapar($modulo['capacitat']); ?></td>

                            <td data-label="Estado">
                                <?php if ($ocupacion) { ?>
                                    <span class="estado estado-ocupado">Ocupado</span>
                                    por <?php echo escapar($ocupacion['personal_nombre']); ?> (<?php echo escapar($ocupacion['num_jugadors']); ?> jugadores) hasta las <?php echo escapar(date('H:i', strtotime($ocupacion['data_fi']))); ?>
                                <?php } elseif ($reserva) { ?>
                                    <span class="estado estado-reservado">Reservado</span>
                                    de <?php echo escapar(date('H:i', strtotime($reserva['data_inici']))); ?> a <?php echo escapar(date('H:i', strtotime($reserva['data_fi']))); ?>
                                    por <?php echo escapar($reserva['personal_nombre']); ?> (<?php echo escapar($reserva['num_jugadors']); ?> jugadores)
                                <?php } else { ?>
                                    <span class="estado estado-libre">Libre</span>
                                <?php } ?>
                            </td>

                            <?php if ($puedeGestionar) { ?>
                            <td class="actions" data-label="Acción">
                                <?php if ($ocupacion) { ?>
                                    <?php if ((int) $ocupacion['personal_id'] === (int) $_SESSION['personal_id']) { ?>
                                        <form class="form-confirmar" action="../procesos/liberar.php" method="post"
                                              data-titulo="¿Liberar el módulo?" data-boton="Sí, liberar"
                                              data-confirmar="La ocupación del <?php echo escapar($modulo['nom']); ?> acabará ahora y el módulo quedará libre.">
                                            <input type="hidden" name="ocupacion_id" value="<?php echo escapar($ocupacion['id']); ?>">
                                            <button type="submit">Liberar módulo</button>
                                        </form>
                                    <?php } else { ?>
                                        No puedes modificar el puesto, ha sido ocupado por otro personal.
                                    <?php } ?>
                                <?php } else { ?>
                                    <form class="form-ocupacion" action="../procesos/ocupar.php" method="post" novalidate>
                                        <input type="hidden" name="modulo_id" value="<?php echo escapar($modulo['id']); ?>">
                                        <label for="jugadores-<?php echo escapar($modulo['id']); ?>">Jugadores:</label>
                                        <input type="number" id="jugadores-<?php echo escapar($modulo['id']); ?>" name="num_jugadores" min="1" max="<?php echo escapar($modulo['capacitat']); ?>" required>
                                        <label for="hora-fin-<?php echo escapar($modulo['id']); ?>">Hasta:</label>
                                        <input type="time" id="hora-fin-<?php echo escapar($modulo['id']); ?>" name="hora_fin" max="<?php echo escapar($horaMaxima); ?>" value="<?php echo escapar($horaDefecto); ?>" required>
                                        <span class="error-jugadores" role="alert" aria-live="polite"></span>
                                        <button type="submit">Ocupar</button>
                                    </form>
                                <?php } ?>
                            </td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            </div>
                <p>
                    <!-- muestra las salas que quedan libres y los modulos libres  -->
                Capacidad total: <?php echo escapar($capacidadTotal); ?> puestos/mandos.
                Módulos ocupados: <?php echo escapar($modulosOcupados); ?> de <?php echo escapar(count($modulos)); ?>.
                Reservados para hoy: <?php echo escapar($modulosReservados); ?>.
                </p>
        </section>

    <?php } ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
<script src="../js/validar_ocupacion.js"></script>
</body>
</html>

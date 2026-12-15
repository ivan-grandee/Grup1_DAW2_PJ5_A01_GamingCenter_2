<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));
$tituloPagina = 'Reservas y ocupaciones';

$mensajes = array(
    'reservado' => 'La reserva se ha guardado. Cuando llegue la hora, el módulo aparecerá como ocupado.',
    'modulo' => 'Selecciona un módulo válido.',
    'fecha' => 'Indica una fecha válida.',
    'hora' => 'Indica una hora de inicio y una hora de fin válidas.',
    'pasado' => 'No se puede reservar en una fecha u hora que ya ha pasado.',
    'franja' => 'La hora de fin tiene que ser posterior a la hora de inicio.',
    'jugadores' => 'El número de jugadores tiene que ser mayor que cero y caber en el módulo.',
    'ocupado' => 'El módulo ya está ocupado o reservado en esa franja. Elige otra hora u otro módulo.',
    'cancelado' => 'La reserva se ha cancelado. El módulo queda libre en esa franja.',
    'liberado' => 'El módulo se ha liberado.',
    'permiso' => 'Solo puedes cancelar o liberar tus propias reservas y ocupaciones.',
    'finalizada' => 'Esa ocupación ya ha terminado, no se puede cancelar ni liberar.',
    'ocupacion' => 'La reserva indicada no es válida.',
    'solicitud' => 'La solicitud no es válida.'
);
$mensaje = '';
$tipoMensaje = 'status';
if (isset($_GET['ok']) && is_string($_GET['ok']) && isset($mensajes[$_GET['ok']])) {
    $mensaje = $mensajes[$_GET['ok']];
} elseif (isset($_GET['error']) && is_string($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
    $tipoMensaje = 'alert';
}

$reservaEditar = null;
$editarId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
if ($editarId && $editarId > 0) {
    $stmt = $conn->prepare('SELECT id, num_jugadors, data_inici, data_fi FROM ocupaciones WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $reservaEditar = $stmt->fetch();
}

// Módulos para el desplegable, agrupados por sala y con su capacidad (sitios operativos)
$sql = "SELECT m.id, m.nom, m.tipus, s.nom AS sala_nom, COUNT(sj.id) AS capacitat
        FROM modulos m
        INNER JOIN salas s ON s.id = m.sala_id
        LEFT JOIN modulos_sitios ms ON ms.modulo_id = m.id
        LEFT JOIN sitios_juego sj ON sj.id = ms.sitio_id AND sj.estado = 'Operativo'
        GROUP BY m.id, m.nom, m.tipus, s.nom, s.id
        ORDER BY s.id, m.id";
$modulosPorSala = array();
foreach ($conn->query($sql)->fetchAll() as $fila) {
    $modulosPorSala[$fila['sala_nom']][] = $fila;
}

$sql = "SELECT o.id, s.nom AS sala, m.nom AS modulo, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, o.personal_id, o.personal_nombre,
               CASE
                   WHEN o.data_inici > NOW() THEN 'Reservado'
                   WHEN o.data_fi > NOW() THEN 'Ocupado'
                   ELSE 'Finalizado'
               END AS estado
        FROM ocupaciones o
        INNER JOIN modulos m ON m.id = o.modulo_id
        INNER JOIN salas s ON s.id = m.sala_id
        ORDER BY o.data_inici DESC";
$stmt = $conn->query($sql);
$reservas = $stmt->fetchAll();
$esEdicion = $reservaEditar !== false && $reservaEditar !== null;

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

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar reserva' : 'Nueva reserva'; ?></h2>
        <form id="form-reserva" class="admin-form" action="../procesos/reservar.php" method="post" novalidate>
            <input type="hidden" name="accion" value="<?php echo $esEdicion ? 'actualizar' : 'crear'; ?>">
            <?php if ($esEdicion) { ?>
                <input type="hidden" name="id" value="<?php echo escapar($reservaEditar['id']); ?>">
            <?php } ?>
            <div class="form-field">
                <label for="modulo_id">Módulo</label>
                <select id="modulo_id" name="modulo_id" required>
                    <option value="">Selecciona un módulo</option>
                    <?php foreach ($modulosPorSala as $salaNombre => $modulosSala) { ?>
                        <optgroup label="<?php echo escapar($salaNombre); ?>">
                            <?php foreach ($modulosSala as $modulo) { ?>
                                <option value="<?php echo escapar($modulo['id']); ?>" data-capacidad="<?php echo escapar($modulo['capacitat']); ?>"><?php echo escapar($modulo['nom']); ?> (<?php echo escapar($modulo['tipus']); ?>, <?php echo escapar($modulo['capacitat']); ?> jugadores)</option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="num_jugadores">Jugadores</label>
                <input type="number" id="num_jugadores" name="num_jugadores" min="1" value="<?php echo $esEdicion ? escapar($reservaEditar['num_jugadors']) : ''; ?>">
            </div>
            <div class="form-field">
                <label for="fecha">Día</label>
                <input type="date" id="fecha" name="fecha" min="<?php echo escapar(date('Y-m-d')); ?>" >
            </div>
            <div class="form-field">
                <label for="hora_inicio">Desde</label>
                <input type="time" id="hora_inicio" name="hora_inicio" value="<?php echo $esEdicion ? escapar($reservaEditar['data_inici']) : ''; ?>">
            </div>
            <div class="form-field">
                <label for="hora_fin">Hasta</label>
                <input type="time" id="hora_fin" name="hora_fin" value="<?php echo $esEdicion ? escapar($reservaEditar['data_fi']) : ''; ?>">
            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir reserva'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="reservas.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
    </section>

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
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservas as $reserva) { ?>
                        <tr>
                            <td data-label="Sala"><?php echo escapar($reserva['sala']); ?></td>
                            <td data-label="Módulo"><?php echo escapar($reserva['modulo']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($reserva['tipus']); ?></td>
                            <td data-label="Jugadores"><?php echo escapar($reserva['num_jugadors']); ?></td>
                            <td data-label="Gamemaster"><?php echo escapar($reserva['personal_nombre']); ?></td>
                            <td data-label="Inicio"><?php echo escapar($reserva['data_inici']); ?></td>
                            <td data-label="Fin"><?php echo escapar($reserva['data_fi']); ?></td>
                            <td data-label="Estado"><?php echo escapar($reserva['estado']); ?></td>
                            <td class="actions" data-label="Acciones">
                                <!-- Solo el gamemaster que la creó puede cancelar su reserva o liberar su ocupación en curso -->
                                <?php $esPropia = (int) $reserva['personal_id'] === (int) $_SESSION['personal_id']; ?>
                                <?php if ($esPropia && $reserva['estado'] === 'Reservado') { ?>
                                    <form class="inline-form form-confirmar" action="../procesos/liberar.php" method="post"
                                          data-titulo="¿Cancelar la reserva?" data-boton="Sí, cancelar"
                                          data-confirmar="Se cancelará la reserva del <?php echo escapar($reserva['modulo']); ?> de la <?php echo escapar($reserva['sala']); ?> (<?php echo escapar(date('d/m H:i', strtotime($reserva['data_inici']))); ?> - <?php echo escapar(date('H:i', strtotime($reserva['data_fi']))); ?>).">
                                        <input type="hidden" name="ocupacion_id" value="<?php echo escapar($reserva['id']); ?>">
                                        <input type="hidden" name="volver" value="reservas">
                                        <button class="button-danger" type="submit">Cancelar</button>
                                    </form>
                                    <a class="button-link button-secondary" href="reservas.php?editar=<?php echo escapar($reserva['id']); ?>">Modificar</a>
                                <?php } elseif ($esPropia && $reserva['estado'] === 'Ocupado') { ?>
                                    <form class="inline-form form-confirmar" action="../procesos/liberar.php" method="post"
                                          data-titulo="¿Liberar el módulo?" data-boton="Sí, liberar"
                                          data-confirmar="La ocupación del <?php echo escapar($reserva['modulo']); ?> de la <?php echo escapar($reserva['sala']); ?> acabará ahora.">
                                        <input type="hidden" name="ocupacion_id" value="<?php echo escapar($reserva['id']); ?>">
                                        <input type="hidden" name="volver" value="reservas">
                                        <button class="button-danger" type="submit">Liberar</button>
                                    </form>
                                <?php } else { ?>
                                -
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($reservas) === 0) { ?>
                        <tr><td colspan="9">Todavía no hay reservas ni ocupaciones registradas.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
<script src="../js/validar_ocupacion.js"></script>
</body>
</html>
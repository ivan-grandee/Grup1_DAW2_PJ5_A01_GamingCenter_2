<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('mantenimiento'));

$tituloPagina = 'Mantenimiento de sitios de juego';

$tipos = obtenerTiposSitio();
$estados = array('Operativo', 'Fuera de servicio');
$mensajes = array(
    'averiado' => 'El sitio se ha marcado como averiado y se ha retirado de su módulo. No se podrá asignar a ningún módulo hasta que se repare.',
    'averiado_aviso' => 'El sitio se ha marcado como averiado y se ha retirado de su módulo. Atención: el módulo ya no tiene sitios suficientes para una ocupación o reserva; avisa a un gamemaster para que añada un sitio del inventario.',
    'reparado' => 'El sitio se ha marcado como reparado y vuelve al inventario sin asignar: un gamemaster lo puede añadir a cualquier módulo que lo necesite.',
    'mismo_estado' => 'El sitio ya estaba en ese estado.',
    'base_datos' => 'No se han podido guardar los cambios. Inténtalo de nuevo.',
    'datos' => 'La solicitud no es válida.',
    'no_encontrado' => 'No se ha encontrado el sitio indicado.',
    'solicitud' => 'La solicitud no es válida.'
);
$mensaje = '';
$tipoMensaje = 'status';
if (isset($_GET['ok']) && is_string($_GET['ok']) && isset($mensajes[$_GET['ok']])) {
    $mensaje = $mensajes[$_GET['ok']];
    if ($_GET['ok'] === 'averiado_aviso') {
        $tipoMensaje = 'alert';
    }
} elseif (isset($_GET['error']) && is_string($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
    $tipoMensaje = 'alert';
}

$salas = $conn->query('SELECT id, nom FROM salas ORDER BY id')->fetchAll();

// Resumen: cuántos sitios hay en cada estado
$resumen = array('Operativo' => 0, 'Fuera de servicio' => 0);
foreach ($conn->query('SELECT estado, COUNT(*) AS total FROM sitios_juego GROUP BY estado')->fetchAll() as $fila) {
    $resumen[$fila['estado']] = (int) $fila['total'];
}

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND
$filtroNombre = isset($_GET['f_nombre']) && is_string($_GET['f_nombre']) ? trim($_GET['f_nombre']) : '';
$filtroTipo = isset($_GET['f_tipo']) && is_string($_GET['f_tipo']) && in_array($_GET['f_tipo'], $tipos, true) ? $_GET['f_tipo'] : '';
$filtroEstado = isset($_GET['f_estado']) && is_string($_GET['f_estado']) && in_array($_GET['f_estado'], $estados, true) ? $_GET['f_estado'] : '';
$filtroSala = filter_var($_GET['f_sala'] ?? null, FILTER_VALIDATE_INT);
$filtroSala = $filtroSala && $filtroSala > 0 ? $filtroSala : '';

$condiciones = array();
$parametros = array();
if ($filtroNombre !== '') {
    $condiciones[] = 'sj.nom LIKE :nombre';
    $parametros[':nombre'] = '%' . $filtroNombre . '%';
}
if ($filtroTipo !== '') {
    $condiciones[] = 'sj.tipus = :tipo';
    $parametros[':tipo'] = $filtroTipo;
}
if ($filtroEstado !== '') {
    $condiciones[] = 'sj.estado = :estado';
    $parametros[':estado'] = $filtroEstado;
}
if ($filtroSala !== '') {
    $condiciones[] = 's.id = :sala_id';
    $parametros[':sala_id'] = $filtroSala;
}

// LEFT JOIN: así salen también los sitios que no están en ningún módulo
$sql = 'SELECT sj.id, sj.nom, sj.tipus, sj.estado, m.nom AS modulo_nom, s.nom AS sala_nom
        FROM sitios_juego sj
        LEFT JOIN modulos_sitios ms ON ms.sitio_id = sj.id
        LEFT JOIN modulos m ON m.id = ms.modulo_id
        LEFT JOIN salas s ON s.id = m.sala_id';
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
// Primero los averiados, que son los que más interesan a mantenimiento
$sql .= " ORDER BY sj.estado = 'Operativo', sj.id";

$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$sitios = $stmt->fetchAll();
$hayFiltros = count($condiciones) > 0;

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

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <section class="admin-section">
        <h2>Sitios de juego</h2>
        <p>
            Marca como averiado un sitio que no funciona para sacarlo de producción (se retira de su módulo), y como reparado cuando vuelva a funcionar (vuelve al inventario libre).
            Ahora mismo hay <strong><?php echo escapar($resumen['Operativo']); ?></strong> sitios operativos
            y <strong><?php echo escapar($resumen['Fuera de servicio']); ?></strong> fuera de servicio.
        </p>

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="mantenimiento.php" method="get">
            <div class="form-field">
                <label for="f_nombre">Nombre</label>
                <input type="text" id="f_nombre" name="f_nombre" value="<?php echo escapar($filtroNombre); ?>">
            </div>
            <div class="form-field">
                <label for="f_tipo">Tipo</label>
                <select id="f_tipo" name="f_tipo">
                    <option value="">Todos</option>
                    <?php foreach ($tipos as $tipo) { ?>
                        <option value="<?php echo escapar($tipo); ?>" <?php echo $filtroTipo === $tipo ? 'selected' : ''; ?>><?php echo escapar($tipo); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="f_estado">Estado</label>
                <select id="f_estado" name="f_estado">
                    <option value="">Todos</option>
                    <?php foreach ($estados as $estado) { ?>
                        <option value="<?php echo escapar($estado); ?>" <?php echo $filtroEstado === $estado ? 'selected' : ''; ?>><?php echo escapar($estado); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="f_sala">Sala</label>
                <select id="f_sala" name="f_sala">
                    <option value="">Todas</option>
                    <?php foreach ($salas as $sala) { ?>
                        <option value="<?php echo escapar($sala['id']); ?>" <?php echo $filtroSala === (int) $sala['id'] ? 'selected' : ''; ?>><?php echo escapar($sala['nom']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit">Filtrar</button>
                <a class="button-link button-secondary" href="mantenimiento.php">Limpiar filtros</a>
            </div>
        </form>

        <p><?php echo count($sitios); ?> sitios de juego<?php echo $hayFiltros ? ' con los filtros aplicados' : ''; ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Sala</th>
                        <th>Módulo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sitios as $sitio) { ?>
                        <?php $esOperativo = $sitio['estado'] === 'Operativo'; ?>
                        <tr>
                            <td data-label="Nombre"><?php echo escapar($sitio['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($sitio['tipus']); ?></td>
                            <td data-label="Estado">
                                <span class="estado <?php echo $esOperativo ? 'estado-libre' : 'estado-ocupado'; ?>"><?php echo escapar($sitio['estado']); ?></span>
                            </td>
                            <td data-label="Sala"><?php echo $sitio['sala_nom'] !== null ? escapar($sitio['sala_nom']) : '-'; ?></td>
                            <td data-label="Módulo"><?php echo $sitio['modulo_nom'] !== null ? escapar($sitio['modulo_nom']) : 'Sin asignar'; ?></td>
                            <td data-label="Acción" class="actions">
                                <?php if ($esOperativo) { ?>
                                    <form class="inline-form form-confirmar" action="../procesos/proc_sitio.php" method="post"
                                          data-titulo="¿Marcar como averiado?" data-boton="Sí, está averiado"
                                          data-confirmar="<?php echo escapar($sitio['nom']); ?> saldrá de producción<?php echo $sitio['modulo_nom'] !== null ? ' y se retirará del ' . escapar($sitio['modulo_nom']) . ' de la ' . escapar($sitio['sala_nom']) : ''; ?>.">
                                        <input type="hidden" name="accion" value="averiar">
                                        <input type="hidden" name="id" value="<?php echo escapar($sitio['id']); ?>">
                                        <button class="button-danger" type="submit">Marcar averiado</button>
                                    </form>
                                <?php } else { ?>
                                    <form class="inline-form form-confirmar" action="../procesos/proc_sitio.php" method="post"
                                          data-titulo="¿Marcar como reparado?" data-boton="Sí, está reparado" data-color="#27785f"
                                          data-confirmar="<?php echo escapar($sitio['nom']); ?> volverá a estar operativo en el inventario sin asignar, listo para añadirlo a cualquier módulo.">
                                        <input type="hidden" name="accion" value="reparar">
                                        <input type="hidden" name="id" value="<?php echo escapar($sitio['id']); ?>">
                                        <button type="submit">Marcar reparado</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($sitios) === 0) { ?>
                        <tr><td colspan="6">No hay sitios que cumplan los filtros.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
</body>
</html>

<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

// El admin gestiona el inventario entero; el gamemaster solo añade y quita sitios de los módulos
requerirRol(array('admin', 'gamemaster'));
$esAdmin = $_SESSION['rol'] === 'admin';
$tituloPagina = 'Inventario de sitios de juego';

$tipos = obtenerTiposSitio();
$estados = array('Operativo', 'Fuera de servicio');
$mensajes = array(
    'creado' => 'El sitio de juego se ha añadido al inventario.',
    'actualizado' => 'Los datos del sitio de juego se han actualizado.',
    'eliminado' => 'El sitio de juego se ha eliminado del inventario.',
    'datos' => 'Revisa los datos del sitio de juego.',
    'nombre' => 'El nombre es obligatorio: hasta 50 letras, números o guiones (ej. PC-41).',
    'tipo' => 'Selecciona un tipo de sitio válido.',
    'modulo' => 'El módulo seleccionado no existe.',
    'duplicado' => 'Ya existe un sitio de juego con ese nombre.',
    'averiado' => 'Este sitio está fuera de servicio: no se puede asignar a un módulo hasta que lo reparen.',
    'capacidad' => 'No se puede sacar del módulo: se quedaría sin sitio para una ocupación en curso o una reserva.',
    'asignado' => 'El sitio de juego se ha añadido al módulo.',
    'quitado' => 'El sitio de juego ha vuelto al inventario sin asignar.',
    'ya_asignado' => 'Ese sitio ya está en un módulo: primero hay que quitarlo.',
    'sin_asignar' => 'Ese sitio no está en ningún módulo.',
    'no_encontrado' => 'No se ha encontrado el sitio indicado.',
    'solicitud' => 'La solicitud no es válida.',
    'base_datos' => 'No se han podido guardar los cambios. Inténtalo de nuevo.'
);
$mensaje = '';
$tipoMensaje = 'status';
if (isset($_GET['ok']) && is_string($_GET['ok']) && isset($mensajes[$_GET['ok']])) {
    $mensaje = $mensajes[$_GET['ok']];
} elseif (isset($_GET['error']) && is_string($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
    $tipoMensaje = 'alert';
}

$salas = $conn->query('SELECT id, nom FROM salas ORDER BY id')->fetchAll();

// Módulos para el desplegable, agrupados por sala
$modulosPorSala = array();
$filas = $conn->query('SELECT m.id, m.nom, s.nom AS sala_nom FROM modulos m INNER JOIN salas s ON s.id = m.sala_id ORDER BY s.id, m.id')->fetchAll();
foreach ($filas as $fila) {
    $modulosPorSala[$fila['sala_nom']][] = $fila;
}

$sitioEditar = null;
$editarId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
if ($esAdmin && $editarId && $editarId > 0) {
    $stmt = $conn->prepare('SELECT sj.id, sj.nom, sj.tipus, sj.estado, ms.modulo_id
                            FROM sitios_juego sj
                            LEFT JOIN modulos_sitios ms ON ms.sitio_id = sj.id
                            WHERE sj.id = :id');
    $stmt->execute(array(':id' => $editarId));
    $sitioEditar = $stmt->fetch();
}
$esEdicion = $sitioEditar !== false && $sitioEditar !== null;
$moduloFormulario = $esEdicion && $sitioEditar['modulo_id'] !== null ? (int) $sitioEditar['modulo_id'] : 0;

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND
$filtroNombre = isset($_GET['f_nombre']) && is_string($_GET['f_nombre']) ? trim($_GET['f_nombre']) : '';
$filtroTipo = isset($_GET['f_tipo']) && is_string($_GET['f_tipo']) && in_array($_GET['f_tipo'], $tipos, true) ? $_GET['f_tipo'] : '';
$filtroEstado = isset($_GET['f_estado']) && is_string($_GET['f_estado']) && in_array($_GET['f_estado'], $estados, true) ? $_GET['f_estado'] : '';
$filtroAsignacion = isset($_GET['f_asignacion']) && in_array($_GET['f_asignacion'], array('con', 'sin'), true) ? $_GET['f_asignacion'] : '';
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
if ($filtroAsignacion === 'con') {
    $condiciones[] = 'ms.modulo_id IS NOT NULL';
} elseif ($filtroAsignacion === 'sin') {
    // Sin asignar: no aparece en modulos_sitios (está libre en el inventario)
    $condiciones[] = 'ms.modulo_id IS NULL';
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
$sql .= ' ORDER BY sj.id';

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
    <title>Sitios de juego | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if ($esAdmin && isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado el sitio que quieres modificar.</p>
    <?php } ?>

    <?php if ($esAdmin) { ?>
    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar sitio de juego' : 'Añadir sitio de juego'; ?></h2>
        <form id="form-sitio" class="admin-form" action="../procesos/proc_sitio.php" method="post" novalidate>
            <input type="hidden" name="accion" value="<?php echo $esEdicion ? 'actualizar' : 'crear'; ?>">
            <?php if ($esEdicion) { ?>
                <input type="hidden" name="id" value="<?php echo escapar($sitioEditar['id']); ?>">
            <?php } ?>
            <div class="form-field">
                <label for="nom">Nombre</label>
                <input type="text" id="nom" name="nom" maxlength="50" placeholder="Ej. PC-46" value="<?php echo $esEdicion ? escapar($sitioEditar['nom']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="tipus">Tipo</label>
                <select id="tipus" name="tipus" required>
                    <option value="">Selecciona un tipo</option>
                    <?php foreach ($tipos as $tipo) { ?>
                        <option value="<?php echo escapar($tipo); ?>" <?php echo $esEdicion && $sitioEditar['tipus'] === $tipo ? 'selected' : ''; ?>><?php echo escapar($tipo); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="modulo_id">Módulo</label>
                <select id="modulo_id" name="modulo_id">
                    <option value="">Sin asignar (inventario)</option>
                    <?php foreach ($modulosPorSala as $salaNombre => $modulosSala) { ?>
                        <optgroup label="<?php echo escapar($salaNombre); ?>">
                            <?php foreach ($modulosSala as $modulo) { ?>
                                <option value="<?php echo escapar($modulo['id']); ?>" <?php echo $moduloFormulario === (int) $modulo['id'] ? 'selected' : ''; ?>><?php echo escapar($modulo['nom']); ?></option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir sitio'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="sitios.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
        <?php if ($esEdicion) { ?>
            <p>Estado actual: <strong><?php echo escapar($sitioEditar['estado']); ?></strong> (lo cambia el personal de mantenimiento).</p>
        <?php } ?>
    </section>
    <?php } ?>

    <section class="admin-section">
        <h2>Inventario</h2>
        <?php if (!$esAdmin) { ?>
            <p>Añade a los módulos los sitios libres del inventario o devuelve al inventario los que sobren. Filtra por "Sin asignar" para ver los disponibles.</p>
        <?php } ?>

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="sitios.php" method="get">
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
                <label for="f_asignacion">Asignación</label>
                <select id="f_asignacion" name="f_asignacion">
                    <option value="">Todos</option>
                    <option value="con" <?php echo $filtroAsignacion === 'con' ? 'selected' : ''; ?>>Asignados a un módulo</option>
                    <option value="sin" <?php echo $filtroAsignacion === 'sin' ? 'selected' : ''; ?>>Sin asignar</option>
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
                <a class="button-link button-secondary" href="sitios.php">Limpiar filtros</a>
            </div>
        </form>

        <p><?php echo count($sitios); ?> sitios de juego<?php echo $hayFiltros ? ' con los filtros aplicados' : ' en el inventario'; ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Sala</th>
                        <th>Módulo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sitios as $sitio) { ?>
                        <tr>
                            <td data-label="Nombre"><?php echo escapar($sitio['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($sitio['tipus']); ?></td>
                            <td data-label="Estado"><?php echo escapar($sitio['estado']); ?></td>
                            <td data-label="Sala"><?php echo $sitio['sala_nom'] !== null ? escapar($sitio['sala_nom']) : '-'; ?></td>
                            <td data-label="Módulo"><?php echo $sitio['modulo_nom'] !== null ? escapar($sitio['modulo_nom']) : 'Sin asignar'; ?></td>
                            <td data-label="Acciones" class="actions">
                                <?php if ($esAdmin) { ?>
                                    <a class="button-link button-secondary" href="sitios.php?editar=<?php echo escapar($sitio['id']); ?>">Modificar</a>
                                    <form class="inline-form form-confirmar" action="../procesos/proc_sitio.php" method="post"
                                          data-confirmar="Se eliminará <?php echo escapar($sitio['nom']); ?> del inventario.">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?php echo escapar($sitio['id']); ?>">
                                        <button class="button-danger" type="submit">Eliminar</button>
                                    </form>
                                <?php } elseif ($sitio['modulo_nom'] !== null) { ?>
                                    <!-- Está en un módulo: el gamemaster lo puede devolver al inventario -->
                                    <form class="inline-form form-confirmar" action="../procesos/proc_sitio.php" method="post"
                                          data-titulo="¿Quitar del módulo?" data-boton="Sí, quitar"
                                          data-confirmar="<?php echo escapar($sitio['nom']); ?> saldrá del <?php echo escapar($sitio['modulo_nom']); ?> de la <?php echo escapar($sitio['sala_nom']); ?> y volverá al inventario sin asignar.">
                                        <input type="hidden" name="accion" value="quitar">
                                        <input type="hidden" name="id" value="<?php echo escapar($sitio['id']); ?>">
                                        <button class="button-danger" type="submit">Quitar del módulo</button>
                                    </form>
                                <?php } elseif ($sitio['estado'] === 'Operativo') { ?>
                                    <!-- Libre y operativo: el gamemaster lo puede añadir a un módulo -->
                                    <form class="inline-form form-asignar" action="../procesos/proc_sitio.php" method="post" novalidate>
                                        <input type="hidden" name="accion" value="asignar">
                                        <input type="hidden" name="id" value="<?php echo escapar($sitio['id']); ?>">
                                        <select name="modulo_id" aria-label="Módulo para <?php echo escapar($sitio['nom']); ?>" required>
                                            <option value="">Elige módulo</option>
                                            <?php foreach ($modulosPorSala as $salaNombre => $modulosSala) { ?>
                                                <optgroup label="<?php echo escapar($salaNombre); ?>">
                                                    <?php foreach ($modulosSala as $modulo) { ?>
                                                        <option value="<?php echo escapar($modulo['id']); ?>"><?php echo escapar($modulo['nom']); ?></option>
                                                    <?php } ?>
                                                </optgroup>
                                            <?php } ?>
                                        </select>
                                        <button type="submit">Añadir</button>
                                    </form>
                                <?php } else { ?>
                                    Fuera de servicio
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($sitios) === 0) { ?>
                        <tr><td colspan="6"><?php echo $hayFiltros ? 'No hay sitios que cumplan los filtros.' : 'Todavía no hay sitios en el inventario.'; ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
<script src="../js/validar_recursos.js"></script>
</body>
</html>

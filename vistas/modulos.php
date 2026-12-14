<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));
$tituloPagina = 'Gestión de módulos';

$tipos = obtenerTiposModulo();
$mensajes = array(
    'creado' => 'El módulo se ha añadido. Ahora puedes asignarle sitios de juego desde "Sitios de juego".',
    'actualizado' => 'Los datos del módulo se han actualizado.',
    'eliminado' => 'El módulo se ha eliminado. Sus sitios de juego han vuelto al inventario sin asignar.',
    'datos' => 'Revisa los datos del módulo.',
    'sala' => 'Selecciona una sala válida.',
    'nombre' => 'El nombre es obligatorio y no puede tener más de 40 caracteres.',
    'tipo' => 'Selecciona un tipo de módulo válido.',
    'duplicado' => 'Ya existe un módulo con ese nombre en esa sala.',
    'con_ocupaciones' => 'No se puede eliminar: el módulo tiene ocupaciones en el histórico o pendientes.',
    'no_encontrado' => 'No se ha encontrado el módulo indicado.',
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

// Salas para el formulario y para el filtro
$salas = $conn->query('SELECT id, nom FROM salas ORDER BY id')->fetchAll();

$moduloEditar = null;
$editarId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
if ($editarId && $editarId > 0) {
    $stmt = $conn->prepare('SELECT id, sala_id, nom, tipus FROM modulos WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $moduloEditar = $stmt->fetch();
}
$esEdicion = $moduloEditar !== false && $moduloEditar !== null;

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND
$filtroSala = filter_var($_GET['f_sala'] ?? null, FILTER_VALIDATE_INT);
$filtroSala = $filtroSala && $filtroSala > 0 ? $filtroSala : '';
$filtroTipo = isset($_GET['f_tipo']) && is_string($_GET['f_tipo']) && in_array($_GET['f_tipo'], $tipos, true) ? $_GET['f_tipo'] : '';
$filtroNombre = isset($_GET['f_nombre']) && is_string($_GET['f_nombre']) ? trim($_GET['f_nombre']) : '';

$condiciones = array();
$parametros = array();
if ($filtroSala !== '') {
    $condiciones[] = 'm.sala_id = :sala_id';
    $parametros[':sala_id'] = $filtroSala;
}
if ($filtroTipo !== '') {
    $condiciones[] = 'm.tipus = :tipo';
    $parametros[':tipo'] = $filtroTipo;
}
if ($filtroNombre !== '') {
    $condiciones[] = 'm.nom LIKE :nombre';
    $parametros[':nombre'] = '%' . $filtroNombre . '%';
}

// La capacidad cuenta solo los sitios operativos. GROUP_CONCAT junta los nombres de sus sitios.
$sql = "SELECT m.id, m.nom, m.tipus, s.nom AS sala_nom,
               COUNT(CASE WHEN sj.estado = 'Operativo' THEN 1 END) AS capacidad,
               GROUP_CONCAT(sj.nom ORDER BY sj.nom SEPARATOR ', ') AS sitios
        FROM modulos m
        INNER JOIN salas s ON s.id = m.sala_id
        LEFT JOIN modulos_sitios ms ON ms.modulo_id = m.id
        LEFT JOIN sitios_juego sj ON sj.id = ms.sitio_id";
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' GROUP BY m.id, m.nom, m.tipus, s.nom, s.id ORDER BY s.id, m.id';

$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$modulos = $stmt->fetchAll();
$hayFiltros = count($condiciones) > 0;

// Sala marcada por defecto en el formulario: la del módulo editado o la del filtro
$salaFormulario = $esEdicion ? (int) $moduloEditar['sala_id'] : ($filtroSala !== '' ? $filtroSala : 0);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulos | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if (isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado el módulo que quieres modificar.</p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar módulo' : 'Añadir módulo'; ?></h2>
        <form id="form-modulo" class="admin-form" action="../procesos/proc_modulo.php" method="post" novalidate>
            <input type="hidden" name="accion" value="<?php echo $esEdicion ? 'actualizar' : 'crear'; ?>">
            <?php if ($esEdicion) { ?>
                <input type="hidden" name="id" value="<?php echo escapar($moduloEditar['id']); ?>">
            <?php } ?>
            <div class="form-field">
                <label for="sala_id">Sala</label>
                <select id="sala_id" name="sala_id" required>
                    <option value="">Selecciona una sala</option>
                    <?php foreach ($salas as $sala) { ?>
                        <option value="<?php echo escapar($sala['id']); ?>" <?php echo $salaFormulario === (int) $sala['id'] ? 'selected' : ''; ?>><?php echo escapar($sala['nom']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="nom">Nombre</label>
                <input type="text" id="nom" name="nom" maxlength="40" placeholder="Ej. Dúo 3" value="<?php echo $esEdicion ? escapar($moduloEditar['nom']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="tipus">Tipo</label>
                <select id="tipus" name="tipus" required>
                    <option value="">Selecciona un tipo</option>
                    <?php foreach ($tipos as $tipo) { ?>
                        <option value="<?php echo escapar($tipo); ?>" <?php echo $esEdicion && $moduloEditar['tipus'] === $tipo ? 'selected' : ''; ?>><?php echo escapar($tipo); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir módulo'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="modulos.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
    </section>

    <section class="admin-section">
        <h2>Módulos registrados</h2>

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="modulos.php" method="get">
            <div class="form-field">
                <label for="f_sala">Sala</label>
                <select id="f_sala" name="f_sala">
                    <option value="">Todas</option>
                    <?php foreach ($salas as $sala) { ?>
                        <option value="<?php echo escapar($sala['id']); ?>" <?php echo $filtroSala === (int) $sala['id'] ? 'selected' : ''; ?>><?php echo escapar($sala['nom']); ?></option>
                    <?php } ?>
                </select>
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
                <label for="f_nombre">Nombre</label>
                <input type="text" id="f_nombre" name="f_nombre" value="<?php echo escapar($filtroNombre); ?>">
            </div>
            <div class="form-actions">
                <button type="submit">Filtrar</button>
                <a class="button-link button-secondary" href="modulos.php">Limpiar filtros</a>
            </div>
        </form>

        <p><?php echo count($modulos); ?> módulos<?php echo $hayFiltros ? ' con los filtros aplicados' : ''; ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Sala</th>
                        <th>Módulo</th>
                        <th>Tipo</th>
                        <th>Capacidad</th>
                        <th>Sitios asignados</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modulos as $modulo) { ?>
                        <tr>
                            <td data-label="Sala"><?php echo escapar($modulo['sala_nom']); ?></td>
                            <td data-label="Módulo"><?php echo escapar($modulo['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($modulo['tipus']); ?></td>
                            <td data-label="Capacidad"><?php echo escapar($modulo['capacidad']); ?></td>
                            <td data-label="Sitios asignados"><?php echo $modulo['sitios'] !== null ? escapar($modulo['sitios']) : 'Ninguno'; ?></td>
                            <td data-label="Acciones" class="actions">
                                <a class="button-link button-secondary" href="modulos.php?editar=<?php echo escapar($modulo['id']); ?>">Modificar</a>
                                <form class="inline-form form-confirmar" action="../procesos/proc_modulo.php" method="post"
                                      data-confirmar="Se eliminará el módulo <?php echo escapar($modulo['nom']); ?> de la <?php echo escapar($modulo['sala_nom']); ?>. Sus sitios de juego volverán al inventario sin asignar.">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?php echo escapar($modulo['id']); ?>">
                                    <button class="button-danger" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($modulos) === 0) { ?>
                        <tr><td colspan="6"><?php echo $hayFiltros ? 'No hay módulos que cumplan los filtros.' : 'Todavía no hay módulos registrados.'; ?></td></tr>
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

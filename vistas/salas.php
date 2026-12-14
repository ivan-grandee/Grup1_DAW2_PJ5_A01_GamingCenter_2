<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));
$tituloPagina = 'Gestión de salas';

$tipos = obtenerTiposSala();
$mensajes = array(
    'creada' => 'La sala se ha añadido.',
    'actualizada' => 'Los datos de la sala se han actualizado.',
    'eliminada' => 'La sala se ha eliminado.',
    'datos' => 'Revisa el nombre y el tipo de sala.',
    'nombre' => 'El nombre es obligatorio y no puede tener más de 30 caracteres.',
    'tipo' => 'Selecciona un tipo de sala válido.',
    'duplicada' => 'Ya existe una sala con ese nombre.',
    'imagen' => 'No se ha podido subir la imagen. Inténtalo de nuevo.',
    'imagen_tamano' => 'La imagen no puede pesar más de 2 MB.',
    'imagen_tipo' => 'El archivo tiene que ser una imagen JPG, PNG, WEBP o GIF.',
    'no_encontrada' => 'No se ha encontrado la sala indicada.',
    'con_modulos' => 'No se puede eliminar una sala que todavía tiene módulos asociados.',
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

$salaEditar = null;
$editarId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
if ($editarId && $editarId > 0) {
    $stmt = $conn->prepare('SELECT id, nom, foto_sala_ruta, tipus FROM salas WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $salaEditar = $stmt->fetch();
}
$esEdicion = $salaEditar !== false && $salaEditar !== null;

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND
$filtroNombre = isset($_GET['f_nombre']) && is_string($_GET['f_nombre']) ? trim($_GET['f_nombre']) : '';
$filtroTipo = isset($_GET['f_tipo']) && is_string($_GET['f_tipo']) && in_array($_GET['f_tipo'], $tipos, true) ? $_GET['f_tipo'] : '';
$filtroImagen = isset($_GET['f_imagen']) && in_array($_GET['f_imagen'], array('con', 'sin'), true) ? $_GET['f_imagen'] : '';

$condiciones = array();
$parametros = array();

if ($filtroNombre !== '') {
    $condiciones[] = 's.nom LIKE :nombre';
    $parametros[':nombre'] = '%' . $filtroNombre . '%';
}
if ($filtroTipo !== '') {
    $condiciones[] = 's.tipus = :tipo';
    $parametros[':tipo'] = $filtroTipo;
}
if ($filtroImagen === 'con') {
    $condiciones[] = 's.foto_sala_ruta IS NOT NULL';
} elseif ($filtroImagen === 'sin') {
    $condiciones[] = 's.foto_sala_ruta IS NULL';
}

$sql = 'SELECT s.id, s.nom, s.foto_sala_ruta, s.tipus, COUNT(m.id) AS modulos
        FROM salas s
        LEFT JOIN modulos m ON m.sala_id = s.id';
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' GROUP BY s.id, s.nom, s.foto_sala_ruta, s.tipus ORDER BY s.id';

$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$salas = $stmt->fetchAll();
$hayFiltros = count($condiciones) > 0;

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
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if (isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado la sala que quieres modificar.</p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar sala' : 'Añadir sala'; ?></h2>
        <!-- enctype multipart/form-data: necesario para que el navegador envíe el archivo de la imagen -->
        <!-- novalidate: valida js/validar_recursos.js con SweetAlert -->
        <form id="form-sala" class="admin-form" action="../procesos/proc_sala.php" method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="accion" value="<?php echo $esEdicion ? 'actualizar' : 'crear'; ?>">
            <?php if ($esEdicion) { ?>
                <input type="hidden" name="id" value="<?php echo escapar($salaEditar['id']); ?>">
            <?php } ?>
            <div class="form-field">
                <label for="nom">Nombre</label>
                <input type="text" id="nom" name="nom" maxlength="30" value="<?php echo $esEdicion ? escapar($salaEditar['nom']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="tipus">Tipo de sala</label>
                <select id="tipus" name="tipus" required>
                    <option value="">Selecciona un tipo</option>
                    <?php foreach ($tipos as $tipo) { ?>
                        <option value="<?php echo escapar($tipo); ?>" <?php echo $esEdicion && $salaEditar['tipus'] === $tipo ? 'selected' : ''; ?>>
                            <?php echo escapar($tipo); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="foto"><?php echo $esEdicion ? 'Cambiar imagen (opcional)' : 'Imagen (opcional)'; ?></label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir sala'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="salas.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
        <?php if ($esEdicion) { ?>
            <!-- Imagen actual de la sala que se está editando -->
            <div class="foto-actual">
                <p>Imagen actual:</p>
                <?php if ($salaEditar['foto_sala_ruta'] !== null) { ?>
                    <img src="../<?php echo escapar($salaEditar['foto_sala_ruta']); ?>" alt="Imagen actual de <?php echo escapar($salaEditar['nom']); ?>">
                    <p class="ruta-imagen"><?php echo escapar($salaEditar['foto_sala_ruta']); ?></p>
                <?php } else { ?>
                    <p>Esta sala todavía no tiene imagen.</p>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <section class="admin-section">
        <h2>Salas registradas</h2>

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="salas.php" method="get">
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
                <label for="f_imagen">Imagen</label>
                <select id="f_imagen" name="f_imagen">
                    <option value="">Todas</option>
                    <option value="con" <?php echo $filtroImagen === 'con' ? 'selected' : ''; ?>>Con imagen</option>
                    <option value="sin" <?php echo $filtroImagen === 'sin' ? 'selected' : ''; ?>>Sin imagen</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit">Filtrar</button>
                <a class="button-link button-secondary" href="salas.php">Limpiar filtros</a>
            </div>
        </form>

        <p><?php echo count($salas); ?> salas<?php echo $hayFiltros ? ' con los filtros aplicados' : ' en el Gaming Center'; ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Imagen</th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Módulos</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salas as $sala) { ?>
                        <tr>
                            <td data-label="Imagen">
                                <?php if ($sala['foto_sala_ruta'] !== null) { ?>
                                    <img class="miniatura-sala" src="../<?php echo escapar($sala['foto_sala_ruta']); ?>" alt="Imagen de <?php echo escapar($sala['nom']); ?>">
                                <?php } else { ?>
                                    Sin imagen
                                <?php } ?>
                            </td>
                            <td data-label="Nombre"><?php echo escapar($sala['nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($sala['tipus']); ?></td>
                            <td data-label="Módulos"><?php echo escapar($sala['modulos']); ?></td>
                            <td data-label="Acciones" class="actions">
                                <a class="button-link button-secondary" href="salas.php?editar=<?php echo escapar($sala['id']); ?>">Modificar</a>
                                <!-- form-confirmar: js/confirmaciones.js pide confirmación con SweetAlert antes de eliminar -->
                                <form class="inline-form form-confirmar" action="../procesos/proc_sala.php" method="post"
                                      data-confirmar="Se eliminará la <?php echo escapar($sala['nom']); ?> y su imagen. Las salas con módulos no se pueden eliminar.">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?php echo escapar($sala['id']); ?>">
                                    <button class="button-danger" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($salas) === 0) { ?>
                        <tr><td colspan="5"><?php echo $hayFiltros ? 'No hay salas que cumplan los filtros.' : 'Todavía no hay salas registradas.'; ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<!-- SweetAlert2 desde el CDN, las confirmaciones y la validación de recursos -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
<script src="../js/validar_recursos.js"></script>
</body>
</html>

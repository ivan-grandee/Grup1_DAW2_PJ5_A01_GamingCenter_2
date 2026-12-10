<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

$tipos = array('PC Standard', 'Simuladors/Consoles', 'VIP');
$mensajes = array(
    'creada' => 'La sala se ha añadido.',
    'actualizada' => 'Los datos de la sala se han actualizado.',
    'eliminada' => 'La sala se ha eliminado.',
    'datos' => 'Revisa el nombre y el tipo de sala.',
    'no_encontrada' => 'No se ha encontrado la sala indicada.',
    'con_modulos' => 'No se puede eliminar una sala que todavía tiene módulos asociados.',
    'sesion' => 'La sesión del formulario ha caducado. Vuelve a intentarlo.',
    'solicitud' => 'La solicitud no es válida.',
    'base_datos' => 'No se han podido guardar los cambios. Comprueba que el nombre no esté repetido e inténtalo de nuevo.'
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
    $stmt = $conn->prepare('SELECT id, nom, tipus FROM sales WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $salaEditar = $stmt->fetch();
}

$stmt = $conn->query(
    'SELECT s.id, s.nom, s.tipus, COUNT(m.id) AS modulos
     FROM sales s
     LEFT JOIN moduls m ON m.sala_id = s.id
     GROUP BY s.id, s.nom, s.tipus
     ORDER BY s.id'
);
$salas = $stmt->fetchAll();
$tokenCsrf = obtenerTokenCsrf();
$esEdicion = $salaEditar !== false && $salaEditar !== null;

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
    <header>
        <h1>Gestión de salas</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="bienvenida.php">Inicio</a>
            <a href="reservas.php">Reservas</a>
            <a href="personal.php">Personal</a>
            <a href="historico.php">Histórico</a>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if (isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado la sala que quieres modificar.</p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar sala' : 'Añadir sala'; ?></h2>
        <form class="admin-form" action="../procesos/proc_sala.php" method="post">
            <input type="hidden" name="token_csrf" value="<?php echo escapar($tokenCsrf); ?>">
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
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir sala'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="salas.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
    </section>

    <section class="admin-section">
        <h2>Salas registradas</h2>
        <p><?php echo count($salas); ?> salas en el Gaming Center</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Módulos</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salas as $sala) { ?>
                        <tr>
                            <td><?php echo escapar($sala['nom']); ?></td>
                            <td><?php echo escapar($sala['tipus']); ?></td>
                            <td><?php echo escapar($sala['modulos']); ?></td>
                            <td class="actions">
                                <a class="button-link button-secondary" href="salas.php?editar=<?php echo escapar($sala['id']); ?>">Modificar</a>
                                <form class="inline-form" action="../procesos/proc_sala.php" method="post" onsubmit="return confirm('¿Eliminar esta sala? Las salas con módulos asociados no se pueden eliminar.');">
                                    <input type="hidden" name="token_csrf" value="<?php echo escapar($tokenCsrf); ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?php echo escapar($sala['id']); ?>">
                                    <button class="button-danger" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($salas) === 0) { ?>
                        <tr><td colspan="4">Todavía no hay salas registradas.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</body>
</html>
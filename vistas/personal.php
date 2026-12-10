<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

$roles = array(
    'personal' => 'personal',
    'gerente' => 'Gerente',
    'personal de mantenimiento' => 'Personal de mantenimiento'
);
$mensajes = array(
    'creado' => 'El miembro del personal se ha añadido.',
    'actualizado' => 'Los datos del miembro se han actualizado.',
    'eliminado' => 'El miembro del personal se ha eliminado.',
    'datos' => 'Revisa el nombre, los apellidos y el rol seleccionados.',
    'no_encontrado' => 'No se ha encontrado el miembro indicado.',
    'sesion' => 'La sesión del formulario ha caducado. Vuelve a intentarlo.',
    'solicitud' => 'La solicitud no es válida.',
    'base_datos' => 'No se han podido guardar los cambios. Comprueba los datos e inténtalo de nuevo.'
);
$mensaje = '';
$tipoMensaje = 'status';
if (isset($_GET['ok']) && is_string($_GET['ok']) && isset($mensajes[$_GET['ok']])) {
    $mensaje = $mensajes[$_GET['ok']];
} elseif (isset($_GET['error']) && is_string($_GET['error']) && isset($mensajes[$_GET['error']])) {
    $mensaje = $mensajes[$_GET['error']];
    $tipoMensaje = 'alert';
}

$personaEditar = null;
$editarId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
if ($editarId && $editarId > 0) {
    $stmt = $conn->prepare('SELECT id, nom, cognom, rol FROM personal WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $personaEditar = $stmt->fetch();
}

$stmt = $conn->query('SELECT id, nom, cognom, rol FROM personal ORDER BY id');
$personal = $stmt->fetchAll();
$tokenCsrf = obtenerTokenCsrf();
$esEdicion = $personaEditar !== false && $personaEditar !== null;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <header>
        <h1>Gestión de personal</h1>
        <p>Sesión: <?php echo escapar($_SESSION['nombre']); ?> (<?php echo escapar($_SESSION['username']); ?>)</p>
        <nav>
            <a href="bienvenida.php">Inicio</a>
            <a href="reservas.php">Reservas</a>
            <a href="salas.php">Salas</a>
            <a href="historico.php">Histórico</a>
            <a href="../procesos/logout.php">Cerrar sesión</a>
        </nav>
    </header>

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if (isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado el miembro que quieres modificar.</p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar miembro' : 'Añadir personal'; ?></h2>
        <form class="admin-form" action="../procesos/proc_personal.php" method="post">
            <input type="hidden" name="token_csrf" value="<?php echo escapar($tokenCsrf); ?>">
            <input type="hidden" name="accion" value="<?php echo $esEdicion ? 'actualizar' : 'crear'; ?>">
            <?php if ($esEdicion) { ?>
                <input type="hidden" name="id" value="<?php echo escapar($personaEditar['id']); ?>">
            <?php } ?>
            <div class="form-field">
                <label for="nom">Nombre</label>
                <input type="text" id="nom" name="nom" maxlength="50" value="<?php echo $esEdicion ? escapar($personaEditar['nom']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="cognom">Apellidos</label>
                <input type="text" id="cognom" name="cognom" maxlength="50" value="<?php echo $esEdicion ? escapar($personaEditar['cognom']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="rol">Rol</label>
                <select id="rol" name="rol" required>
                    <option value="">Selecciona un rol</option>
                    <?php foreach ($roles as $valor => $etiqueta) { ?>
                        <option value="<?php echo escapar($valor); ?>" <?php echo $esEdicion && $personaEditar['rol'] === $valor ? 'selected' : ''; ?>>
                            <?php echo escapar($etiqueta); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $esEdicion ? 'Guardar cambios' : 'Añadir personal'; ?></button>
                <?php if ($esEdicion) { ?>
                    <a class="button-link button-secondary" href="personal.php">Cancelar</a>
                <?php } ?>
            </div>
        </form>
    </section>

    <section class="admin-section">
        <h2>Personal registrado</h2>
        <p><?php echo count($personal); ?> miembros del equipo</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Apellidos</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($personal as $persona) { ?>
                        <tr>
                            <td><?php echo escapar($persona['nom']); ?></td>
                            <td><?php echo escapar($persona['cognom']); ?></td>
                            <td><?php echo escapar($roles[$persona['rol']] ?? $persona['rol']); ?></td>
                            <td class="actions">
                                <a class="button-link button-secondary" href="personal.php?editar=<?php echo escapar($persona['id']); ?>">Modificar</a>
                                <form class="inline-form" action="../procesos/proc_personal.php" method="post" onsubmit="return confirm('¿Eliminar este miembro del personal?');">
                                    <input type="hidden" name="token_csrf" value="<?php echo escapar($tokenCsrf); ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?php echo escapar($persona['id']); ?>">
                                    <button class="button-danger" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($personal) === 0) { ?>
                        <tr><td colspan="4">Todavía no hay personal registrado.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
</body>
</html>
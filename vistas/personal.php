<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));
$tituloPagina = 'Gestión de personal';

$roles = obtenerRoles();
$mensajes = array(
    'creado' => 'El miembro del personal se ha añadido.',
    'actualizado' => 'Los datos del miembro se han actualizado.',
    'eliminado' => 'El miembro del personal se ha eliminado.',
    'datos' => 'Revisa el nombre, los apellidos y el rol seleccionados.',
    'nombre' => 'El nombre es obligatorio y no puede tener más de 50 caracteres.',
    'apellido' => 'Los apellidos no pueden tener más de 50 caracteres.',
    'username' => 'El usuario debe tener de 3 a 30 caracteres: letras sin tilde, números, punto o guion bajo.',
    'password' => 'La contraseña debe tener al menos 8 caracteres, con una mayúscula, una minúscula y un número.',
    'rol' => 'Selecciona un rol válido.',
    'duplicado' => 'Ya existe un miembro del personal con ese nombre de usuario.',
    'propio_rol' => 'No puedes quitarte a ti mismo el rol de administrador.',
    'propio_borrado' => 'No puedes eliminar tu propio usuario.',
    'rol_activas' => 'No se puede cambiar el rol: tiene ocupaciones en curso o reservas. Espera a que acaben o elimínalo reasignándolas.',
    'reasignar' => 'Este miembro tiene ocupaciones en curso o reservas: elige un gamemaster válido al que pasarlas.',
    'no_encontrado' => 'No se ha encontrado el miembro indicado.',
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
    $stmt = $conn->prepare('SELECT id, nom, cognom, username, rol FROM personal WHERE id = :id');
    $stmt->execute(array(':id' => $editarId));
    $personaEditar = $stmt->fetch();
}

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND.
// Si no se rellena ninguno, se muestran todos.
$filtroNombre = isset($_GET['f_nombre']) && is_string($_GET['f_nombre']) ? trim($_GET['f_nombre']) : '';
$filtroUsername = isset($_GET['f_username']) && is_string($_GET['f_username']) ? trim($_GET['f_username']) : '';
$filtroRol = isset($_GET['f_rol']) && is_string($_GET['f_rol']) && isset($roles[$_GET['f_rol']]) ? $_GET['f_rol'] : '';

$condiciones = array();
$parametros = array();

if ($filtroNombre !== '') {
    // Busca el texto dentro del nombre completo (nombre + apellidos)
    $condiciones[] = "CONCAT(nom, ' ', cognom) LIKE :nombre";
    $parametros[':nombre'] = '%' . $filtroNombre . '%';
}
if ($filtroUsername !== '') {
    $condiciones[] = 'username LIKE :username';
    $parametros[':username'] = '%' . $filtroUsername . '%';
}
if ($filtroRol !== '') {
    $condiciones[] = 'rol = :rol';
    $parametros[':rol'] = $filtroRol;
}

$sql = 'SELECT id, nom, cognom, username, rol FROM personal';
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' ORDER BY id';

$stmt = $conn->prepare($sql);
$stmt->execute($parametros);
$personal = $stmt->fetchAll();
$hayFiltros = count($condiciones) > 0;

// Ocupaciones activas (en curso o reservas futuras) de cada persona, para avisar al eliminar
$stmt = $conn->query('SELECT personal_id, COUNT(*) AS activas FROM ocupaciones WHERE data_fi > NOW() GROUP BY personal_id');
$activasPorPersona = array();
foreach ($stmt->fetchAll() as $fila) {
    $activasPorPersona[$fila['personal_id']] = (int) $fila['activas'];
}

// Gamemasters a los que se pueden pasar las ocupaciones de un usuario que se elimina
$stmt = $conn->query("SELECT id, nom, cognom, username FROM personal WHERE rol = 'gamemaster' ORDER BY nom");
$gamemasters = $stmt->fetchAll();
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
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <?php if ($mensaje !== '') { ?>
        <p role="<?php echo escapar($tipoMensaje); ?>"><?php echo escapar($mensaje); ?></p>
    <?php } ?>
    <?php if (isset($_GET['editar']) && !$esEdicion) { ?>
        <p role="alert">No se ha encontrado el miembro que quieres modificar.</p>
    <?php } ?>

    <section class="admin-section">
        <h2><?php echo $esEdicion ? 'Modificar miembro' : 'Añadir personal'; ?></h2>
        <!-- novalidate: desactiva los avisos del navegador para que valide js/validar_personal.js con SweetAlert -->
        <form id="form-personal" class="admin-form" action="../procesos/proc_personal.php" method="post" novalidate>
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
                <input type="text" id="cognom" name="cognom" maxlength="50" value="<?php echo $esEdicion ? escapar($personaEditar['cognom']) : ''; ?>">
            </div>
            <div class="form-field">
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" maxlength="30" autocomplete="off" value="<?php echo $esEdicion ? escapar($personaEditar['username']) : ''; ?>" required>
            </div>
            <div class="form-field">
                <label for="password">Contraseña</label>
                <!-- Al editar la contraseña no se muestra: si se deja vacía se mantiene la actual -->
                <input type="password" id="password" name="password" autocomplete="new-password"
                       placeholder="<?php echo $esEdicion ? 'Dejar vacía para no cambiarla' : 'Mín. 8, mayúscula, minúscula y número'; ?>"
                       <?php echo $esEdicion ? '' : 'required'; ?>>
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

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="personal.php" method="get">
            <div class="form-field">
                <label for="f_nombre">Nombre</label>
                <input type="text" id="f_nombre" name="f_nombre" value="<?php echo escapar($filtroNombre); ?>">
            </div>
            <div class="form-field">
                <label for="f_username">Usuario</label>
                <input type="text" id="f_username" name="f_username" value="<?php echo escapar($filtroUsername); ?>">
            </div>
            <div class="form-field">
                <label for="f_rol">Rol</label>
                <select id="f_rol" name="f_rol">
                    <option value="">Todos</option>
                    <?php foreach ($roles as $valor => $etiqueta) { ?>
                        <option value="<?php echo escapar($valor); ?>" <?php echo $filtroRol === $valor ? 'selected' : ''; ?>>
                            <?php echo escapar($etiqueta); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit">Filtrar</button>
                <a class="button-link button-secondary" href="personal.php">Limpiar filtros</a>
            </div>
        </form>

        <p><?php echo count($personal); ?> miembros del equipo<?php echo $hayFiltros ? ' con los filtros aplicados' : ''; ?></p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Apellidos</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($personal as $persona) { ?>
                        <tr>
                            <td data-label="Nombre"><?php echo escapar($persona['nom']); ?></td>
                            <td data-label="Apellidos"><?php echo escapar($persona['cognom']); ?></td>
                            <td data-label="Usuario"><?php echo escapar($persona['username']); ?></td>
                            <td data-label="Rol"><?php echo escapar($roles[$persona['rol']] ?? $persona['rol']); ?></td>
                            <td data-label="Acciones" class="actions">
                                <a class="button-link button-secondary" href="personal.php?editar=<?php echo escapar($persona['id']); ?>">Modificar</a>
                                <?php
                                $esUsuarioActual = (int) $persona['id'] === (int) $_SESSION['personal_id'];
                                $activas = $activasPorPersona[$persona['id']] ?? 0;
                                $nombreMostrar = $persona['nom'] . ' (' . $persona['username'] . ')';
                                ?>
                                <?php if (!$esUsuarioActual && $activas > 0) { ?>
                                    <!-- form-reasignar: js/validar_personal.js pide a qué gamemaster pasan sus ocupaciones activas -->
                                    <form class="inline-form form-reasignar" action="../procesos/proc_personal.php" method="post"
                                          data-nombre="<?php echo escapar($nombreMostrar); ?>" data-activas="<?php echo escapar($activas); ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?php echo escapar($persona['id']); ?>">
                                        <input type="hidden" name="reasignar_a" value="">
                                        <button class="button-danger" type="submit">Eliminar</button>
                                    </form>
                                <?php } elseif (!$esUsuarioActual) { ?>
                                    <!-- form-confirmar: js/confirmaciones.js pide confirmación con SweetAlert antes de eliminar -->
                                    <form class="inline-form form-confirmar" action="../procesos/proc_personal.php" method="post"
                                          data-confirmar="Se eliminará a <?php echo escapar($nombreMostrar); ?>. Esta acción no se puede deshacer.">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?php echo escapar($persona['id']); ?>">
                                        <button class="button-danger" type="submit">Eliminar</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (count($personal) === 0) { ?>
                        <tr><td colspan="5"><?php echo $hayFiltros ? 'No hay personal que cumpla los filtros.' : 'Todavía no hay personal registrado.'; ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Lista oculta de gamemasters: el JavaScript copia estas opciones en el SweetAlert de eliminar -->
    <select id="lista-gamemasters" hidden>
        <?php foreach ($gamemasters as $gamemaster) { ?>
            <option value="<?php echo escapar($gamemaster['id']); ?>"><?php echo escapar(trim($gamemaster['nom'] . ' ' . $gamemaster['cognom']) . ' (' . $gamemaster['username'] . ')'); ?></option>
        <?php } ?>
    </select>

<!-- SweetAlert2 desde el CDN y después nuestro script de validación -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/confirmaciones.js"></script>
<script src="../js/validar_personal.js"></script>
</body>
</html>
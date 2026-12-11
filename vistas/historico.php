<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_filtros.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin', 'gamemaster', 'gerente'));
$tituloPagina = 'Histórico de ocupaciones';

$salaId = $_GET['sala_id'] ?? '';
$modulId = $_GET['modulo_id'] ?? '';
$mensaje = '';

if (!validarIdFiltro($salaId) || !validarIdFiltro($modulId)) {
    $mensaje = 'Los filtros indicados no son válidos.';
    $salaId = '';
    $modulId = '';
}

$sql = 'SELECT id, nom FROM salas ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$salas = $stmt->fetchAll();

$sql = 'SELECT id, nom FROM modulos ORDER BY id';
$stmt = $conn->prepare($sql);
$stmt->execute();
$modulos = $stmt->fetchAll();

// El estado se calcula con las fechas. personal_nombre se guarda en la ocupación,
// así se sigue viendo quién la gestionó aunque el usuario se haya eliminado.
$sql = 'SELECT o.id, s.nom AS sala_nom, m.nom AS modul_nom, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, o.personal_nombre,
               CASE
                   WHEN o.data_inici > NOW() THEN \'Reservado\'
                   WHEN o.data_fi > NOW() THEN \'Ocupado\'
                   ELSE \'Finalizado\'
               END AS estado
        FROM ocupaciones o
        INNER JOIN modulos m ON m.id = o.modulo_id
        INNER JOIN salas s ON s.id = m.sala_id';

$condiciones = array();
if ($salaId !== '') {
    $condiciones[] = 's.id = :sala_id';
}
if ($modulId !== '') {
    $condiciones[] = 'm.id = :modulo_id';
}
if (count($condiciones) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sql .= ' ORDER BY o.data_inici DESC';

$stmt = $conn->prepare($sql);
if ($salaId !== '') {
    $stmt->bindParam(':sala_id', $salaId, PDO::PARAM_INT);
}
if ($modulId !== '') {
    $stmt->bindParam(':modulo_id', $modulId, PDO::PARAM_INT);
}
$stmt->execute();
$ocupaciones = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico | Gaming Center</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <?php require(__DIR__ . '/../includes/menu.php'); ?>

    <form action="historico.php" method="GET">
        <label for="sala_id">Sala:</label>
        <select id="sala_id" name="sala_id">
            <option value="">Todas</option>
            <?php foreach ($salas as $sala) { ?>
                <option value="<?php echo escapar($sala['id']); ?>" <?php if ((string) $salaId === (string) $sala['id']) { echo 'selected'; } ?>>
                    <?php echo escapar($sala['nom']); ?>
                </option>
            <?php } ?>
        </select>

        <label for="modulo_id">Módulo:</label>
        <select id="modulo_id" name="modulo_id">
            <option value="">Todos</option>
            <?php foreach ($modulos as $modulo) { ?>
                <option value="<?php echo escapar($modulo['id']); ?>" <?php if ((string) $modulId === (string) $modulo['id']) { echo 'selected'; } ?>>
                    <?php echo escapar($modulo['nom']); ?>
                </option>
            <?php } ?>
        </select>

        <button type="submit">Filtrar</button>
        <a href="historico.php">Limpiar filtros</a>
    </form>

    <?php if ($mensaje !== '') { ?>
        <p role="alert"><?php echo escapar($mensaje); ?></p>
    <?php } ?>

    <p>Ocupaciones encontradas: <?php echo count($ocupaciones); ?></p>

    <table border="1" cellpadding="5">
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
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ocupaciones as $ocupacion) { ?>
                <tr>
                    <td><?php echo escapar($ocupacion['sala_nom']); ?></td>
                    <td><?php echo escapar($ocupacion['modul_nom']); ?></td>
                    <td><?php echo escapar($ocupacion['tipus']); ?></td>
                    <td><?php echo escapar($ocupacion['num_jugadors']); ?></td>
                    <td><?php echo escapar($ocupacion['personal_nombre']); ?></td>
                    <td><?php echo escapar($ocupacion['data_inici']); ?></td>
                    <td><?php echo escapar($ocupacion['data_fi']); ?></td>
                    <td><?php echo escapar($ocupacion['estado']); ?></td>
                </tr>
            <?php } ?>

            <?php if (count($ocupaciones) === 0) { ?>
                <tr>
                    <td colspan="8">No hay ocupaciones para los filtros seleccionados.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

</body>
</html>
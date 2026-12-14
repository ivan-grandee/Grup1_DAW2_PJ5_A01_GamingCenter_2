<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_filtros.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin', 'gamemaster', 'gerente'));
$tituloPagina = 'Histórico de ocupaciones';

// Filas que se muestran en cada página
define('OCUPACIONES_POR_PAGINA', 5);

$estados = array('Reservado', 'Ocupado', 'Finalizado');
$avisos = array();

$salas = $conn->query('SELECT id, nom FROM salas ORDER BY id')->fetchAll();

// Módulos agrupados por sala: hay módulos con el mismo nombre en salas distintas (Dúo 1, Squad 1...)
$modulosPorSala = array();
$filas = $conn->query('SELECT m.id, m.nom, s.nom AS sala_nom FROM modulos m INNER JOIN salas s ON s.id = m.sala_id ORDER BY s.id, m.id')->fetchAll();
foreach ($filas as $fila) {
    $modulosPorSala[$fila['sala_nom']][] = $fila;
}

// FILTROS SUMATIVOS: cada filtro rellenado añade una condición con AND. Un valor no válido se ignora.
$filtroSala = $_GET['f_sala'] ?? '';
$filtroModulo = $_GET['f_modulo'] ?? '';
if (!validarIdFiltro($filtroSala) || !validarIdFiltro($filtroModulo)) {
    $avisos[] = 'La sala o el módulo indicados no son válidos y no se han aplicado.';
    $filtroSala = validarIdFiltro($filtroSala) ? $filtroSala : '';
    $filtroModulo = validarIdFiltro($filtroModulo) ? $filtroModulo : '';
}
$filtroGamemaster = isset($_GET['f_gamemaster']) && is_string($_GET['f_gamemaster']) ? trim($_GET['f_gamemaster']) : '';
$filtroEstado = isset($_GET['f_estado']) && is_string($_GET['f_estado']) && in_array($_GET['f_estado'], $estados, true) ? $_GET['f_estado'] : '';
$filtroDesde = $_GET['f_desde'] ?? '';
$filtroHasta = $_GET['f_hasta'] ?? '';
if (($filtroDesde !== '' && !validarFecha($filtroDesde)) || ($filtroHasta !== '' && !validarFecha($filtroHasta))) {
    $avisos[] = 'Alguna de las fechas no es válida y no se ha aplicado.';
    $filtroDesde = validarFecha($filtroDesde) ? $filtroDesde : '';
    $filtroHasta = validarFecha($filtroHasta) ? $filtroHasta : '';
}
if ($filtroDesde !== '' && $filtroHasta !== '' && $filtroDesde > $filtroHasta) {
    $avisos[] = 'La fecha "desde" es posterior a la fecha "hasta", así que no puede haber resultados.';
}

$condiciones = array();
$parametros = array();
if ($filtroSala !== '') {
    $condiciones[] = 's.id = :sala_id';
    $parametros[':sala_id'] = (int) $filtroSala;
}
if ($filtroModulo !== '') {
    $condiciones[] = 'm.id = :modulo_id';
    $parametros[':modulo_id'] = (int) $filtroModulo;
}
if ($filtroGamemaster !== '') {
    // Se busca por el nombre guardado en la ocupación, así también salen los usuarios ya eliminados
    $condiciones[] = 'o.personal_nombre LIKE :gamemaster';
    $parametros[':gamemaster'] = '%' . $filtroGamemaster . '%';
}
if ($filtroEstado === 'Reservado') {
    $condiciones[] = 'o.data_inici > NOW()';
} elseif ($filtroEstado === 'Ocupado') {
    $condiciones[] = 'o.data_inici <= NOW() AND o.data_fi > NOW()';
} elseif ($filtroEstado === 'Finalizado') {
    $condiciones[] = 'o.data_fi <= NOW()';
}
if ($filtroDesde !== '') {
    $condiciones[] = 'o.data_inici >= :desde';
    $parametros[':desde'] = $filtroDesde . ' 00:00:00';
}
if ($filtroHasta !== '') {
    // Hasta el final de ese día incluido
    $condiciones[] = 'o.data_inici < DATE_ADD(:hasta, INTERVAL 1 DAY)';
    $parametros[':hasta'] = $filtroHasta;
}

$desdeWhere = ' FROM ocupaciones o
                INNER JOIN modulos m ON m.id = o.modulo_id
                INNER JOIN salas s ON s.id = m.sala_id';
if (count($condiciones) > 0) {
    $desdeWhere .= ' WHERE ' . implode(' AND ', $condiciones);
}

// PAGINACIÓN: primero se cuentan los resultados con los mismos filtros y después se pide solo la página actual
$stmt = $conn->prepare('SELECT COUNT(*)' . $desdeWhere);
$stmt->execute($parametros);
$totalOcupaciones = (int) $stmt->fetchColumn();
$totalPaginas = max(1, (int) ceil($totalOcupaciones / OCUPACIONES_POR_PAGINA));

$paginaActual = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);
if (!$paginaActual || $paginaActual < 1) {
    $paginaActual = 1;
}
if ($paginaActual > $totalPaginas) {
    $paginaActual = $totalPaginas;
}
$desplazamiento = ($paginaActual - 1) * OCUPACIONES_POR_PAGINA;

// El estado se calcula con las fechas. personal_nombre se guarda en la ocupación,
// así se sigue viendo quién la gestionó aunque el usuario se haya eliminado.
$sql = "SELECT o.id, s.nom AS sala_nom, m.nom AS modul_nom, m.tipus,
               o.num_jugadors, o.data_inici, o.data_fi, o.personal_nombre,
               CASE
                   WHEN o.data_inici > NOW() THEN 'Reservado'
                   WHEN o.data_fi > NOW() THEN 'Ocupado'
                   ELSE 'Finalizado'
               END AS estado"
    . $desdeWhere .
    ' ORDER BY o.data_inici DESC
      LIMIT :limite OFFSET :desplazamiento';
$stmt = $conn->prepare($sql);
foreach ($parametros as $nombre => $valor) {
    $stmt->bindValue($nombre, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
// LIMIT y OFFSET tienen que ir como enteros
$stmt->bindValue(':limite', OCUPACIONES_POR_PAGINA, PDO::PARAM_INT);
$stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
$stmt->execute();
$ocupaciones = $stmt->fetchAll();
$hayFiltros = count($condiciones) > 0;

// Los enlaces de las páginas llevan los mismos filtros, así no se pierden al cambiar de página
$filtrosUrl = array(
    'f_sala' => $filtroSala,
    'f_modulo' => $filtroModulo,
    'f_gamemaster' => $filtroGamemaster,
    'f_estado' => $filtroEstado,
    'f_desde' => $filtroDesde,
    'f_hasta' => $filtroHasta
);
$filtrosUrl = array_filter($filtrosUrl, function ($valor) {
    return $valor !== '';
});
function urlPagina($filtrosUrl, $numero)
{
    $filtrosUrl['pagina'] = $numero;
    return 'historico.php?' . http_build_query($filtrosUrl);
}

// Etiqueta de color para cada estado (las mismas del panel)
$clasesEstado = array('Reservado' => 'estado-reservado', 'Ocupado' => 'estado-ocupado', 'Finalizado' => 'estado-finalizado');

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

    <?php foreach ($avisos as $aviso) { ?>
        <p role="alert"><?php echo escapar($aviso); ?></p>
    <?php } ?>

    <section class="admin-section">
        <h2>Histórico de ocupaciones y reservas</h2>

        <!-- Filtros: method GET para que queden en la URL y se puedan combinar -->
        <form class="admin-form filtros" action="historico.php" method="get">
            <div class="form-field">
                <label for="f_sala">Sala</label>
                <select id="f_sala" name="f_sala">
                    <option value="">Todas</option>
                    <?php foreach ($salas as $sala) { ?>
                        <option value="<?php echo escapar($sala['id']); ?>" <?php echo (string) $filtroSala === (string) $sala['id'] ? 'selected' : ''; ?>><?php echo escapar($sala['nom']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="f_modulo">Módulo</label>
                <select id="f_modulo" name="f_modulo">
                    <option value="">Todos</option>
                    <?php foreach ($modulosPorSala as $salaNombre => $modulosSala) { ?>
                        <optgroup label="<?php echo escapar($salaNombre); ?>">
                            <?php foreach ($modulosSala as $modulo) { ?>
                                <option value="<?php echo escapar($modulo['id']); ?>" <?php echo (string) $filtroModulo === (string) $modulo['id'] ? 'selected' : ''; ?>><?php echo escapar($modulo['nom']); ?></option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </div>
            <div class="form-field">
                <label for="f_gamemaster">Gamemaster</label>
                <input type="text" id="f_gamemaster" name="f_gamemaster" value="<?php echo escapar($filtroGamemaster); ?>">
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
                <label for="f_desde">Desde</label>
                <input type="date" id="f_desde" name="f_desde" value="<?php echo escapar($filtroDesde); ?>">
            </div>
            <div class="form-field">
                <label for="f_hasta">Hasta</label>
                <input type="date" id="f_hasta" name="f_hasta" value="<?php echo escapar($filtroHasta); ?>">
            </div>
            <div class="form-actions">
                <button type="submit">Filtrar</button>
                <a class="button-link button-secondary" href="historico.php">Limpiar filtros</a>
            </div>
        </form>

        <p>
            <?php echo escapar($totalOcupaciones); ?> ocupaciones<?php echo $hayFiltros ? ' con los filtros aplicados' : ''; ?>.
            <?php if ($totalOcupaciones > 0) { ?>
                Página <?php echo escapar($paginaActual); ?> de <?php echo escapar($totalPaginas); ?>.
            <?php } ?>
        </p>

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
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ocupaciones as $ocupacion) { ?>
                        <tr>
                            <td data-label="Sala"><?php echo escapar($ocupacion['sala_nom']); ?></td>
                            <td data-label="Módulo"><?php echo escapar($ocupacion['modul_nom']); ?></td>
                            <td data-label="Tipo"><?php echo escapar($ocupacion['tipus']); ?></td>
                            <td data-label="Jugadores"><?php echo escapar($ocupacion['num_jugadors']); ?></td>
                            <td data-label="Gamemaster"><?php echo escapar($ocupacion['personal_nombre']); ?></td>
                            <td data-label="Inicio"><?php echo escapar(date('d/m/Y H:i', strtotime($ocupacion['data_inici']))); ?></td>
                            <td data-label="Fin"><?php echo escapar(date('d/m/Y H:i', strtotime($ocupacion['data_fi']))); ?></td>
                            <td data-label="Estado"><span class="estado <?php echo escapar($clasesEstado[$ocupacion['estado']]); ?>"><?php echo escapar($ocupacion['estado']); ?></span></td>
                        </tr>
                    <?php } ?>
                    <?php if (count($ocupaciones) === 0) { ?>
                        <tr><td colspan="8"><?php echo $hayFiltros ? 'No hay ocupaciones que cumplan los filtros.' : 'Todavía no hay ocupaciones registradas.'; ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPaginas > 1) { ?>
            <div class="paginacion" aria-label="Páginas del histórico">
                <?php if ($paginaActual > 1) { ?>
                    <a class="button-link button-secondary" href="<?php echo escapar(urlPagina($filtrosUrl, $paginaActual - 1)); ?>">Anterior</a>
                <?php } ?>
                <?php for ($numero = 1; $numero <= $totalPaginas; $numero++) { ?>
                    <?php if ($numero === $paginaActual) { ?>
                        <span class="pagina-actual" aria-current="page"><?php echo escapar($numero); ?></span>
                    <?php } else { ?>
                        <a class="button-link button-secondary" href="<?php echo escapar(urlPagina($filtrosUrl, $numero)); ?>"><?php echo escapar($numero); ?></a>
                    <?php } ?>
                <?php } ?>
                <?php if ($paginaActual < $totalPaginas) { ?>
                    <a class="button-link button-secondary" href="<?php echo escapar(urlPagina($filtrosUrl, $paginaActual + 1)); ?>">Siguiente</a>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</body>
</html>

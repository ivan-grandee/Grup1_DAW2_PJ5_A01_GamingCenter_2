<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));

// Se vuelve a la página desde la que se ha pulsado el botón (el panel o la página de reservas)
$volver = isset($_POST['volver']) && $_POST['volver'] === 'reservas' ? 'reservas.php' : 'bienvenida.php';

function redirigirLiberar($volver, $resultado)
{
    header('Location: ../vistas/' . $volver . '?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirLiberar($volver, 'error=ocupacion');
}

$ocupacionId = $_POST['ocupacion_id'] ?? '';
if (!validarIdOcupacion($ocupacionId)) {
    redirigirLiberar($volver, 'error=ocupacion');
}

$personalId = $_SESSION['personal_id'];

// Solo se puede liberar o cancelar una ocupación propia
$sql = 'SELECT id,
               data_inici > NOW() AS es_reserva,
               data_fi > NOW() AS no_ha_acabado
        FROM ocupaciones
        WHERE id = :id AND personal_id = :personal_id';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':id', $ocupacionId, PDO::PARAM_INT);
$stmt->bindParam(':personal_id', $personalId, PDO::PARAM_INT);
$stmt->execute();
$ocupacion = $stmt->fetch();

if (!$ocupacion) {
    redirigirLiberar($volver, 'error=permiso');
}

if ($ocupacion['es_reserva']) {
    // Reserva futura: todavía no ha empezado, así que se borra (nunca llegó a ocuparse y no va al histórico)
    $sql = 'DELETE FROM ocupaciones WHERE id = :id AND personal_id = :personal_id AND data_inici > NOW()';
    $resultado = 'ok=cancelado';
} elseif ($ocupacion['no_ha_acabado']) {
    // Ocupación en curso: acaba ahora y queda en el histórico.
    // GREATEST evita que data_fi quede igual a data_inici si se libera en el mismo segundo.
    $sql = 'UPDATE ocupaciones
            SET data_fi = GREATEST(NOW(), data_inici + INTERVAL 1 SECOND)
            WHERE id = :id AND personal_id = :personal_id AND data_inici <= NOW() AND data_fi > NOW()';
    $resultado = 'ok=liberado';
} else {
    // Ya ha acabado: no hay nada que liberar
    redirigirLiberar($volver, 'error=finalizada');
}

$stmt = $conn->prepare($sql);
$stmt->bindParam(':id', $ocupacionId, PDO::PARAM_INT);
$stmt->bindParam(':personal_id', $personalId, PDO::PARAM_INT);
$stmt->execute();

// Si entre la consulta y el cambio ha empezado o acabado, no se ha cambiado ninguna fila
redirigirLiberar($volver, $stmt->rowCount() === 1 ? $resultado : 'error=finalizada');

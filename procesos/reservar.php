<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));

function redirigirReservas($resultado)
{
    header('Location: ../vistas/reservas.php?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirReservas('error=solicitud');
}

// aqui estan todas las variables
$id_ocupacion = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$moduloId = $_POST['modulo_id'] ?? '';
$numJugadores = $_POST['num_jugadores'] ?? '';
$fecha = $_POST['fecha'] ?? '';
$horaInicio = $_POST['hora_inicio'] ?? '';
$horaFin = $_POST['hora_fin'] ?? '';

// 1. Formato de los datos
if (!is_scalar($moduloId) || filter_var($moduloId, FILTER_VALIDATE_INT) === false || $moduloId < 1) {
    redirigirReservas('error=modulo');
}
if (!validarFecha($fecha)) {
    redirigirReservas('error=fecha');
}
if (!validarHora($horaInicio) || !validarHora($horaFin)) {
    redirigirReservas('error=hora');
}

$inicio = $fecha . ' ' . $horaInicio . ':00';
$fin = $fecha . ' ' . $horaFin . ':00';

// 2. No se puede reservar en el pasado, y la franja tiene que acabar después de empezar (el mismo día)
if (strtotime($inicio) <= time()) {
    redirigirReservas('error=pasado');
}
if (strtotime($fin) <= strtotime($inicio)) {
    redirigirReservas('error=franja');
}

// 3. El módulo tiene que existir y los jugadores tienen que caber (capacidad = sitios operativos)
$sql = "SELECT m.id, COUNT(sj.id) AS capacitat
        FROM modulos m
        LEFT JOIN modulos_sitios ms ON ms.modulo_id = m.id
        LEFT JOIN sitios_juego sj ON sj.id = ms.sitio_id AND sj.estado = 'Operativo'
        WHERE m.id = :modulo_id
        GROUP BY m.id";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
$stmt->execute();
$modulo = $stmt->fetch();

if (!$modulo) {
    redirigirReservas('error=modulo');
}
if (validarDatosOcupacion($moduloId, $numJugadores, $modulo['capacitat']) !== '') {
    redirigirReservas('error=jugadores');
}



$sql = "SELECT count(id) FROM ocupaciones";
$stmt = $conn->prepare($sql);
$stmt->execute();
$ocupaciones = (int) $stmt->fetch();


if($id_ocupacion < $ocupaciones){
      // 5. Modificar la ocupación existente
    $sql = 'UPDATE ocupaciones 
            SET modulo_id = :modulo_id, num_jugadors = :num_jugadors, data_inici = :inicio, data_fi = :fin
            WHERE id = :id_ocupacion';
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_ocupacion', $id_ocupacion, PDO::PARAM_INT);
    $stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
    $stmt->bindParam(':num_jugadors', $numJugadores, PDO::PARAM_INT);
    $stmt->bindParam(':inicio', $inicio);
    $stmt->bindParam(':fin', $fin);
    $stmt->execute();

    redirigirReservas('ok=modificado');
}

// 4. La franja no puede solaparse con ninguna ocupación o reserva del módulo.
// Dos franjas se solapan si una empieza antes de que acabe la otra y acaba después de que empiece la otra.
$sql = 'SELECT id FROM ocupaciones
        WHERE modulo_id = :modulo_id
          AND data_inici < :fin
          AND data_fi > :inicio';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
$stmt->bindParam(':inicio', $inicio);
$stmt->bindParam(':fin', $fin);
$stmt->execute();

if ($stmt->fetch()) {
    redirigirReservas('error=ocupado');
} 

// 6. Guardar la reserva: es una ocupación con fecha de inicio futura
$personalId = $_SESSION['personal_id'];
$personalNombre = $_SESSION['nombre'];

$sql = 'INSERT INTO ocupaciones (modulo_id, personal_id, personal_nombre, num_jugadors, data_inici, data_fi)
        VALUES (:modulo_id, :personal_id, :personal_nombre, :num_jugadors, :inicio, :fin)';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
$stmt->bindParam(':personal_id', $personalId, PDO::PARAM_INT);
$stmt->bindParam(':personal_nombre', $personalNombre);
$stmt->bindParam(':num_jugadors', $numJugadores, PDO::PARAM_INT);
$stmt->bindParam(':inicio', $inicio);
$stmt->bindParam(':fin', $fin);
$stmt->execute();

redirigirReservas('ok=reservado');


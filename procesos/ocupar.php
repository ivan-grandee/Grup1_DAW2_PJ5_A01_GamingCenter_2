<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/bienvenida.php');
    exit();
}
// aqui estan todas las variables
$moduloId = $_POST['modulo_id'] ?? '';
$numJugadores = $_POST['num_jugadores'] ?? '';

if (!is_scalar($moduloId) || filter_var($moduloId, FILTER_VALIDATE_INT) === false || $moduloId < 1) {
    header('Location: ../vistas/bienvenida.php?error=modulo');
    exit();
}

// La capacidad del módulo es el número de sitios operativos que tiene asignados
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
    header('Location: ../vistas/bienvenida.php?error=modulo');
    exit();
}

$error = validarDatosOcupacion($moduloId, $numJugadores, $modulo['capacitat']);
if ($error !== '') {
    header('Location: ../vistas/bienvenida.php?error=datos');
    exit();
}

// La ocupación empieza ahora y acaba a la hora que elige el gamemaster, siempre el mismo día
$horaFin = $_POST['hora_fin'] ?? '';
if (!validarHora($horaFin)) {
    header('Location: ../vistas/bienvenida.php?error=hora');
    exit();
}

$horas = array(
    'inicio' => date('Y-m-d H:i:s'),
    'fin' => date('Y-m-d') . ' ' . $horaFin . ':00'
);

// La hora de fin tiene que ser posterior a la hora actual
if (strtotime($horas['fin']) <= time()) {
    header('Location: ../vistas/bienvenida.php?error=hora_pasada');
    exit();
}

// Comprueba que ninguna ocupación o reserva se solape con la franja [inicio, fin).
// Así, si hay una reserva más tarde, la ocupación tiene que acabar antes de que empiece.
$sql = 'SELECT id FROM ocupaciones
        WHERE modulo_id = :modulo_id
          AND data_inici < :fin
          AND data_fi > :inicio';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
$stmt->bindParam(':inicio', $horas['inicio']);
$stmt->bindParam(':fin', $horas['fin']);
$stmt->execute();

if ($stmt->fetch()) {
    header('Location: ../vistas/bienvenida.php?error=ocupado');
    exit();
}

$personalId = $_SESSION['personal_id'];
$personalNombre = $_SESSION['nombre'];

$sql = 'INSERT INTO ocupaciones (modulo_id, personal_id, personal_nombre, num_jugadors, data_inici, data_fi)
        VALUES (:modulo_id, :personal_id, :personal_nombre, :num_jugadors, :inicio, :fin)';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':modulo_id', $moduloId, PDO::PARAM_INT);
$stmt->bindParam(':personal_id', $personalId, PDO::PARAM_INT);
$stmt->bindParam(':personal_nombre', $personalNombre);
$stmt->bindParam(':num_jugadors', $numJugadores, PDO::PARAM_INT);
$stmt->bindParam(':inicio', $horas['inicio']);
$stmt->bindParam(':fin', $horas['fin']);
$stmt->execute();

header('Location: ../vistas/bienvenida.php?ok=ocupado');
exit();

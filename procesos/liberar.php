<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('gamemaster'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/bienvenida.php');
    exit();
}

$ocupacionId = $_POST['ocupacion_id'] ?? '';
if (!validarIdOcupacion($ocupacionId)) {
    header('Location: ../vistas/bienvenida.php?error=ocupacion');
    exit();
}

$personalId = $_SESSION['personal_id'];

// Liberar = la ocupación acaba ahora. Solo se puede liberar una ocupación propia que esté en curso.
// GREATEST evita que data_fi quede igual a data_inici si se libera en el mismo segundo.
$sql = 'UPDATE ocupaciones
        SET data_fi = GREATEST(NOW(), data_inici + INTERVAL 1 SECOND)
        WHERE id = :id
          AND personal_id = :personal_id
          AND data_inici <= NOW()
          AND data_fi > NOW()';
$stmt = $conn->prepare($sql);
$stmt->bindParam(':id', $ocupacionId, PDO::PARAM_INT);
$stmt->bindParam(':personal_id', $personalId, PDO::PARAM_INT);
$stmt->execute();

if ($stmt->rowCount() === 1) {
    header('Location: ../vistas/bienvenida.php?ok=liberado');
} else {
    header('Location: ../vistas/bienvenida.php?error=permiso');
}
exit();

<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_ocupacion.php');
require_once(__DIR__ . '/../config/conexion.php');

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

$sql = 'UPDATE ocupacions
        SET data_fi = NOW()
        WHERE id = :id
          AND personal_id = :personal_id
          AND data_fi IS NULL';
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
<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

function redirigirSalas($resultado)
{
    header('Location: ../vistas/salas.php?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirSalas('error=solicitud');
}

if (!validarTokenCsrf($_POST['token_csrf'] ?? null)) {
    redirigirSalas('error=sesion');
}

$accion = $_POST['accion'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($accion === 'eliminar') {
    if (!$id || $id < 1) {
        redirigirSalas('error=datos');
    }

    $modulos = $conn->prepare('SELECT COUNT(*) FROM moduls WHERE sala_id = :id');
    $modulos->execute(array(':id' => $id));
    if ((int) $modulos->fetchColumn() > 0) {
        redirigirSalas('error=con_modulos');
    }

    try {
        $stmt = $conn->prepare('DELETE FROM sales WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    } catch (PDOException $e) {
        error_log('Error al eliminar sala: ' . $e->getMessage());
        redirigirSalas('error=base_datos');
    }

    redirigirSalas($stmt->rowCount() > 0 ? 'ok=eliminada' : 'error=no_encontrada');
}

if ($accion !== 'crear' && $accion !== 'actualizar') {
    redirigirSalas('error=solicitud');
}

$nombre = $_POST['nom'] ?? '';
$tipo = $_POST['tipus'] ?? '';
$tiposPermitidos = array('PC Standard', 'Simuladors/Consoles', 'VIP');

if (
    !is_string($nombre)
    || !is_string($tipo)
    || ($accion === 'actualizar' && (!$id || $id < 1))
) {
    redirigirSalas('error=datos');
}

$nombre = trim($nombre);

if (
    !preg_match('/\A.{1,30}\z/us', $nombre)
    || !in_array($tipo, $tiposPermitidos, true)
) {
    redirigirSalas('error=datos');
}

try {
    if ($accion === 'crear') {
        $stmt = $conn->prepare('INSERT INTO sales (nom, tipus) VALUES (:nom, :tipus)');
        $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo));
    } else {
        $stmt = $conn->prepare('UPDATE sales SET nom = :nom, tipus = :tipus WHERE id = :id');
        $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo, ':id' => $id));
        if ($stmt->rowCount() === 0) {
            $comprobar = $conn->prepare('SELECT id FROM sales WHERE id = :id');
            $comprobar->execute(array(':id' => $id));
            if (!$comprobar->fetch()) {
                redirigirSalas('error=no_encontrada');
            }
        }
    }
} catch (PDOException $e) {
    error_log('Error al guardar sala: ' . $e->getMessage());
    redirigirSalas('error=base_datos');
}

redirigirSalas($accion === 'crear' ? 'ok=creada' : 'ok=actualizada');
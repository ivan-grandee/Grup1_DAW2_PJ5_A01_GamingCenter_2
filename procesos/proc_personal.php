<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../config/conexion.php');

function redirigirPersonal($resultado)
{
    header('Location: ../vistas/personal.php?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirPersonal('error=solicitud');
}

if (!validarTokenCsrf($_POST['token_csrf'] ?? null)) {
    redirigirPersonal('error=sesion');
}

$accion = $_POST['accion'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($accion === 'eliminar') {
    if (!$id || $id < 1) {
        redirigirPersonal('error=datos');
    }

    try {
        $stmt = $conn->prepare('DELETE FROM personal WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    } catch (PDOException $e) {
        error_log('Error al eliminar personal: ' . $e->getMessage());
        redirigirPersonal('error=base_datos');
    }

    redirigirPersonal($stmt->rowCount() > 0 ? 'ok=eliminado' : 'error=no_encontrado');
}

if ($accion !== 'crear' && $accion !== 'actualizar') {
    redirigirPersonal('error=solicitud');
}

$nombre = $_POST['nom'] ?? '';
$apellido = $_POST['cognom'] ?? '';
$rol = $_POST['rol'] ?? '';
$rolesPermitidos = array('admin');

if (
    !is_string($nombre)
    || !is_string($apellido)
    || !is_string($rol)
    || ($accion === 'actualizar' && (!$id || $id < 1))
) {
    redirigirPersonal('error=datos');
}

$nombre = trim($nombre);
$apellido = trim($apellido);

if (
    !preg_match('/\A.{1,50}\z/us', $nombre)
    || !preg_match('/\A.{1,50}\z/us', $apellido)
    || !in_array($rol, $rolesPermitidos, true)
) {
    redirigirPersonal('error=datos');
}

try {
    if ($accion === 'crear') {
        $stmt = $conn->prepare('INSERT INTO personal (nom, cognom, rol) VALUES (:nom, :cognom, :rol)');
        $stmt->execute(array(':nom' => $nombre, ':cognom' => $apellido, ':rol' => $rol));
    } else {
        $stmt = $conn->prepare('UPDATE personal SET nom = :nom, cognom = :cognom, rol = :rol WHERE id = :id');
        $stmt->execute(array(':nom' => $nombre, ':cognom' => $apellido, ':rol' => $rol, ':id' => $id));
        if ($stmt->rowCount() === 0) {
            $comprobar = $conn->prepare('SELECT id FROM personal WHERE id = :id');
            $comprobar->execute(array(':id' => $id));
            if (!$comprobar->fetch()) {
                redirigirPersonal('error=no_encontrado');
            }
        }
    }
} catch (PDOException $e) {
    error_log('Error al guardar personal: ' . $e->getMessage());
    redirigirPersonal('error=base_datos');
}

redirigirPersonal($accion === 'crear' ? 'ok=creado' : 'ok=actualizado');
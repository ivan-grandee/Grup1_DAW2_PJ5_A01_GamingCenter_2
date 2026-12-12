<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_modulo.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));

function redirigirModulos($resultado)
{
    header('Location: ../vistas/modulos.php?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirModulos('error=solicitud');
}

$accion = $_POST['accion'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

// ELIMINAR
if ($accion === 'eliminar') {
    if (!$id || $id < 1) {
        redirigirModulos('error=datos');
    }

    // Un módulo con ocupaciones (también las finalizadas) no se elimina, para no perder el histórico.
    // La clave foránea de ocupaciones (ON DELETE RESTRICT) también lo impediría.
    $stmt = $conn->prepare('SELECT COUNT(*) FROM ocupaciones WHERE modulo_id = :id');
    $stmt->execute(array(':id' => $id));
    if ((int) $stmt->fetchColumn() > 0) {
        redirigirModulos('error=con_ocupaciones');
    }

    try {
        // Sus sitios vuelven al inventario sin asignar: modulos_sitios tiene ON DELETE CASCADE
        $stmt = $conn->prepare('DELETE FROM modulos WHERE id = :id');
        $stmt->execute(array(':id' => $id));
    } catch (PDOException $e) {
        error_log('Error al eliminar módulo: ' . $e->getMessage());
        redirigirModulos('error=base_datos');
    }

    redirigirModulos($stmt->rowCount() > 0 ? 'ok=eliminado' : 'error=no_encontrado');
}

// CREAR Y ACTUALIZAR
if ($accion !== 'crear' && $accion !== 'actualizar') {
    redirigirModulos('error=solicitud');
}
$esAlta = $accion === 'crear';

if (!$esAlta && (!$id || $id < 1)) {
    redirigirModulos('error=datos');
}

// 1. Validar los datos
$salaId = $_POST['sala_id'] ?? '';
$nombre = $_POST['nom'] ?? '';
$tipo = $_POST['tipus'] ?? '';

$error = validarDatosModulo($salaId, $nombre, $tipo);
if ($error !== '') {
    redirigirModulos('error=' . $error);
}
$salaId = (int) $salaId;
$nombre = trim($nombre);

// 2. La sala tiene que existir
$stmt = $conn->prepare('SELECT id FROM salas WHERE id = :id');
$stmt->execute(array(':id' => $salaId));
if (!$stmt->fetch()) {
    redirigirModulos('error=sala');
}

// 3. En una misma sala no puede haber dos módulos con el mismo nombre (UNIQUE sala_id, nom)
$stmt = $conn->prepare('SELECT id FROM modulos WHERE sala_id = :sala_id AND nom = :nom AND id <> :id');
$stmt->bindValue(':sala_id', $salaId, PDO::PARAM_INT);
$stmt->bindValue(':nom', $nombre);
$stmt->bindValue(':id', $esAlta ? 0 : $id, PDO::PARAM_INT);
$stmt->execute();
if ($stmt->fetch()) {
    redirigirModulos('error=duplicado');
}

// 4. Guardar
try {
    if ($esAlta) {
        $stmt = $conn->prepare('INSERT INTO modulos (sala_id, nom, tipus) VALUES (:sala_id, :nom, :tipus)');
        $stmt->execute(array(':sala_id' => $salaId, ':nom' => $nombre, ':tipus' => $tipo));
    } else {
        $comprobar = $conn->prepare('SELECT id FROM modulos WHERE id = :id');
        $comprobar->execute(array(':id' => $id));
        if (!$comprobar->fetch()) {
            redirigirModulos('error=no_encontrado');
        }
        $stmt = $conn->prepare('UPDATE modulos SET sala_id = :sala_id, nom = :nom, tipus = :tipus WHERE id = :id');
        $stmt->execute(array(':sala_id' => $salaId, ':nom' => $nombre, ':tipus' => $tipo, ':id' => $id));
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        redirigirModulos('error=duplicado');
    }
    error_log('Error al guardar módulo: ' . $e->getMessage());
    redirigirModulos('error=base_datos');
}

redirigirModulos($esAlta ? 'ok=creado' : 'ok=actualizado');

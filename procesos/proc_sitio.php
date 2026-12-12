<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_modulo.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));

function redirigirSitios($resultado)
{
    header('Location: ../vistas/sitios.php?' . $resultado);
    exit();
}

// Devuelve el sitio con su estado y el módulo al que está asignado (NULL si está en el inventario sin asignar)
function buscarSitio($conn, $id)
{
    $stmt = $conn->prepare('SELECT sj.id, sj.estado, ms.modulo_id
                            FROM sitios_juego sj
                            LEFT JOIN modulos_sitios ms ON ms.sitio_id = sj.id
                            WHERE sj.id = :id');
    $stmt->execute(array(':id' => $id));
    return $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirSitios('error=solicitud');
}

$accion = $_POST['accion'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

// ELIMINAR
if ($accion === 'eliminar') {
    if (!$id || $id < 1) {
        redirigirSitios('error=datos');
    }

    $sitio = buscarSitio($conn, $id);
    if (!$sitio) {
        redirigirSitios('error=no_encontrado');
    }

    // Si está en un módulo y funciona, el módulo pierde un sitio: no puede dejar sin sitio a una ocupación o reserva
    if ($sitio['modulo_id'] !== null && $sitio['estado'] === 'Operativo' && !moduloPuedePerderSitios($conn, $sitio['modulo_id'], 1)) {
        redirigirSitios('error=capacidad');
    }

    try {
        // modulos_sitios tiene ON DELETE CASCADE: la asignación se borra con el sitio
        $stmt = $conn->prepare('DELETE FROM sitios_juego WHERE id = :id');
        $stmt->execute(array(':id' => $id));
    } catch (PDOException $e) {
        error_log('Error al eliminar sitio: ' . $e->getMessage());
        redirigirSitios('error=base_datos');
    }

    redirigirSitios('ok=eliminado');
}

// CREAR Y ACTUALIZAR
if ($accion !== 'crear' && $accion !== 'actualizar') {
    redirigirSitios('error=solicitud');
}
$esAlta = $accion === 'crear';

if (!$esAlta && (!$id || $id < 1)) {
    redirigirSitios('error=datos');
}

// 1. Validar los datos
$nombre = $_POST['nom'] ?? '';
$tipo = $_POST['tipus'] ?? '';
$moduloId = $_POST['modulo_id'] ?? '';

$error = validarDatosSitio($nombre, $tipo, $moduloId);
if ($error !== '') {
    redirigirSitios('error=' . $error);
}
$nombre = strtoupper(trim($nombre));
$moduloNuevo = $moduloId === '' ? null : (int) $moduloId;

// 2. Si se asigna a un módulo, el módulo tiene que existir
if ($moduloNuevo !== null) {
    $stmt = $conn->prepare('SELECT id FROM modulos WHERE id = :id');
    $stmt->execute(array(':id' => $moduloNuevo));
    if (!$stmt->fetch()) {
        redirigirSitios('error=modulo');
    }
}

// 3. El nombre del sitio es único en todo el inventario
$stmt = $conn->prepare('SELECT id FROM sitios_juego WHERE nom = :nom AND id <> :id');
$stmt->bindValue(':nom', $nombre);
$stmt->bindValue(':id', $esAlta ? 0 : $id, PDO::PARAM_INT);
$stmt->execute();
if ($stmt->fetch()) {
    redirigirSitios('error=duplicado');
}

// 4. Al modificar, comprobar el cambio de módulo
$moduloAnterior = null;
if (!$esAlta) {
    $sitio = buscarSitio($conn, $id);
    if (!$sitio) {
        redirigirSitios('error=no_encontrado');
    }
    $moduloAnterior = $sitio['modulo_id'] === null ? null : (int) $sitio['modulo_id'];

    if ($moduloAnterior !== $moduloNuevo) {
        // Un sitio averiado no se puede poner en ningún módulo hasta que lo reparen
        if ($moduloNuevo !== null && $sitio['estado'] !== 'Operativo') {
            redirigirSitios('error=averiado');
        }
        // El módulo del que sale no puede quedarse sin sitio para sus ocupaciones o reservas
        if ($moduloAnterior !== null && $sitio['estado'] === 'Operativo' && !moduloPuedePerderSitios($conn, $moduloAnterior, 1)) {
            redirigirSitios('error=capacidad');
        }
    }
}

// 5. Guardar el sitio y su asignación en una transacción (o se guarda todo o nada)
try {
    $conn->beginTransaction();

    if ($esAlta) {
        // Los sitios nuevos entran al inventario como operativos
        $stmt = $conn->prepare("INSERT INTO sitios_juego (nom, tipus, estado) VALUES (:nom, :tipus, 'Operativo')");
        $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo));
        $id = (int) $conn->lastInsertId();
    } else {
        $stmt = $conn->prepare('UPDATE sitios_juego SET nom = :nom, tipus = :tipus WHERE id = :id');
        $stmt->execute(array(':nom' => $nombre, ':tipus' => $tipo, ':id' => $id));
    }

    // La asignación se rehace solo si el módulo ha cambiado
    if ($esAlta || $moduloAnterior !== $moduloNuevo) {
        $stmt = $conn->prepare('DELETE FROM modulos_sitios WHERE sitio_id = :sitio_id');
        $stmt->execute(array(':sitio_id' => $id));

        if ($moduloNuevo !== null) {
            $stmt = $conn->prepare('INSERT INTO modulos_sitios (sitio_id, modulo_id) VALUES (:sitio_id, :modulo_id)');
            $stmt->execute(array(':sitio_id' => $id, ':modulo_id' => $moduloNuevo));
        }
    }

    $conn->commit();
} catch (PDOException $e) {
    $conn->rollBack();
    if ($e->getCode() === '23000') {
        redirigirSitios('error=duplicado');
    }
    error_log('Error al guardar sitio: ' . $e->getMessage());
    redirigirSitios('error=base_datos');
}

redirigirSitios($esAlta ? 'ok=creado' : 'ok=actualizado');

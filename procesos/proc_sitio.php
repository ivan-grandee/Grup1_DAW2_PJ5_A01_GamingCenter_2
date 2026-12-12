<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_modulo.php');
require_once(__DIR__ . '/../config/conexion.php');

// El gamemaster entra solo para asignar y quitar sitios, y mantenimiento solo para averiar y reparar.
// El resto de acciones son del admin (cada bloque comprueba su rol más abajo).
requerirRol(array('admin', 'gamemaster', 'mantenimiento'));

function redirigirSitios($resultado)
{
    header('Location: ../vistas/sitios.php?' . $resultado);
    exit();
}

function redirigirMantenimiento($resultado)
{
    header('Location: ../vistas/mantenimiento.php?' . $resultado);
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

// AVERIAR Y REPARAR (mantenimiento).
// Averiar: el sitio pasa a "Fuera de servicio" y se desvincula de su módulo (sale de producción).
// Mientras esté averiado no se puede asignar a ningún módulo (asignar exige que sea Operativo).
// Reparar: vuelve a "Operativo" y queda en el inventario sin asignar, listo para cualquier módulo que lo necesite.
if ($accion === 'averiar' || $accion === 'reparar') {
    requerirRol(array('mantenimiento'));

    if (!$id || $id < 1) {
        redirigirMantenimiento('error=datos');
    }
    $sitio = buscarSitio($conn, $id);
    if (!$sitio) {
        redirigirMantenimiento('error=no_encontrado');
    }

    $estadoNuevo = $accion === 'averiar' ? 'Fuera de servicio' : 'Operativo';
    if ($sitio['estado'] === $estadoNuevo) {
        redirigirMantenimiento('error=mismo_estado');
    }

    if ($accion === 'reparar') {
        $stmt = $conn->prepare("UPDATE sitios_juego SET estado = 'Operativo' WHERE id = :id");
        $stmt->execute(array(':id' => $id));
        redirigirMantenimiento('ok=reparado');
    }

    // Averiar: el cambio de estado y la desvinculación van juntos en una transacción (o se hacen los dos o ninguno)
    try {
        $conn->beginTransaction();
        $stmt = $conn->prepare("UPDATE sitios_juego SET estado = 'Fuera de servicio' WHERE id = :id");
        $stmt->execute(array(':id' => $id));
        $stmt = $conn->prepare('DELETE FROM modulos_sitios WHERE sitio_id = :sitio_id');
        $stmt->execute(array(':sitio_id' => $id));
        $conn->commit();
    } catch (PDOException $e) {
        $conn->rollBack();
        error_log('Error al averiar sitio: ' . $e->getMessage());
        redirigirMantenimiento('error=base_datos');
    }

    // Una avería no se puede impedir: el sitio se retira igualmente. Pero si su módulo se queda corto
    // para una ocupación en curso o una reserva, se avisa para que un gamemaster añada otro sitio del inventario.
    if ($sitio['modulo_id'] !== null && !moduloPuedePerderSitios($conn, $sitio['modulo_id'], 0)) {
        redirigirMantenimiento('ok=averiado_aviso');
    }
    redirigirMantenimiento('ok=averiado');
}

// Las acciones que quedan no son de mantenimiento
requerirRol(array('admin', 'gamemaster'));

// ASIGNAR: un sitio libre del inventario pasa a un módulo (los sitios no se crean de la nada, salen del inventario)
if ($accion === 'asignar') {
    $moduloId = filter_var($_POST['modulo_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !$moduloId || $moduloId < 1) {
        redirigirSitios('error=datos');
    }

    $sitio = buscarSitio($conn, $id);
    if (!$sitio) {
        redirigirSitios('error=no_encontrado');
    }
    if ($sitio['modulo_id'] !== null) {
        redirigirSitios('error=ya_asignado');
    }
    if ($sitio['estado'] !== 'Operativo') {
        redirigirSitios('error=averiado');
    }

    $stmt = $conn->prepare('SELECT id FROM modulos WHERE id = :id');
    $stmt->execute(array(':id' => $moduloId));
    if (!$stmt->fetch()) {
        redirigirSitios('error=modulo');
    }

    try {
        $stmt = $conn->prepare('INSERT INTO modulos_sitios (sitio_id, modulo_id) VALUES (:sitio_id, :modulo_id)');
        $stmt->execute(array(':sitio_id' => $id, ':modulo_id' => $moduloId));
    } catch (PDOException $e) {
        // sitio_id es la clave primaria: si otro gamemaster lo ha asignado justo antes, da error de duplicado
        if ($e->getCode() === '23000') {
            redirigirSitios('error=ya_asignado');
        }
        error_log('Error al asignar sitio: ' . $e->getMessage());
        redirigirSitios('error=base_datos');
    }

    redirigirSitios('ok=asignado');
}

// QUITAR: el sitio sale del módulo y vuelve al inventario sin asignar
if ($accion === 'quitar') {
    if (!$id || $id < 1) {
        redirigirSitios('error=datos');
    }

    $sitio = buscarSitio($conn, $id);
    if (!$sitio) {
        redirigirSitios('error=no_encontrado');
    }
    if ($sitio['modulo_id'] === null) {
        redirigirSitios('error=sin_asignar');
    }

    // El módulo no puede quedarse sin sitio para una ocupación en curso o una reserva
    if ($sitio['estado'] === 'Operativo' && !moduloPuedePerderSitios($conn, $sitio['modulo_id'], 1)) {
        redirigirSitios('error=capacidad');
    }

    $stmt = $conn->prepare('DELETE FROM modulos_sitios WHERE sitio_id = :sitio_id');
    $stmt->execute(array(':sitio_id' => $id));

    redirigirSitios('ok=quitado');
}

// A partir de aquí (crear, modificar y eliminar sitios) solo puede el admin
requerirRol(array('admin'));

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

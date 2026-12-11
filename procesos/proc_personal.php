<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_personal.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));

function redirigirPersonal($resultado)
{
    header('Location: ../vistas/personal.php?' . $resultado);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirPersonal('error=solicitud');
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

// 1. Recoger los datos del formulario
$nombre = $_POST['nom'] ?? '';
$apellido = $_POST['cognom'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$rol = $_POST['rol'] ?? '';
$esAlta = $accion === 'crear';

if (!$esAlta && (!$id || $id < 1)) {
    redirigirPersonal('error=datos');
}

// 2. Validar en el servidor (aunque el navegador ya lo haya validado, se puede saltar)
$error = validarDatosPersonal($nombre, $apellido, $username, $password, $rol, $esAlta);
if ($error !== '') {
    redirigirPersonal('error=' . $error);
}

$nombre = trim($nombre);
$apellido = trim($apellido);
$username = trim($username);

// El administrador no se puede quitar a sí mismo el rol de admin, para no quedarse sin acceso
if (!$esAlta && $id === (int) $_SESSION['personal_id'] && $rol !== 'admin') {
    redirigirPersonal('error=propio_rol');
}

// 3. Comprobar que el nombre de usuario no lo tenga otra persona.
//    Al modificar se excluye el propio usuario (id <> :id), si no siempre se encontraría a sí mismo.
$stmt = $conn->prepare('SELECT id FROM personal WHERE username = :username AND id <> :id');
$stmt->bindValue(':username', $username);
$stmt->bindValue(':id', $esAlta ? 0 : $id, PDO::PARAM_INT);
$stmt->execute();
if ($stmt->fetch()) {
    redirigirPersonal('error=duplicado');
}

// 4. Guardar con consultas preparadas: los datos van separados del SQL, así no hay inyección SQL
try {
    if ($esAlta) {
        // La contraseña nunca se guarda en texto plano: password_hash genera un hash bcrypt con sal aleatoria
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO personal (nom, cognom, username, password, rol) VALUES (:nom, :cognom, :username, :password, :rol)');
        $stmt->execute(array(':nom' => $nombre, ':cognom' => $apellido, ':username' => $username, ':password' => $hash, ':rol' => $rol));
    } else {
        $comprobar = $conn->prepare('SELECT id FROM personal WHERE id = :id');
        $comprobar->execute(array(':id' => $id));
        if (!$comprobar->fetch()) {
            redirigirPersonal('error=no_encontrado');
        }

        if ($password === '') {
            // Contraseña vacía al modificar = se mantiene la que tenía
            $stmt = $conn->prepare('UPDATE personal SET nom = :nom, cognom = :cognom, username = :username, rol = :rol WHERE id = :id');
            $stmt->execute(array(':nom' => $nombre, ':cognom' => $apellido, ':username' => $username, ':rol' => $rol, ':id' => $id));
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE personal SET nom = :nom, cognom = :cognom, username = :username, password = :password, rol = :rol WHERE id = :id');
            $stmt->execute(array(':nom' => $nombre, ':cognom' => $apellido, ':username' => $username, ':password' => $hash, ':rol' => $rol, ':id' => $id));
        }
    }
} catch (PDOException $e) {
    // 23000 = se ha saltado una restricción UNIQUE. Puede pasar si dos admins crean el mismo usuario a la vez.
    if ($e->getCode() === '23000') {
        redirigirPersonal('error=duplicado');
    }
    error_log('Error al guardar personal: ' . $e->getMessage());
    redirigirPersonal('error=base_datos');
}

redirigirPersonal($accion === 'crear' ? 'ok=creado' : 'ok=actualizado');
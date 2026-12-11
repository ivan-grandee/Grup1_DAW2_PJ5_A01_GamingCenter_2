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

    // El administrador no se puede eliminar a sí mismo
    if ($id === (int) $_SESSION['personal_id']) {
        redirigirPersonal('error=propio_borrado');
    }

    $stmt = $conn->prepare('SELECT id FROM personal WHERE id = :id');
    $stmt->execute(array(':id' => $id));
    if (!$stmt->fetch()) {
        redirigirPersonal('error=no_encontrado');
    }

    // Ocupaciones activas del usuario: las que todavía no han acabado (en curso o reservas futuras)
    $stmt = $conn->prepare('SELECT COUNT(*) FROM ocupaciones WHERE personal_id = :id AND data_fi > NOW()');
    $stmt->execute(array(':id' => $id));
    $activas = (int) $stmt->fetchColumn();

    // Si tiene ocupaciones activas hay que indicar a qué gamemaster pasan
    $nuevoGamemaster = null;
    if ($activas > 0) {
        $reasignarA = filter_var($_POST['reasignar_a'] ?? null, FILTER_VALIDATE_INT);
        if (!$reasignarA || $reasignarA === $id) {
            redirigirPersonal('error=reasignar');
        }
        $stmt = $conn->prepare("SELECT id, nom, cognom FROM personal WHERE id = :id AND rol = 'gamemaster'");
        $stmt->execute(array(':id' => $reasignarA));
        $nuevoGamemaster = $stmt->fetch();
        if (!$nuevoGamemaster) {
            redirigirPersonal('error=reasignar');
        }
    }

    // Transacción: o se hacen los dos pasos (reasignar y borrar) o no se hace ninguno
    try {
        $conn->beginTransaction();

        // 1. Las ocupaciones en curso y las reservas pasan al gamemaster elegido (también su nombre)
        if ($nuevoGamemaster) {
            $stmt = $conn->prepare('UPDATE ocupaciones
                                    SET personal_id = :nuevo_id, personal_nombre = :nuevo_nombre
                                    WHERE personal_id = :id AND data_fi > NOW()');
            $stmt->execute(array(
                ':nuevo_id' => $nuevoGamemaster['id'],
                ':nuevo_nombre' => trim($nuevoGamemaster['nom'] . ' ' . $nuevoGamemaster['cognom']),
                ':id' => $id
            ));
        }

        // 2. Se borra el usuario. Las ocupaciones finalizadas se quedan en el histórico:
        //    la base de datos pone su personal_id a NULL (ON DELETE SET NULL) y se conserva personal_nombre.
        $stmt = $conn->prepare('DELETE FROM personal WHERE id = :id');
        $stmt->execute(array(':id' => $id));

        $conn->commit();
    } catch (PDOException $e) {
        // Si algo falla se deshace todo lo hecho dentro de la transacción
        $conn->rollBack();
        error_log('Error al eliminar personal: ' . $e->getMessage());
        redirigirPersonal('error=base_datos');
    }

    redirigirPersonal('ok=eliminado');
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

// Si se quita el rol de gamemaster a alguien con ocupaciones en curso o reservas, nadie podría liberarlas.
// En ese caso no se permite: hay que esperar a que acaben o eliminarlo reasignándolas.
if (!$esAlta && $rol !== 'gamemaster') {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM ocupaciones WHERE personal_id = :id AND data_fi > NOW()');
    $stmt->execute(array(':id' => $id));
    if ((int) $stmt->fetchColumn() > 0) {
        redirigirPersonal('error=rol_activas');
    }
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
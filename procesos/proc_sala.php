<?php

require_once(__DIR__ . '/../includes/proteger.php');
require_once(__DIR__ . '/../validaciones/validar_sala.php');
require_once(__DIR__ . '/../config/conexion.php');

requerirRol(array('admin'));

// Carpeta donde se guardan las imágenes (ruta relativa a la raíz del proyecto, es lo que se guarda en la BD)
define('CARPETA_IMAGENES_SALAS', 'uploads/salas/');

function redirigirSalas($resultado)
{
    header('Location: ../vistas/salas.php?' . $resultado);
    exit();
}

// Mueve la imagen subida a uploads/salas/ con un nombre NUEVO y ÚNICO y devuelve su ruta.
// Aquí está la "magia": el nombre original del archivo no se usa nunca, así dos imágenes
// que se llamen igual en el ordenador del administrador nunca se pisan en el servidor.
function guardarImagenSala($archivo)
{
    $extension = obtenerExtensionImagen($archivo['tmp_name']);
    $nombreArchivo = 'sala_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $ruta = CARPETA_IMAGENES_SALAS . $nombreArchivo;

    // Si la carpeta no existe (por ejemplo, en un clon nuevo del repositorio), se crea
    $carpeta = __DIR__ . '/../' . CARPETA_IMAGENES_SALAS;
    if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) {
        return '';
    }

    if (!move_uploaded_file($archivo['tmp_name'], __DIR__ . '/../' . $ruta)) {
        return '';
    }
    return $ruta;
}

// Borra del disco una imagen de sala (solo si está dentro de uploads/salas/)
function borrarImagenSala($ruta)
{
    if ($ruta !== null && strpos($ruta, CARPETA_IMAGENES_SALAS) === 0 && is_file(__DIR__ . '/../' . $ruta)) {
        unlink(__DIR__ . '/../' . $ruta);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirSalas('error=solicitud');
}

// Si el archivo supera post_max_size del php.ini, PHP descarta todo el formulario y $_POST llega vacío
if (empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
    redirigirSalas('error=imagen_tamano');
}

$accion = $_POST['accion'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

// ELIMINAR
if ($accion === 'eliminar') {
    if (!$id || $id < 1) {
        redirigirSalas('error=datos');
    }

    // Una sala con módulos no se puede eliminar (la clave foránea también lo impide)
    $modulos = $conn->prepare('SELECT COUNT(*) FROM modulos WHERE sala_id = :id');
    $modulos->execute(array(':id' => $id));
    if ((int) $modulos->fetchColumn() > 0) {
        redirigirSalas('error=con_modulos');
    }

    $stmt = $conn->prepare('SELECT foto_sala_ruta FROM salas WHERE id = :id');
    $stmt->execute(array(':id' => $id));
    $sala = $stmt->fetch();
    if (!$sala) {
        redirigirSalas('error=no_encontrada');
    }

    try {
        $stmt = $conn->prepare('DELETE FROM salas WHERE id = :id');
        $stmt->execute(array(':id' => $id));
    } catch (PDOException $e) {
        error_log('Error al eliminar sala: ' . $e->getMessage());
        redirigirSalas('error=base_datos');
    }

    // Se borra también su imagen del disco
    borrarImagenSala($sala['foto_sala_ruta']);
    redirigirSalas('ok=eliminada');
}

// CREAR Y ACTUALIZAR
if ($accion !== 'crear' && $accion !== 'actualizar') {
    redirigirSalas('error=solicitud');
}
$esAlta = $accion === 'crear';

if (!$esAlta && (!$id || $id < 1)) {
    redirigirSalas('error=datos');
}

// 1. Validar nombre, tipo e imagen
$nombre = $_POST['nom'] ?? '';
$tipo = $_POST['tipus'] ?? '';
$archivo = $_FILES['foto'] ?? null;

$error = validarDatosSala($nombre, $tipo);
if ($error === '') {
    $error = validarImagenSala($archivo);
}
if ($error !== '') {
    redirigirSalas('error=' . $error);
}
$nombre = trim($nombre);
$hayImagenNueva = $archivo !== null && $archivo['error'] === UPLOAD_ERR_OK;

// 2. Al modificar, se busca la sala para saber cuál era su imagen anterior
$rutaAnterior = null;
if (!$esAlta) {
    $stmt = $conn->prepare('SELECT foto_sala_ruta FROM salas WHERE id = :id');
    $stmt->execute(array(':id' => $id));
    $sala = $stmt->fetch();
    if (!$sala) {
        redirigirSalas('error=no_encontrada');
    }
    $rutaAnterior = $sala['foto_sala_ruta'];
}

// 3. Comprobar que no haya otra sala con el mismo nombre
$stmt = $conn->prepare('SELECT id FROM salas WHERE nom = :nom AND id <> :id');
$stmt->bindValue(':nom', $nombre);
$stmt->bindValue(':id', $esAlta ? 0 : $id, PDO::PARAM_INT);
$stmt->execute();
if ($stmt->fetch()) {
    redirigirSalas('error=duplicada');
}

// 4. Si se ha subido una imagen, se guarda en el disco con un nombre único
$rutaNueva = null;
if ($hayImagenNueva) {
    $rutaNueva = guardarImagenSala($archivo);
    if ($rutaNueva === '') {
        redirigirSalas('error=imagen');
    }
}

// 5. Guardar en la base de datos. Si no hay imagen nueva se mantiene la anterior.
try {
    if ($esAlta) {
        $stmt = $conn->prepare('INSERT INTO salas (nom, foto_sala_ruta, tipus) VALUES (:nom, :foto, :tipus)');
        $stmt->execute(array(':nom' => $nombre, ':foto' => $rutaNueva, ':tipus' => $tipo));
    } else {
        $stmt = $conn->prepare('UPDATE salas SET nom = :nom, foto_sala_ruta = :foto, tipus = :tipus WHERE id = :id');
        $stmt->execute(array(
            ':nom' => $nombre,
            ':foto' => $hayImagenNueva ? $rutaNueva : $rutaAnterior,
            ':tipus' => $tipo,
            ':id' => $id
        ));
    }
} catch (PDOException $e) {
    // Si falla la BD, se borra la imagen que acabamos de subir para no dejar archivos sueltos
    borrarImagenSala($rutaNueva);
    error_log('Error al guardar sala: ' . $e->getMessage());
    redirigirSalas('error=base_datos');
}

// 6. Si la imagen se ha cambiado, se borra la anterior del disco
if ($hayImagenNueva) {
    borrarImagenSala($rutaAnterior);
}

redirigirSalas($esAlta ? 'ok=creada' : 'ok=actualizada');

<?php

// Valida el nombre y el tipo de la sala.
// Devuelve '' si todo es correcto o el código del error (se muestra en vistas/salas.php).
function validarDatosSala($nombre, $tipo)
{
    if (!is_string($nombre) || !is_string($tipo)) {
        return 'datos';
    }

    $nombre = trim($nombre);
    if ($nombre === '' || mb_strlen($nombre) > 30) {
        return 'nombre';
    }

    if (!in_array($tipo, obtenerTiposSala(), true)) {
        return 'tipo';
    }

    return '';
}

// Valida la imagen subida en $_FILES['foto'].
// Devuelve '' si es correcta o si no se ha subido ninguna (la imagen es opcional).
function validarImagenSala($archivo)
{
    // No se ha elegido ningún archivo: no es un error, simplemente no se cambia la imagen
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    // El archivo supera el límite de upload_max_filesize del php.ini
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'imagen_tamano';
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return 'imagen';
    }

    // Máximo 2 MB
    if ($archivo['size'] > 2 * 1024 * 1024) {
        return 'imagen_tamano';
    }

    // Se comprueba el tipo real del contenido, no la extensión (la extensión se puede cambiar a mano)
    if (obtenerExtensionImagen($archivo['tmp_name']) === '') {
        return 'imagen_tipo';
    }

    return '';
}

// Devuelve la extensión según el tipo real de la imagen, o '' si no es una imagen permitida
function obtenerExtensionImagen($rutaArchivo)
{
    $tiposPermitidos = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    );

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $tipo = $finfo->file($rutaArchivo);

    return $tiposPermitidos[$tipo] ?? '';
}

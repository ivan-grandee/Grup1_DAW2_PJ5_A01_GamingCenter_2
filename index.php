<?php

session_start();
require_once(__DIR__ . '/includes/funciones.php');

if (isset($_SESSION['personal_id']) && isset($_SESSION['rol'])) {
    header('Location: ./vistas/' . paginaInicioRol($_SESSION['rol']));
} else {
    header('Location: ./vistas/login.php');
}
exit();

<?php

session_start();

if (isset($_SESSION['personal_id'])) {
    header('Location: ./vistas/bienvenida.php');
} else {
    header('Location: ./vistas/login.php');  
}
exit();
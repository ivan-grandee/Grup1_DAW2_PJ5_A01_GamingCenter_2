<?php
$servername = "localhost:3306";
$dbusername = "root";
$dbpassword = "";
$dbname = "gaming_center_app";

// PHP y MySQL usan la misma zona horaria para que "ahora" sea igual en los dos
date_default_timezone_set('Europe/Madrid');

try {
    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",$dbusername,$dbpassword);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conn->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $e) {
    die("Error en la conexión a la base de datos: " . $e->getMessage());
}

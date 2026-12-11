<?php
session_start();

require_once(__DIR__ . '/../includes/funciones.php');
require_once(__DIR__ . '/../validaciones/validar_login.php');
require_once(__DIR__ . '/../config/conexion.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/login.php');
    exit();
}

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$error = validarCamposLogin($username,$password);

if ($error !== '') {
    header('Location: ../vistas/login.php?error=campos');
    exit();
}

$username = trim($username);


$sql = "SELECT id, nom, cognom, username, password, rol FROM personal WHERE username = :username"; 
$stmt = $conn->prepare($sql);
$stmt->bindParam(':username', $username);
$stmt->execute();
$personal = $stmt->fetch();

if ($personal && password_verify($password, $personal['password'])) {  

    // Nuevo id de sesión al entrar para evitar que se reutilice una sesión anterior
    session_regenerate_id(true);
    $_SESSION['personal_id'] = $personal['id'];
    $_SESSION['username'] = $personal['username'];
    $_SESSION['nombre'] = trim($personal['nom'] . ' ' . $personal['cognom']);
    $_SESSION['rol'] = $personal['rol'];

    // Cada rol empieza en su propia página
    header('Location: ../vistas/' . paginaInicioRol($personal['rol']));
    exit();

}

header('Location: ../vistas/login.php?error=credenciales');
exit();
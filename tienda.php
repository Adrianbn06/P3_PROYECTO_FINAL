<?php

require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$librosTienda = [];
$idUsuarioActual = 3;

$minimoVentasViernes = 5;
$descuentoViernes = 40;
$porcentajeAutor = 80;
$diaSimulado = -1;



try{
    
    $pdo = conectar();










}catch(PDOException $exception){
    $error = 'No se pudo conectar con la base de datos';
}
?>
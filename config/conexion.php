<?php
$host = 'localhost';
$usuario = 'root';
$clave = '';
$bd = 'biblioteca_db';

$conexion = mysqli_connect($host, $usuario, $$clave, $bd);

if(!$conexion){
    die('Error de conexion: ' . mysqli_connect_error());
}

?>
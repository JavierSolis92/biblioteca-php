<?php
$host = 'localhost';
$usuario = 'root';
$password = '';
$bd = 'biblioteca_db';

$conexion = mysqli_connect($host, $usuario, $password, $bd);

if(!$conexion){
    die('Error de conexion: ' . mysqli_connect_error());
}

?>
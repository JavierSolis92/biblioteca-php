<?php

function limpiarTexto(string $valor): string
{
    return stripslashes(trim($valor));
}

function calcularFechaDevolucion(string $fechaBase = '', int $dias = 7): string
{
    $timestamp = $fechaBase !== '' ? strtotime($fechaBase) : time();
    if ($timestamp === false) {
        $timestamp = time();
    }

    return date('Y-m-d', strtotime('+' . $dias . ' days', $timestamp));
}

function iniciarSesionSiNoExiste(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function requerirRol(string $rolEsperado): void
{
    iniciarSesionSiNoExiste();

    if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== $rolEsperado) {
        header('Location: login.php');
        exit;
    }
}
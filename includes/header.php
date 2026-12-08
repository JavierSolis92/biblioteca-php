<?php
require_once __DIR__ . '/funciones.php';

iniciarSesionSiNoExiste();

$usuarioNombre = $_SESSION['usuario_nombre'] ?? '';
$rolActual = $_SESSION['rol'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar bg-light border-bottom mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="index.php" class="navbar-brand m-0 fw-semibold">Biblioteca</a>

        <div class="d-flex align-items-center gap-3">
            <?php if ($usuarioNombre !== '') : ?>
                <span class="small text-muted">
                    <strong><?php echo htmlspecialchars($usuarioNombre); ?></strong>
                    <?php if ($rolActual !== '') : ?>
                        (<?php echo htmlspecialchars($rolActual); ?>)
                    <?php endif; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
            <?php else : ?>
                <span class="small text-muted">Invitado</span>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container flex-grow-1 mb-5">
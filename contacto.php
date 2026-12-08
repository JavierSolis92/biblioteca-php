<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

iniciarSesionSiNoExiste();

$error = '';
$nombre = '';
$email = '';
$mensaje = '';
$consultaEnviada = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = limpiarTexto($_POST['nombre'] ?? '');
    $email = limpiarTexto($_POST['email'] ?? '');
    $mensaje = limpiarTexto($_POST['mensaje'] ?? '');

    if ($nombre === '' || $email === '' || $mensaje === '') {
        $error = 'Completá nombre, correo y mensaje.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresá un correo electrónico válido.';
    } else {
        $consultaEnviada = [
            'nombre' => $nombre,
            'email' => $email,
            'mensaje' => $mensaje,
        ];

        $nombre = '';
        $email = '';
        $mensaje = '';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Contacto</h1>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
        </div>

        <?php if ($error !== '') : ?>
            <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" novalidate autocomplete="off">
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre</label>
                <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($nombre); ?>">
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Correo electrónico</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>">
            </div>

            <div class="mb-3">
                <label for="mensaje" class="form-label">Mensaje</label>
                <textarea id="mensaje" name="mensaje" rows="4" class="form-control"><?php echo htmlspecialchars($mensaje); ?></textarea>
            </div>

            <button type="submit" class="btn btn-dark w-100">Enviar</button>
        </form>

        <?php if ($consultaEnviada !== null) : ?>
            <div class="card mt-4">
                <div class="card-body">
                    <h2 class="h6 mb-3">Consulta enviada (simulación de correo)</h2>
                    <p class="mb-1">Nombre: <?php echo htmlspecialchars($consultaEnviada['nombre']); ?></p>
                    <p class="mb-1">Correo: <?php echo htmlspecialchars($consultaEnviada['email']); ?></p>
                    <p class="mb-0">Mensaje: <?php echo nl2br(htmlspecialchars($consultaEnviada['mensaje'])); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
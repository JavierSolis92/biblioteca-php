<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/conexion.php';

$error = '';
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmar = $_POST['password_confirmar'] ?? '';

    if ($nombre === '' || $email === '' || $password === '') {
        $error = 'Completá nombre, correo y contraseña.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresá un correo electrónico válido.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($password !== $passwordConfirmar) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $stmt = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'Ya existe una cuenta registrada con ese correo.';
        } else {
            $rol = 'socio';

            $insert = mysqli_prepare(
                $conexion,
                'INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($insert, 'ssss', $nombre, $email, $password, $rol);

            if (mysqli_stmt_execute($insert)) {
                $_SESSION['usuario_id'] = mysqli_insert_id($conexion);
                $_SESSION['usuario_nombre'] = $nombre;
                $_SESSION['rol'] = $rol;

                mysqli_stmt_close($insert);
                mysqli_stmt_close($stmt);
                header('Location: index.php');
                exit;
            } else {
                $error = 'No se pudo completar el registro.';
            }

            mysqli_stmt_close($insert);
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<main class="container flex-grow-1 d-flex align-items-center py-4">
    <div class="row justify-content-center w-100">
        <div class="col-md-5">
            <h1 class="h3 mb-4">Registro</h1>

            <?php if ($error !== '') : ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($nombre); ?>">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="password_confirmar" class="form-label">Confirmar contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" class="form-control">
                </div>

                <button type="submit" class="btn btn-dark w-100">Registrarse</button>
            </form>

            <p class="mt-3 small text-muted text-center">
                ¿Tenes cuenta? <a href="#">Iniciar sesión</a>
            </p>

        </div>
    </div>

<?php
require_once __DIR__ . '/includes/footer.php';
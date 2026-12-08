<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

iniciarSesionSiNoExiste();

$error = '';
$recordarEmail = isset($_COOKIE['recordar_email']);
$email = $recordarEmail ? limpiarTexto($_COOKIE['recordar_email']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = limpiarTexto($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $recordarEmail = isset($_POST['recordar_email']);

    if ($email === '' || $password === '') {
        $error = 'Completá tu correo y contraseña.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresá un correo electrónico válido.';
    } else {
        $stmt = mysqli_prepare( $conexion, 'SELECT id, nombre, email, password, rol FROM usuarios WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);

        if ($usuario && $password === $usuario['password']) {
            if ($recordarEmail) {
                setcookie('recordar_email', $usuario['email'], time() + 60 * 60 * 24 * 30, '/');
            } else {
                setcookie('recordar_email', '', time() - 3600, '/');
            }

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['rol'] = $usuario['rol'];

            mysqli_stmt_close($stmt);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Correo o contraseña incorrectos.';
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
    <title>Iniciar sesión - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<main class="container flex-grow-1 d-flex align-items-center py-4">
    <div class="row justify-content-center w-100">
        <div class="col-md-5">
            <h1 class="h3 mb-4">Iniciar sesión</h1>

            <?php if ($error !== '') : ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label">Correo electrónico</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control">
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" id="recordar_email" name="recordar_email" class="form-check-input" <?php echo $recordarEmail ? 'checked' : ''; ?>>
                    <label for="recordar_email" class="form-check-label">Recordar correo</label>
                </div>
                <button type="submit" class="btn btn-dark w-100">Ingresar</button>
            </form>

            <p class="mt-3 small text-muted text-center">¿No tenes cuenta? <a href="registro.php">Registrarse</a></p>
        </div>
    </div>

<?php
require_once __DIR__ . '/includes/footer.php';
<?php
require_once __DIR__ . '/includes/funciones.php';

iniciarSesionSiNoExiste();

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['rol'])) {
    header('Location: login.php');
    exit;
}

$rol = $_SESSION['rol'];

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="mb-4">Inicio</h1>

<?php if ($rol === 'administrador') : ?>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <a href="gestionLibros.php" class="stretched-link text-decoration-none text-dark fw-semibold fs-5">Gestión de libros</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <a href="prestamos.php" class="stretched-link text-decoration-none text-dark fw-semibold fs-5">Préstamos y devoluciones</a>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($rol === 'socio') : ?>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <a href="catalogo.php" class="stretched-link text-decoration-none text-dark fw-semibold fs-5">Catálogo de libros</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <a href="prestamos.php" class="stretched-link text-decoration-none text-dark fw-semibold fs-5">Mis préstamos</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <a href="contacto.php" class="stretched-link text-decoration-none text-dark fw-semibold fs-5">Contacto</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
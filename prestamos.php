<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

iniciarSesionSiNoExiste();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$rol = $_SESSION['rol'] ?? '';

if ($rol !== 'socio' && $rol !== 'administrador') {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $rol === 'administrador') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'devolver') {
        $prestamoId = (int) ($_POST['prestamo_id'] ?? 0);
        $estadoActivo = 'activo';

        $stmtBuscar = mysqli_prepare(
            $conexion,
            'SELECT id, libro_id FROM prestamos WHERE id = ? AND estado = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmtBuscar, 'is', $prestamoId, $estadoActivo);
        mysqli_stmt_execute($stmtBuscar);
        $resBuscar = mysqli_stmt_get_result($stmtBuscar);
        $prestamo = mysqli_fetch_assoc($resBuscar);
        mysqli_stmt_close($stmtBuscar);

        if ($prestamo) {
            $estadoDevuelto = 'devuelto';

            $stmtDev = mysqli_prepare(
                $conexion,
                'UPDATE prestamos SET estado = ? WHERE id = ?'
            );
            mysqli_stmt_bind_param($stmtDev, 'si', $estadoDevuelto, $prestamoId);
            $okDev = mysqli_stmt_execute($stmtDev);
            mysqli_stmt_close($stmtDev);

            if ($okDev) {
                $libroId = (int) $prestamo['libro_id'];
                $stmtStock = mysqli_prepare(
                    $conexion,
                    'UPDATE libros SET stock_disponible = stock_disponible + 1 WHERE id = ?'
                );
                mysqli_stmt_bind_param($stmtStock, 'i', $libroId);
                mysqli_stmt_execute($stmtStock);
                mysqli_stmt_close($stmtStock);

                header('Location: prestamos.php?devuelto=1');
                exit;
            }

            $error = 'No se pudo marcar la devolución.';
        }
    }
}

if ($rol === 'administrador') {
    $stmtList = mysqli_prepare(
        $conexion,
        'SELECT p.id, p.fecha_prestamo, p.fecha_devolucion, p.estado, l.titulo, u.nombre AS socio_nombre
         FROM prestamos p
         INNER JOIN libros l ON p.libro_id = l.id
         INNER JOIN usuarios u ON p.usuario_id = u.id
         ORDER BY p.id DESC'
    );
} else {
    $stmtList = mysqli_prepare(
        $conexion,
        'SELECT p.id, p.fecha_prestamo, p.fecha_devolucion, p.estado, l.titulo
         FROM prestamos p
         INNER JOIN libros l ON p.libro_id = l.id
         WHERE p.usuario_id = ?
         ORDER BY p.id DESC'
    );
    mysqli_stmt_bind_param($stmtList, 'i', $usuarioId);
}

mysqli_stmt_execute($stmtList);
$resultadoPrestamos = mysqli_stmt_get_result($stmtList);

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0"><?php echo $rol === 'administrador' ? 'Préstamos' : 'Mis préstamos'; ?></h1>
    <div class="d-flex gap-2">
        <?php if ($rol === 'socio') : ?>
            <a href="catalogo.php" class="btn btn-dark btn-sm">Ir al catálogo</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
    </div>
</div>

<?php if ($error !== '') : ?>
    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (isset($_GET['devuelto'])) : ?>
    <div class="alert alert-success" role="alert">Libro devuelto.</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead>
            <tr>
                <th>Libro</th>
                <?php if ($rol === 'administrador') : ?>
                    <th>Socio</th>
                <?php endif; ?>
                <th class="text-center">Estado</th>
                <th class="text-center">Fecha de préstamo</th>
                <th class="text-center">Fecha de devolución</th>
                <?php if ($rol === 'administrador') : ?>
                    <th class="text-end">Acción</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($resultadoPrestamos) === 0) : ?>
                <tr>
                    <td colspan="<?php echo $rol === 'administrador' ? '6' : '4'; ?>" class="text-center text-muted py-4">No hay préstamos para mostrar.</td>
                </tr>
            <?php else : ?>
                <?php while ($prestamo = mysqli_fetch_assoc($resultadoPrestamos)) : ?>
                    <?php $fechaDev = $prestamo['fecha_devolucion'] ?: calcularFechaDevolucion($prestamo['fecha_prestamo'], 7); ?>
                    <tr>
                        <td><?php echo htmlspecialchars($prestamo['titulo']); ?></td>
                        <?php if ($rol === 'administrador') : ?>
                            <td><?php echo htmlspecialchars($prestamo['socio_nombre']); ?></td>
                        <?php endif; ?>
                        <td class="text-center"><?php echo $prestamo['estado'] === 'activo' ? 'Prestado' : 'Devuelto'; ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($fechaDev); ?></td>
                        <?php if ($rol === 'administrador') : ?>
                            <td class="text-end">
                                <?php if ($prestamo['estado'] === 'activo') : ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="accion" value="devolver">
                                        <input type="hidden" name="prestamo_id" value="<?php echo (int) $prestamo['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark">Libro devuelto</button>
                                    </form>
                                <?php else : ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
mysqli_stmt_close($stmtList);
require_once __DIR__ . '/includes/footer.php';
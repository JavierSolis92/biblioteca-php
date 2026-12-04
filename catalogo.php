<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

requerirRol('socio');

$usuarioId = (int) $_SESSION['usuario_id'];
$error = '';
$buscar = limpiarTexto($_GET['buscar'] ?? '');
$porPagina = 5;
$pagina = (int) ($_GET['p'] ?? 1);
if ($pagina < 1) {
    $pagina = 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'prestar') {
        $libroId = (int) ($_POST['libro_id'] ?? 0);

        $stmtLibro = mysqli_prepare($conexion, 'SELECT id, stock_disponible FROM libros WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmtLibro, 'i', $libroId);
        mysqli_stmt_execute($stmtLibro);
        $resLibro = mysqli_stmt_get_result($stmtLibro);
        $libro = mysqli_fetch_assoc($resLibro);
        mysqli_stmt_close($stmtLibro);

        if (!$libro || (int) $libro['stock_disponible'] <= 0) {
            $error = 'No hay stock disponible.';
        } else {
            $estadoActivo = 'activo';
            $stmtYaTiene = mysqli_prepare(
                $conexion,
                'SELECT id FROM prestamos WHERE usuario_id = ? AND libro_id = ? AND estado = ? LIMIT 1'
            );
            mysqli_stmt_bind_param($stmtYaTiene, 'iis', $usuarioId, $libroId, $estadoActivo);
            mysqli_stmt_execute($stmtYaTiene);
            $resYaTiene = mysqli_stmt_get_result($stmtYaTiene);
            $yaPrestado = mysqli_fetch_assoc($resYaTiene);
            mysqli_stmt_close($stmtYaTiene);

            if ($yaPrestado) {
                $error = 'Ya tenés este libro prestado.';
            } else {
                $stmtStock = mysqli_prepare(
                    $conexion,
                    'UPDATE libros SET stock_disponible = stock_disponible - 1 WHERE id = ? AND stock_disponible > 0'
                );
                mysqli_stmt_bind_param($stmtStock, 'i', $libroId);
                mysqli_stmt_execute($stmtStock);
                $descontado = mysqli_stmt_affected_rows($stmtStock) > 0;
                mysqli_stmt_close($stmtStock);

                if ($descontado) {
                    $fechaHoy = date('Y-m-d');
                    $fechaDevolucion = calcularFechaDevolucion($fechaHoy, 7);

                    $stmtPrestamo = mysqli_prepare(
                        $conexion,
                        'INSERT INTO prestamos (usuario_id, libro_id, fecha_prestamo, fecha_devolucion, estado) VALUES (?, ?, ?, ?, ?)'
                    );
                    mysqli_stmt_bind_param($stmtPrestamo, 'iisss', $usuarioId, $libroId, $fechaHoy, $fechaDevolucion, $estadoActivo);

                    if (mysqli_stmt_execute($stmtPrestamo)) {
                        mysqli_stmt_close($stmtPrestamo);
                        $queryRedirect = 'catalogo.php?p=' . $pagina . '&ok=1';
                        if ($buscar !== '') {
                            $queryRedirect .= '&buscar=' . urlencode($buscar);
                        }
                        header('Location: ' . $queryRedirect);
                        exit;
                    }

                    mysqli_stmt_close($stmtPrestamo);
                }

                $error = 'No se pudo guardar el préstamo.';
            }
        }
    }
}

$prestadosActivos = [];
$stmtActivos = mysqli_prepare(
    $conexion,
    'SELECT libro_id FROM prestamos WHERE usuario_id = ? AND estado = ?'
);
$estadoActivo = 'activo';
mysqli_stmt_bind_param($stmtActivos, 'is', $usuarioId, $estadoActivo);
mysqli_stmt_execute($stmtActivos);
$resActivos = mysqli_stmt_get_result($stmtActivos);
while ($filaActiva = mysqli_fetch_assoc($resActivos)) {
    $prestadosActivos[(int) $filaActiva['libro_id']] = true;
}
mysqli_stmt_close($stmtActivos);

$likeBuscar = '%' . $buscar . '%';

if ($buscar !== '') {
    $stmtCount = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM libros WHERE titulo LIKE ? OR autor LIKE ?');
    mysqli_stmt_bind_param($stmtCount, 'ss', $likeBuscar, $likeBuscar);
} else {
    $stmtCount = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM libros');
}
mysqli_stmt_execute($stmtCount);
$resCount = mysqli_stmt_get_result($stmtCount);
$totalLibros = (int) (mysqli_fetch_assoc($resCount)['total'] ?? 0);
mysqli_stmt_close($stmtCount);

$totalPaginas = max(1, (int) ceil($totalLibros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;

if ($buscar !== '') {
    $stmtList = mysqli_prepare(
        $conexion,
        'SELECT id, titulo, autor, categoria, anio, stock_total, stock_disponible FROM libros WHERE titulo LIKE ? OR autor LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?'
    );
    mysqli_stmt_bind_param($stmtList, 'ssii', $likeBuscar, $likeBuscar, $porPagina, $offset);
} else {
    $stmtList = mysqli_prepare(
        $conexion,
        'SELECT id, titulo, autor, categoria, anio, stock_total, stock_disponible FROM libros ORDER BY id DESC LIMIT ? OFFSET ?'
    );
    mysqli_stmt_bind_param($stmtList, 'ii', $porPagina, $offset);
}
mysqli_stmt_execute($stmtList);
$resultadoLibros = mysqli_stmt_get_result($stmtList);

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Catálogo de libros</h1>
    <div class="d-flex gap-2">
        <a href="prestamos.php" class="btn btn-dark btn-sm">Mis préstamos</a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-9 col-md-10">
        <input type="text" name="buscar" class="form-control" placeholder="Buscar por título o autor" value="<?php echo htmlspecialchars($buscar); ?>">
    </div>
    <div class="col-sm-3 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-dark w-100">Buscar</button>
        <?php if ($buscar !== '') : ?>
            <a href="catalogo.php" class="btn btn-outline-secondary">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($error !== '') : ?>
    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (isset($_GET['ok'])) : ?>
    <div class="alert alert-success" role="alert">Préstamo registrado.</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead>
            <tr>
                <th>Título</th>
                <th>Autor</th>
                <th>Categoría</th>
                <th class="text-center">Año</th>
                <th class="text-center">Stock</th>
                <th class="text-end">Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($resultadoLibros) === 0) : ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">No hay libros para mostrar.</td>
                </tr>
            <?php else : ?>
                <?php while ($libro = mysqli_fetch_assoc($resultadoLibros)) : ?>
                    <?php
                    $idLibro = (int) $libro['id'];
                    $disponibles = (int) $libro['stock_disponible'];
                    $yaLoTengo = isset($prestadosActivos[$idLibro]);
                    $puedePedir = $disponibles > 0 && !$yaLoTengo;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                        <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                        <td><?php echo htmlspecialchars($libro['categoria']); ?></td>
                        <td class="text-center"><?php echo (int) $libro['anio']; ?></td>
                        <td class="text-center text-nowrap"><?php echo $disponibles . ' / ' . (int) $libro['stock_total']; ?></td>
                        <td class="text-end text-nowrap">
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="prestar">
                                <input type="hidden" name="libro_id" value="<?php echo $idLibro; ?>">
                                <button type="submit" class="btn btn-sm btn-dark" <?php echo $puedePedir ? '' : 'disabled'; ?>>Pedir prestado</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPaginas > 1) : ?>
    <nav aria-label="Paginación del catálogo">
        <ul class="pagination justify-content-center mb-0">
            <?php for ($i = 1; $i <= $totalPaginas; $i++) : ?>
                <?php
                $urlPagina = 'catalogo.php?p=' . $i;
                if ($buscar !== '') {
                    $urlPagina .= '&buscar=' . urlencode($buscar);
                }
                ?>
                <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo htmlspecialchars($urlPagina); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php
mysqli_stmt_close($stmtList);
require_once __DIR__ . '/includes/footer.php';
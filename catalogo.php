<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== 'socio') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$error = '';
$porPagina = 5;
$pagina = (int) ($_GET['p'] ?? 1);
if ($pagina < 1) {
    $pagina = 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar') {
    $libroId = (int) ($_POST['libro_id'] ?? 0);

    if ($libroId > 0) {
        if (in_array($libroId, $_SESSION['carrito'], true)) {
            $error = 'Ya agregaste este libro al préstamo.';
        } else {
            $_SESSION['carrito'][] = $libroId;
            header('Location: catalogo.php?p=' . $pagina);
            exit;
        }
    }
}

$stmtCount = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM libros');
mysqli_stmt_execute($stmtCount);
$resCount = mysqli_stmt_get_result($stmtCount);
$totalLibros = (int) (mysqli_fetch_assoc($resCount)['total'] ?? 0);
mysqli_stmt_close($stmtCount);

$totalPaginas = max(1, (int) ceil($totalLibros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;

$stmtList = mysqli_prepare(
    $conexion,
    'SELECT id, titulo, autor, categoria, anio, stock_total, stock_disponible FROM libros ORDER BY id DESC LIMIT ? OFFSET ?'
);
mysqli_stmt_bind_param($stmtList, 'ii', $porPagina, $offset);
mysqli_stmt_execute($stmtList);
$resultadoLibros = mysqli_stmt_get_result($stmtList);

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Catálogo de libros</h1>
    <div class="d-flex gap-2">
        <a href="prestamos.php" class="btn btn-dark btn-sm">Mis préstamos (<?php echo count($_SESSION['carrito']); ?>)</a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
    </div>
</div>

<?php if ($error !== '') : ?>
    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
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
                    $yaAgregado = in_array($idLibro, $_SESSION['carrito'], true);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                        <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                        <td><?php echo htmlspecialchars($libro['categoria']); ?></td>
                        <td class="text-center"><?php echo (int) $libro['anio']; ?></td>
                        <td class="text-center text-nowrap"><?php echo $disponibles . ' / ' . (int) $libro['stock_total']; ?></td>
                        <td class="text-end text-nowrap">
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="accion" value="agregar">
                                <input type="hidden" name="libro_id" value="<?php echo $idLibro; ?>">
                                <button type="submit" class="btn btn-sm btn-dark" <?php echo ($disponibles <= 0 || $yaAgregado) ? 'disabled' : ''; ?>>
                                    <?php echo $yaAgregado ? 'Agregado' : 'Agregar al préstamo'; ?>
                                </button>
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
                <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>">
                    <a class="page-link" href="catalogo.php?p=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php
mysqli_stmt_close($stmtList);
require_once __DIR__ . '/includes/footer.php';
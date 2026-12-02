<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== 'administrador') {
    header('Location: index.php');
    exit;
}

$error = '';
$porPagina = 5;
$pagina = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

$libroEditar = null;
if (isset($_GET['editar'])) {
    $idEditar = filter_var($_GET['editar'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idEditar !== false) {
        $stmtEdit = mysqli_prepare(
            $conexion,
            'SELECT id, titulo, autor, categoria, anio, stock_total, stock_disponible FROM libros WHERE id = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmtEdit, 'i', $idEditar);
        mysqli_stmt_execute($stmtEdit);
        $resEdit = mysqli_stmt_get_result($stmtEdit);
        $libroEditar = mysqli_fetch_assoc($resEdit) ?: null;
        mysqli_stmt_close($stmtEdit);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $titulo = trim($_POST['titulo'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $anio = filter_var($_POST['anio'] ?? '', FILTER_VALIDATE_INT);
        $stockTotal = filter_var($_POST['stock_total'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        if ($titulo === '' || $autor === '' || $categoria === '') {
            $error = 'Completá título, autor y categoría.';
        } elseif ($anio === false || $anio < 0 || $anio > (int) date('Y') + 1) {
            $error = 'Ingresá un año válido.';
        } elseif ($stockTotal === false) {
            $error = 'Ingresá un stock total válido (0 o mayor).';
        } elseif ($id !== false) {
            $stockDisponible = filter_var(
                $_POST['stock_disponible'] ?? '',
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );

            if ($stockDisponible === false) {
                $error = 'Ingresá un stock disponible válido (0 o mayor).';
            } elseif ($stockDisponible > $stockTotal) {
                $error = 'El stock disponible no puede ser mayor al stock total.';
            } else {
                $stmt = mysqli_prepare(
                    $conexion,
                    'UPDATE libros SET titulo = ?, autor = ?, categoria = ?, anio = ?, stock_total = ?, stock_disponible = ? WHERE id = ?'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssiiii',
                    $titulo,
                    $autor,
                    $categoria,
                    $anio,
                    $stockTotal,
                    $stockDisponible,
                    $id
                );
                if (!mysqli_stmt_execute($stmt)) {
                    $error = 'No se pudo actualizar el libro.';
                }
                mysqli_stmt_close($stmt);

                if ($error === '') {
                    header('Location: libros.php?p=' . $pagina);
                    exit;
                }
            }
        } else {
            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO libros (titulo, autor, categoria, anio, stock_total, stock_disponible) VALUES (?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'sssiii', $titulo, $autor, $categoria, $anio, $stockTotal, $stockTotal);
            if (!mysqli_stmt_execute($stmt)) {
                $error = 'No se pudo agregar el libro.';
            }
            mysqli_stmt_close($stmt);

            if ($error === '') {
                header('Location: libros.php');
                exit;
            }
        }
    } elseif ($accion === 'eliminar') {
        $idEliminar = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idEliminar !== false) {
            $stmt = mysqli_prepare($conexion, 'DELETE FROM libros WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $idEliminar);
            if (!mysqli_stmt_execute($stmt)) {
                $error = 'No se pudo eliminar el libro.';
            }
            mysqli_stmt_close($stmt);
        }

        if ($error === '') {
            header('Location: libros.php?p=' . $pagina);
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
    <h1 class="mb-0">Gestión de libros</h1>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
</div>

<?php if ($error !== '') : ?>
    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-8">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Categoría</th>
                        <th class="text-center">Año</th>
                        <th class="text-center">Stock</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($resultadoLibros) === 0) : ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No hay libros para mostrar.</td>
                        </tr>
                    <?php else : ?>
                        <?php while ($libro = mysqli_fetch_assoc($resultadoLibros)) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($libro['titulo']); ?></td>
                                <td><?php echo htmlspecialchars($libro['autor']); ?></td>
                                <td><?php echo htmlspecialchars($libro['categoria']); ?></td>
                                <td class="text-center"><?php echo (int) $libro['anio']; ?></td>
                                <td class="text-center text-nowrap"><?php echo (int) $libro['stock_disponible'] . ' / ' . (int) $libro['stock_total']; ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="libros.php?editar=<?php echo (int) $libro['id']; ?>&p=<?php echo $pagina; ?>" class="btn btn-sm btn-outline-dark">Editar</a>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este libro?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?php echo (int) $libro['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPaginas > 1) : ?>
            <nav aria-label="Paginación de libros">
                <ul class="pagination justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $totalPaginas; $i++) : ?>
                        <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>">
                            <a class="page-link" href="libros.php?p=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3"><?php echo $libroEditar ? 'Editar libro' : 'Nuevo libro'; ?></h2>

                <form method="POST" novalidate autocomplete="off">
                    <input type="hidden" name="accion" value="guardar">
                    <input type="hidden" name="id" value="<?php echo $libroEditar ? (int) $libroEditar['id'] : ''; ?>">

                    <div class="mb-3">
                        <label for="titulo" class="form-label">Título</label>
                        <input type="text" id="titulo" name="titulo" class="form-control" value="<?php echo htmlspecialchars($libroEditar['titulo'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="autor" class="form-label">Autor</label>
                        <input type="text" id="autor" name="autor" class="form-control" value="<?php echo htmlspecialchars($libroEditar['autor'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="categoria" class="form-label">Categoría</label>
                        <input type="text" id="categoria" name="categoria" class="form-control" value="<?php echo htmlspecialchars($libroEditar['categoria'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="anio" class="form-label">Año</label>
                        <input type="number" id="anio" name="anio" class="form-control" value="<?php echo htmlspecialchars((string) ($libroEditar['anio'] ?? '')); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="stock_total" class="form-label">Stock total</label>
                        <input type="number" id="stock_total" name="stock_total" min="0" class="form-control" value="<?php echo htmlspecialchars((string) ($libroEditar['stock_total'] ?? '')); ?>">
                    </div>

                    <?php if ($libroEditar) : ?>
                        <div class="mb-3">
                            <label for="stock_disponible" class="form-label">Stock disponible</label>
                            <input type="number" id="stock_disponible" name="stock_disponible" min="0" class="form-control" value="<?php echo htmlspecialchars((string) $libroEditar['stock_disponible']); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-dark"><?php echo $libroEditar ? 'Guardar cambios' : 'Agregar libro'; ?></button>
                        <?php if ($libroEditar) : ?>
                            <a href="libros.php" class="btn btn-outline-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
mysqli_stmt_close($stmtList);
require_once __DIR__ . '/includes/footer.php';
<?php
// Carga la conexión a la base de datos y las funciones auxiliares del proyecto.
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

// Exige sesión iniciada y rol 'administrador' para acceder a esta vista.
requerirRol('administrador');

$error = '';
$porPagina = 5;
// Obtiene el número de página desde la URL (?p=), usa 1 por defecto y evita valores menores a 1.
$pagina = (int) ($_GET['p'] ?? 1);
if ($pagina < 1) {
    $pagina = 1;
}

// Si viene ?editar=ID por GET, busca ese libro para precargar el formulario de edición.
$libroEditar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    if ($idEditar > 0) {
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

// Procesa envíos por POST: guardar (crear o editar) o eliminar.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        // Toma y limpia los datos enviados desde el formulario.
        $id = (int) ($_POST['id'] ?? 0);
        $titulo = limpiarTexto($_POST['titulo'] ?? '');
        $autor = limpiarTexto($_POST['autor'] ?? '');
        $categoria = limpiarTexto($_POST['categoria'] ?? '');
        $anio = (int) ($_POST['anio'] ?? 0);
        $stockTotal = (int) ($_POST['stock_total'] ?? 0);
        $anioMaximo = (int) date('Y');

        // Valida campos obligatorios, rango de año y stock total.
        if ($titulo === '' || $autor === '' || $categoria === '') {
            $error = 'Completá título, autor y categoría.';
        } elseif ($anio < 0 || $anio > $anioMaximo) {
            $error = 'Ingresá un año válido.';
        } elseif ($stockTotal < 0) {
            $error = 'Ingresá un stock total válido (0 o mayor).';
        } elseif ($id > 0) {
            // Si hay $id, actualiza un libro existente y valida también el stock disponible.
            $stockDisponible = (int) ($_POST['stock_disponible'] ?? 0);

            if ($stockDisponible < 0) {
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

                // Redirige a la misma página para evitar reenviar el POST al recargar.
                if ($error === '') {
                    header('Location: gestionLibros.php?p=' . $pagina);
                    exit;
                }
            }
        } else {
            // Si no hay $id, inserta un libro nuevo con stock_disponible igual a stock_total.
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
                header('Location: gestionLibros.php');
                exit;
            }
        }
    } elseif ($accion === 'eliminar') {
        $idEliminar = (int) ($_POST['id'] ?? 0);
        if ($idEliminar > 0) {
            try {
                // Intenta eliminar el libro; MySQL bloqueará si tiene préstamos asociados.
                $stmt = mysqli_prepare($conexion, 'DELETE FROM libros WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'i', $idEliminar);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (mysqli_sql_exception $e) {
                // Cierra el statement si quedó abierto y muestra un mensaje amigable.
                if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                    mysqli_stmt_close($stmt);
                }
                $error = 'No se puede eliminar el libro porque tiene préstamos registrados.';
            }
        }

        if ($error === '') {
            header('Location: gestionLibros.php?p=' . $pagina);
            exit;
        }
    }
}

// Cuenta el total de libros para calcular la cantidad de páginas.
$stmtCount = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM libros');
mysqli_stmt_execute($stmtCount);
$resCount = mysqli_stmt_get_result($stmtCount);
$totalLibros = (int) (mysqli_fetch_assoc($resCount)['total'] ?? 0);
mysqli_stmt_close($stmtCount);

// Calcula páginas totales, ajusta $pagina si excede el máximo y obtiene el desplazamiento (OFFSET).
$totalPaginas = max(1, (int) ceil($totalLibros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;

// Trae los libros correspondientes a la página actual.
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
    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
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
                                    <!-- Carga el libro en el formulario lateral conservando la página actual. -->
                                    <a href="gestionLibros.php?editar=<?php echo (int) $libro['id']; ?>&p=<?php echo $pagina; ?>" class="btn btn-sm btn-outline-dark">Editar</a>
                                    <!-- Envía por POST la orden de eliminar el libro indicado. -->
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
                            <a class="page-link" href="gestionLibros.php?p=<?php echo $i; ?>"><?php echo $i; ?></a>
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

                <!-- El mismo formulario sirve para crear o editar según tenga o no $libroEditar. -->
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

                    <!-- Solo al editar mostramos stock_disponible para poder ajustarlo manualmente. -->
                    <?php if ($libroEditar) : ?>
                        <div class="mb-3">
                            <label for="stock_disponible" class="form-label">Stock disponible</label>
                            <input type="number" id="stock_disponible" name="stock_disponible" min="0" class="form-control" value="<?php echo htmlspecialchars((string) $libroEditar['stock_disponible']); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-dark"><?php echo $libroEditar ? 'Guardar cambios' : 'Agregar libro'; ?></button>
                        <?php if ($libroEditar) : ?>
                            <a href="gestionLibros.php" class="btn btn-outline-secondary">Cancelar</a>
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
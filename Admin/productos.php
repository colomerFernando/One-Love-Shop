<?php
require_once '../config/auth.php';

requiereAdmin();

require_once '../config/conexion.php';

// Activar, desactivar y eliminar productos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $accion = $_POST['accion'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0 && $accion === 'estado') {
        $stmt = $conexion->prepare(
            "UPDATE productos SET estado = IF(estado = 1, 0, 1) WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    if ($id > 0 && $accion === 'eliminar') {
        $stmt = $conexion->prepare(
            "DELETE FROM productos WHERE id = ?"
        );
        $stmt->execute([$id]);
    }

    header("Location: productos.php");
    exit;
}

// Buscar productos
$busqueda = trim($_GET['buscar'] ?? '');

if ($busqueda !== '') {
    $stmt = $conexion->prepare("
        SELECT p.*, c.nombre AS categoria
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.nombre LIKE ?
        ORDER BY p.id DESC
    ");
    $stmt->execute(["%$busqueda%"]);
} else {
    $stmt = $conexion->query("
        SELECT p.*, c.nombre AS categoria
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        ORDER BY p.id DESC
    ");
}

$productos = $stmt->fetchAll();

$categorias = $conexion->query("
    SELECT * FROM categorias WHERE estado = 1 ORDER BY nombre
")->fetchAll();

// Producto para editar
$editar = null;

if (isset($_GET['editar'])) {
    $stmt = $conexion->prepare(
        "SELECT * FROM productos WHERE id = ?"
    );
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Productos | Administración</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f7f9f8;
    color: #202923;
    font-family: Arial, sans-serif;
}

.sidebar {
    background: white;
    min-height: 100vh;
    border-right: 1px solid #eee;
}

.sidebar a {
    display: block;
    padding: 12px;
    color: #555;
    text-decoration: none;
    border-radius: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #F5B914;
    color: #000;
}

.navbar {
    background: #000 !important;
    border-bottom: 1px solid #000;
}

.navbar-brand {
    color: #fff !important;
}

.btn-success,
.btn-primary,
.btn-warning {
    background: #F5B914;
    border-color: #F5B914;
    color: #000;
}

.btn-success:hover,
.btn-success:focus,
.btn-primary:hover,
.btn-primary:focus,
.btn-warning:hover,
.btn-warning:focus {
    background: #d99f00;
    border-color: #d99f00;
    color: #000;
}

.btn-danger {
    background: #C81E1E;
    border-color: #C81E1E;
}

.btn-danger:hover,
.btn-danger:focus {
    background: #9f1717;
    border-color: #9f1717;
}

.btn-outline-danger {
    color: #C81E1E;
    border-color: #C81E1E;
}

.btn-outline-danger:hover {
    background: #C81E1E;
    border-color: #C81E1E;
    color: #fff;
}

.form-control:focus,
.form-select:focus {
    border-color: #F5B914;
    box-shadow: 0 0 0 .25rem rgba(245, 185, 20, .25);
}

.badge.bg-success {
    background: #35851F !important;
}

.card {
    border: none;
    border-radius: 13px;
}

.product-img {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 8px;
    background: #eee;
}

@media (max-width: 767.98px) {
    .navbar {
        gap: 10px;
        padding: 10px 16px !important;
    }

    .navbar-brand {
        max-width: calc(100% - 100px);
        white-space: normal;
        font-size: 1rem;
    }

    .sidebar {
        min-height: auto;
        border-right: 0;
        border-bottom: 1px solid #eee;
        padding: 10px 16px !important;
    }

    .sidebar h6 {
        display: none;
    }

    .sidebar a {
        display: inline-block;
        margin-right: 4px;
        padding: 8px 10px;
    }

    main.col-md-10 {
        padding: 20px 16px !important;
    }

    .page-header,
    .product-search,
    .form-actions,
    .product-actions {
        align-items: stretch !important;
        flex-wrap: wrap;
    }

    .page-header {
        gap: 12px;
    }

    .page-header .btn,
    .product-search .btn,
    .form-actions .btn {
        flex: 1 1 auto;
    }

    .product-search input {
        flex: 1 1 100%;
    }

    .product-actions {
        width: 100%;
    }

    .product-actions .btn {
        flex: 1 1 auto;
    }

    .card.p-4 {
        padding: 16px !important;
    }
}
</style>
</head>

<body>

<nav class="navbar bg-white shadow-sm px-3">
    <span class="navbar-brand fw-bold">ONE LOVE SHOP | Administración</span>
    <a href="logout.php" class="btn btn-outline-danger btn-sm">
        Cerrar sesión
    </a>
</nav>

<div class="container-fluid">
<div class="row">

    <aside class="col-md-2 sidebar p-3">
        <h6 class="text-secondary mb-3">MENÚ PRINCIPAL</h6>

        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="productos.php" class="active">📦 Productos</a>
        <a href="../index.php">🌐 Ver tienda</a>
    </aside>

    <main class="col-md-10 p-4">

        <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold">Productos</h3>
                <p class="text-secondary">Administra el catálogo de tu tienda.</p>
            </div>

            <a href="productos.php#formulario" class="btn btn-success">
                + Nuevo producto
            </a>
        </div>

        <!-- FORMULARIO -->
        <div class="card shadow-sm p-4 mb-4" id="formulario">

            <h5 class="fw-bold mb-3">
                <?= $editar ? 'Editar producto' : 'Registrar nuevo producto' ?>
            </h5>

            <form action="guardar_producto.php" method="POST" enctype="multipart/form-data">

                <?php if ($editar): ?>
                    <input type="hidden" name="id" value="<?= $editar['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nombre del producto</label>
                        <input type="text" name="nombre" class="form-control"
                        value="<?= htmlspecialchars($editar['nombre'] ?? '') ?>"
                        required maxlength="150">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Categoría</label>

                        <select name="categoria_id" class="form-select">
                            <option value="">Seleccionar categoría</option>

                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>"
                                <?= isset($editar['categoria_id']) && $editar['categoria_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Precio (L)</label>
                        <input type="number" name="precio" class="form-control"
                        step="0.01" min="0.01"
                        value="<?= htmlspecialchars((string)($editar['precio'] ?? '')) ?>"
                        required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Existencias</label>
                        <input type="number" name="existencia" class="form-control"
                        min="0"
                        value="<?= htmlspecialchars((string)($editar['existencia'] ?? '0')) ?>"
                        required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($editar['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Fotografía del producto</label>
                        <input type="file" name="imagen" class="form-control"
                        accept="image/jpeg,image/png,image/webp">

                        <small class="text-secondary">
                            JPG, PNG o WEBP. Máximo 3 MB.
                        </small>

                        <?php if (!empty($editar['imagen'])): ?>
                            <div class="mt-2">
                                <img src="../assets/uploads/<?= htmlspecialchars($editar['imagen']) ?>"
                                width="90" class="rounded">
                                <small class="d-block text-secondary">
                                    Fotografía actual
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="form-actions mt-4 d-flex gap-2">

                    <button type="submit" class="btn btn-success">
                        <?= $editar ? 'Guardar cambios' : 'Registrar producto' ?>
                    </button>

                    <?php if ($editar): ?>
                        <a href="productos.php" class="btn btn-secondary">
                            Cancelar
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </div>

        <!-- BUSCADOR -->
        <div class="card shadow-sm p-3 mb-4">

            <form method="GET" class="product-search d-flex gap-2">
                <input type="text" name="buscar"
                class="form-control"
                placeholder="Buscar producto por nombre..."
                value="<?= htmlspecialchars($busqueda) ?>">

                <button class="btn btn-success">Buscar</button>

                <a href="productos.php" class="btn btn-outline-secondary">
                    Limpiar
                </a>
            </form>

        </div>

        <!-- TABLA -->
        <div class="card shadow-sm p-3">

            <h5 class="fw-bold mb-3">Catálogo de productos</h5>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($productos) > 0): ?>

                        <?php foreach ($productos as $p): ?>

                            <tr>

                                <td>
                                    <?php if ($p['imagen']): ?>
                                        <img src="../assets/uploads/<?= htmlspecialchars($p['imagen']) ?>"
                                        class="product-img">
                                    <?php else: ?>
                                        <div class="product-img d-flex align-items-center justify-content-center">
                                            📦
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                                    <small class="d-block text-secondary">
                                        <?= htmlspecialchars($p['descripcion'] ?? '') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($p['categoria'] ?? 'Sin categoría') ?>
                                </td>

                                <td>
                                    L <?= number_format($p['precio'], 2) ?>
                                </td>

                                <td><?= $p['existencia'] ?></td>

                                <td>
                                    <?php if ($p['estado'] == 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="product-actions d-flex gap-1">

                                        <a href="productos.php?editar=<?= $p['id'] ?>#formulario"
                                        class="btn btn-sm btn-primary">
                                            Editar
                                        </a>

                                        <form method="POST">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="accion" value="estado">

                                            <button class="btn btn-sm btn-warning">
                                                <?= $p['estado'] == 1 ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>

                                        <form method="POST"
                                        onsubmit="return confirm('¿Seguro que deseas eliminar este producto?');">

                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="accion" value="eliminar">

                                            <button class="btn btn-sm btn-danger">
                                                Eliminar
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">
                                No hay productos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>
</div>
</div>

</body>
</html>
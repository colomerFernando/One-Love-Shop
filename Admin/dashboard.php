
<?php
require_once '../config/auth.php';

requiereAdmin();

require_once '../config/conexion.php';

$totalProductos = $conexion->query(
    "SELECT COUNT(*) FROM productos"
)->fetchColumn();

$totalPedidos = $conexion->query(
    "SELECT COUNT(*) FROM pedidos"
)->fetchColumn();

$pedidosPendientes = $conexion->query(
    "SELECT COUNT(*) FROM pedidos WHERE estado = 'recibido'"
)->fetchColumn();

$ventas = $conexion->query(
    "SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estado = 'entregado'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="es">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Dashboard administrativo</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f7f9f8;
    color: #202923;
}

.navbar {
    background: #000 !important;
    border-bottom: 1px solid #000;
}

.navbar-brand {
    color: #fff !important;
}

.btn-success,
.btn-outline-success:hover {
    background: #F5B914;
    border-color: #F5B914;
    color: #000;
}

.btn-success:hover,
.btn-success:focus {
    background: #d99f00;
    border-color: #d99f00;
    color: #000;
}

.btn-outline-success {
    color: #000;
    border-color: #F5B914;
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

@media (max-width: 767.98px) {
    .navbar .container-fluid {
        gap: 10px;
        padding: 10px 16px !important;
    }

    .navbar-brand {
        max-width: calc(100% - 100px);
        white-space: normal;
        font-size: 1rem;
    }

    .container-fluid.p-4 {
        padding: 20px 16px !important;
    }

    .admin-actions {
        align-items: stretch;
        flex-direction: column;
    }

    .admin-actions .btn {
        width: 100%;
    }
}
</style>

</head>

<body>

<nav class="navbar bg-white shadow-sm">
    <div class="container-fluid px-4">
                <span class="navbar-brand fw-bold">ONE LOVE SHOP | Administración</span>

        <a href="logout.php" class="btn btn-outline-danger btn-sm">
            Cerrar sesión
        </a>
    </div>
</nav>

<div class="container-fluid p-4">

    <h2 class="fw-bold">Panel principal</h2>

    <p class="text-secondary">
        Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>
    </p>

    <div class="row g-4 mt-2">

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Productos</h6>
                <h2><?= $totalProductos ?></h2>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Pedidos</h6>
                <h2><?= $totalPedidos ?></h2>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Pendientes</h6>
                <h2><?= $pedidosPendientes ?></h2>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Ventas entregadas</h6>
                <h2>L <?= number_format($ventas,2) ?></h2>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm p-4 mt-4">

        <h5 class="fw-bold">Administración</h5>

        <div class="admin-actions d-flex gap-2 flex-wrap mt-3">

            <a href="productos.php" class="btn btn-success">
                Administrar productos
            </a>

            <a href="pedidos.php" class="btn btn-outline-success">
                Administrar pedidos
            </a>

            <a href="configuracion.php" class="btn btn-outline-success">
                Configurar negocio, WhatsApp y transferencia
            </a>

        </div>

    </div>

</div>

</body>
</html>

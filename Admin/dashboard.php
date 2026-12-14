
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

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
    border-bottom: 1px solid #edf0ed;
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
        Bienvenido, <?= htmlspecialchars($_SESSION['admin_usuario']) ?>
    </p>

    <div class="row g-4 mt-2">

        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Productos</h6>
                <h2><?= $totalProductos ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Pedidos</h6>
                <h2><?= $totalPedidos ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Pendientes</h6>
                <h2><?= $pedidosPendientes ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3">
                <h6 class="text-secondary">Ventas entregadas</h6>
                <h2>L <?= number_format($ventas,2) ?></h2>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm p-4 mt-4">

        <h5 class="fw-bold">Administración</h5>

        <div class="d-flex gap-2 flex-wrap mt-3">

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

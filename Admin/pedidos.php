<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/conexion.php';

if (empty($_SESSION['csrf_token_pedidos'])) {
    $_SESSION['csrf_token_pedidos'] = bin2hex(random_bytes(32));
}

$mensaje = $_SESSION['mensaje_pedidos'] ?? null;
unset($_SESSION['mensaje_pedidos']);

$pedidos = $conexion->query("
    SELECT id, codigo, cliente, telefono, metodo_pago, total, estado, creado_en
    FROM pedidos
    ORDER BY creado_en DESC
")->fetchAll();

$detalles = $conexion->query("
    SELECT pedido_id, nombre_producto, cantidad, precio, subtotal
    FROM detalle_pedido
    ORDER BY id
")->fetchAll();

$detallesPorPedido = [];
foreach ($detalles as $detalle) {
    $detallesPorPedido[(int)$detalle['pedido_id']][] = $detalle;
}

$etiquetasEstado = [
    'recibido' => 'Pedido recibido',
    'confirmado' => 'Confirmado',
    'preparando' => 'Preparando',
    'listo' => 'Listo para recoger',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedidos | Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar bg-white shadow-sm">
        <div class="container d-flex justify-content-between">
            <span class="navbar-brand fw-bold">ONE LOVE SHOP | Administración</span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <a href="dashboard.php" class="btn btn-link px-0">&larr; Volver al panel</a>
        <h1 class="h3 fw-bold">Pedidos</h1>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= htmlspecialchars($mensaje['tipo'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($mensaje['texto'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!$pedidos): ?>
            <div class="alert alert-info">Todavía no hay pedidos.</div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($pedidos as $pedido): ?>
                    <?php $pedidoId = (int)$pedido['id']; ?>
                    <article class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between gap-3">
                                <div>
                                    <h2 class="h5 fw-bold mb-1"><?= htmlspecialchars($pedido['codigo'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <p class="mb-1">
                                        <?= htmlspecialchars($pedido['cliente'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars($pedido['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="text-secondary small mb-0">
                                        <?= htmlspecialchars($pedido['creado_en'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= $pedido['metodo_pago'] === 'transferencia' ? 'Transferencia' : 'Efectivo' ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold fs-5">L <?= number_format((float)$pedido['total'], 2) ?></div>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($etiquetasEstado[$pedido['estado']] ?? $pedido['estado'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>

                            <details class="mt-3">
                                <summary class="text-secondary">Ver productos</summary>
                                <ul class="mb-0 mt-2">
                                    <?php foreach ($detallesPorPedido[$pedidoId] ?? [] as $detalle): ?>
                                        <li>
                                            <?= (int)$detalle['cantidad'] ?> ×
                                            <?= htmlspecialchars($detalle['nombre_producto'], ENT_QUOTES, 'UTF-8') ?>
                                            — L <?= number_format((float)$detalle['subtotal'], 2) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>

                            <form method="POST" action="cambiar_estado.php" class="d-flex gap-2 mt-3">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pedidos'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="pedido_id" value="<?= $pedidoId ?>">
                                <select name="estado" class="form-select" aria-label="Estado del pedido">
                                    <?php foreach ($etiquetasEstado as $estado => $etiqueta): ?>
                                        <option value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>" <?= $pedido['estado'] === $estado ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-success">Actualizar</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
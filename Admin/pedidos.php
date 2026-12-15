<?php
require_once '../config/auth.php';

requiereAdmin();

require_once '../config/conexion.php';
require_once '../config/pedidos.php';

asegurarComprobantePago($conexion);
asegurarEstadoPago($conexion);

if (empty($_SESSION['csrf_token_pedidos'])) {
    $_SESSION['csrf_token_pedidos'] = bin2hex(random_bytes(32));
}

$mensaje = $_SESSION['mensaje_pedidos'] ?? null;
unset($_SESSION['mensaje_pedidos']);

$pedidos = $conexion->query("
    SELECT id, codigo, cliente, telefono, metodo_pago, comprobante_pago,
           estado_pago, total, estado, creado_en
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

$etiquetasEstadoPago = [
    'pendiente' => 'Pendiente de verificación',
    'aprobado' => 'Pago aprobado',
    'rechazado' => 'Pago rechazado',
    'no_aplica' => 'No aplica',
];

$clasesEstadoPago = [
    'pendiente' => 'text-warning',
    'aprobado' => 'text-success',
    'rechazado' => 'text-danger',
    'no_aplica' => 'text-secondary',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedidos | Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f7f9f8; color: #202923; }
        .navbar { background: #000 !important; border-bottom: 1px solid #000; }
        .navbar-brand { color: #fff !important; }
        .btn-link { color: #000 !important; }
        .pedido-card {
            background: #fff;
            border: 1px solid #edf0ed;
            border-radius: 15px;
            overflow: hidden;
        }
        .pedido-card .card-body { padding: 24px; }
        .pedido-codigo { color: #202923; }
        .pedido-total { color: #000; font-size: 1.35rem; }
        .pedido-seccion {
            border-top: 1px solid #edf0ed;
            padding-top: 22px;
            margin-top: 22px;
        }
        .pedido-seccion h2 { font-size: 1.15rem; }
        .pedido-estado {
            background: #f7f9f8;
            border: 1px solid #edf0ed;
            border-radius: 10px;
            padding: 14px;
        }
        .btn-ver-comprobante {
            color: #202923;
            border-color: #d8ded9;
            border-radius: 999px;
        }
        .btn-ver-comprobante:hover { background: #f7f9f8; color: #202923; }
        .btn-aprobar { background: #35851F; border-color: #35851F; border-radius: 999px; }
        .btn-rechazar { background: #C81E1E; border-color: #C81E1E; border-radius: 999px; }
        .form-select {
            background-color: #fff;
            border-color: #d8ded9;
            color: #202923;
        }
        .form-select:focus { border-color: #F5B914; box-shadow: 0 0 0 .25rem rgba(245, 185, 20, .25); }
        .btn-success {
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
        .btn-outline-danger {
            color: #C81E1E;
            border-color: #C81E1E;
        }
        .btn-outline-danger:hover {
            background: #C81E1E;
            border-color: #C81E1E;
            color: #fff;
        }
        .text-info { color: #35851F !important; }
        .text-danger { color: #C81E1E !important; }
        .text-secondary { color: #6c757d !important; }

        @media (max-width: 767.98px) {
            .navbar {
                padding: 10px 0;
            }

            .navbar .container {
                gap: 10px;
                padding: 0 16px;
            }

            .navbar-brand {
                max-width: calc(100% - 100px);
                white-space: normal;
                font-size: 1rem;
            }

            main.container {
                padding: 20px 16px !important;
            }

            .pedido-card .card-body {
                padding: 16px;
            }

            .pedido-header,
            .pedido-estado-linea,
            .pedido-acciones,
            .pedido-estado-form {
                align-items: stretch !important;
                flex-direction: column;
            }

            .pedido-header .text-end {
                text-align: left !important;
            }

            .pedido-acciones form,
            .pedido-estado-form .form-select,
            .pedido-estado-form .btn {
                width: 100%;
            }

            .pedido-estado-form .btn {
                margin-top: 4px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar bg-white shadow-sm">
        <div class="container d-flex justify-content-between flex-wrap">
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
                    <article class="pedido-card card">
                        <div class="card-body">
                            <div class="pedido-header d-flex flex-wrap justify-content-between gap-3 align-items-start">
                                <div>
                                    <h2 class="pedido-codigo h5 fw-bold mb-2"><?= htmlspecialchars($pedido['codigo'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <p class="mb-1 text-uppercase">
                                        <?= htmlspecialchars($pedido['cliente'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars($pedido['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="text-secondary small mb-0">
                                        <?= htmlspecialchars($pedido['creado_en'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= $pedido['metodo_pago'] === 'transferencia' ? 'Transferencia' : 'Efectivo' ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <div class="pedido-total fw-bold">L <?= number_format((float)$pedido['total'], 2) ?></div>
                                </div>
                            </div>

                            <details class="mt-4">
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

                            <section class="pedido-seccion">
                                <h2 class="fw-bold mb-3">Estado del pago</h2>
                                <div class="pedido-estado-linea d-flex justify-content-between align-items-center gap-3 mb-3">
                                    <strong class="<?= $clasesEstadoPago[$pedido['estado_pago']] ?? 'text-secondary' ?>">
                                        <?= htmlspecialchars($etiquetasEstadoPago[$pedido['estado_pago']] ?? $pedido['estado_pago'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <span class="text-secondary">
                                        <?= $pedido['metodo_pago'] === 'transferencia' ? 'Transferencia' : 'Efectivo' ?>
                                    </span>
                                </div>

                                <?php if (!empty($pedido['comprobante_pago'])): ?>
                                    <a
                                        href="../assets/uploads/<?= htmlspecialchars($pedido['comprobante_pago'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn-ver-comprobante w-100 mb-3"
                                    >
                                        <i class="bi bi-image me-2"></i> Ver comprobante
                                    </a>
                                <?php endif; ?>

                                <?php if ($pedido['metodo_pago'] === 'transferencia'): ?>
                                    <div class="pedido-acciones d-flex gap-2">
                                        <form method="POST" action="cambiar_pago.php" class="flex-fill">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pedidos'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="pedido_id" value="<?= $pedidoId ?>">
                                            <input type="hidden" name="estado_pago" value="aprobado">
                                            <button type="submit" class="btn btn-aprobar text-white w-100">
                                                <i class="bi bi-check-circle me-1"></i> Aprobar pago
                                            </button>
                                        </form>
                                        <form method="POST" action="cambiar_pago.php" class="flex-fill">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_pedidos'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="pedido_id" value="<?= $pedidoId ?>">
                                            <input type="hidden" name="estado_pago" value="rechazado">
                                            <button type="submit" class="btn btn-rechazar text-white w-100">
                                                <i class="bi bi-x-circle me-1"></i> Rechazar
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </section>

                            <section class="pedido-seccion">
                                <h2 class="fw-bold mb-3">Estado del pedido</h2>
                                <div class="pedido-estado mb-3">
                                    <strong class="text-info">
                                        <?= htmlspecialchars($etiquetasEstado[$pedido['estado']] ?? $pedido['estado'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <p class="text-secondary small mb-0 mt-2">
                                        <?= $pedido['estado'] === 'recibido'
                                            ? 'El pedido todavía no está listo para recoger.'
                                            : 'El estado se muestra al cliente en tiempo real.' ?>
                                    </p>
                                </div>

                                <form method="POST" action="cambiar_estado.php" class="pedido-estado-form d-flex gap-2">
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
                            </section>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
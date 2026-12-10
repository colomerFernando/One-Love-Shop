<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escaparCarrito($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function claveCarrito(int $productoId, int $varianteId = 0): string
{
    return $varianteId > 0
        ? $productoId . ':' . $varianteId
        : (string)$productoId;
}

function parsearClaveCarrito($clave): ?array
{
    $partes = explode(':', (string)$clave);
    if (count($partes) < 1 || count($partes) > 2) {
        return null;
    }

    $productoId = filter_var($partes[0], FILTER_VALIDATE_INT);
    $varianteId = count($partes) === 2
        ? filter_var($partes[1], FILTER_VALIDATE_INT)
        : 0;

    if (
        $productoId === false
        || $productoId < 1
        || $varianteId === false
        || $varianteId < 0
    ) {
        return null;
    }

    return [$productoId, $varianteId];
}

function redirigirCarrito(): void
{
    header('Location: carrito.php');
    exit;
}

$nombreNegocio = 'ONE LOVE SHOP';
$telefonoNegocio = '';
try {
    $conexion->query(
        "UPDATE configuracion
        SET nombre_negocio = 'ONE LOVE SHOP'
        WHERE nombre_negocio = 'PIDEYA'"
    );
    $consultaConfiguracion = $conexion->query(
        'SELECT nombre_negocio, telefono_whatsapp FROM configuracion LIMIT 1'
    );
    $configuracion = $consultaConfiguracion->fetch();
    if ($configuracion) {
        $nombreNegocio = $configuracion['nombre_negocio'] ?: $nombreNegocio;
        $telefonoNegocio = (string)($configuracion['telefono_whatsapp'] ?? '');
    }
} catch (PDOException $e) {
    error_log('No se pudo consultar la configuración del negocio: ' . $e->getMessage());
}

$carrito = [];
foreach ($_SESSION['carrito'] as $clave => $cantidad) {
    $datosClave = parsearClaveCarrito($clave);
    $cantidadValida = filter_var($cantidad, FILTER_VALIDATE_INT);

    if ($datosClave && $cantidadValida && $cantidadValida > 0) {
        [$productoId, $varianteId] = $datosClave;
        $carrito[claveCarrito($productoId, $varianteId)] = $cantidadValida;
    }
}
$_SESSION['carrito'] = $carrito;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('La solicitud expiró o no es válida. Recarga la página e inténtalo de nuevo.');
    }

    $accion = (string)($_POST['accion'] ?? '');
    $productoId = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT);
    $varianteId = filter_var($_POST['variante_id'] ?? 0, FILTER_VALIDATE_INT);

    if (isset($_POST['cliente']) || isset($_POST['telefono']) || isset($_POST['hora_recogida'])) {
        $_SESSION['datos_cliente_carrito'] = [
            'cliente' => trim((string)($_POST['cliente'] ?? '')),
            'telefono' => trim((string)($_POST['telefono'] ?? '')),
            'hora_recogida' => trim((string)($_POST['hora_recogida'] ?? '')),
        ];
    }

    if ($accion === 'agregar' || $accion === 'actualizar') {
        if (
            !$productoId
            || $productoId < 1
            || $varianteId === false
            || $varianteId < 0
        ) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'El producto seleccionado no es válido.'];
            redirigirCarrito();
        }

        $consultaProducto = $conexion->prepare("
            SELECT existencia
            FROM productos
            WHERE id = ? AND estado = 1
        ");
        $consultaProducto->execute([$productoId]);
        $producto = $consultaProducto->fetch();

        if (!$producto) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'El producto ya no está disponible.'];
            redirigirCarrito();
        }

        if ($varianteId > 0) {
            $consultaVariante = $conexion->prepare("
                SELECT id
                FROM producto_variantes
                WHERE id = ? AND producto_id = ? AND estado = 1
            ");
            $consultaVariante->execute([$varianteId, $productoId]);
            if (!$consultaVariante->fetch()) {
                $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'La opción seleccionada ya no está disponible.'];
                redirigirCarrito();
            }
        }

        $existencia = (int)$producto['existencia'];
        $claveCarrito = claveCarrito($productoId, $varianteId);
        $cantidadActual = (int)($carrito[$claveCarrito] ?? 0);

        if ($accion === 'agregar') {
            $cantidadNueva = $cantidadActual + 1;
        } else {
            if (isset($_POST['ajuste'])) {
                $cantidadBase = filter_var(
                    $_POST['cantidad'] ?? $cantidadActual,
                    FILTER_VALIDATE_INT
                );
                $ajuste = filter_var($_POST['ajuste'], FILTER_VALIDATE_INT);
                $cantidadNueva = $cantidadBase === false
                    || !in_array($ajuste, [-1, 1], true)
                    ? false
                    : $cantidadBase + $ajuste;
            } else {
                $cantidadNueva = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
            }

            if ($cantidadNueva === false || $cantidadNueva < 1) {
                $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'La cantidad debe ser al menos 1.'];
                redirigirCarrito();
            }
        }

        if ($existencia < 1 || $cantidadNueva > $existencia) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'warning',
                'texto' => $existencia < 1
                    ? 'Este producto está agotado.'
                    : 'Solo hay ' . $existencia . ' unidad(es) disponibles.',
            ];
            redirigirCarrito();
        }

        $_SESSION['carrito'][$claveCarrito] = $cantidadNueva;
        unset($_SESSION['pedido_confirmado']);
        $_SESSION['mensaje_carrito'] = ['tipo' => 'success', 'texto' => 'Producto agregado al carrito.'];
        redirigirCarrito();
    }

    if ($accion === 'eliminar') {
        if (
            $productoId
            && $productoId > 0
            && $varianteId !== false
            && $varianteId >= 0
        ) {
            unset($_SESSION['carrito'][claveCarrito($productoId, $varianteId)]);
        }
        $_SESSION['mensaje_carrito'] = ['tipo' => 'info', 'texto' => 'Producto eliminado del carrito.'];
        redirigirCarrito();
    }

    if ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
        unset($_SESSION['pedido_confirmado']);
        $_SESSION['mensaje_carrito'] = ['tipo' => 'info', 'texto' => 'Se vació el carrito.'];
        redirigirCarrito();
    }

    if ($accion === 'confirmar') {
        $cliente = trim((string)($_POST['cliente'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $horaRecogidaTexto = trim((string)($_POST['hora_recogida'] ?? ''));
        $_SESSION['datos_cliente_carrito'] = [
            'cliente' => $cliente,
            'telefono' => $telefono,
            'hora_recogida' => $horaRecogidaTexto,
        ];
        $longitudCliente = preg_match_all('/./us', $cliente, $caracteresCliente);
        $digitosTelefono = preg_replace('/\D+/', '', $telefono);

        if (!$carrito) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'warning', 'texto' => 'Agrega al menos un producto antes de confirmar el pedido.'];
            redirigirCarrito();
        }

        if ($cliente === '' || $longitudCliente === false || $longitudCliente > 150) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'Escribe tu nombre (máximo 150 caracteres).'];
            redirigirCarrito();
        }

        if (
            !preg_match('/^[0-9+().\s-]+$/', $telefono)
            || strlen($telefono) > 25
            || strlen($digitosTelefono) < 7
        ) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'Escribe un teléfono válido (máximo 25 caracteres).'];
            redirigirCarrito();
        }

        $horaRecogida = DateTime::createFromFormat('Y-m-d\TH:i', $horaRecogidaTexto);
        $erroresFecha = DateTime::getLastErrors();
        if (
            !$horaRecogida
            || $erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0)
            || $horaRecogida->format('Y-m-d\TH:i') !== $horaRecogidaTexto
            || $horaRecogida <= new DateTime()
        ) {
            $_SESSION['mensaje_carrito'] = ['tipo' => 'danger', 'texto' => 'Selecciona una hora de recogida futura válida.'];
            redirigirCarrito();
        }

        $datosCarrito = [];
        $idsProductos = [];
        $idsVariantes = [];
        foreach ($carrito as $clave => $cantidad) {
            $datosClave = parsearClaveCarrito($clave);
            if (!$datosClave) {
                throw new RuntimeException('Uno o más productos dejaron de estar disponibles.');
            }
            [$productoId, $varianteId] = $datosClave;
            $datosCarrito[$clave] = [
                'producto_id' => $productoId,
                'variante_id' => $varianteId,
                'cantidad' => $cantidad,
            ];
            $idsProductos[$productoId] = $productoId;
            if ($varianteId > 0) {
                $idsVariantes[$varianteId] = $varianteId;
            }
        }

        $idsProductos = array_values($idsProductos);
        $idsVariantes = array_values($idsVariantes);
        $marcadores = implode(',', array_fill(0, count($idsProductos), '?'));

        try {
            $conexion->beginTransaction();

            $consultaProductos = $conexion->prepare("
                SELECT id, nombre, precio, existencia, estado
                FROM productos
                WHERE id IN ($marcadores)
                FOR UPDATE
            ");
                $consultaProductos->execute($idsProductos);
            $productos = $consultaProductos->fetchAll();
            $productosPorId = [];
            foreach ($productos as $producto) {
                $productosPorId[(int)$producto['id']] = $producto;
            }

                $variantesPorId = [];
                if ($idsVariantes) {
                    $marcadoresVariantes = implode(',', array_fill(0, count($idsVariantes), '?'));
                    $consultaVariantes = $conexion->prepare("
                        SELECT id, producto_id, nombre, precio
                        FROM producto_variantes
                        WHERE id IN ($marcadoresVariantes) AND estado = 1
                        FOR UPDATE
                    ");
                    $consultaVariantes->execute($idsVariantes);
                    foreach ($consultaVariantes->fetchAll() as $variante) {
                        $variantesPorId[(int)$variante['id']] = $variante;
                    }
                }

            if (count($productosPorId) !== count($idsProductos)) {
                throw new RuntimeException('Uno o más productos dejaron de estar disponibles.');
            }

            if (count($variantesPorId) !== count($idsVariantes)) {
                throw new RuntimeException('Uno o más productos dejaron de estar disponibles.');
            }

            $subtotalCentavos = 0;
            $lineasPedido = [];
            foreach ($datosCarrito as $datos) {
                $id = $datos['producto_id'];
                $varianteId = $datos['variante_id'];
                $cantidad = $datos['cantidad'];
                $producto = $productosPorId[$id] ?? null;
                if (!$producto || (int)$producto['estado'] !== 1) {
                    throw new RuntimeException('Uno o más productos dejaron de estar disponibles.');
                }

                $variante = $varianteId > 0
                    ? ($variantesPorId[$varianteId] ?? null)
                    : null;
                if (
                    $varianteId > 0
                    && (!$variante || (int)$variante['producto_id'] !== $id)
                ) {
                    throw new RuntimeException('Uno o más productos dejaron de estar disponibles.');
                }

                if ((int)$producto['existencia'] < $cantidad) {
                    throw new RuntimeException(
                        'No hay suficiente existencia de "' . $producto['nombre'] . '". Actualiza la cantidad e inténtalo de nuevo.'
                    );
                }

                $precioCentavos = (int)round(
                    (float)($variante ? $variante['precio'] : $producto['precio']) * 100
                );
                $lineaCentavos = $precioCentavos * $cantidad;
                $subtotalCentavos += $lineaCentavos;
                $lineasPedido[] = [
                    'id' => $id,
                    'nombre' => $variante
                        ? $producto['nombre'] . ' - ' . $variante['nombre']
                        : $producto['nombre'],
                    'cantidad' => $cantidad,
                    'precio_centavos' => $precioCentavos,
                    'subtotal_centavos' => $lineaCentavos,
                ];
            }

            $codigo = 'LOVE-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $total = number_format($subtotalCentavos / 100, 2, '.', '');
            $insertarPedido = $conexion->prepare("
                INSERT INTO pedidos
                    (codigo, cliente, telefono, hora_recogida, subtotal, descuento, total)
                VALUES (?, ?, ?, ?, ?, 0.00, ?)
            ");
            $insertarPedido->execute([
                $codigo,
                $cliente,
                $telefono,
                $horaRecogida->format('Y-m-d H:i:s'),
                $total,
                $total,
            ]);
            $pedidoId = (int)$conexion->lastInsertId();

            $insertarDetalle = $conexion->prepare("
                INSERT INTO detalle_pedido
                    (pedido_id, producto_id, nombre_producto, cantidad, precio, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $actualizarExistencia = $conexion->prepare("
                UPDATE productos
                SET existencia = existencia - ?
                WHERE id = ? AND existencia >= ? AND estado = 1
            ");

            foreach ($lineasPedido as $linea) {
                $precio = number_format($linea['precio_centavos'] / 100, 2, '.', '');
                $subtotalLinea = number_format($linea['subtotal_centavos'] / 100, 2, '.', '');
                $insertarDetalle->execute([
                    $pedidoId,
                    $linea['id'],
                    $linea['nombre'],
                    $linea['cantidad'],
                    $precio,
                    $subtotalLinea,
                ]);
                $actualizarExistencia->execute([
                    $linea['cantidad'],
                    $linea['id'],
                    $linea['cantidad'],
                ]);

                if ($actualizarExistencia->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo reservar la existencia de todos los productos.');
                }
            }

            $conexion->commit();
        } catch (RuntimeException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $_SESSION['mensaje_carrito'] = ['tipo' => 'warning', 'texto' => $e->getMessage()];
            redirigirCarrito();
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            error_log('Error al guardar pedido: ' . $e->getMessage());
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'danger',
                'texto' => 'No se pudo guardar el pedido. Verifica los datos e inténtalo de nuevo.',
            ];
            redirigirCarrito();
        }

        $_SESSION['pedido_confirmado'] = [
            'codigo' => $codigo,
            'cliente' => $cliente,
            'telefono' => $telefono,
            'hora_recogida' => $horaRecogida->format('d/m/Y H:i'),
            'total' => $total,
            'telefono_negocio' => $telefonoNegocio,
            'productos' => $lineasPedido,
        ];
        $_SESSION['carrito'] = [];
        unset($_SESSION['datos_cliente_carrito']);
        $_SESSION['mensaje_carrito'] = ['tipo' => 'success', 'texto' => '¡Pedido guardado correctamente!'];
        redirigirCarrito();
    }

    http_response_code(400);
    exit('La acción solicitada no es válida.');
}

$mensaje = $_SESSION['mensaje_carrito'] ?? null;
unset($_SESSION['mensaje_carrito']);
$pedidoConfirmado = $_SESSION['pedido_confirmado'] ?? null;
$datosCliente = $_SESSION['datos_cliente_carrito'] ?? [];

$productosCarrito = [];
$subtotalCentavos = 0;
$hayProductosNoDisponibles = false;

if ($carrito) {
    $idsProductos = [];
    $idsVariantes = [];
    foreach ($carrito as $clave => $cantidad) {
        $datosClave = parsearClaveCarrito($clave);
        if ($datosClave) {
            [$productoId, $varianteId] = $datosClave;
            $idsProductos[$productoId] = $productoId;
            if ($varianteId > 0) {
                $idsVariantes[$varianteId] = $varianteId;
            }
        }
    }

    $idsProductos = array_values($idsProductos);
    $idsVariantes = array_values($idsVariantes);
    $marcadores = implode(',', array_fill(0, count($idsProductos), '?'));
    $consultaProductos = $conexion->prepare("
        SELECT id, nombre, precio, imagen, existencia, estado
        FROM productos
        WHERE id IN ($marcadores)
    ");
    $consultaProductos->execute($idsProductos);
    $productosPorId = [];
    foreach ($consultaProductos->fetchAll() as $producto) {
        $productosPorId[(int)$producto['id']] = $producto;
    }

    $variantesPorId = [];
    if ($idsVariantes) {
        $marcadoresVariantes = implode(',', array_fill(0, count($idsVariantes), '?'));
        $consultaVariantes = $conexion->prepare("
            SELECT id, producto_id, nombre, precio
            FROM producto_variantes
            WHERE id IN ($marcadoresVariantes) AND estado = 1
        ");
        $consultaVariantes->execute($idsVariantes);
        foreach ($consultaVariantes->fetchAll() as $variante) {
            $variantesPorId[(int)$variante['id']] = $variante;
        }
    }

    foreach ($carrito as $clave => $cantidad) {
        $datosClave = parsearClaveCarrito($clave);
        if (!$datosClave) {
            $hayProductosNoDisponibles = true;
            continue;
        }
        [$productoId, $varianteId] = $datosClave;
        $producto = $productosPorId[$productoId] ?? null;
        $variante = $varianteId > 0
            ? ($variantesPorId[$varianteId] ?? null)
            : null;
        if (
            !$producto
            || ($varianteId > 0 && (!$variante || (int)$variante['producto_id'] !== $productoId))
        ) {
            $hayProductosNoDisponibles = true;
            continue;
        }

        $producto['cantidad_carrito'] = $cantidad;
        $producto['nombre_mostrar'] = $variante
            ? $producto['nombre'] . ' - ' . $variante['nombre']
            : $producto['nombre'];
        $producto['precio_centavos'] = (int)round(
            (float)($variante ? $variante['precio'] : $producto['precio']) * 100
        );
        $producto['subtotal_centavos'] = $producto['precio_centavos'] * $cantidad;
        $productosCarrito[$clave] = $producto;
        $subtotalCentavos += $producto['subtotal_centavos'];

        if ((int)$producto['estado'] !== 1 || (int)$producto['existencia'] < $cantidad) {
            $hayProductosNoDisponibles = true;
        }
    }

    if (count($productosCarrito) !== count($carrito)) {
        $hayProductosNoDisponibles = true;
    }
}

$cantidadTotal = array_sum($carrito);
$tokenCsrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ONE LOVE SHOP | Mi carrito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f7f9f8; color: #202923; font-family: Arial, sans-serif; }
        .navbar, .cart-panel { background: #fff; }
        .navbar { border-bottom: 1px solid #edf0ed; padding: 15px 0; }
        .logo { color: #4a0d12; font-size: 23px; font-weight: 800; text-decoration: none; }
        .cart-panel { border: 1px solid #edf0ed; border-radius: 15px; }
        .product-image { width: 68px; height: 68px; object-fit: contain; border-radius: 8px; background: #f6f8f6; }
        .quantity-form { display: inline-flex; align-items: center; gap: 7px; }
        .quantity-form input { width: 68px; text-align: center; }
        .total { color: #721c24; font-size: 1.5rem; font-weight: 800; }
        .btn-success,
        .btn-outline-success:hover { background: #721c24; border-color: #721c24; color: #fff; }
        .btn-success:hover { background: #4a0d12; border-color: #4a0d12; }
        .btn-outline-success { color: #721c24; border-color: #721c24; }
        .text-success { color: #721c24 !important; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="index.php" class="logo"><i class="bi bi-shop"></i> <?= escaparCarrito($nombreNegocio) ?></a>
            <a href="index.php#productos" class="btn btn-outline-success">
                <i class="bi bi-arrow-left"></i> Seguir comprando
            </a>
        </div>
    </nav>

    <main class="container py-5">
        <h1 class="h2 fw-bold mb-4"><i class="bi bi-cart3 text-success"></i> Mi carrito</h1>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= escaparCarrito($mensaje['tipo']) ?>" role="alert">
                <?= escaparCarrito($mensaje['texto']) ?>
            </div>
        <?php endif; ?>

        <?php if ($pedidoConfirmado): ?>
            <?php
            $lineasWhatsApp = [
                'Hola, quiero confirmar este pedido:',
                'Código: ' . $pedidoConfirmado['codigo'],
                'Cliente: ' . $pedidoConfirmado['cliente'],
                'Teléfono: ' . $pedidoConfirmado['telefono'],
                'Recogida: ' . $pedidoConfirmado['hora_recogida'],
                'Productos:',
            ];
            foreach ($pedidoConfirmado['productos'] as $linea) {
                $lineasWhatsApp[] = $linea['cantidad'] . ' x ' . $linea['nombre']
                    . ' - L ' . number_format($linea['subtotal_centavos'] / 100, 2);
            }
            $lineasWhatsApp[] = 'Total: L ' . number_format((float)$pedidoConfirmado['total'], 2);
            $numeroWhatsApp = preg_replace('/\D+/', '', $pedidoConfirmado['telefono_negocio']);
            $enlaceWhatsApp = $numeroWhatsApp !== ''
                ? 'https://wa.me/' . $numeroWhatsApp . '?text=' . rawurlencode(implode("\n", $lineasWhatsApp))
                : '';
            ?>
            <section class="cart-panel p-4 p-md-5 mb-4">
                <div class="text-center">
                    <i class="bi bi-check-circle-fill text-success display-4"></i>
                    <h2 class="h3 fw-bold mt-3">¡Pedido registrado!</h2>
                    <p class="mb-1">Tu código de pedido es:</p>
                    <p class="fs-4 fw-bold text-success"><?= escaparCarrito($pedidoConfirmado['codigo']) ?></p>
                    <p>Recogida: <strong><?= escaparCarrito($pedidoConfirmado['hora_recogida']) ?></strong></p>
                    <p class="total">Total: L <?= number_format((float)$pedidoConfirmado['total'], 2) ?></p>

                    <?php if ($enlaceWhatsApp !== ''): ?>
                        <a
                            href="<?= escaparCarrito($enlaceWhatsApp) ?>"
                            class="btn btn-success btn-lg"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <i class="bi bi-whatsapp"></i> Enviar pedido por WhatsApp
                        </a>
                        <p class="text-secondary small mt-2">WhatsApp abrirá el mensaje listo para que lo envíes al negocio.</p>
                    <?php else: ?>
                        <div class="alert alert-warning mt-3">
                            El pedido se guardó, pero falta configurar el teléfono de WhatsApp del negocio.
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!$carrito): ?>
            <section class="cart-panel p-5 text-center">
                <i class="bi bi-cart-x display-4 text-secondary"></i>
                <h2 class="h4 mt-3">Tu carrito está vacío</h2>
                <p class="text-secondary">Agrega productos del catálogo para comenzar tu pedido.</p>
                <a href="index.php#productos" class="btn btn-success">Explorar productos</a>
            </section>
        <?php else: ?>
            <div class="row g-4 align-items-start">
                <section class="col-lg-8">
                    <div class="cart-panel p-3 p-md-4">
                        <?php foreach ($carrito as $clave => $cantidad): ?>
                            <?php
                            $producto = $productosCarrito[$clave] ?? null;
                            $datosClave = parsearClaveCarrito($clave);
                            $productoId = $datosClave ? $datosClave[0] : 0;
                            $varianteId = $datosClave ? $datosClave[1] : 0;
                            ?>
                            <article class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 py-3 border-bottom">
                                <?php if ($producto && !empty($producto['imagen'])): ?>
                                    <img
                                        src="assets/uploads/<?= escaparCarrito(basename($producto['imagen'])) ?>"
                                        alt="<?= escaparCarrito($producto['nombre']) ?>"
                                        class="product-image"
                                    >
                                <?php else: ?>
                                    <div class="product-image d-flex align-items-center justify-content-center">
                                        <i class="bi bi-box-seam text-secondary fs-3"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="flex-grow-1">
                                    <h2 class="h6 fw-bold mb-1">
                                        <?= escaparCarrito($producto['nombre_mostrar'] ?? 'Producto no disponible') ?>
                                    </h2>
                                    <?php if ($producto): ?>
                                        <div class="text-secondary small">
                                            L <?= number_format($producto['precio_centavos'] / 100, 2) ?> c/u
                                        </div>
                                        <?php if ((int)$producto['estado'] !== 1 || (int)$producto['existencia'] < $cantidad): ?>
                                            <div class="text-danger small">Existencia insuficiente. Ajusta la cantidad o elimina este producto.</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="text-danger small">Este producto ya no existe en el catálogo.</div>
                                    <?php endif; ?>
                                </div>

                                <div class="text-sm-end">
                                    <?php if ($producto): ?>
                                        <div class="fw-bold mb-2">
                                            L <?= number_format($producto['subtotal_centavos'] / 100, 2) ?>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" action="carrito.php" class="quantity-form" data-preserve-customer>
                                        <input type="hidden" name="csrf_token" value="<?= escaparCarrito($tokenCsrf) ?>">
                                        <input type="hidden" name="accion" value="actualizar">
                                        <input type="hidden" name="producto_id" value="<?= (int)$productoId ?>">
                                        <input type="hidden" name="variante_id" value="<?= (int)$varianteId ?>">
                                        <input type="hidden" class="preserve-customer-data" name="cliente" value="<?= escaparCarrito($datosCliente['cliente'] ?? '') ?>">
                                        <input type="hidden" class="preserve-customer-data" name="telefono" value="<?= escaparCarrito($datosCliente['telefono'] ?? '') ?>">
                                        <input type="hidden" class="preserve-customer-data" name="hora_recogida" value="<?= escaparCarrito($datosCliente['hora_recogida'] ?? '') ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-outline-secondary btn-sm"
                                            name="ajuste"
                                            value="-1"
                                            aria-label="Disminuir cantidad"
                                            <?= $cantidad <= 1 ? 'disabled' : '' ?>
                                        >−</button>
                                        <input
                                            type="number"
                                            class="form-control form-control-sm"
                                            name="cantidad"
                                            value="<?= (int)$cantidad ?>"
                                            min="1"
                                            <?= $producto ? 'max="' . (int)$producto['existencia'] . '"' : '' ?>
                                            aria-label="Cantidad"
                                            onchange="this.form.requestSubmit()"
                                        >
                                        <button
                                            type="submit"
                                            class="btn btn-outline-secondary btn-sm"
                                            name="ajuste"
                                            value="1"
                                            aria-label="Aumentar cantidad"
                                            <?= !$producto || (int)$producto['existencia'] <= $cantidad ? 'disabled' : '' ?>
                                        >+</button>
                                    </form>

                                    <form method="POST" action="carrito.php" class="mt-2" data-preserve-customer>
                                        <input type="hidden" name="csrf_token" value="<?= escaparCarrito($tokenCsrf) ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="producto_id" value="<?= (int)$productoId ?>">
                                        <input type="hidden" name="variante_id" value="<?= (int)$varianteId ?>">
                                        <input type="hidden" class="preserve-customer-data" name="cliente" value="<?= escaparCarrito($datosCliente['cliente'] ?? '') ?>">
                                        <input type="hidden" class="preserve-customer-data" name="telefono" value="<?= escaparCarrito($datosCliente['telefono'] ?? '') ?>">
                                        <input type="hidden" class="preserve-customer-data" name="hora_recogida" value="<?= escaparCarrito($datosCliente['hora_recogida'] ?? '') ?>">
                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0">
                                            <i class="bi bi-trash"></i> Quitar
                                        </button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>

                        <form method="POST" action="carrito.php" class="text-end mt-3" data-preserve-customer>
                            <input type="hidden" name="csrf_token" value="<?= escaparCarrito($tokenCsrf) ?>">
                            <input type="hidden" name="accion" value="vaciar">
                            <input type="hidden" class="preserve-customer-data" name="cliente" value="<?= escaparCarrito($datosCliente['cliente'] ?? '') ?>">
                            <input type="hidden" class="preserve-customer-data" name="telefono" value="<?= escaparCarrito($datosCliente['telefono'] ?? '') ?>">
                            <input type="hidden" class="preserve-customer-data" name="hora_recogida" value="<?= escaparCarrito($datosCliente['hora_recogida'] ?? '') ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Vaciar carrito</button>
                        </form>
                    </div>
                </section>

                <aside class="col-lg-4">
                    <section class="cart-panel p-4">
                        <h2 class="h5 fw-bold mb-3">Resumen del pedido</h2>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Productos (<?= (int)$cantidadTotal ?>)</span>
                            <span>L <?= number_format($subtotalCentavos / 100, 2) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between total mb-4">
                            <span>Total</span>
                            <span>L <?= number_format($subtotalCentavos / 100, 2) ?></span>
                        </div>

                        <?php if ($hayProductosNoDisponibles): ?>
                            <div class="alert alert-warning small">
                                Revisa las cantidades y disponibilidad antes de confirmar.
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="carrito.php">
                            <input type="hidden" name="csrf_token" value="<?= escaparCarrito($tokenCsrf) ?>">
                            <input type="hidden" name="accion" value="confirmar">

                            <div class="mb-3">
                                <label for="cliente" class="form-label">Nombre completo</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="cliente"
                                    name="cliente"
                                    maxlength="150"
                                    required
                                    value="<?= escaparCarrito($datosCliente['cliente'] ?? '') ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="telefono" class="form-label">Tu teléfono</label>
                                <input
                                    type="tel"
                                    class="form-control"
                                    id="telefono"
                                    name="telefono"
                                    maxlength="25"
                                    required
                                    value="<?= escaparCarrito($datosCliente['telefono'] ?? '') ?>"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="hora_recogida" class="form-label">Hora de recogida</label>
                                <input
                                    type="datetime-local"
                                    class="form-control"
                                    id="hora_recogida"
                                    name="hora_recogida"
                                    min="<?= date('Y-m-d\TH:i', time() + 60) ?>"
                                    value="<?= escaparCarrito($datosCliente['hora_recogida'] ?? '') ?>"
                                    required
                                >
                            </div>

                            <button
                                type="submit"
                                class="btn btn-success w-100"
                                <?= $hayProductosNoDisponibles ? 'disabled' : '' ?>
                            >
                                Confirmar pedido
                            </button>
                        </form>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <script>
        function sincronizarDatosCliente() {
            ['cliente', 'telefono', 'hora_recogida'].forEach((nombre) => {
                const campo = document.getElementById(nombre);
                if (!campo) return;

                document.querySelectorAll(
                    '.preserve-customer-data[name="' + nombre + '"]'
                ).forEach((campoOculto) => {
                    campoOculto.value = campo.value;
                });
            });
        }

        document.querySelectorAll('form[data-preserve-customer]').forEach((formulario) => {
            formulario.addEventListener('submit', sincronizarDatosCliente);
        });
    </script>
</body>
</html>

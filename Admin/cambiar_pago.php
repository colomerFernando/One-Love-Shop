<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/conexion.php';
require_once '../config/pedidos.php';

asegurarEstadoPago($conexion);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$token = (string)($_POST['csrf_token'] ?? '');
$pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT);
$estadoPago = (string)($_POST['estado_pago'] ?? '');
$estadosPermitidos = ['aprobado', 'rechazado'];

if (
    !isset($_SESSION['csrf_token_pedidos'])
    || !hash_equals($_SESSION['csrf_token_pedidos'], $token)
) {
    http_response_code(403);
    exit('La solicitud expiró o no es válida.');
}

if (
    $pedidoId === false
    || $pedidoId < 1
    || !in_array($estadoPago, $estadosPermitidos, true)
) {
    http_response_code(400);
    exit('Los datos del pago no son válidos.');
}

$actualizar = $conexion->prepare("
    UPDATE pedidos
    SET estado_pago = ?
    WHERE id = ? AND metodo_pago = 'transferencia'
");
$actualizar->execute([$estadoPago, $pedidoId]);

if ($actualizar->rowCount() !== 1) {
    $_SESSION['mensaje_pedidos'] = [
        'tipo' => 'warning',
        'texto' => 'El pago no existe o ya tenía ese estado.',
    ];
} else {
    $_SESSION['mensaje_pedidos'] = [
        'tipo' => 'success',
        'texto' => $estadoPago === 'aprobado'
            ? 'El pago se aprobó correctamente.'
            : 'El pago se rechazó correctamente.',
    ];
}

header('Location: pedidos.php');
exit;

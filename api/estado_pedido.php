<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$codigo = trim((string)($_GET['codigo'] ?? ''));

if (!preg_match('/^LOVE-[0-9]{14}-[A-F0-9]{8}$/', $codigo)) {
    http_response_code(400);
    echo json_encode(['error' => 'Código de pedido inválido']);
    exit;
}

try {
    $consulta = $conexion->prepare(
        'SELECT estado FROM pedidos WHERE codigo = ? LIMIT 1'
    );
    $consulta->execute([$codigo]);
    $estado = $consulta->fetchColumn();

    if ($estado === false) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }

    echo json_encode(['estado' => $estado]);
} catch (PDOException $e) {
    error_log('No se pudo consultar el estado del pedido: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo consultar el estado']);
}
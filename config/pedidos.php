<?php

function asegurarComprobantePago(PDO $conexion): void
{
    $columnas = $conexion->query(
        'SHOW COLUMNS FROM pedidos'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('comprobante_pago', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE pedidos ADD COLUMN comprobante_pago VARCHAR(255) NULL AFTER metodo_pago'
        );
    }
}

function asegurarEstadoPago(PDO $conexion): void
{
    $columnas = $conexion->query(
        'SHOW COLUMNS FROM pedidos'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('estado_pago', $columnas, true)) {
        $conexion->exec(
            "ALTER TABLE pedidos
             ADD COLUMN estado_pago ENUM('pendiente', 'aprobado', 'rechazado', 'no_aplica')
             NOT NULL DEFAULT 'pendiente' AFTER comprobante_pago"
        );
    }

    $conexion->exec(
        "UPDATE pedidos
         SET estado_pago = 'no_aplica'
         WHERE metodo_pago = 'efectivo' AND estado_pago = 'pendiente'"
    );
}

<?php

function asegurarSeguridadAdministradores(PDO $conexion): void
{
    $columnas = $conexion->query(
        'SHOW COLUMNS FROM administradores'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('intentos_fallidos', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE administradores
             ADD COLUMN intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0'
        );
    }

    if (!in_array('bloqueado_hasta', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE administradores
             ADD COLUMN bloqueado_hasta DATETIME NULL'
        );
    }
}

function contrasenaSegura(string $contrasena): bool
{
    return strlen($contrasena) >= 10
        && preg_match('/[A-Z]/', $contrasena)
        && preg_match('/[a-z]/', $contrasena)
        && preg_match('/[0-9]/', $contrasena);
}

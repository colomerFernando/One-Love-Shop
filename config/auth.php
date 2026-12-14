<?php

function iniciarSesionSeguro(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function requiereSesion(): void
{
    iniciarSesionSeguro();

    if (empty($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requiereAdmin(): void
{
    iniciarSesionSeguro();

    if (
        empty($_SESSION['usuario_id'])
        || ($_SESSION['usuario_rol'] ?? '') !== 'admin'
    ) {
        header('Location: ../login.php');
        exit;
    }
}

function asegurarUsuarios(PDO $conexion): void
{
    $conexion->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(150) NOT NULL,
            correo VARCHAR(150) UNIQUE NOT NULL,
            telefono VARCHAR(25),
            password VARCHAR(255) NOT NULL,
            rol ENUM('admin', 'cliente') NOT NULL DEFAULT 'cliente',
            intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
            bloqueado_hasta DATETIME NULL,
            creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $columnas = $conexion->query(
        'SHOW COLUMNS FROM usuarios'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('intentos_fallidos', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE usuarios
             ADD COLUMN intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0'
        );
    }

    if (!in_array('bloqueado_hasta', $columnas, true)) {
        $conexion->exec(
            'ALTER TABLE usuarios
             ADD COLUMN bloqueado_hasta DATETIME NULL'
        );
    }

    $admin = $conexion->query(
        'SELECT usuario, password FROM administradores WHERE usuario = "admin" LIMIT 1'
    )->fetch();

    if ($admin) {
        $buscar = $conexion->prepare(
            'SELECT id FROM usuarios WHERE correo = ? LIMIT 1'
        );
        $buscar->execute(['admin']);

        if (!$buscar->fetch()) {
            $insertar = $conexion->prepare(
                'INSERT INTO usuarios
                    (nombre, correo, password, rol)
                 VALUES (?, ?, ?, ?)'
            );
            $insertar->execute([
                'Administrador',
                'admin',
                $admin['password'],
                'admin',
            ]);
        }
    }
}

function contrasenaSegura(string $contrasena): bool
{
    return strlen($contrasena) >= 10
        && preg_match('/[A-Z]/', $contrasena)
        && preg_match('/[a-z]/', $contrasena)
        && preg_match('/[0-9]/', $contrasena);
}

<?php
session_start();
require_once 'config/conexion.php';
require_once 'config/auth.php';

asegurarUsuarios($conexion);

if (empty($_SESSION['csrf_token_login'])) {
    $_SESSION['csrf_token_login'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (
        !isset($_SESSION['csrf_token_login'])
        || !hash_equals($_SESSION['csrf_token_login'], $token)
    ) {
        http_response_code(403);
        exit('La solicitud expiró o no es válida.');
    }

    $correo = trim((string)($_POST['correo'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $longitudCorreo = preg_match_all('/./us', $correo, $caracteresCorreo);
    $credencialesValidas = false;

    if (
        $correo !== ''
        && $password !== ''
        && $longitudCorreo !== false
        && $longitudCorreo <= 150
    ) {
        $consulta = $conexion->prepare(
            'SELECT id, nombre, correo, password, rol,
                    intentos_fallidos, bloqueado_hasta
             FROM usuarios
             WHERE correo = ?
             LIMIT 1'
        );
        $consulta->execute([$correo]);
        $usuario = $consulta->fetch();

        if ($usuario) {
            $bloqueadoHasta = $usuario['bloqueado_hasta']
                ? strtotime($usuario['bloqueado_hasta'])
                : false;

            if ($bloqueadoHasta !== false && $bloqueadoHasta > time()) {
                $error = 'Usuario o contraseña incorrectos';
            } else {
                if ($bloqueadoHasta !== false) {
                    $reiniciar = $conexion->prepare(
                        'UPDATE usuarios
                         SET intentos_fallidos = 0, bloqueado_hasta = NULL
                         WHERE id = ?'
                    );
                    $reiniciar->execute([$usuario['id']]);
                    $usuario['intentos_fallidos'] = 0;
                }

                if (password_verify($password, $usuario['password'])) {
                    $credencialesValidas = true;
                    $reiniciar = $conexion->prepare(
                        'UPDATE usuarios
                         SET intentos_fallidos = 0, bloqueado_hasta = NULL
                         WHERE id = ?'
                    );
                    $reiniciar->execute([$usuario['id']]);
                } else {
                    $intentos = (int)$usuario['intentos_fallidos'] + 1;
                    $bloqueo = $intentos >= 5
                        ? date('Y-m-d H:i:s', time() + 300)
                        : null;
                    $registrarFallo = $conexion->prepare(
                        'UPDATE usuarios
                         SET intentos_fallidos = ?, bloqueado_hasta = ?
                         WHERE id = ?'
                    );
                    $registrarFallo->execute([
                        $intentos,
                        $bloqueo,
                        $usuario['id'],
                    ]);
                }
            }
        }
    }

    if ($credencialesValidas) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int)$usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_correo'] = $usuario['correo'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        $_SESSION['admin_id'] = (int)$usuario['id'];
        $_SESSION['admin_usuario'] = $usuario['nombre'];
        unset($_SESSION['csrf_token_login']);

        header(
            'Location: ' . ($usuario['rol'] === 'admin'
                ? 'Admin/dashboard.php'
                : 'index.php')
        );
        exit;
    }

    if ($error === '') {
        $error = 'Usuario o contraseña incorrectos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | ONE LOVE SHOP</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fff; color: #202923; }
        .login-card {
            width: 400px;
            border-radius: 15px;
            background: #000;
            color: #fff;
        }
        .login-logo {
            display: block;
            width: 220px;
            max-width: 100%;
            margin: 0 auto 18px;
        }
        .login-card .form-label,
        .login-card .form-check-label,
        .login-card .text-center {
            color: #fff;
        }
        .form-control:focus {
            border-color: #F5B914;
            box-shadow: 0 0 0 .25rem rgba(245, 185, 20, .25);
        }
        .btn-login {
            background: #F5B914;
            border-color: #F5B914;
            color: #000;
        }
        .btn-login:hover,
        .btn-login:focus {
            background: #d99f00;
            border-color: #d99f00;
            color: #000;
        }
    </style>
</head>
<body>
    <main class="container d-flex justify-content-center align-items-center min-vh-100">
        <section class="card login-card shadow border-0 p-4">
            <img src="assets/img/logo.png" alt="ONE LOVE SHOP" class="login-logo">
            <h1 class="visually-hidden">ONE LOVE SHOP</h1>
            <p class="text-center fw-semibold mb-3">Iniciar sesión</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token_login'], ENT_QUOTES, 'UTF-8') ?>"
                >
                <div class="mb-3">
                    <label for="correo" class="form-label">Correo o usuario</label>
                    <input
                        type="text"
                        class="form-control"
                        id="correo"
                        name="correo"
                        maxlength="150"
                        autocomplete="username"
                        required
                    >
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                    <div class="form-check mt-2">
                        <input type="checkbox" class="form-check-input" id="mostrar_password">
                        <label class="form-check-label" for="mostrar_password">Mostrar contraseña</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-login w-100">Iniciar sesión</button>
            </form>
        </section>
    </main>
    <script>
        document.getElementById('mostrar_password').addEventListener('change', (event) => {
            document.getElementById('password').type =
                event.target.checked ? 'text' : 'password';
        });
    </script>
</body>
</html>

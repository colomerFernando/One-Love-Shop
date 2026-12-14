
<?php
session_start();
require_once '../config/conexion.php';
require_once '../config/auth.php';

asegurarSeguridadAdministradores($conexion);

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

    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $longitudUsuario = preg_match_all('/./us', $usuario, $caracteresUsuario);
    $credencialesValidas = false;

    if (
        $usuario !== ''
        && $password !== ''
        && $longitudUsuario !== false
        && $longitudUsuario <= 80
    ) {
        $stmt = $conexion->prepare(
            "SELECT id, usuario, password, intentos_fallidos, bloqueado_hasta
             FROM administradores
             WHERE usuario = ?
             LIMIT 1"
        );
        $stmt->execute([$usuario]);
        $admin = $stmt->fetch();

        if ($admin) {
            $bloqueadoHasta = $admin['bloqueado_hasta']
                ? strtotime($admin['bloqueado_hasta'])
                : false;

            if ($bloqueadoHasta !== false && $bloqueadoHasta > time()) {
                $error = 'Usuario o contraseña incorrectos';
            } else {
                if ($bloqueadoHasta !== false) {
                    $reiniciar = $conexion->prepare(
                        'UPDATE administradores
                         SET intentos_fallidos = 0, bloqueado_hasta = NULL
                         WHERE id = ?'
                    );
                    $reiniciar->execute([$admin['id']]);
                    $admin['intentos_fallidos'] = 0;
                }

                if (password_verify($password, $admin['password'])) {
                    $credencialesValidas = true;
                    $reiniciar = $conexion->prepare(
                        'UPDATE administradores
                         SET intentos_fallidos = 0, bloqueado_hasta = NULL
                         WHERE id = ?'
                    );
                    $reiniciar->execute([$admin['id']]);
                } else {
                    $intentos = (int)$admin['intentos_fallidos'] + 1;
                    $bloqueo = $intentos >= 5
                        ? date('Y-m-d H:i:s', time() + 300)
                        : null;
                    $registrarFallo = $conexion->prepare(
                        'UPDATE administradores
                         SET intentos_fallidos = ?, bloqueado_hasta = ?
                         WHERE id = ?'
                    );
                    $registrarFallo->execute([$intentos, $bloqueo, $admin['id']]);
                }
            }
        }
    }

    if ($credencialesValidas) {
        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_usuario'] = $admin['usuario'];
        unset($_SESSION['csrf_token_login']);

        header("Location: dashboard.php");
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

<title>Acceso administrativo</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body {
        background: #f8ecee;
        color: #202923;
    }
    .login-card {
        width: 400px;
        border-radius: 15px;
    }
    .form-control:focus {
        border-color: #721c24;
        box-shadow: 0 0 0 .25rem rgba(114, 28, 36, .25);
    }
    .btn-login {
        background: #721c24;
        border-color: #721c24;
        color: #fff;
    }
    .btn-login:hover,
    .btn-login:focus {
        background: #4a0d12;
        border-color: #4a0d12;
        color: #fff;
    }
</style>

</head>

<body>

<div class="container d-flex justify-content-center align-items-center min-vh-100">

    <div class="card login-card shadow border-0 p-4">

        <h3 class="text-center fw-bold mb-1">ONE LOVE SHOP</h3>
        <p class="text-center fw-semibold mb-2">Panel administrativo</p>

        <p class="text-center text-secondary">
            Ingresa tus credenciales
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token_login'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input
                    type="text"
                    name="usuario"
                    class="form-control"
                    maxlength="80"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control"
                    autocomplete="current-password"
                    required
                >
                <div class="form-check mt-2">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="mostrar_password"
                    >
                    <label class="form-check-label" for="mostrar_password">
                        Mostrar contraseña
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100">
                Iniciar sesión
            </button>

        </form>

    </div>

</div>

<script>
    document.getElementById('mostrar_password').addEventListener('change', (event) => {
        document.getElementById('password').type =
            event.target.checked ? 'text' : 'password';
    });
</script>

</body>
</html>

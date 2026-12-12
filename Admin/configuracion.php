<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/conexion.php';

if (empty($_SESSION['csrf_token_configuracion'])) {
    $_SESSION['csrf_token_configuracion'] = bin2hex(random_bytes(32));
}

$conexion->query(
    "UPDATE configuracion
    SET nombre_negocio = 'ONE LOVE SHOP'
    WHERE nombre_negocio = 'PIDEYA'"
);

$configuracion = $conexion->query("
    SELECT id, nombre_negocio, telefono_whatsapp, datos_transferencia
    FROM configuracion
    LIMIT 1
")->fetch();

$nombreNegocio = $configuracion['nombre_negocio'] ?? 'ONE LOVE SHOP';
$telefonoWhatsApp = $configuracion['telefono_whatsapp'] ?? '';
$datosTransferencia = $configuracion['datos_transferencia'] ?? '';
$mensaje = $_SESSION['mensaje_configuracion'] ?? null;
unset($_SESSION['mensaje_configuracion']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token_configuracion'], $token)) {
        http_response_code(403);
        exit('La solicitud expiró o no es válida. Recarga la página e inténtalo de nuevo.');
    }

    $nombreNegocio = trim((string)($_POST['nombre_negocio'] ?? ''));
    $telefonoWhatsApp = trim((string)($_POST['telefono_whatsapp'] ?? ''));
    $datosTransferencia = trim((string)($_POST['datos_transferencia'] ?? ''));
    $digitosTelefono = preg_replace('/\D+/', '', $telefonoWhatsApp);
    $longitudNombre = preg_match_all('/./us', $nombreNegocio, $caracteresNombre);

    if ($nombreNegocio === '' || $longitudNombre === false || $longitudNombre > 150) {
        $mensaje = ['tipo' => 'danger', 'texto' => 'Escribe un nombre de negocio válido (máximo 150 caracteres).'];
    } elseif (
        $telefonoWhatsApp !== ''
        && (!preg_match('/^[0-9+().\s-]+$/', $telefonoWhatsApp)
            || strlen($digitosTelefono) < 8
            || strlen($digitosTelefono) > 15)
    ) {
        $mensaje = [
            'tipo' => 'danger',
            'texto' => 'El WhatsApp debe tener entre 8 y 15 dígitos e incluir el código de país.',
        ];
    } else {
        if ($configuracion) {
            $guardar = $conexion->prepare("
                UPDATE configuracion
                SET nombre_negocio = ?, telefono_whatsapp = ?, datos_transferencia = ?
                WHERE id = ?
            ");
            $guardar->execute([
                $nombreNegocio,
                $telefonoWhatsApp,
                $datosTransferencia,
                $configuracion['id'],
            ]);
        } else {
            $guardar = $conexion->prepare("
                INSERT INTO configuracion
                    (nombre_negocio, telefono_whatsapp, datos_transferencia)
                VALUES (?, ?, ?)
            ");
            $guardar->execute([
                $nombreNegocio,
                $telefonoWhatsApp,
                $datosTransferencia,
            ]);
        }

        $_SESSION['mensaje_configuracion'] = [
            'tipo' => 'success',
            'texto' => 'La configuración del negocio se guardó correctamente.',
        ];
        header('Location: configuracion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuración del negocio | Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .btn-success {
            background: #721c24;
            border-color: #721c24;
        }
        .btn-success:hover,
        .btn-success:focus {
            background: #4a0d12;
            border-color: #4a0d12;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar bg-white shadow-sm">
        <div class="container d-flex justify-content-between">
            <a href="dashboard.php" class="navbar-brand fw-bold">ONE LOVE SHOP | Administración</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <a href="dashboard.php" class="btn btn-link px-0">&larr; Volver al panel</a>
        <section class="card border-0 shadow-sm p-4 mt-2">
            <h1 class="h3 fw-bold">Configuración del negocio</h1>
            <p class="text-secondary">
                El teléfono configurado aquí recibirá el resumen del pedido por WhatsApp.
                Incluye el código de país, por ejemplo: 504XXXXXXXX.
            </p>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?= htmlspecialchars($mensaje['tipo'], ENT_QUOTES, 'UTF-8') ?>" role="alert">
                    <?= htmlspecialchars($mensaje['texto'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="configuracion.php" class="mt-2">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token_configuracion'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="mb-3">
                    <label for="nombre_negocio" class="form-label">Nombre del negocio</label>
                    <input
                        type="text"
                        class="form-control"
                        id="nombre_negocio"
                        name="nombre_negocio"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($nombreNegocio, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="telefono_whatsapp" class="form-label">WhatsApp del negocio</label>
                    <input
                        type="tel"
                        class="form-control"
                        id="telefono_whatsapp"
                        name="telefono_whatsapp"
                        maxlength="25"
                        placeholder="504XXXXXXXX"
                        value="<?= htmlspecialchars($telefonoWhatsApp, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <div class="form-text">Usa el número internacional con código de país, sin necesidad de escribir el signo +.</div>
                </div>

                <div class="mb-3">
                    <label for="datos_transferencia" class="form-label">Datos para transferencia bancaria</label>
                    <textarea
                        class="form-control"
                        id="datos_transferencia"
                        name="datos_transferencia"
                        rows="5"
                        maxlength="1000"
                        placeholder="Banco:&#10;Tipo de cuenta:&#10;Número de cuenta:&#10;Titular:"
                    ><?= htmlspecialchars($datosTransferencia, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <div class="form-text">
                        Estos datos aparecerán al cliente cuando elija transferencia. Déjalos vacíos para ocultar esa opción.
                    </div>
                </div>

                <button type="submit" class="btn btn-success">Guardar configuración</button>
            </form>
        </section>
    </main>
</body>
</html>
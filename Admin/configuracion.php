<?php
require_once '../config/auth.php';

requiereAdmin();

require_once '../config/conexion.php';
require_once '../config/whatsapp.php';

asegurarConfiguracionWhatsApp($conexion);

if (empty($_SESSION['csrf_token_configuracion'])) {
    $_SESSION['csrf_token_configuracion'] = bin2hex(random_bytes(32));
}

$conexion->query(
    "UPDATE configuracion
    SET nombre_negocio = 'ONE LOVE SHOP'
    WHERE nombre_negocio = 'PIDEYA'"
);

$configuracion = $conexion->query("
    SELECT
        id,
        nombre_negocio,
        telefono_whatsapp,
        datos_transferencia,
        whatsapp_phone_number_id,
        whatsapp_access_token,
        whatsapp_api_version,
        whatsapp_template_name,
        whatsapp_template_language
    FROM configuracion
    LIMIT 1
")->fetch();

$nombreNegocio = $configuracion['nombre_negocio'] ?? 'ONE LOVE SHOP';
$telefonoWhatsApp = $configuracion['telefono_whatsapp'] ?? '';
$datosTransferencia = $configuracion['datos_transferencia'] ?? '';
$phoneNumberId = $configuracion['whatsapp_phone_number_id'] ?? '1421361024402942';
$apiVersion = $configuracion['whatsapp_api_version'] ?? 'v23.0';
$templateName = $configuracion['whatsapp_template_name'] ?? 'nuevo_pedido';
$templateLanguage = $configuracion['whatsapp_template_language'] ?? 'es';
$tieneTokenWhatsApp = trim((string)($configuracion['whatsapp_access_token'] ?? '')) !== '';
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
    $phoneNumberId = trim((string)($_POST['whatsapp_phone_number_id'] ?? ''));
    $accessToken = trim((string)($_POST['whatsapp_access_token'] ?? ''));
    $apiVersion = trim((string)($_POST['whatsapp_api_version'] ?? ''));
    $templateName = trim((string)($_POST['whatsapp_template_name'] ?? ''));
    $templateLanguage = trim((string)($_POST['whatsapp_template_language'] ?? ''));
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
    } elseif (
        !preg_match('/^\d+$/', $phoneNumberId)
        || !preg_match('/^v\d+\.\d+$/', $apiVersion)
        || !preg_match('/^[a-z0-9_]+$/', $templateName)
        || !preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $templateLanguage)
    ) {
        $mensaje = [
            'tipo' => 'danger',
            'texto' => 'Revisa el Phone Number ID, la versión, la plantilla y el idioma.',
        ];
    } else {
        if ($configuracion) {
            $sql = "
                UPDATE configuracion
                SET nombre_negocio = ?, telefono_whatsapp = ?, datos_transferencia = ?,
                    whatsapp_phone_number_id = ?, whatsapp_api_version = ?,
                    whatsapp_template_name = ?, whatsapp_template_language = ?
            ";
            $parametros = [
                $nombreNegocio,
                $telefonoWhatsApp,
                $datosTransferencia,
                $phoneNumberId,
                $apiVersion,
                $templateName,
                $templateLanguage,
            ];
            if ($accessToken !== '') {
                $sql .= ', whatsapp_access_token = ?';
                $parametros[] = $accessToken;
            }
            $sql .= ' WHERE id = ?';
            $parametros[] = $configuracion['id'];
            $guardar = $conexion->prepare($sql);
            $guardar->execute($parametros);
        } else {
            $guardar = $conexion->prepare("
                INSERT INTO configuracion
                    (nombre_negocio, telefono_whatsapp, datos_transferencia,
                     whatsapp_phone_number_id, whatsapp_access_token,
                     whatsapp_api_version, whatsapp_template_name,
                     whatsapp_template_language)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $guardar->execute([
                $nombreNegocio,
                $telefonoWhatsApp,
                $datosTransferencia,
                $phoneNumberId,
                $accessToken,
                $apiVersion,
                $templateName,
                $templateLanguage,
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
        body {
            background: #f7f9f8;
            color: #202923;
        }
        .navbar {
            background: #000 !important;
            border-bottom: 1px solid #000;
        }
        .navbar-brand {
            color: #fff !important;
        }
        .btn-link {
            color: #000 !important;
        }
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
        .form-control:focus,
        .form-select:focus {
            border-color: #F5B914;
            box-shadow: 0 0 0 .25rem rgba(245, 185, 20, .25);
        }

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

            .card.p-4 {
                padding: 16px !important;
            }

            .btn-success {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar bg-white shadow-sm">
        <div class="container d-flex justify-content-between flex-wrap">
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

                <hr class="my-4">
                <h2 class="h5 fw-bold">API oficial de WhatsApp Business</h2>

                <div class="mb-3">
                    <label for="whatsapp_phone_number_id" class="form-label">Phone Number ID</label>
                    <input
                        type="text"
                        class="form-control"
                        id="whatsapp_phone_number_id"
                        name="whatsapp_phone_number_id"
                        maxlength="50"
                        required
                        value="<?= htmlspecialchars($phoneNumberId, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="whatsapp_access_token" class="form-label">Token de acceso permanente</label>
                    <input
                        type="password"
                        class="form-control"
                        id="whatsapp_access_token"
                        name="whatsapp_access_token"
                        maxlength="500"
                        autocomplete="new-password"
                        placeholder="<?= $tieneTokenWhatsApp ? 'Token guardado. Déjalo vacío para conservarlo.' : 'Pega el token de Meta' ?>"
                    >
                    <div class="form-text">El token se guarda en la base de datos y no se vuelve a mostrar.</div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="whatsapp_api_version" class="form-label">Versión de Graph API</label>
                        <input
                            type="text"
                            class="form-control"
                            id="whatsapp_api_version"
                            name="whatsapp_api_version"
                            maxlength="20"
                            required
                            value="<?= htmlspecialchars($apiVersion, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="whatsapp_template_name" class="form-label">Nombre de la plantilla</label>
                        <input
                            type="text"
                            class="form-control"
                            id="whatsapp_template_name"
                            name="whatsapp_template_name"
                            maxlength="100"
                            required
                            value="<?= htmlspecialchars($templateName, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="whatsapp_template_language" class="form-label">Idioma de la plantilla</label>
                        <input
                            type="text"
                            class="form-control"
                            id="whatsapp_template_language"
                            name="whatsapp_template_language"
                            maxlength="20"
                            required
                            value="<?= htmlspecialchars($templateLanguage, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                </div>

                <div class="alert alert-info small">
                    La plantilla aprobada debe tener seis variables en este orden:
                    código, cliente, teléfono, detalles del pedido, total y forma de pago.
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
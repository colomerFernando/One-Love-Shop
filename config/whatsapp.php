<?php

function asegurarConfiguracionWhatsApp(PDO $conexion): void
{
    $columnas = $conexion->query(
        'SHOW COLUMNS FROM configuracion'
    )->fetchAll(PDO::FETCH_COLUMN);

    $definiciones = [
        'whatsapp_phone_number_id' => "VARCHAR(50) NULL DEFAULT '1421361024402942'",
        'whatsapp_access_token' => 'TEXT NULL',
        'whatsapp_api_version' => "VARCHAR(20) NOT NULL DEFAULT 'v23.0'",
        'whatsapp_template_name' => "VARCHAR(100) NOT NULL DEFAULT 'nuevo_pedido'",
        'whatsapp_template_language' => "VARCHAR(20) NOT NULL DEFAULT 'es'",
    ];

    foreach ($definiciones as $columna => $definicion) {
        if (!in_array($columna, $columnas, true)) {
            $conexion->exec(
                "ALTER TABLE configuracion ADD COLUMN {$columna} {$definicion}"
            );
        }
    }
}

function crearParametrosPedidoWhatsApp(array $pedido): array
{
    $detalles = [];
    foreach ($pedido['productos'] as $linea) {
        $subtotal = number_format($linea['subtotal_centavos'] / 100, 2);
        $detalles[] = "{$linea['nombre']} x {$linea['cantidad']} - L {$subtotal}";
    }

    $metodoPago = $pedido['metodo_pago'] === 'transferencia'
        ? 'Transferencia bancaria'
        : 'Efectivo al recoger';

    return [
        $pedido['codigo'],
        $pedido['cliente'],
        $pedido['telefono'],
        implode("\n", $detalles),
        'L ' . number_format((float)$pedido['total'], 2),
        $metodoPago,
    ];
}

function enviarPedidoWhatsApp(PDO $conexion, array $pedido): void
{
    $consulta = $conexion->query("
        SELECT
            telefono_whatsapp,
            whatsapp_phone_number_id,
            whatsapp_access_token,
            whatsapp_api_version,
            whatsapp_template_name,
            whatsapp_template_language
        FROM configuracion
        LIMIT 1
    ");
    $configuracion = $consulta->fetch();

    if (!$configuracion) {
        throw new RuntimeException('No existe configuración para WhatsApp.');
    }

    $destinatario = preg_replace('/\D+/', '', (string)$configuracion['telefono_whatsapp']);
    $phoneNumberId = trim((string)$configuracion['whatsapp_phone_number_id']);
    $accessToken = trim((string)$configuracion['whatsapp_access_token']);
    $apiVersion = trim((string)$configuracion['whatsapp_api_version']);
    $templateName = trim((string)$configuracion['whatsapp_template_name']);
    $templateLanguage = trim((string)$configuracion['whatsapp_template_language']);

    if (
        $destinatario === ''
        || $phoneNumberId === ''
        || $accessToken === ''
        || $templateName === ''
    ) {
        throw new RuntimeException('La configuración de WhatsApp está incompleta.');
    }

    if (
        !preg_match('/^\d+$/', $phoneNumberId)
        || !preg_match('/^v\d+\.\d+$/', $apiVersion)
        || !preg_match('/^[a-z0-9_]+$/', $templateName)
        || !preg_match('/^[a-z]{2}(?:_[A-Z]{2})?$/', $templateLanguage)
    ) {
        throw new RuntimeException('La configuración de WhatsApp no es válida.');
    }

    if (!function_exists('curl_init')) {
        throw new RuntimeException('cURL no está disponible en el servidor.');
    }

    $parametros = array_map(
        static fn($valor): array => [
            'type' => 'text',
            'text' => (string)$valor,
        ],
        crearParametrosPedidoWhatsApp($pedido)
    );

    $payload = json_encode([
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => $destinatario,
        'type' => 'template',
        'template' => [
            'name' => $templateName,
            'language' => ['code' => $templateLanguage],
            'components' => [
                [
                    'type' => 'body',
                    'parameters' => $parametros,
                ],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        throw new RuntimeException('No se pudo preparar el mensaje de WhatsApp.');
    }

    $url = "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages";
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $respuesta = curl_exec($curl);
    $codigoHttp = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($curl);
    curl_close($curl);

    if ($respuesta === false) {
        throw new RuntimeException('No se pudo conectar con WhatsApp: ' . $errorCurl);
    }

    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        $datosError = json_decode($respuesta, true);
        $mensajeError = $datosError['error']['message'] ?? 'Respuesta inválida de WhatsApp.';
        throw new RuntimeException('WhatsApp rechazó el pedido: ' . $mensajeError);
    }
}

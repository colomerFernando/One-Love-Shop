<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: productos.php");
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$categoria_id = !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null;
$precio = (float)($_POST['precio'] ?? 0);
$existencia = filter_var($_POST['existencia'] ?? null, FILTER_VALIDATE_INT);

if ($nombre === '' || $precio <= 0 || $existencia === false || $existencia < 0) {
    die("Verifica el nombre, precio y existencias.");
}

$imagen = null;

// Obtener imagen anterior si estamos editando
if ($id > 0) {
    $stmt = $conexion->prepare(
        "SELECT imagen FROM productos WHERE id = ?"
    );
    $stmt->execute([$id]);
    $anterior = $stmt->fetch();

    if (!$anterior) {
        die("El producto no existe.");
    }

    $imagen = $anterior['imagen'];
}

// Procesar fotografía
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        die("Error al subir la fotografía.");
    }

    if ($_FILES['imagen']['size'] > 3 * 1024 * 1024) {
        die("La imagen supera el límite de 3 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['imagen']['tmp_name']);

    $tipos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($tipos[$mime])) {
        die("Formato no permitido. Utiliza JPG, PNG o WEBP.");
    }

    $carpeta = '../assets/uploads/';

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $tipos[$mime];

    if (!move_uploaded_file(
        $_FILES['imagen']['tmp_name'],
        $carpeta . $nombreArchivo
    )) {
        die("No se pudo guardar la fotografía.");
    }

    $imagen = $nombreArchivo;
}

// Guardar producto
if ($id > 0) {

    $stmt = $conexion->prepare("
        UPDATE productos SET
            categoria_id = ?,
            nombre = ?,
            descripcion = ?,
            precio = ?,
            imagen = ?,
            existencia = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $categoria_id,
        $nombre,
        $descripcion,
        $precio,
        $imagen,
        $existencia,
        $id
    ]);

} else {

    $stmt = $conexion->prepare("
        INSERT INTO productos
        (categoria_id, nombre, descripcion, precio, imagen, existencia)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $categoria_id,
        $nombre,
        $descripcion,
        $precio,
        $imagen,
        $existencia
    ]);
}

header("Location: productos.php");
exit;
?>
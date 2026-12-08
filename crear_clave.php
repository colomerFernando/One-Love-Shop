
<?php
require_once 'config/conexion.php';

$usuario = 'admin';
$nueva_clave = '9';

$hash = password_hash($nueva_clave, PASSWORD_DEFAULT);

$stmt = $conexion->prepare(
    "UPDATE administradores SET password = ? WHERE usuario = ?"
);

$stmt->execute([$hash, $usuario]);

echo "Contraseña actualizada correctamente.";
?>

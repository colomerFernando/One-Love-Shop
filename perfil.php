<?php
require_once 'config/auth.php';
requiereSesion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi perfil | ONE LOVE SHOP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f7f9f8; color: #202923; }
        .navbar { background: #fff; border-bottom: 1px solid #edf0ed; }
        .profile-card { background: #fff; border: 1px solid #edf0ed; border-radius: 15px; }
        .btn-vino { background: #721c24; border-color: #721c24; color: #fff; }
        .btn-vino:hover { background: #4a0d12; border-color: #4a0d12; color: #fff; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="navbar-brand fw-bold text-danger">ONE LOVE SHOP</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
        </div>
    </nav>
    <main class="container py-5">
        <section class="profile-card p-4 p-md-5 mx-auto" style="max-width: 680px;">
            <div class="text-center mb-4">
                <i class="bi bi-person-circle text-danger" style="font-size:4rem;"></i>
                <h1 class="h3 fw-bold mt-2">Mi perfil</h1>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4">Nombre</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($_SESSION['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Correo o usuario</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($_SESSION['usuario_correo'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4">Tipo de cuenta</dt>
                <dd class="col-sm-8"><?= $_SESSION['usuario_rol'] === 'admin' ? 'Administrador' : 'Cliente' ?></dd>
            </dl>
            <a href="index.php" class="btn btn-vino w-100 mt-3">Volver a la tienda</a>
        </section>
    </main>
</body>
</html>

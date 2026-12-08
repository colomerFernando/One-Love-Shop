
<<?php
require_once 'config/conexion.php';

// Obtener productos activos
$stmt = $conexion->query("
    SELECT p.*, c.nombre AS categoria
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.estado = 1
    ORDER BY p.id DESC
");

$productos = $stmt->fetchAll();

// Obtener categorías activas
$categorias = $conexion->query("
    SELECT * FROM categorias
    WHERE estado = 1
    ORDER BY nombre
")->fetchAll();

$nombreNegocio = $conexion->query("
    SELECT nombre_negocio FROM configuracion LIMIT 1
")->fetchColumn();

$nombreNegocio = $nombreNegocio ?: 'Mi Tienda';
?>

<!DOCTYPE html>
<html lang="es">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= htmlspecialchars($nombreNegocio) ?> | Tienda en línea</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>

:root {
    --verde: #198754;
    --verde-oscuro: #126b40;
    --fondo: #f7f9f8;
    --texto: #202923;
    --gris: #748078;
}

* {
    box-sizing: border-box;
}

body {
    background: var(--fondo);
    color: var(--texto);
    font-family: Arial, sans-serif;
}

/* NAVBAR */

.navbar {
    background: #fff;
    border-bottom: 1px solid #edf0ed;
    padding: 16px 0;
}

.logo {
    font-size: 23px;
    font-weight: 800;
    color: var(--verde-oscuro);
    text-decoration: none;
}

.logo i {
    margin-right: 7px;
}

.nav-link {
    color: #4c5750;
    font-weight: 600;
}

.nav-link:hover {
    color: var(--verde);
}

.btn-cart {
    background: var(--verde);
    color: white;
    padding: 10px 19px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: 600;
}

.btn-cart:hover {
    background: var(--verde-oscuro);
    color: white;
}

/* PORTADA */

.hero {
    margin-top: 35px;
    padding: 65px 30px;
    border-radius: 20px;
    background: linear-gradient(120deg, #e5f5eb, #f4faf6);
    border: 1px solid #e1eee5;
}

.hero-label {
    display: inline-block;
    background: white;
    color: var(--verde);
    padding: 8px 15px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 18px;
}

.hero h1 {
    font-size: clamp(30px, 4vw, 46px);
    font-weight: 800;
    line-height: 1.2;
    margin-bottom: 16px;
}

.hero p {
    color: #65736a;
    font-size: 17px;
    max-width: 580px;
    margin: 0 auto 25px;
    line-height: 1.7;
}

.btn-shop {
    background: var(--verde);
    color: white;
    padding: 13px 25px;
    border-radius: 9px;
    font-weight: 700;
    text-decoration: none;
    display: inline-block;
}

.btn-shop:hover {
    background: var(--verde-oscuro);
    color: white;
}

/* CATEGORIAS */

.categories {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 25px;
}

.category-chip {
    background: white;
    border: 1px solid #e8ece9;
    color: #526057;
    padding: 9px 17px;
    border-radius: 30px;
    font-size: 14px;
}

/* PRODUCTOS */

.section-title {
    font-size: 27px;
    font-weight: 800;
}

.section-subtitle {
    color: var(--gris);
    font-size: 15px;
}

.product-card {
    background: white;
    border: 1px solid #edf0ed;
    border-radius: 15px;
    overflow: hidden;
    height: 100%;
    transition: all .25s ease;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,.07);
}

.product-image-container {
    height: 225px;
    background: #f6f8f6;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    position: relative;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.product-placeholder {
    font-size: 55px;
    color: #aebbb1;
}

.product-info {
    padding: 19px;
}

.product-category {
    color: var(--verde);
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.product-name {
    font-size: 17px;
    font-weight: 750;
    margin-top: 8px;
    margin-bottom: 8px;
}

.product-description {
    color: #78837c;
    font-size: 13px;
    line-height: 1.6;
    min-height: 42px;

    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.product-price {
    color: var(--verde);
    font-size: 23px;
    font-weight: 800;
    margin: 15px 0;
}

.stock-label {
    font-size: 12px;
    color: #738078;
}

.btn-product {
    width: 100%;
    border: none;
    background: var(--verde);
    color: white;
    border-radius: 8px;
    padding: 11px;
    font-weight: 600;
    opacity: .75;
    cursor: not-allowed;
}

/* FOOTER */

footer {
    background: white;
    border-top: 1px solid #edf0ed;
    margin-top: 75px;
    padding: 35px 0;
}

.footer-title {
    font-weight: 800;
    color: var(--verde-oscuro);
}

@media(max-width: 576px) {

    .hero {
        padding: 45px 20px;
        margin-top: 20px;
    }

    .hero h1 {
        font-size: 30px;
    }

    .product-image-container {
        height: 200px;
    }

    .section-title {
        font-size: 23px;
    }

}

</style>
</head>

<body>

<!-- NAVEGACIÓN -->

<nav class="navbar navbar-expand-lg sticky-top">

    <div class="container">

        <a href="index.php" class="logo">
            <i class="bi bi-shop"></i>
            <?= htmlspecialchars($nombreNegocio) ?>
        </a>

        <div class="d-flex align-items-center gap-3">

            <a href="#productos" class="nav-link d-none d-md-block">
                Productos
            </a>

            <a href="carrito.php" class="btn-cart">
                <i class="bi bi-cart3"></i>
                Mi carrito
            </a>

        </div>

    </div>

</nav>


<main class="container">

    <!-- PORTADA -->

    <section class="hero text-center">

        <span class="hero-label">
            <i class="bi bi-stars"></i>
            TU TIENDA EN LÍNEA
        </span>

        <h1>
            Todo lo que buscas,<br>
            en un solo lugar.
        </h1>

        <p>
            Explora nuestros productos, realiza tu pedido
            desde la comodidad de tu casa y recógelo
            directamente en nuestro negocio.
        </p>

        <a href="#productos" class="btn-shop">
            Explorar productos
            <i class="bi bi-arrow-right"></i>
        </a>

    </section>


    <!-- CATEGORIAS -->

    <section class="mt-5">

        <h5 class="fw-bold">Explora nuestras categorías</h5>

        <div class="categories">

            <?php foreach ($categorias as $categoria): ?>

                <span class="category-chip">
                    <?= htmlspecialchars($categoria['nombre']) ?>
                </span>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- CATALOGO -->

    <section id="productos" class="mt-5">

        <div class="mb-4">

            <h2 class="section-title">
                Nuestros productos
            </h2>

            <p class="section-subtitle">
                Descubre lo que tenemos disponible para ti.
            </p>

        </div>


        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">

            <?php if (count($productos) > 0): ?>

                <?php foreach ($productos as $producto): ?>

                    <div class="col">

                        <article class="product-card">

                            <div class="product-image-container">

                                <?php if (!empty($producto['imagen'])): ?>

                                    <img
                                        src="assets/uploads/<?= htmlspecialchars($producto['imagen']) ?>"
                                        class="product-image"
                                        alt="<?= htmlspecialchars($producto['nombre']) ?>"
                                    >

                                <?php else: ?>

                                    <i class="bi bi-box-seam product-placeholder"></i>

                                <?php endif; ?>

                            </div>


                            <div class="product-info">

                                <span class="product-category">
                                    <?= htmlspecialchars($producto['categoria'] ?? 'Producto') ?>
                                </span>

                                <h3 class="product-name">
                                    <?= htmlspecialchars($producto['nombre']) ?>
                                </h3>

                                <p class="product-description">
                                    <?= htmlspecialchars($producto['descripcion'] ?? 'Consulta los detalles de este producto.') ?>
                                </p>

                                <div class="product-price">
                                    L <?= number_format($producto['precio'], 2) ?>
                                </div>

                                <?php if ($producto['existencia'] > 0): ?>

                                    <div class="stock-label mb-3">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        Disponible
                                    </div>

                                    <button class="btn-product" disabled>
                                        Próximamente: agregar al carrito
                                    </button>

                                <?php else: ?>

                                    <div class="stock-label mb-3 text-danger">
                                        Producto agotado
                                    </div>

                                    <button class="btn-product" disabled>
                                        No disponible
                                    </button>

                                <?php endif; ?>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-12">

                    <div class="text-center bg-white p-5 rounded-4">

                        <i class="bi bi-basket3 fs-1 text-secondary"></i>

                        <h4 class="mt-3 fw-bold">
                            Próximamente tendremos productos
                        </h4>

                        <p class="text-secondary">
                            Estamos preparando nuestro catálogo para ti.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>


<!-- PIE DE PAGINA -->

<footer>

    <div class="container text-center">

        <h5 class="footer-title">
            <?= htmlspecialchars($nombreNegocio) ?>
        </h5>

        <p class="text-secondary mb-1">
            Tu tienda de confianza.
        </p>

        <small class="text-secondary">
            © <?= date('Y') ?> Todos los derechos reservados.
        </small>

    </div>

</footer>

</body>
</html>
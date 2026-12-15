<?php
/**
 * TIENDA EN LÍNEA
 * Archivo: index.php
 * Funciones: mostrar catálogo, filtrar por categoría y buscar productos.
 * Incluye catálogo, búsqueda en vivo y acceso al carrito.
 */

session_start();
require_once 'config/conexion.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$tokenCsrf = $_SESSION['csrf_token'];
$cantidadCarrito = isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])
    ? array_sum(array_map('intval', $_SESSION['carrito']))
    : 0;

/* =========================================================
   1. CONFIGURACIÓN GENERAL
========================================================= */

$nombreNegocio = 'ONE LOVE SHOP';

try {
    $conexion->query(
        "UPDATE configuracion
        SET nombre_negocio = 'ONE LOVE SHOP'
        WHERE nombre_negocio = 'PIDEYA'"
    );
    $consultaNegocio = $conexion->query(
        "SELECT nombre_negocio FROM configuracion LIMIT 1"
    );
    $nombreConfigurado = $consultaNegocio->fetchColumn();

    if (!empty($nombreConfigurado)) {
        $nombreNegocio = $nombreConfigurado;
    }
} catch (PDOException $e) {
    // Si todavía no existe la configuración, se utiliza ONE LOVE SHOP.
}

/* =========================================================
   2. OBTENER FILTROS DEL USUARIO
========================================================= */

$busqueda = trim($_GET['buscar'] ?? '');
$esSolicitudAjax = ($_GET['ajax'] ?? '') === 'productos';

$categoriaId = filter_input(
    INPUT_GET,
    'categoria',
    FILTER_VALIDATE_INT
);

if (!$categoriaId || $categoriaId < 1) {
    $categoriaId = null;
}

/* =========================================================
   3. CONSULTAR CATEGORÍAS ACTIVAS
========================================================= */

$categorias = [];

try {
    $consultaCategorias = $conexion->query("
        SELECT id, nombre
        FROM categorias
        WHERE estado = 1
        ORDER BY nombre ASC
    ");

    $categorias = $consultaCategorias->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categorias = [];
}

/* =========================================================
   4. CONSULTAR PRODUCTOS
========================================================= */

$sqlProductos = "
    SELECT
        p.id,
        p.nombre,
        p.descripcion,
        p.precio,
        p.imagen,
        p.existencia,
        p.categoria_id,
        c.nombre AS categoria
    FROM productos AS p
    LEFT JOIN categorias AS c
        ON p.categoria_id = c.id
    WHERE p.estado = 1
";

$parametros = [];

/* Filtrar por categoría */
if ($categoriaId !== null) {
    $sqlProductos .= " AND p.categoria_id = ?";
    $parametros[] = $categoriaId;
}

/* Buscar por nombre o descripción */
if ($busqueda !== '') {
    $sqlProductos .= "
        AND (
            p.nombre LIKE ? ESCAPE '!'
            OR p.descripcion LIKE ? ESCAPE '!'
        )
    ";

    $busquedaEscapada = strtr($busqueda, [
        '!' => '!!',
        '%' => '!%',
        '_' => '!_',
    ]);
    $termino = '%' . $busquedaEscapada . '%';
    $parametros[] = $termino;
    $parametros[] = $termino;
}

$sqlProductos .= " ORDER BY p.id DESC";

try {
    $consultaProductos = $conexion->prepare($sqlProductos);
    $consultaProductos->execute($parametros);
    $productos = $consultaProductos->fetchAll(PDO::FETCH_ASSOC);

    $consultaVariantes = $conexion->query("
        SELECT id, producto_id, nombre, precio
        FROM producto_variantes
        WHERE estado = 1
        ORDER BY id ASC
    ");
    $variantesPorProducto = [];
    foreach ($consultaVariantes->fetchAll(PDO::FETCH_ASSOC) as $variante) {
        $variantesPorProducto[(int)$variante['producto_id']][] = $variante;
    }

    foreach ($productos as &$producto) {
        $producto['variantes'] = $variantesPorProducto[(int)$producto['id']] ?? [];
    }
    unset($producto);
} catch (PDOException $e) {
    if (!$esSolicitudAjax) {
        throw $e;
    }

    error_log('Error al buscar productos: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'No se pudieron cargar los productos. Intenta de nuevo.']);
    exit;
}

if ($esSolicitudAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'productos' => array_map(static function (array $producto): array {
            $producto['imagen'] = basename((string)($producto['imagen'] ?? ''));
            return $producto;
        }, $productos),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/* =========================================================
   5. FUNCIONES AUXILIARES
========================================================= */

function escapar($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Mantener la búsqueda al cambiar de categoría */
function urlCategoria(?int $id, string $busqueda): string
{
    $parametros = [];

    if ($id !== null) {
        $parametros['categoria'] = $id;
    }

    if ($busqueda !== '') {
        $parametros['buscar'] = $busqueda;
    }

    return 'index.php' . (
        $parametros ? '?' . http_build_query($parametros) : ''
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= escapar($tokenCsrf) ?>">

    <title><?= escapar($nombreNegocio) ?> | Tienda en línea</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <style>
        /* =================================================
           6. ESTILOS GENERALES
        ================================================= */

        :root {
            --vino: #F5B914;
            --vino-oscuro: #000000;
            --fondo-vino-claro: #fff4cf;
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

        /* =================================================
           7. BARRA DE NAVEGACIÓN
        ================================================= */

        .navbar {
            background: #000;
            border-bottom: 1px solid #000;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--vino);
            font-size: 23px;
            font-weight: 800;
            text-decoration: none;
        }

        .logo-img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .nav-link {
            color: #fff;
            font-weight: 600;
        }

        .btn-cart,
        .btn-shop,
        .btn-auth {
            background: var(--vino);
            color: #000;
            border-radius: 9px;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-cart {
            padding: 10px 17px;
        }

        .btn-cart:hover,
        .btn-shop:hover,
        .btn-auth:hover {
            background: #d99f00;
            color: #000;
        }

        .btn-auth {
            padding: 10px 17px;
        }

        .btn-auth-outline {
            padding: 9px 16px;
            border: 1px solid var(--vino);
            border-radius: 9px;
            color: var(--vino);
            font-weight: 700;
            text-decoration: none;
        }

        .btn-auth-outline:hover {
            background: var(--vino);
            color: #000;
        }

        /* =================================================
           8. PORTADA PRINCIPAL
        ================================================= */

        .hero {
            margin-top: 35px;
            padding: 65px 30px;
            border: 1px solid #f6df91;
            border-radius: 20px;
            background: linear-gradient(120deg, #fff4cf, #fffaf0);
        }

        .hero-label {
            display: inline-block;
            margin-bottom: 18px;
            padding: 8px 15px;
            border-radius: 30px;
            background: #fff;
            color: var(--vino);
            font-size: 13px;
            font-weight: bold;
        }

        .hero h1 {
            margin-bottom: 16px;
            font-size: clamp(30px, 4vw, 46px);
            font-weight: 800;
            line-height: 1.2;
        }

        .hero p {
            max-width: 580px;
            margin: 0 auto 25px;
            color: #65736a;
            font-size: 16px;
            line-height: 1.7;
        }

        .btn-shop {
            display: inline-block;
            padding: 13px 25px;
        }

        /* =================================================
           9. CATEGORÍAS
        ================================================= */

        .categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
        }

        .category-chip {
            padding: 9px 17px;
            border: 1px solid #e8ece9;
            border-radius: 30px;
            background: #fff;
            color: #526057;
            font-size: 14px;
            text-decoration: none;
            transition: .2s;
        }

        .category-chip:hover,
        .category-chip.active {
            border-color: var(--vino);
            background: var(--vino);
            color: #000;
        }

        /* =================================================
           10. TÍTULOS Y BUSCADOR
        ================================================= */

        .section-title {
            font-size: 27px;
            font-weight: 800;
        }

        .section-subtitle {
            color: var(--gris);
            font-size: 14px;
        }

        .search-box {
            width: 100%;
            max-width: 390px;
            padding: 8px;
            border: 1px solid #e8ece9;
            border-radius: 12px;
            background: #fff;
        }

        .search-box .form-control {
            border: 0;
            box-shadow: none;
        }

        /* =================================================
           11. TARJETAS DE PRODUCTOS
        ================================================= */

        .product-card {
            height: 100%;
            overflow: hidden;
            border: 1px solid #edf0ed;
            border-radius: 15px;
            background: #fff;
            transition: .25s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, .07);
        }

        .product-image-container {
            display: flex;
            height: 210px;
            align-items: center;
            justify-content: center;
            padding: 15px;
            background: #f6f8f6;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .product-placeholder {
            color: #aebbb1;
            font-size: 55px;
        }

        .product-info {
            padding: 17px;
        }

        .product-category {
            color: #35851F;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .product-name {
            margin: 8px 0;
            font-size: 16px;
            font-weight: 750;
        }

        .product-description {
            display: -webkit-box;
            min-height: 39px;
            overflow: hidden;
            color: #78837c;
            font-size: 13px;
            line-height: 1.5;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
        }

        .product-price {
            margin: 13px 0;
            color: #000;
            font-size: 22px;
            font-weight: 800;
        }

        .stock-label {
            margin-bottom: 12px;
            color: #738078;
            font-size: 12px;
        }

        .btn-product {
            width: 100%;
            padding: 11px;
            border: 0;
            border-radius: 8px;
            background: var(--vino);
            color: #000;
            font-weight: 700;
        }

        .btn-product:disabled {
            background: #aab8af;
            cursor: not-allowed;
        }

        /* =================================================
           12. MENSAJE SIN RESULTADOS
        ================================================= */

        .empty-results {
            padding: 50px 20px;
            border-radius: 16px;
            background: #fff;
            text-align: center;
        }

        /* =================================================
           13. PIE DE PÁGINA
        ================================================= */

        footer {
            margin-top: 75px;
            padding: 35px 0;
            border-top: 1px solid #000;
            background: #000;
        }

        .footer-title {
            color: var(--vino);
            font-weight: 800;
        }

        footer .text-secondary {
            color: #e5e5e5 !important;
        }

        /* =================================================
           14. DISEÑO RESPONSIVE
        ================================================= */

        @media (max-width: 576px) {
            .hero {
                margin-top: 20px;
                padding: 45px 20px;
            }

            .hero h1 {
                font-size: 30px;
            }

            .product-image-container {
                height: 190px;
            }

            .section-title {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

    <!-- =================================================
         15. MENÚ DE NAVEGACIÓN
    ================================================= -->

    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">

            <a href="index.php" class="logo">
                <img src="assets/img/logo.png" alt="<?= escapar($nombreNegocio) ?>" class="logo-img">
                <?= escapar($nombreNegocio) ?>
            </a>

            <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
                <a href="#productos" class="nav-link d-none d-md-block">
                    Productos
                </a>

                <?php if (empty($_SESSION['usuario_id'])): ?>
                    <a href="login.php" class="btn-auth">
                        <i class="bi bi-person"></i> Iniciar sesión
                    </a>
                <?php elseif (($_SESSION['usuario_rol'] ?? '') === 'admin'): ?>
                    <a href="Admin/dashboard.php" class="btn-auth">
                        <i class="bi bi-speedometer2"></i> Panel
                    </a>
                    <a href="logout.php" class="btn-auth-outline">
                        Cerrar sesión
                    </a>
                <?php else: ?>
                    <a href="perfil.php" class="btn-auth">
                        <i class="bi bi-person"></i> Mi perfil
                    </a>
                    <a href="logout.php" class="btn-auth-outline">
                        Cerrar sesión
                    </a>
                <?php endif; ?>

                <a href="carrito.php" class="btn-cart">
                    <i class="bi bi-cart3"></i>
                    <span class="visually-hidden">Mi carrito</span>
                    (<?= (int)$cantidadCarrito ?>)
                </a>
            </div>

        </div>
    </nav>

    <main class="container">

        <!-- =================================================
             16. PORTADA
        ================================================= -->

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
                Explora nuestros productos, realiza tu pedido desde
                la comodidad de tu casa y recógelo directamente
                en nuestro negocio.
            </p>

            <a href="#productos" class="btn-shop">
                Explorar productos
                <i class="bi bi-arrow-right"></i>
            </a>

        </section>

        <!-- =================================================
             17. CATEGORÍAS
        ================================================= -->

        <section class="mt-5">

            <h5 class="fw-bold">Explora nuestras categorías</h5>

            <div class="categories">

                <a
                    href="<?= escapar(urlCategoria(null, $busqueda)) ?>"
                    class="category-chip <?= $categoriaId === null ? 'active' : '' ?>"
                >
                    Todos
                </a>

                <?php foreach ($categorias as $categoria): ?>

                    <a
                        href="<?= escapar(urlCategoria((int)$categoria['id'], $busqueda)) ?>"
                        class="category-chip <?= $categoriaId === (int)$categoria['id'] ? 'active' : '' ?>"
                    >
                        <?= escapar($categoria['nombre']) ?>
                    </a>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- =================================================
             18. CATÁLOGO Y BUSCADOR
        ================================================= -->

        <section id="productos" class="mt-5">

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">

                <div>
                    <h2 class="section-title mb-1">
                        Nuestros productos
                    </h2>

                    <p class="section-subtitle mb-0">
                        Descubre lo que tenemos disponible para ti.
                    </p>
                </div>

                <form
                    method="GET"
                    action="index.php"
                    class="search-box d-flex"
                    id="product-search"
                >

                    <?php if ($categoriaId !== null): ?>
                        <input
                            type="hidden"
                            name="categoria"
                            value="<?= (int)$categoriaId ?>"
                        >
                    <?php endif; ?>

                    <input
                        type="search"
                        name="buscar"
                        id="search-input"
                        class="form-control"
                        placeholder="Buscar producto..."
                        value="<?= escapar($busqueda) ?>"
                        autocomplete="off"
                    >

                    <button class="btn btn-success" type="submit" aria-label="Buscar">
                        <i class="bi bi-search"></i>
                    </button>

                    <?php if ($busqueda !== ''): ?>
                        <a
                            href="<?= escapar(urlCategoria($categoriaId, '')) ?>"
                            class="btn btn-outline-secondary ms-1"
                            title="Limpiar búsqueda"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>

                </form>

            </div>

            <p
                id="results-count"
                class="text-secondary small"
                aria-live="polite"
                <?= $busqueda === '' && $categoriaId === null ? 'hidden' : '' ?>
            >
                    <?= count($productos) ?> resultado(s).

                    <?php if ($busqueda !== ''): ?>
                        Búsqueda: «<?= escapar($busqueda) ?>».
                    <?php endif; ?>

            </p>

            <!-- LISTADO DE PRODUCTOS -->

            <div
                id="product-list"
                class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4"
                aria-live="polite"
            >

                <?php if (!empty($productos)): ?>

                    <?php foreach ($productos as $producto): ?>

                        <div class="col">

                            <article class="product-card">

                                <!-- Imagen -->

                                <div class="product-image-container">

                                    <?php if (!empty($producto['imagen'])): ?>

                                        <img
                                            src="assets/uploads/<?= escapar($producto['imagen']) ?>"
                                            class="product-image"
                                            alt="<?= escapar($producto['nombre']) ?>"
                                        >

                                    <?php else: ?>

                                        <i class="bi bi-box-seam product-placeholder"></i>

                                    <?php endif; ?>

                                </div>

                                <!-- Información -->

                                <div class="product-info">

                                    <span class="product-category">
                                        <?= escapar($producto['categoria'] ?? 'Producto') ?>
                                    </span>

                                    <h3 class="product-name">
                                        <?= escapar($producto['nombre']) ?>
                                    </h3>

                                    <p class="product-description">
                                        <?= escapar($producto['descripcion'] ?: 'Consulta los detalles de este producto.') ?>
                                    </p>

                                    <?php
                                    $precioMostrado = !empty($producto['variantes'])
                                        ? (float)$producto['variantes'][0]['precio']
                                        : (float)$producto['precio'];
                                    ?>
                                    <div class="product-price" data-product-price>
                                        L <?= number_format($precioMostrado, 2) ?>
                                    </div>

                                    <!-- Disponibilidad -->

                                    <?php if ((int)$producto['existencia'] > 0): ?>

                                        <div class="stock-label">
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                            Disponible
                                        </div>

                                        <form method="POST" action="carrito.php">
                                            <input type="hidden" name="csrf_token" value="<?= escapar($tokenCsrf) ?>">
                                            <input type="hidden" name="accion" value="agregar">
                                            <input type="hidden" name="producto_id" value="<?= (int)$producto['id'] ?>">
                                            <?php if (!empty($producto['variantes'])): ?>
                                                <select
                                                    name="variante_id"
                                                    class="form-select form-select-sm mb-2"
                                                    data-variant-select
                                                    aria-label="Selecciona una opción"
                                                >
                                                    <?php foreach ($producto['variantes'] as $variante): ?>
                                                        <option
                                                            value="<?= (int)$variante['id'] ?>"
                                                            data-price="<?= escapar((string)$variante['precio']) ?>"
                                                        >
                                                            <?= escapar($variante['nombre']) ?> — L <?= number_format((float)$variante['precio'], 2) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                            <button type="submit" class="btn-product">
                                                <i class="bi bi-cart-plus"></i>
                                                Agregar al carrito
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <div class="stock-label text-danger">
                                            Producto agotado
                                        </div>

                                        <button
                                            type="button"
                                            class="btn-product"
                                            disabled
                                        >
                                            No disponible
                                        </button>

                                    <?php endif; ?>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <!-- No hay productos o no coinciden con la búsqueda -->

                    <div class="col-12">

                        <div class="empty-results">

                            <i class="bi bi-search fs-1 text-secondary"></i>

                            <h4 class="mt-3 fw-bold">
                                No encontramos productos
                            </h4>

                            <p class="text-secondary">
                                Prueba con otra búsqueda o selecciona otra categoría.
                            </p>

                            <a href="index.php" class="btn btn-success">
                                Ver todos los productos
                            </a>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

    <!-- =================================================
         19. PIE DE PÁGINA
    ================================================= -->

    <footer>

        <div class="container text-center">

            <h5 class="footer-title">
                <?= escapar($nombreNegocio) ?>
            </h5>

            <p class="text-secondary mb-1">
                Tu tienda de confianza.
            </p>

            <small class="text-secondary">
                © <?= date('Y') ?> Todos los derechos reservados.
            </small>

        </div>

    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const searchForm = document.getElementById('product-search');
        const searchInput = document.getElementById('search-input');
        const productList = document.getElementById('product-list');
        const resultsCount = document.getElementById('results-count');
        let categoryInput = searchForm.querySelector('input[name="categoria"]');
        let searchTimer;
        let activeRequest = 0;

        document.querySelectorAll('[data-variant-select]').forEach((select) => {
            select.addEventListener('change', () => {
                const selected = select.options[select.selectedIndex];
                const price = select.closest('.product-info').querySelector('[data-product-price]');
                price.textContent = 'L ' + Number(selected.dataset.price).toFixed(2);
            });
        });

        function createElement(tag, className, text) {
            const element = document.createElement(tag);
            if (className) element.className = className;
            if (text !== undefined) element.textContent = text;
            return element;
        }

        function createHiddenInput(name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            return input;
        }

        function renderProducts(products) {
            productList.replaceChildren();

            if (products.length === 0) {
                const column = createElement('div', 'col-12');
                const empty = createElement('div', 'empty-results');
                empty.append(
                    createElement('i', 'bi bi-search fs-1 text-secondary'),
                    createElement('h4', 'mt-3 fw-bold', 'No encontramos productos'),
                    createElement('p', 'text-secondary', 'Prueba con otra búsqueda o selecciona otra categoría.')
                );

                const clearButton = createElement('button', 'btn btn-success', 'Ver todos los productos');
                clearButton.type = 'button';
                clearButton.dataset.clearSearch = 'true';
                empty.append(clearButton);
                column.append(empty);
                productList.append(column);
                return;
            }

            products.forEach((product) => {
                const column = createElement('div', 'col');
                const card = createElement('article', 'product-card');
                const imageContainer = createElement('div', 'product-image-container');
                const imageName = String(product.imagen || '');

                if (imageName) {
                    const image = createElement('img', 'product-image');
                    image.src = 'assets/uploads/' + encodeURIComponent(imageName);
                    image.alt = product.nombre || '';
                    imageContainer.append(image);
                } else {
                    imageContainer.append(createElement('i', 'bi bi-box-seam product-placeholder'));
                }

                const info = createElement('div', 'product-info');
                info.append(
                    createElement('span', 'product-category', product.categoria || 'Producto'),
                    createElement('h3', 'product-name', product.nombre || ''),
                    createElement('p', 'product-description', product.descripcion || 'Consulta los detalles de este producto.')
                );

                const variants = Array.isArray(product.variantes) ? product.variantes : [];
                const price = Number(variants.length ? variants[0].precio : product.precio);
                info.append(createElement('div', 'product-price', 'L ' + (Number.isFinite(price) ? price.toFixed(2) : '0.00')));

                const available = Number(product.existencia) > 0;
                const stock = createElement(
                    'div',
                    available ? 'stock-label' : 'stock-label text-danger',
                    available ? 'Disponible' : 'Producto agotado'
                );
                if (available) {
                    stock.prepend(createElement('i', 'bi bi-check-circle-fill text-success'));
                    stock.firstChild.insertAdjacentText('afterend', ' ');
                }
                info.append(stock);

                const button = createElement('button', 'btn-product');
                button.type = available ? 'submit' : 'button';
                button.disabled = !available;

                if (available) {
                    button.append(
                        createElement('i', 'bi bi-cart-plus'),
                        document.createTextNode(' Agregar al carrito')
                    );
                    const addForm = document.createElement('form');
                    addForm.method = 'POST';
                    addForm.action = 'carrito.php';
                    addForm.append(
                        createHiddenInput('csrf_token', document.querySelector('meta[name="csrf-token"]').content),
                        createHiddenInput('accion', 'agregar'),
                        createHiddenInput('producto_id', product.id)
                    );

                    if (variants.length) {
                        const variantSelect = createElement('select', 'form-select form-select-sm mb-2');
                        variantSelect.name = 'variante_id';
                        variantSelect.setAttribute('aria-label', 'Selecciona una opción');
                        variants.forEach((variant) => {
                            const option = createElement(
                                'option',
                                '',
                                variant.nombre + ' — L ' + Number(variant.precio).toFixed(2)
                            );
                            option.value = variant.id;
                            option.dataset.price = variant.precio;
                            variantSelect.append(option);
                        });
                        addForm.append(variantSelect);

                        const priceElement = info.querySelector('.product-price');
                        variantSelect.addEventListener('change', () => {
                            const selected = variantSelect.options[variantSelect.selectedIndex];
                            priceElement.textContent = 'L ' + Number(selected.dataset.price).toFixed(2);
                        });
                    }
                    addForm.append(button);
                    info.append(addForm);
                } else {
                    button.textContent = 'No disponible';
                    info.append(button);
                }

                card.append(imageContainer, info);
                column.append(card);
                productList.append(column);
            });
        }

        async function searchProducts() {
            const requestId = ++activeRequest;
            const query = searchInput.value.trim();
            const url = new URL(searchForm.action, window.location.href);
            url.searchParams.set('ajax', 'productos');
            url.searchParams.delete('buscar');
            if (query) url.searchParams.set('buscar', query);
            if (categoryInput && categoryInput.value) {
                url.searchParams.set('categoria', categoryInput.value);
            }

            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.delete('buscar');
            pageUrl.searchParams.delete('categoria');
            pageUrl.searchParams.delete('ajax');
            if (query) pageUrl.searchParams.set('buscar', query);
            if (categoryInput && categoryInput.value) {
                pageUrl.searchParams.set('categoria', categoryInput.value);
            }
            window.history.replaceState(null, '', pageUrl.pathname + pageUrl.search);

            document.querySelectorAll('.category-chip').forEach((link) => {
                const categoryUrl = new URL(link.href, window.location.href);
                categoryUrl.searchParams.delete('buscar');
                if (query) categoryUrl.searchParams.set('buscar', query);
                link.href = categoryUrl.pathname + categoryUrl.search;
            });

            try {
                const response = await fetch(url);
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || 'Error al buscar productos.');
                if (requestId !== activeRequest) return;

                renderProducts(data.productos);
                resultsCount.hidden = !query && !categoryInput;
                resultsCount.textContent = data.productos.length + ' resultado(s).' +
                    (query ? ' Búsqueda: «' + query + '».' : '');
            } catch (error) {
                if (requestId !== activeRequest) return;
                productList.replaceChildren();
                const message = createElement('p', 'col-12 text-danger', error.message);
                message.setAttribute('role', 'alert');
                productList.append(message);
            }
        }

        searchInput.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(searchProducts, 250);
        });

        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(searchTimer);
            searchProducts();
        });

        document.querySelectorAll('.category-chip').forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();

                const categoryUrl = new URL(link.href, window.location.href);
                const categoryValue = categoryUrl.searchParams.get('categoria');

                if (categoryValue) {
                    if (!categoryInput) {
                        categoryInput = document.createElement('input');
                        categoryInput.type = 'hidden';
                        categoryInput.name = 'categoria';
                        searchForm.prepend(categoryInput);
                    }
                    categoryInput.value = categoryValue;
                } else if (categoryInput) {
                    categoryInput.remove();
                    categoryInput = null;
                }

                document.querySelectorAll('.category-chip').forEach((chip) => {
                    chip.classList.toggle('active', chip === link);
                });

                window.clearTimeout(searchTimer);
                searchProducts();
            });
        });

        productList.addEventListener('click', (event) => {
            if (event.target.closest('[data-clear-search]')) {
                searchInput.value = '';
                searchProducts();
            }
        });
    </script>

</body>
</html>

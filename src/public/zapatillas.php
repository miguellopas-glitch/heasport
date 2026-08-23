<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/servicio_central.php';

$catalogoCentral = cargarXmlValidado(
    SERVICIO_CENTRAL_URL,
    __DIR__ . '/../../docs/catalogo.xsd'
);

$referenciasServicioCentral = [];

if ($catalogoCentral !== false) {
    foreach ($catalogoCentral->item as $referencia) {
        $referenciasServicioCentral[] = [
            'nombre' => trim((string)$referencia->nombre),
            'precio' => (float)$referencia->precio,
        ];
    }
}

$servicioCentralDisponible = $catalogoCentral !== false;

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$usuarioSesion = (
    isset($_SESSION['usuario'])
    && is_array($_SESSION['usuario'])
)
    ? $_SESSION['usuario']
    : null;

// Obtiene los productos y crea un índice por id para trabajar con el carrito.
$stmt = $pdo->query("SELECT idProducto, nombre, precio, stock FROM productos");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$productosPorId = [];

foreach ($productos as $producto) {
    $productosPorId[(int)$producto['idProducto']] = $producto;
}

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Elimina del carrito referencias que ya no existan y ajusta las cantidades al stock.
foreach ($_SESSION['carrito'] as $idProducto => $cantidad) {
    $idProducto = (int)$idProducto;

    if (!isset($productosPorId[$idProducto])) {
        unset($_SESSION['carrito'][$idProducto]);
        continue;
    }

    $stockDisponible = (int)$productosPorId[$idProducto]['stock'];
    $cantidad = (int)$cantidad;

    if ($cantidad < 1 || $stockDisponible < 1) {
        unset($_SESSION['carrito'][$idProducto]);
        continue;
    }

    $_SESSION['carrito'][$idProducto] = min($cantidad, $stockDisponible);
}

// Procesa todas las acciones del carrito y del pago simulado.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['agregar_carrito'])) {
        $idProducto = filter_input(INPUT_POST, 'idProducto', FILTER_VALIDATE_INT);

        if (!$idProducto || !isset($productosPorId[$idProducto])) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'El producto seleccionado no es válido.'
            ];
        } else {
            $producto = $productosPorId[$idProducto];
            $stockDisponible = (int)$producto['stock'];
            $cantidadActual = (int)($_SESSION['carrito'][$idProducto] ?? 0);

            if ($stockDisponible < 1) {
                $_SESSION['mensaje_carrito'] = [
                    'tipo' => 'error',
                    'texto' => 'Este producto no tiene stock disponible.'
                ];
            } elseif ($cantidadActual >= $stockDisponible) {
                $_SESSION['mensaje_carrito'] = [
                    'tipo' => 'error',
                    'texto' => 'No puedes añadir más unidades de este producto.'
                ];
            } else {
                $_SESSION['carrito'][$idProducto] = $cantidadActual + 1;
                $_SESSION['mensaje_carrito'] = [
                    'tipo' => 'correcto',
                    'texto' => $producto['nombre'] . ' se ha añadido al carrito.'
                ];
            }
        }

        header('Location: zapatillas.php#panel-carrito');
        exit;
    }

    if (isset($_POST['actualizar_linea'])) {
        $idProducto = filter_input(INPUT_POST, 'idProducto', FILTER_VALIDATE_INT);
        $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

        if (!$idProducto || !isset($productosPorId[$idProducto]) || $cantidad === false || $cantidad === null) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'No se ha podido actualizar la cantidad.'
            ];
        } elseif ($cantidad < 1) {
            unset($_SESSION['carrito'][$idProducto]);
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'correcto',
                'texto' => 'El producto se ha eliminado del carrito.'
            ];
        } elseif ($cantidad > (int)$productosPorId[$idProducto]['stock']) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'La cantidad solicitada supera el stock disponible.'
            ];
        } else {
            $_SESSION['carrito'][$idProducto] = $cantidad;
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'correcto',
                'texto' => 'La cantidad se ha actualizado.'
            ];
        }

        header('Location: zapatillas.php#panel-carrito');
        exit;
    }

    if (isset($_POST['eliminar_carrito'])) {
        $idProducto = filter_input(INPUT_POST, 'idProducto', FILTER_VALIDATE_INT);

        if ($idProducto) {
            unset($_SESSION['carrito'][$idProducto]);
        }

        $_SESSION['mensaje_carrito'] = [
            'tipo' => 'correcto',
            'texto' => 'El producto se ha eliminado del carrito.'
        ];

        header('Location: zapatillas.php#panel-carrito');
        exit;
    }

    if (isset($_POST['vaciar_carrito'])) {
        $_SESSION['carrito'] = [];
        $_SESSION['mensaje_carrito'] = [
            'tipo' => 'correcto',
            'texto' => 'El carrito se ha vaciado.'
        ];

        header('Location: zapatillas.php#panel-carrito');
        exit;
    }

    if (isset($_POST['pago_simulado'])) {
        $metodoPago = (string)($_POST['metodo_pago'] ?? '');
        $datosValidos = false;
        $nombreMetodo = '';

        if ($metodoPago === 'tarjeta') {
            $titular = trim((string)($_POST['titular'] ?? ''));
            $numeroTarjeta = preg_replace('/\D+/', '', (string)($_POST['tarjeta'] ?? ''));
            $caducidad = trim((string)($_POST['caducidad'] ?? ''));
            $cvv = trim((string)($_POST['cvv'] ?? ''));

            $datosValidos =
                $titular !== '' &&
                strlen($numeroTarjeta) === 16 &&
                preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $caducidad) &&
                preg_match('/^\d{3}$/', $cvv);

            $nombreMetodo = 'tarjeta';
        } elseif ($metodoPago === 'bizum') {
            $nombreBizum = trim((string)($_POST['nombre_bizum'] ?? ''));
            $telefonoBizum = preg_replace('/\D+/', '', (string)($_POST['telefono_bizum'] ?? ''));
            $datosValidos =
                $nombreBizum !== '' &&
                preg_match('/^[67]\d{8}$/', $telefonoBizum) === 1;
            $nombreMetodo = 'Bizum';
        } elseif ($metodoPago === 'paypal') {
            $nombrePaypal = trim((string)($_POST['nombre_paypal'] ?? ''));
            $correoPaypal = trim((string)($_POST['correo_paypal'] ?? ''));
            $datosValidos =
                $nombrePaypal !== '' &&
                filter_var($correoPaypal, FILTER_VALIDATE_EMAIL) !== false;
            $nombreMetodo = 'PayPal';
        }

        $idUsuarioSesion = (int)($usuarioSesion['idUsuario'] ?? 0);

        if (empty($_SESSION['carrito'])) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'Añade algún producto antes de simular el pago.'
            ];
        } elseif ($idUsuarioSesion < 1) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'Debes iniciar sesión en LOGIN antes de registrar el pedido.'
            ];
        } elseif (!$datosValidos) {
            $_SESSION['mensaje_carrito'] = [
                'tipo' => 'error',
                'texto' => 'Completa correctamente todos los datos ficticios del pago.'
            ];
        } else {
            try {
                $articulosPedido = [];
                $totalPedido = 0.0;

                // Reconstruye el pedido exclusivamente con precios y stock de MySQL.
                foreach ($_SESSION['carrito'] as $idProducto => $cantidad) {
                    $idProducto = (int)$idProducto;
                    $cantidad = (int)$cantidad;

                    if (
                        !isset($productosPorId[$idProducto])
                        || $cantidad < 1
                        || $cantidad > (int)$productosPorId[$idProducto]['stock']
                    ) {
                        throw new RuntimeException('El carrito contiene un producto no válido.');
                    }

                    $productoPedido = $productosPorId[$idProducto];
                    $precioUnitario = round((float)$productoPedido['precio'], 2);
                    $subtotal = round($precioUnitario * $cantidad, 2);

                    $articulosPedido[] = [
                        'idProducto' => $idProducto,
                        'nombre' => (string)$productoPedido['nombre'],
                        'precioUnitario' => $precioUnitario,
                        'cantidad' => $cantidad,
                        'subtotal' => $subtotal,
                    ];

                    $totalPedido += $subtotal;
                }

                $totalPedido = round($totalPedido, 2);
                $referencia = 'SIM-' . date('Ymd-His') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                $pdo->beginTransaction();

                // Confirma que la cuenta sigue existiendo y permanece activa.
                $stmtUsuario = $pdo->prepare(
                    'SELECT idUsuario
                     FROM usuarios
                     WHERE idUsuario = :idUsuario AND activo = 1
                     LIMIT 1'
                );
                $stmtUsuario->execute([
                    ':idUsuario' => $idUsuarioSesion,
                ]);

                if ($stmtUsuario->fetchColumn() === false) {
                    throw new RuntimeException('La cuenta del usuario ya no está activa.');
                }

                $stmtPedido = $pdo->prepare(
                    'INSERT INTO pedidos (idUsuario, total, estado)
                     VALUES (:idUsuario, :total, :estado)'
                );
                $stmtPedido->execute([
                    ':idUsuario' => $idUsuarioSesion,
                    ':total' => number_format($totalPedido, 2, '.', ''),
                    ':estado' => 'registrado',
                ]);

                $idPedido = (int)$pdo->lastInsertId();

                $stmtDetalle = $pdo->prepare(
                    'INSERT INTO detalle_pedido
                        (idPedido, idProducto, nombreProducto, precioUnitario, cantidad, subtotal)
                     VALUES
                        (:idPedido, :idProducto, :nombreProducto, :precioUnitario, :cantidad, :subtotal)'
                );

                foreach ($articulosPedido as $articuloPedido) {
                    $stmtDetalle->execute([
                        ':idPedido' => $idPedido,
                        ':idProducto' => $articuloPedido['idProducto'],
                        ':nombreProducto' => $articuloPedido['nombre'],
                        ':precioUnitario' => number_format(
                            $articuloPedido['precioUnitario'],
                            2,
                            '.',
                            ''
                        ),
                        ':cantidad' => $articuloPedido['cantidad'],
                        ':subtotal' => number_format(
                            $articuloPedido['subtotal'],
                            2,
                            '.',
                            ''
                        ),
                    ]);
                }

                $stmtPago = $pdo->prepare(
                    'INSERT INTO pagos
                        (idPedido, metodo, importe, referencia, estado)
                     VALUES
                        (:idPedido, :metodo, :importe, :referencia, :estado)'
                );
                $stmtPago->execute([
                    ':idPedido' => $idPedido,
                    ':metodo' => $metodoPago,
                    ':importe' => number_format($totalPedido, 2, '.', ''),
                    ':referencia' => $referencia,
                    ':estado' => 'simulado',
                ]);

                $pdo->commit();

                // El carrito se vacía únicamente después de guardar todo el pedido.
                $_SESSION['carrito'] = [];
                $_SESSION['mensaje_carrito'] = [
                    'tipo' => 'correcto',
                    'texto' => 'Pedido n.º ' . $idPedido .
                        ' registrado. Pago simulado mediante ' . $nombreMetodo .
                        '. Referencia: ' . $referencia
                ];
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($error->getMessage());

                $_SESSION['mensaje_carrito'] = [
                    'tipo' => 'error',
                    'texto' => 'No se ha podido registrar el pedido. El carrito se conserva intacto.'
                ];
            }
        }

        header('Location: zapatillas.php#panel-carrito');
        exit;
    }
}

// Prepara los artículos y el total que se muestran en el panel derecho.
$articulosCarrito = [];
$totalCarrito = 0.0;
$numeroUnidades = 0;

foreach ($_SESSION['carrito'] as $idProducto => $cantidad) {
    $producto = $productosPorId[(int)$idProducto];
    $cantidad = (int)$cantidad;
    $subtotal = (float)$producto['precio'] * $cantidad;

    $articulosCarrito[] = [
        'idProducto' => (int)$producto['idProducto'],
        'nombre' => $producto['nombre'],
        'precio' => (float)$producto['precio'],
        'stock' => (int)$producto['stock'],
        'cantidad' => $cantidad,
        'subtotal' => $subtotal
    ];

    $totalCarrito += $subtotal;
    $numeroUnidades += $cantidad;
}

$mensajeCarrito = $_SESSION['mensaje_carrito'] ?? null;
unset($_SESSION['mensaje_carrito']);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Miguel López">
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
    <link rel="stylesheet" href="css/texto-espana.css">
    <script src="js/carrito.js" defer></script>
    <title>HeaSport_Zapatillas</title>
</head>

<body>

    <header>

        <img src="img/logo2.png" alt="Logo HeaSport" class="logo">

        <nav>
            <ul>
                <li><a href="index.php">HeaSport</a></li>
                <li><a href="zapatillas.php">Zapatillas</a></li>
                <li><a href="contacto.php">Contacto</a></li>
                <li><a href="login.php">LOGIN</a></li>
            </ul>
        </nav>

    </header>

    <main>

        <h1 class="seccion-titulo">Nuestros Modelos Exclusivos</h1>

        <div class="banner-aviso">
            Coloca el puntero del ratón sobre la foto de cada zapatilla para ver su precio actual.
        </div>

        <div
            class="estado-servicio-central <?= $servicioCentralDisponible
                ? 'servicio-activo'
                : 'servicio-inactivo' ?>"
            role="status"
        >
            <?php if ($servicioCentralDisponible): ?>
                Servicio central conectado:
                <?= count($referenciasServicioCentral) ?> referencias verificadas.
            <?php else: ?>
                Servicio central temporalmente no disponible.
                El catálogo HeaSport continúa operativo.
            <?php endif; ?>
        </div>

        <div class="tienda-layout">

            <section class="zapatillas-grid">

                <?php

                // Carga el archivo XML.
                $xml = cargarXmlValidado(
                     __DIR__ . '/zapatillas.xml',
                     __DIR__ . '/../../docs/zapatillas.xsd'
                );

                if ($xml !== false) {

                    foreach ($xml->zapatilla as $item) {

                        $idProducto = null;
                        $stock = null;
                        $precio = null;

                        // Busca el producto correspondiente en MySQL.
                        foreach ($productos as $producto) {
                            if ($producto['nombre'] === (string)$item->nombre) {
                                $idProducto = (int)$producto['idProducto'];
                                $stock = (int)$producto['stock'];
                                $precio = (float)$producto['precio'];
                                break;
                            }
                        }

                        // Asigna una clase CSS según el modelo.
                        $clase = '';

                        switch ((string)$item->nombre) {
                            case 'Modelo España':
                                $clase = 'card-espana';
                                break;

                            case 'Modelo Original':
                                $clase = 'card-original';
                                break;

                            case 'Modelo Brasil':
                                $clase = 'card-brasil';
                                break;

                            case 'Modelo Aura':
                                $clase = 'card-aura';
                                break;

                            case 'Modelo Terra':
                                $clase = 'card-terra';
                                break;
                        }
                        ?>

                        <article class="zapatilla-card <?= htmlspecialchars($clase, ENT_QUOTES, 'UTF-8') ?>">

                            <div class="image-container">
                                <img
                                    src="<?= htmlspecialchars((string)$item->imagen, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Zapatilla HeaSport <?= htmlspecialchars((string)$item->nombre, ENT_QUOTES, 'UTF-8') ?>">

                                <div class="precio-overlay">
                                    <?= $precio !== null
                                        ? number_format($precio, 2, ',', '.') . ' €'
                                        : 'No disponible' ?>
                                </div>
                            </div>

                            <div class="card-texto">
                                <h3><?= htmlspecialchars((string)$item->nombre, ENT_QUOTES, 'UTF-8') ?></h3>

                                <?php
                                $descripcionCompleta = trim((string)$item->descripcion);
                                $descripcionPrincipal = $descripcionCompleta;
                                $descripcionDestacada = '';

                                if ((string)$item->nombre === 'Modelo España') {
                                    $inicioDestacado = strpos(
                                        $descripcionCompleta,
                                        'Campeones del Mundo.'
                                    );

                                    if ($inicioDestacado !== false) {
                                        $descripcionPrincipal = trim(
                                            substr($descripcionCompleta, 0, $inicioDestacado)
                                        );

                                        $descripcionDestacada = trim(
                                            substr($descripcionCompleta, $inicioDestacado)
                                        );
                                    }
                                }
                                ?>

                                <p><?= htmlspecialchars($descripcionPrincipal, ENT_QUOTES, 'UTF-8') ?></p>

                                <?php if ($descripcionDestacada !== ''): ?>
                                    <p class="texto-destacado-espana">
                                         <span>Campeones del Mundo</span>

                                        <img
                                            src="img/wcup.png"
                                            alt="Copa del Mundo"
                                            class="icono-copa-mundo"
                                        >

                                        <span>¡Bravo España!</span>
                                    </p>
                                <?php endif; ?>

                                <p class="stock-producto">
                                    <strong>Stock disponible:</strong>
                                    <?= $stock !== null ? $stock . ' unidades' : 'No disponible' ?>
                                </p>

                                <?php if ($idProducto !== null && $stock > 0): ?>
                                    <form method="post" action="zapatillas.php#panel-carrito" class="form-agregar-carrito">
                                        <input type="hidden" name="idProducto" value="<?= $idProducto ?>">
                                        <button type="submit" name="agregar_carrito" class="btn-agregar-carrito">
                                            Añadir al carrito
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn-agregar-carrito" disabled>
                                        Sin stock
                                    </button>
                                <?php endif; ?>
                            </div>

                        </article>

                        <?php
                    }

                } else {
                    echo '<p class="error-xml">Error al cargar el archivo XML de datos.</p>';
                }
                ?>

            </section>

            <aside class="panel-compra" id="panel-carrito">

                <div class="imagen-carrito" role="img" aria-label="Carrito de compra">
                    <svg viewBox="0 0 64 64" aria-hidden="true" focusable="false">
                        <path d="M8 10h7l6 28h28l6-20H19" />
                        <path d="M23 29h28" />
                        <circle cx="25" cy="49" r="4" />
                        <circle cx="47" cy="49" r="4" />
                    </svg>
                </div>

                <div class="panel-carrito-titulo">
                    <h2>Carrito de compra</h2>
                    <span class="contador-carrito"><?= $numeroUnidades ?></span>
                </div>

                <?php if ($mensajeCarrito !== null): ?>
                    <div class="mensaje-carrito <?= $mensajeCarrito['tipo'] === 'correcto' ? 'mensaje-correcto' : 'mensaje-error' ?>">
                        <?= htmlspecialchars($mensajeCarrito['texto'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($articulosCarrito)): ?>

                    <p class="carrito-vacio">Todavía no has añadido ningún producto.</p>

                <?php else: ?>

                    <div class="lista-carrito">

                        <?php foreach ($articulosCarrito as $articulo): ?>

                            <div class="producto-carrito">
                                <strong><?= htmlspecialchars($articulo['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>

                                <p>
                                    <?= number_format($articulo['precio'], 2, ',', '.') ?> € por unidad
                                </p>

                                <p class="subtotal-producto">
                                    Subtotal: <?= number_format($articulo['subtotal'], 2, ',', '.') ?> €
                                </p>

                                <form method="post" action="zapatillas.php#panel-carrito" class="controles-carrito">
                                    <input type="hidden" name="idProducto" value="<?= $articulo['idProducto'] ?>">

                                    <label for="cantidad-<?= $articulo['idProducto'] ?>">Cantidad</label>
                                    <input
                                        id="cantidad-<?= $articulo['idProducto'] ?>"
                                        type="number"
                                        name="cantidad"
                                        min="1"
                                        max="<?= $articulo['stock'] ?>"
                                        value="<?= $articulo['cantidad'] ?>"
                                        required>

                                    <button type="submit" name="actualizar_linea" class="btn-actualizar">
                                        Actualizar
                                    </button>

                                    <button type="submit" name="eliminar_carrito" class="btn-eliminar">
                                        Eliminar
                                    </button>
                                </form>
                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="total-carrito">
                        <span>Total</span>
                        <strong><?= number_format($totalCarrito, 2, ',', '.') ?> €</strong>
                    </div>

                    <form method="post" action="zapatillas.php#panel-carrito">
                        <button type="submit" name="vaciar_carrito" class="btn-vaciar-carrito">
                            Vaciar carrito
                        </button>
                    </form>

                    <section class="pago-simulado">
                        <h3>Pago simulado</h3>

                        <p class="aviso-pago">
                            Demostración académica. No introduzcas datos bancarios reales.
                        </p>

                        <?php if ($usuarioSesion === null || empty($usuarioSesion['idUsuario'])): ?>

                            <p class="aviso-pago">
                                Para registrar el pedido debes iniciar sesión o crear una cuenta.
                                <a href="login.php">Ir a LOGIN</a>.
                            </p>

                        <?php else: ?>

                            <p class="aviso-pago">
                                Pedido asociado a
                                <strong><?= htmlspecialchars(
                                    (string)$usuarioSesion['nombre'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?></strong>.
                            </p>

                        <form method="post" action="zapatillas.php#panel-carrito" autocomplete="off">

                            <div class="metodos-pago" role="radiogroup" aria-label="Método de pago ficticio">

                                <label class="opcion-pago">
                                    <input type="radio" name="metodo_pago" value="tarjeta" checked>
                                    <span class="marca-metodo">💳</span>
                                    <strong>Tarjeta</strong>
                                </label>

                                <label class="opcion-pago opcion-bizum">
                                    <input type="radio" name="metodo_pago" value="bizum">
                                    <span class="marca-metodo marca-bizum">B</span>
                                    <strong>Bizum</strong>
                                </label>

                                <label class="opcion-pago opcion-paypal">
                                    <input type="radio" name="metodo_pago" value="paypal">
                                    <span class="marca-metodo marca-paypal">P</span>
                                    <strong>PayPal</strong>
                                </label>

                            </div>

                            <div class="campos-metodo-pago" data-campos-pago="tarjeta">
                                <label for="titular">Titular ficticio</label>
                                <input
                                    id="titular"
                                    type="text"
                                    name="titular"
                                    maxlength="60"
                                    placeholder="Cliente de prueba"
                                    required>

                                <label for="tarjeta">Tarjeta ficticia</label>
                                <input
                                    id="tarjeta"
                                    type="text"
                                    name="tarjeta"
                                    inputmode="numeric"
                                    maxlength="19"
                                    pattern="[0-9 ]{16,19}"
                                    placeholder="0000 0000 0000 0000"
                                    required>

                                <div class="datos-tarjeta">
                                    <div>
                                        <label for="caducidad">Caducidad</label>
                                        <input
                                            id="caducidad"
                                            type="text"
                                            name="caducidad"
                                            maxlength="5"
                                            pattern="(0[1-9]|1[0-2])/[0-9]{2}"
                                            placeholder="12/30"
                                            required>
                                    </div>

                                    <div>
                                        <label for="cvv">CVV ficticio</label>
                                        <input
                                            id="cvv"
                                            type="text"
                                            name="cvv"
                                            inputmode="numeric"
                                            maxlength="3"
                                            pattern="[0-9]{3}"
                                            placeholder="000"
                                            required>
                                    </div>
                                </div>
                            </div>

                            <div class="campos-metodo-pago" data-campos-pago="bizum" hidden>
                                <label for="nombre-bizum">Nombre ficticio del titular</label>
                                <input
                                    id="nombre-bizum"
                                    type="text"
                                    name="nombre_bizum"
                                    maxlength="60"
                                    placeholder="Cliente de prueba">

                                <label for="telefono-bizum">Teléfono ficticio para Bizum</label>
                                <input
                                    id="telefono-bizum"
                                    type="tel"
                                    name="telefono_bizum"
                                    inputmode="numeric"
                                    maxlength="9"
                                    pattern="[67][0-9]{8}"
                                    placeholder="600000000">

                                <p class="ayuda-pago">Utiliza un número inventado de nueve cifras.</p>
                            </div>

                            <div class="campos-metodo-pago" data-campos-pago="paypal" hidden>
                                <label for="nombre-paypal">Nombre ficticio del titular</label>
                                <input
                                    id="nombre-paypal"
                                    type="text"
                                    name="nombre_paypal"
                                    maxlength="60"
                                    placeholder="Cliente de prueba">

                                <label for="correo-paypal">Correo ficticio de PayPal</label>
                                <input
                                    id="correo-paypal"
                                    type="email"
                                    name="correo_paypal"
                                    maxlength="100"
                                    placeholder="prueba@example.com">

                                <p class="ayuda-pago">No se establece ninguna conexión con PayPal.</p>
                            </div>

                            <button type="submit" name="pago_simulado" class="btn-pago-simulado">
                                Simular pago de <?= number_format($totalCarrito, 2, ',', '.') ?> €
                            </button>

                        </form>

                        <?php endif; ?>
                    </section>

                <?php endif; ?>

            </aside>

        </div>

    </main>

    <footer class="redes-sociales">

        <a href="https://www.facebook.com" target="_blank" rel="noopener noreferrer">
            <img src="img/facebook.png" alt="Facebook">
        </a>

        <a href="https://www.instagram.com" target="_blank" rel="noopener noreferrer">
            <img src="img/instagram.png" alt="Instagram">
        </a>

        <a href="https://www.tiktok.com" target="_blank" rel="noopener noreferrer">
            <img src="img/tiktok.png" alt="TikTok">
        </a>

    </footer>

</body>

</html>

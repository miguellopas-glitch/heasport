<?php
require_once __DIR__ . '/../config/database.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $pedido = trim($_POST['pedido']);
    $observaciones = trim($_POST['observaciones']);

    $stmt = $pdo->prepare(
        "INSERT INTO pedidos_contacto
        (nombre, email, pedido, observaciones)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $nombre,
        $email,
        $pedido,
        $observaciones
    ]);

    $mensaje = 'Su pedido ha sido enviado correctamente.';
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Miguel López">

    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">

    <title>Contacto</title>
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

        <h1 class="seccion-titulo">Contacto y Pedidos</h1>

        <p class="seccion-subtitulo">
            Haz tu pedido o envíanos tus dudas.
            Te responderemos lo antes posible.
        </p>

        <section class="formulario-container">

            <?php if ($mensaje !== ''): ?>

                <p>
                    <?php echo htmlspecialchars($mensaje); ?>
                </p>

            <?php endif; ?>

            <form id="form-pedido" action="" method="POST">

                <div class="form-group">

                    <label for="nombre">Nombre Completo</label>

                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        placeholder="Introduce tu nombre y apellidos"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Correo Electrónico</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="ejemplo@correo.com"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="pedido">Tu Pedido</label>

                    <textarea
                        id="pedido"
                        name="pedido"
                        placeholder="Indícanos el modelo de zapatilla (Original, Brasil, Aura, Terra o España) y tu talla..."
                        required
                    ></textarea>

                </div>

                <div class="form-group">

                    <label for="observaciones">
                        Observaciones
                    </label>

                    <textarea
                        id="observaciones"
                        name="observaciones"
                        placeholder="Cualquier detalle extra que debamos tener en cuenta..."
                    ></textarea>

                </div>

                <button
                    type="submit"
                    class="btn-enviar"
                >
                    Enviar Pedido
                </button>

            </form>

        </section>

    </main>

    <footer class="redes-sociales">

        <a href="https://www.facebook.com" target="_blank">
            <img src="img/facebook.png" alt="Facebook">
        </a>

        <a href="https://www.instagram.com" target="_blank">
            <img src="img/instagram.png" alt="Instagram">
        </a>

        <a href="https://www.tiktok.com" target="_blank">
            <img src="img/tiktok.png" alt="TikTok">
        </a>

    </footer>

</body>

</html>
<?php
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../app/autenticacion.php';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Miguel López">
    <link rel="stylesheet" href="css/normalize.css">
    <link
        rel="stylesheet"
        href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>"
    >
    <link
        rel="stylesheet"
        href="css/acceso-clientes.css?v=<?= filemtime(__DIR__ . '/css/acceso-clientes.css') ?>"
    >
    <title>HeaSport - Login</title>
</head>

<body>

    <header>
        <img src="img/logo2.png" alt="Logo HeaSport" class="logo">

        <nav>
            <ul>
                <li><a href="index.php">HeaSport</a></li>
                <li><a href="zapatillas.php">Zapatillas</a></li>
                <li><a href="contacto.php">Contacto</a></li>
                <li><a href="login.php" aria-current="page">LOGIN</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php require __DIR__ . '/../app/vista_acceso_clientes.php'; ?>
    </main>

    <footer class="redes-sociales">
        <a
            href="https://www.facebook.com"
            target="_blank"
            rel="noopener noreferrer"
        >
            <img src="img/facebook.png" alt="Facebook">
        </a>

        <a
            href="https://www.instagram.com"
            target="_blank"
            rel="noopener noreferrer"
        >
            <img src="img/instagram.png" alt="Instagram">
        </a>

        <a
            href="https://www.tiktok.com"
            target="_blank"
            rel="noopener noreferrer"
        >
            <img src="img/tiktok.png" alt="TikTok">
        </a>
    </footer>

</body>

</html>

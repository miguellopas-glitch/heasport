<?php
header("X-Content-Type-Options: nosniff");

?>
<!DOCTYPE html>
<html lang="es">
<head>

        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="author" content="Miguel López">
        <link rel="stylesheet" href="css/normalize.css">
        <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">

        <title>Index</title>




</head>

<body>

    <header>
        <!-- Imagen del isologo -->
        <img src="img/logo2.png" alt="Logo HeaSport" class="logo">

        <!-- Menú -->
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

        <section class="hero-video-container">
            <video autoplay loop muted playsinline>
                <source src="video/runners.mp4" type="video/mp4">
            </video>

            <p>
                En HeaSport diseñamos calzado deportivo de alto rendimiento para superar tus límites.
                Nuestra tecnología de amortiguación inteligente se adapta a tu pisada, protegiendo
                tus articulaciones en cada kilómetro y optimizando el retorno de energía en cada zancada.
                Trabajamos con materiales transpirables de última generación que mantienen tus pies frescos
                y cómodos, sin importar la distancia o la intensidad de tu entrenamiento diario. Ya sea que
                te estés preparando para tu primera maratón o busques mejorar tu salud en el día a día,
                nuestro compromiso es ofrecerte la máxima innovación, durabilidad y un diseño ergonómico
                excepcional. Redescubre tu potencial, supera cada obstáculo en el camino y alcanza todos los
                objetivos que te propongas.
                Con HeaSport te sentirás como si estuvieras corriendo sobre las nubes.<b>HeaSport, aquí empieza tu mejor marca.</b>
            </p>

        </section>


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

    </main>

</body>
</html>

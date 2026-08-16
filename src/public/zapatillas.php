<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query("SELECT idProducto, nombre, precio, stock FROM productos");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Miguel López">
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="stylesheet" href="css/style.css"> 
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
            </ul>
        </nav>
    </header>

    <main>
        <h1 class="seccion-titulo">Nuestros Modelos Exclusivos</h1>
        
        <div class="banner-aviso">
            Coloca el puntero del ratón sobre la foto de cada zapatilla para ver su precio actual.
        </div>

       <section class="zapatillas-grid">
    <?php
    // Carga el archivo XML creado para el servicio central
    $xml = @simplexml_load_file('zapatillas.xml');

    if ($xml !== false) {

        foreach ($xml->zapatilla as $item) {

            // Busca el mismo producto en MySQL
            $stock = 'No disponible';
            $precio = 'No disponible';

            foreach ($productos as $producto) {
                if ($producto['nombre'] === (string)$item->nombre) {
                    $stock = $producto['stock'];
                    $precio = $producto['precio'];
                    break;
                }
            }

            echo '<div class="zapatilla-card">';
            echo '<div class="image-container">';
            echo '<img src="' . htmlspecialchars($item->imagen) . '" alt="Zapatilla HeaSport ' . htmlspecialchars($item->nombre) . '">';
            echo '<div class="precio-overlay">' . htmlspecialchars((string)$precio) . ' €</div>';
            echo '</div>';

            echo '<div class="card-texto">';
            echo '<h3>' . htmlspecialchars($item->nombre) . '</h3>';
            echo '<p>' . htmlspecialchars($item->descripcion) . '</p>';
            echo '<p><strong>Stock disponible:</strong> ' . htmlspecialchars((string)$stock) . ' unidades</p>';
            echo '</div>';

            echo '</div>';
        }

    } else {
        echo '<p style="color: red; text-align: center; grid-column: 1 / -1;">Error al cargar el archivo XML de datos.</p>';
    }
    ?>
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
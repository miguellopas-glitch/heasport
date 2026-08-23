<?php
$usuarioSesion = $_SESSION['usuario'] ?? null;
$tokenCsrf = (string)($_SESSION['csrf_token'] ?? '');
?>

<section id="acceso-clientes" class="acceso-clientes">
    <h2>Acceso de clientes</h2>

    <p class="acceso-introduccion">
        Regístrate o inicia sesión para realizar tus pedidos en HeaSport.
    </p>

    <?php if (is_array($mensajeAcceso)): ?>
        <?php
        $tipoMensaje = ($mensajeAcceso['tipo'] ?? '') === 'exito'
            ? 'exito'
            : 'error';
        ?>

        <p class="mensaje-acceso mensaje-acceso-<?= $tipoMensaje ?>" role="status">
            <?= htmlspecialchars(
                (string)($mensajeAcceso['texto'] ?? ''),
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>
    <?php endif; ?>

    <?php if (is_array($usuarioSesion)): ?>
        <div class="sesion-cliente">
            <h3>
                Hola,
                <?= htmlspecialchars(
                    (string)$usuarioSesion['nombre'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h3>

            <p>Tu sesión está activa. Ya puedes acceder al catálogo y realizar pedidos.</p>

            <div class="acciones-sesion">
                <a href="zapatillas.php" class="btn-acceso enlace-catalogo">
                    Ver zapatillas
                </a>

                <form method="post" action="login.php#acceso-clientes">
                    <input type="hidden" name="accion_acceso" value="logout">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <button type="submit" class="btn-acceso btn-cerrar-sesion">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="formularios-acceso">
            <form
                method="post"
                action="login.php#acceso-clientes"
                class="formulario-acceso"
            >
                <h3>Iniciar sesión</h3>

                <input type="hidden" name="accion_acceso" value="login">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="campo-acceso">
                    <label for="email_login">Correo electrónico</label>
                    <input
                        type="email"
                        id="email_login"
                        name="email_login"
                        maxlength="150"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="campo-acceso">
                    <label for="password_login">Contraseña</label>
                    <input
                        type="password"
                        id="password_login"
                        name="password_login"
                        maxlength="72"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-acceso">
                    Iniciar sesión
                </button>
            </form>

            <form
                method="post"
                action="login.php#acceso-clientes"
                class="formulario-acceso"
            >
                <h3>Crear una cuenta</h3>

                <input type="hidden" name="accion_acceso" value="registro">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="campo-acceso">
                    <label for="nombre">Nombre completo</label>
                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        minlength="2"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="campo-acceso">
                    <label for="email_registro">Correo electrónico</label>
                    <input
                        type="email"
                        id="email_registro"
                        name="email_registro"
                        maxlength="150"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="campo-acceso">
                    <label for="password_registro">Contraseña</label>
                    <input
                        type="password"
                        id="password_registro"
                        name="password_registro"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >
                    <small>Utiliza entre 8 y 72 caracteres.</small>
                </div>

                <div class="campo-acceso">
                    <label for="confirmar_password">Repetir contraseña</label>
                    <input
                        type="password"
                        id="confirmar_password"
                        name="confirmar_password"
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-acceso">
                    Crear cuenta
                </button>
            </form>
        </div>
    <?php endif; ?>
</section>

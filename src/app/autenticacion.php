<?php
declare(strict_types=1);

/*
 * Servicio de autenticación de clientes de HeaSport.
 * Este archivo debe incluirse al principio de login.php, antes del HTML.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);

    session_start();
}

require_once __DIR__ . '/../config/database.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$mensajeAcceso = $_SESSION['mensaje_acceso'] ?? null;
unset($_SESSION['mensaje_acceso']);

/**
 * Devuelve la longitud de un texto sin depender obligatoriamente de mbstring.
 */
function longitudTexto(string $texto): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($texto, 'UTF-8')
        : strlen($texto);
}

/**
 * Guarda un mensaje para mostrarlo después de la redirección.
 */
function guardarMensajeAcceso(string $tipo, string $texto): void
{
    $_SESSION['mensaje_acceso'] = [
        'tipo' => $tipo,
        'texto' => $texto,
    ];
}

/**
 * Evita que el formulario se vuelva a enviar al recargar la página.
 */
function redirigirAlAcceso(): void
{
    header('Location: login.php#acceso-clientes', true, 303);
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['accion_acceso'])
) {
    $tokenFormulario = (string)($_POST['csrf_token'] ?? '');
    $tokenSesion = (string)($_SESSION['csrf_token'] ?? '');

    if (
        $tokenFormulario === ''
        || $tokenSesion === ''
        || !hash_equals($tokenSesion, $tokenFormulario)
    ) {
        guardarMensajeAcceso(
            'error',
            'La sesión del formulario ha caducado. Inténtalo de nuevo.'
        );

        redirigirAlAcceso();
    }

    $accion = (string)$_POST['accion_acceso'];

    if ($accion === 'registro') {
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $emailIntroducido = trim((string)($_POST['email_registro'] ?? ''));
        $email = filter_var($emailIntroducido, FILTER_VALIDATE_EMAIL);
        $password = (string)($_POST['password_registro'] ?? '');
        $confirmacion = (string)($_POST['confirmar_password'] ?? '');

        if (longitudTexto($nombre) < 2 || longitudTexto($nombre) > 100) {
            guardarMensajeAcceso(
                'error',
                'El nombre debe contener entre 2 y 100 caracteres.'
            );
        } elseif ($email === false || strlen($email) > 150) {
            guardarMensajeAcceso('error', 'Introduce un correo electrónico válido.');
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            guardarMensajeAcceso(
                'error',
                'La contraseña debe contener entre 8 y 72 caracteres.'
            );
        } elseif (!hash_equals($password, $confirmacion)) {
            guardarMensajeAcceso('error', 'Las contraseñas no coinciden.');
        } else {
            try {
                $stmtRegistro = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, email, passwordHash)
                     VALUES (:nombre, :email, :passwordHash)'
                );

                $stmtRegistro->execute([
                    ':nombre' => $nombre,
                    ':email' => strtolower($email),
                    ':passwordHash' => password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    ),
                ]);

                session_regenerate_id(true);

                $_SESSION['usuario'] = [
                    'idUsuario' => (int)$pdo->lastInsertId(),
                    'nombre' => $nombre,
                    'email' => strtolower($email),
                ];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                guardarMensajeAcceso(
                    'exito',
                    'La cuenta se ha creado correctamente.'
                );
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    guardarMensajeAcceso(
                        'error',
                        'Ya existe una cuenta asociada a ese correo.'
                    );
                } else {
                    error_log($error->getMessage());
                    guardarMensajeAcceso(
                        'error',
                        'No se ha podido crear la cuenta. Inténtalo de nuevo.'
                    );
                }
            }
        }

        redirigirAlAcceso();
    }

    if ($accion === 'login') {
        $emailIntroducido = trim((string)($_POST['email_login'] ?? ''));
        $email = filter_var($emailIntroducido, FILTER_VALIDATE_EMAIL);
        $password = (string)($_POST['password_login'] ?? '');

        if ($email === false || $password === '') {
            guardarMensajeAcceso(
                'error',
                'El correo o la contraseña no son correctos.'
            );
        } else {
            $stmtUsuario = $pdo->prepare(
                'SELECT idUsuario, nombre, email, passwordHash, activo
                 FROM usuarios
                 WHERE email = :email
                 LIMIT 1'
            );

            $stmtUsuario->execute([
                ':email' => strtolower($email),
            ]);

            $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

            if (
                !$usuario
                || (int)$usuario['activo'] !== 1
                || !password_verify($password, $usuario['passwordHash'])
            ) {
                guardarMensajeAcceso(
                    'error',
                    'El correo o la contraseña no son correctos.'
                );
            } else {
                session_regenerate_id(true);

                $_SESSION['usuario'] = [
                    'idUsuario' => (int)$usuario['idUsuario'],
                    'nombre' => (string)$usuario['nombre'],
                    'email' => (string)$usuario['email'],
                ];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                guardarMensajeAcceso(
                    'exito',
                    'Has iniciado sesión correctamente.'
                );
            }
        }

        redirigirAlAcceso();
    }

    if ($accion === 'logout') {
        unset($_SESSION['usuario']);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        guardarMensajeAcceso('exito', 'La sesión se ha cerrado correctamente.');
        redirigirAlAcceso();
    }

    guardarMensajeAcceso('error', 'La operación solicitada no es válida.');
    redirigirAlAcceso();
}

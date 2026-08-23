# HeaSport

Aplicación web educativa para la venta de zapatillas de running, desarrollada por Miguel A. López para el módulo **MF0493_3 · IFCD0210**.

El proyecto integra catálogo XML, base de datos MySQL, registro e inicio de sesión de clientes, carrito, pedidos y un simulador de pago sin operaciones económicas reales.

## Funcionalidades

- Página principal corporativa con vídeo, presentación y navegación.
- Catálogo de cinco modelos HeaSport con imágenes, descripción, precio y stock.
- Registro de clientes e inicio y cierre de sesión.
- Contraseñas almacenadas mediante hash seguro de PHP.
- Carrito gestionado mediante sesiones PHP.
- Pago ficticio mediante tarjeta, Bizum o PayPal.
- Registro transaccional de pedidos, detalles y pagos simulados.
- Formulario de contacto y pedidos personalizados.
- Consumo y validación de un servicio XML distribuido.
- Monitorización de los contenedores con Netdata.

## Arquitectura

| Componente | Tecnología | Responsabilidad |
| --- | --- | --- |
| `web` | PHP 8.2 + Apache | Aplicación, sesiones, catálogo, autenticación y pedidos |
| `db` | MySQL 8.0 | Persistencia de usuarios, productos, contactos, pedidos y pagos |
| `phpmyadmin` | phpMyAdmin | Administración local de MySQL |
| `netdata` | Netdata | Monitorización de contenedores y recursos |
| Servicio central | XML + XSD sobre HTTPS | Integración distribuida y comprobación de referencias externas |

La imagen del servicio web se construye con el `Dockerfile`, que habilita `pdo_mysql` y el módulo `headers` de Apache.

## Estructura principal

```text
HeaSport/
├── apache-config/
│   └── vhost.conf
├── docs/
│   ├── catalogo.xsd
│   ├── zapatillas.xsd
│   ├── plan-de-pruebas.md
│   └── registro-pedidos.sql
├── src/
│   ├── app/
│   │   ├── autenticacion.php
│   │   ├── servicio_central.php
│   │   └── vista_acceso_clientes.php
│   ├── config/
│   │   ├── config.php
│   │   └── database.php
│   └── public/
│       ├── css/
│       ├── img/
│       ├── js/
│       ├── video/
│       ├── index.php
│       ├── login.php
│       ├── zapatillas.php
│       ├── zapatillas.xml
│       └── contacto.php
├── .env.example
├── .gitignore
├── docker-compose.yml
├── Dockerfile
└── README.md
```

## Base de datos

La aplicación utiliza la base de datos `heasport` y se conecta con el usuario de aplicación configurado en `.env`, nunca con `root`.

| Tabla | Contenido |
| --- | --- |
| `productos` | Nombre, precio y stock actual |
| `usuarios` | Clientes registrados y hash de contraseña |
| `pedidos` | Cabecera, usuario, total, estado y fecha |
| `detalle_pedido` | Productos, cantidades, precios y subtotales |
| `pagos` | Método, importe, referencia y estado simulado |
| `pedidos_contacto` | Solicitudes enviadas desde contacto |

La creación del pedido, sus líneas y el pago simulado se realiza dentro de una transacción. Si falla alguna operación, se revierte el conjunto completo y el carrito no se vacía.

## Servicio distribuido y contratos XML

`src/config/config.php` define la URL HTTPS del servicio central. El servicio devuelve esta estructura:

```xml
<catalogo>
  <item>
    <nombre>Producto A</nombre>
    <precio>19.99</precio>
  </item>
</catalogo>
```

`src/app/servicio_central.php`:

1. descarga el XML con un tiempo máximo de conexión;
2. lo carga mediante `DOMDocument` sin resolver recursos externos;
3. lo valida con `docs/catalogo.xsd`;
4. lo convierte a `SimpleXML` para procesar `nombre` y `precio`;
5. registra los errores sin mostrar detalles internos al visitante.

La página de zapatillas muestra únicamente el catálogo comercial de HeaSport. La integración externa se identifica mediante un indicador de estado y no mezcla los productos genéricos del servicio con las zapatillas.

El catálogo propio `src/public/zapatillas.xml` se valida de forma independiente con `docs/zapatillas.xsd`. Si el servicio central no está disponible, el catálogo HeaSport continúa funcionando.

## Seguridad aplicada

- Credenciales fuera del repositorio mediante `.env`.
- Archivo `.env.example` sin contraseñas reales.
- Conexión PDO con excepciones y consultas preparadas.
- Hash y verificación de contraseñas con las funciones seguras de PHP.
- Escape de contenido dinámico antes de mostrarlo en HTML.
- Validación de identificadores, cantidades, stock y método de pago.
- Transacciones para mantener la consistencia de los pedidos.
- Cabeceras `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y `Content-Security-Policy`.
- Contrato XSD para rechazar XML con estructura o tipos incorrectos.
- Copias de seguridad y credenciales excluidas mediante `.gitignore`.

Los formularios de tarjeta, Bizum y PayPal son exclusivamente simuladores académicos. La aplicación no procesa pagos reales ni almacena números de tarjeta, teléfonos de Bizum o credenciales de PayPal.

## Puesta en marcha local

### Requisitos

- Docker Desktop con Docker Compose.
- Git.
- Puertos locales `8080`, `8082` y `19999` disponibles.

### Configuración

1. Clone el repositorio y entre en su carpeta.
2. Cree `.env` a partir de `.env.example`.
3. Sustituya los valores `CAMBIAR_EN_PRODUCCION` por contraseñas robustas.
4. Construya e inicie los servicios:

```bash
docker compose up -d --build
```

5. Restaure en `heasport` la copia SQL autorizada para el despliegue. Los volcados completos se transfieren por un canal seguro y no se incluyen en Git.

### Accesos locales

| Servicio | Dirección |
| --- | --- |
| Aplicación | `http://localhost:8080/` |
| phpMyAdmin | `http://localhost:8082/` |
| Netdata | `http://localhost:19999/` |

## Comprobaciones

Validar la configuración de Compose:

```bash
docker compose config --quiet
```

Comprobar los contenedores:

```bash
docker compose ps
```

Validar todos los archivos PHP:

```bash
docker compose exec -T web sh -lc 'find /var/www/html -type f -name "*.php" -exec php -l {} \;'
```

El plan completo y los resultados de las pruebas se encuentran en `docs/plan-de-pruebas.md`.

## Publicación

- Dominio asignado: [https://miguel.cip-curso-ifcd0210.uk/](https://miguel.cip-curso-ifcd0210.uk/)
- Portal común: [https://cip-curso-ifcd0210.uk/](https://cip-curso-ifcd0210.uk/)
- Virtual host: `apache-config/vhost.conf`

La fase de producción se completa en el servidor compartido mediante Traefik, la red externa `web-proxy` y Cloudflare Tunnel. En producción no se publica directamente el puerto `8080` del servicio web.

## Control de versiones

Las credenciales, copias SQL, archivos temporales y respaldos completos están excluidos de Git. El historial se organiza en commits separados para configuración, aplicación y documentación.

```bash
git log --oneline
```

## Autor y finalidad

**Miguel A. López**

Proyecto académico del certificado **IFCD0210 · Desarrollo de aplicaciones con tecnologías web**.

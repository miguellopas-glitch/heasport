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
| Traefik | Proxy inverso compartido | Encaminamiento del subdominio al contenedor web en producción |
| Cloudflare Tunnel | Publicación HTTPS | Acceso externo sin exponer directamente los puertos de los contenedores |

La imagen del servicio web se construye con el `Dockerfile`, que habilita `pdo_mysql` y el módulo `headers` de Apache.

En local, Docker Compose agrupa la aplicación, MySQL, phpMyAdmin y Netdata. En producción, el contenedor web se conecta además a la red externa `web-proxy`; Traefik recibe la petición del subdominio y la envía al puerto interno 80 de `heasport-web-1`. Cloudflare Tunnel proporciona la entrada HTTPS hacia Traefik.

## Decisiones de configuración y justificación

| Decisión | Justificación |
| --- | --- |
| Docker Compose para separar `web`, `db`, `phpmyadmin` y monitorización | Permite reproducir el entorno y mantener cada responsabilidad en un servicio independiente. |
| Variables y contraseñas en `.env` | Evita incluir credenciales reales en el código y permite usar valores distintos en local y producción. |
| Usuario MySQL de aplicación en lugar de `root` | Limita los privilegios utilizados por PHP y reduce el impacto de un posible error. |
| Volumen persistente `db_data` | Conserva la base de datos aunque se vuelvan a crear los contenedores. |
| Consultas preparadas, hash de contraseñas y transacciones | Protege los datos de los usuarios y mantiene juntos el pedido, su detalle y el pago simulado. |
| XSD independiente para cada XML | El catálogo propio y el servicio central tienen contratos diferentes y deben validarse sin mezclarse. |
| Traefik y red externa `web-proxy` en producción | Varios proyectos pueden compartir los puertos 80/443 y resolverse por subdominio. |
| Puertos de `web`, MySQL y phpMyAdmin sin publicación directa en producción | Reduce la superficie expuesta; el acceso público se realiza únicamente a través del proxy y el túnel. |
| Cloudflare Tunnel para la publicación HTTPS | Evita abrir puertos entrantes del servidor y centraliza el acceso mediante el dominio asignado. |
| Copias SQL transferidas fuera de Git | Los datos y respaldos no forman parte del historial público del código. |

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

## Proceso de despliegue en producción

El despliegue real de HeaSport se realizó en el servidor compartido mediante SSH:

1. Se comprobó que el repositorio local estaba actualizado y se publicó la rama `main` en GitHub.
2. En el servidor se clonó el repositorio en `/home/miguel/produccion/alumnos/heasport`.
3. Antes de adaptar la configuración se guardó una copia del `docker-compose.yml` original.
4. El volcado autorizado de la base de datos se transfirió mediante `scp`, fuera del repositorio.
5. Se creó `.env` desde `.env.example`, se asignaron contraseñas de producción y se limitaron sus permisos con `chmod 600`.
6. Se preparó Compose para producción: sin puertos públicos para los contenedores, con límites de recursos y conexión del servicio web a la red externa `web-proxy`.
7. Se inició primero MySQL, se esperó a que respondiera y se restauró el volcado. Después se comprobaron las seis tablas y sus registros.
8. Se construyó e inició la aplicación PHP/Apache y se validó la sintaxis de todos los archivos PHP.
9. Se añadió `/home/cipimplatacion/produccion/proxy/dynamic/miguel.yml` para que Traefik encaminara `miguel.cip-curso-ifcd0210.uk` hacia `http://heasport-web-1:80`.
10. Se configuró Cloudflare Tunnel en el servidor para enviar el tráfico del dominio a Traefik y se añadió HeaSport al fichero de datos del portal común.
11. Finalmente se verificaron las páginas principales, el registro e inicio de sesión y un pedido completo, confirmando su persistencia en `pedidos`, `detalle_pedido` y `pagos`.

La base de datos se restauró antes de iniciar todas las funciones de la aplicación para evitar peticiones sobre tablas inexistentes. Las pruebas finales se hicieron tanto desde el servidor como desde la URL pública.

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

## Anexo A — Contrato XSD del servicio central

Este es el contrato real que valida la respuesta XML consumida por HeaSport y que se conserva también en `docs/catalogo.xsd`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema">
  <xs:element name="catalogo">
    <xs:complexType>
      <xs:sequence>
        <xs:element name="item" maxOccurs="unbounded">
          <xs:complexType>
            <xs:sequence>
              <xs:element name="nombre" type="xs:string"/>
              <xs:element name="precio" type="xs:decimal"/>
            </xs:sequence>
          </xs:complexType>
        </xs:element>
      </xs:sequence>
    </xs:complexType>
  </xs:element>
</xs:schema>
```

### Datos recibidos y procesamiento

La respuesta contiene un elemento raíz `catalogo` y uno o varios elementos `item`. Cada `item` aporta un `nombre` de tipo texto y un `precio` decimal.

El recorrido real de esos datos es el siguiente:

1. `src/config/config.php` proporciona la URL HTTPS del catálogo central.
2. `src/app/servicio_central.php` descarga la respuesta con un tiempo máximo para evitar que una caída externa bloquee la página.
3. `DOMDocument` carga el contenido sin resolver recursos de red adicionales.
4. `schemaValidate()` comprueba la respuesta con `docs/catalogo.xsd`. Una estructura o un tipo incorrectos hacen que se rechace.
5. Cuando el XML es válido, se convierte a `SimpleXML` y se recorren sus elementos `item`, leyendo `nombre` y `precio`.
6. HeaSport informa de cuántas referencias externas han sido verificadas, pero no mezcla esos productos genéricos con su catálogo comercial de zapatillas.
7. Si el servicio falla o devuelve un XML inválido, el error se registra y `zapatillas.xml` continúa proporcionando el catálogo propio.

## Autor y finalidad

**Miguel A. López**

Proyecto académico del certificado **IFCD0210 · Desarrollo de aplicaciones con tecnologías web**.

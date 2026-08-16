Este proyecto consiste en el despliegue del entorno web para HeaSport
(servidor Apache con soporte PHP 8.2 utilizando Docker Compose)"

# Proyecto Web Docker + Cloudflare Tunnel

**Alumno:** Miguel A. López  
**Curso:** IFCD0210 - Desarrollo de Aplicaciones con Tecnologías Web  
**Dominio de la práctica:** https://miguel.cip-curso-ifcd0210.uk

---

## 📝 Descripción del Proyecto
Este proyecto consiste en el despliegue de un servidor web Apache con soporte PHP 8.2 utilizando **Docker Compose**. El entorno está configurado con un *Virtual Host* personalizado y expuesto a Internet de forma segura mediante un túnel de **Cloudflare Tunnel** (`cloudflared`).

---

## 🛠️ Estructura del Proyecto
- `src/index.php`: Código fuente principal en PHP que muestra el nombre de usuario y el subdominio activo (`SERVER_NAME`).
- `apache-config/vhost.conf`: Archivo de configuración del servidor virtual Apache.
- `docker-compose.yml`: Definición del contenedor web y el mapeo de volúmenes.
- `README.md`: Documentación de la arquitectura y pasos realizados.

---

## 🚀 Pasos Realizados para el Despliegue

1. **Configuración del Entorno Docker**:
   - Creación del archivo `docker-compose.yml` montando la imagen oficial `php:8.2-apache`.
   - Enlace de volúmenes locales (`./src` y `./apache-config/vhost.conf`) a sus correspondientes rutas en el contenedor Apache.

2. **Personalización del VirtualHost y Aplicación PHP**:
   - Configuración de `vhost.conf` con `ServerName miguel.cip-curso-ifcd0210.uk`.
   - Creación de `src/index.php` empleando la variable `$_SERVER["SERVER_NAME"]` para confirmación dinámica de dominio.

3. **Despliegue y Exposición Pública**:
   - Inicio del servicio mediante `docker compose up -d`.
   - Apertura del túnel seguro de Cloudflare hacia el puerto local `8080`.
   - Comprobación del correcto funcionamiento del servicio web tanto desde entorno local (`localhost:8080`) como desde red móvil pública (`https://miguel.cip-curso-ifcd0210.uk`).
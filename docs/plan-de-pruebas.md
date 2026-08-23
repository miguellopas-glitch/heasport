# Plan de pruebas funcionales - HeaSport

**Fecha:** 17/08/2026
**Entorno:** Docker Compose
**Aplicación:** http://localhost:8080
**phpMyAdmin:** http://localhost:8082

## Funciones y prioridades

| ID | Función que se probará | Prioridad |
|---|---|---|
| CP-01 | Carga y navegación de la web | Alta |
| CP-02 | Conexión con la base de datos | Crítica |
| CP-03 | Lectura del catálogo XML | Alta |
| CP-04 | Registro de un pedido de contacto | Crítica |
| CP-05 | Control de datos vacíos o incorrectos | Alta |
| CP-06 | Acceso de solo lectura del usuario intranet | Crítica |

---

## CP-01 - Carga de la página principal

**Pasos:**

1. Comprobar que los contenedores están funcionando con `docker compose ps`.
2. Abrir `http://localhost:8080`.
3. Comprobar que se muestra la portada de HeaSport.
4. Utilizar el menú para acceder a `zapatillas.php` y `contacto.php`.

**Resultado esperado:**
La página principal carga sin errores y los enlaces permiten acceder correctamente a las demás páginas.

**Resultado obtenido:** Los tres contenedores estaban activos. La portada de HeaSport cargó correctamente y los enlaces Zapatillas y Contacto se abrieron sin errores.
**Estado:** OK

---

## CP-02 - Conexión con la base de datos

**Pasos:**

1. Abrir phpMyAdmin en `http://localhost:8082`.
2. Acceder a la base de datos `heasport`.
3. Consultar la tabla `productos`.
4. Anotar los valores de nombre, precio y stock.
5. Abrir `http://localhost:8080/zapatillas.php`.
6. Comparar los datos mostrados con los almacenados en la tabla.

**Resultado esperado:**
Los productos mostrados en la web coinciden con los registros de la tabla `productos`.

**Resultado obtenido:** La tabla `productos` contenía cinco productos: España, Brasil, Aura, Terra y Original. Sus nombres, precios y existencias coincidieron con los datos mostrados en `zapatillas.php`.
**Estado:** OK

---

## CP-03 - Consumo del catálogo XML

**Pasos:**

1. Abrir el archivo `src/public/zapatillas.xml`.
2. Comprobar que contiene cinco elementos `<zapatilla>`.
3. Abrir `http://localhost:8080/zapatillas.php`.
4. Comparar los modelos, precios, imágenes y descripciones.

**Resultado esperado:**
La página muestra los cinco modelos del XML: Original, Brasil, Aura, Terra y España, con sus datos correspondientes y sin errores de codificación.

**Resultado obtenido:** El XML contenía cinco modelos y `zapatillas.php` mostró correctamente Original, Brasil, Aura, Terra y España, con sus precios, imágenes, descripciones, acentos y símbolos de euro.
**Estado:** OK

---

## CP-04 - Registro correcto de un pedido de contacto

**Pasos:**

1. Abrir `http://localhost:8080/contacto.php`.
2. Introducir estos datos:
   - Nombre: `Prueba UA3.1`
   - Correo: `prueba.ua31@heasport.local`
   - Pedido: `1 unidad del Modelo Aura`
   - Observaciones: `Prueba funcional UA3.1`
3. Enviar el formulario.
4. Consultar la tabla `pedidos_contacto` desde phpMyAdmin.

**Resultado esperado:**
La web confirma el envío y aparece un nuevo registro con los mismos datos en `pedidos_contacto`.

**Resultado obtenido:** La web mostró el mensaje «Su pedido ha sido enviado correctamente» y el registro `Prueba UA3.1` apareció en `pedidos_contacto` con el correo, pedido y observaciones introducidos.
**Estado:** OK

---

## CP-05 - Formulario con datos vacíos o incorrectos

**Pasos:**

1. Abrir `http://localhost:8080/contacto.php`.
2. Dejar vacío el campo del nombre.
3. Escribir un correo incorrecto, como `correo-invalido`.
4. Intentar enviar el formulario.
5. Comprobar en `pedidos_contacto` que no se haya añadido ningún registro.

**Resultado esperado:**
El formulario impide el envío, informa de los datos incorrectos y no inserta ningún registro en la base de datos.

**Resultado obtenido:** El navegador mostró «Completa este campo» al dejar vacío el nombre y rechazó `correo-invalido` por no contener el símbolo `@`. No se añadió ningún registro `Prueba CP-05` en `pedidos_contacto`.
**Estado:** OK

---

## CP-06 - Usuario intranet con acceso de solo lectura

**Pasos:**

1. Iniciar sesión en phpMyAdmin con el usuario `intranet`.
2. Consultar los registros de la tabla `productos`.
3. Intentar modificar el nombre de un producto.
4. Intentar eliminar o insertar un registro.

**Resultado esperado:**
El usuario puede consultar los datos mediante `SELECT`, pero MySQL rechaza cualquier operación `INSERT`, `UPDATE` o `DELETE`.

**Resultado obtenido:** El usuario `intranet` accedió a phpMyAdmin, consultó los cinco productos y MySQL rechazó los intentos `UPDATE` y `DELETE` por falta de permisos.

**Estado:** OK

---

## CP-07 - Protección de los enlaces externos

**Pasos:**

1. Revisar los enlaces a Facebook, Instagram y TikTok de la copia `zapatillas.php.antes-UA3.2.txt`.
2. Comprobar que utilizaban `target="_blank"` sin el atributo de protección `rel`.
3. Revisar los mismos enlaces en el archivo actual `src/public/zapatillas.php`.
4. Confirmar que ahora incluyen `rel="noopener noreferrer"`.

**Resultado esperado:**
Los enlaces externos que se abren en una pestaña nueva incluyen `rel="noopener noreferrer"`, evitando que la página externa pueda controlar la pestaña original y protegiendo la información de procedencia.

**Resultado obtenido:** Los enlaces de Facebook, Instagram y TikTok incluyen ahora `rel="noopener noreferrer"`. La comparación con la copia anterior confirmó que el hallazgo de seguridad de UA3.2 ha sido corregido.

**Estado:** OK

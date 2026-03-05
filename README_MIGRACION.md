# GUÍA DE MIGRACIÓN A INFINITYFREE

## 1. Base de Datos
1. Entra a **phpMyAdmin** en tu servidor local (WAMP).
2. Selecciona la base de datos `facturas_db`.
3. Ve a la pestaña **Exportar**.
4. Haz clic en **Exportar** (formato SQL) para descargar el archivo `.sql`.
5. Entra al **Cpanel de InfinityFree** -> **phpMyAdmin**.
6. Selecciona tu base de datos (`if0_40796371_facturas`).
7. Ve a la pestaña **Importar**.
8. Selecciona el archivo `.sql` que descargaste y haz clic en **Continuar**.
   * *Si da error de timeout:* Abre el archivo SQL con un editor de texto, copia el contenido y pégalo en la pestaña "SQL" de phpMyAdmin de InfinityFree.

## 2. Archivos
1. Sube todos los archivos de la carpeta `Facturas` a la carpeta `htdocs` de tu servidor InfinityFree usando FileZilla o el "Online File Manager".
   * **Importante:** Sube el **contenido** de la carpeta `d:\wamp64\www\Facturas\` directamente dentro de `htdocs`. No subas la carpeta `Facturas` entera, sino lo que hay dentro, para que tu web se vea en `facturas.infinityfreeapp.com` (y no en `facturas.infinityfreeapp.com/Facturas/`).

## 3. Configuración (Ya realizada)
Ya has configurado el archivo `config/database.php` con tus credenciales de InfinityFree. Al subir este archivo, la conexión debería funcionar automáticamente.

## 4. Rutas y Enlaces
**ATENCIÓN:** Tu código actual tiene muchos enlaces que apuntan a `/Facturas/` (ej: `/Facturas/assets/css/...`).
Si subes los archivos a la raíz (`htdocs`), estos enlaces podrían romperse.

**Solución Rápida:**
Si notas que los estilos no cargan o los enlaces fallan, avísame y ejecutaré un script para cambiar automáticamente todos los `/Facturas/` por `/` en tu código antes de que lo subas.

## 5. Prueba
Visita `https://facturas.infinityfreeapp.com/` y verifica:
- Que cargue el Login.
- Que puedas iniciar sesión.
- Que las tasas de cambio se actualicen.
- Que la nueva página `https://facturas.infinityfreeapp.com/solicitud.php` funcione correctamente.

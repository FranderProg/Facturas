# Sistema de Facturación con Conversión Multidivisa

Sistema completo de facturación en PHP con MySQL y Bootstrap para gestionar pagos de clientes con conversión automática entre múltiples divisas (EUR, USD, VES, USDT).

## 🚀 Características

- ✅ Gestión de clientes y proyectos
- 💰 Soporte para múltiples divisas: EUR, USD, VES, USDT
- 💱 Conversión automática de divisas
- 📊 Barras de progreso visuales de pagos
- 📧 Generación y envío de facturas por correo
- 🔐 Sistema de autenticación seguro
- 📱 Diseño responsive con Bootstrap 5

## 📋 Requisitos

- PHP >= 7.4
- MySQL >= 5.7
- Servidor web (Apache/Nginx)
- Composer
- WAMP/XAMPP/LAMP (recomendado para desarrollo)

## 🔧 Instalación

### 1. Clonar o copiar el proyecto

Asegúrate de que el proyecto esté en la carpeta `d:\wamp64\www\Facturas`

### 2. Crear la base de datos

1. Abre phpMyAdmin o tu cliente MySQL
2. Ejecuta el archivo `database.sql`:

```bash
mysql -u root -p < database.sql
```

O importa el archivo desde phpMyAdmin.

### 3. Instalar dependencias con Composer

Abre la terminal en la carpeta del proyecto y ejecuta:

```bash
composer install
```

Esto instalará:
- PHPMailer (para envío de correos)
- TCPDF (para generación de PDFs)

### 4. Configurar la base de datos

Edita el archivo `config/database.php` y ajusta las credenciales:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'facturas_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 5. Configurar el correo electrónico

Edita el archivo `config/email.php` con tus credenciales SMTP:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'tu_correo@gmail.com');
define('SMTP_PASSWORD', 'tu_contraseña_app');
```

**Nota para Gmail:** Necesitas generar una "Contraseña de aplicación" desde tu cuenta de Google.

### 6. Acceder al sistema

1. Inicia tu servidor WAMP
2. Abre el navegador y ve a: `http://localhost/Facturas`
3. Credenciales por defecto:
   - **Email:** admin@facturas.com
   - **Contraseña:** admin123

## 📖 Uso del Sistema

### 1. Configurar Tasas de Cambio

Antes de registrar pagos, configura las tasas de cambio:

1. Ve a **Configuración → Tasas de Cambio**
2. Actualiza las tasas:
   - EUR/VES (Euro a Bolívares)
   - USD/VES (Dólar a Bolívares)
   - EUR/USD (Euro a Dólar)
   - USDT/USD (Tether a Dólar)

### 2. Crear un Cliente

1. Ve a **Clientes → Nuevo Cliente**
2. Completa los datos del cliente
3. Guarda

### 3. Crear un Proyecto

1. Ve a **Proyectos → Nuevo Proyecto**
2. Selecciona el cliente
3. **Importante:** Elige la moneda base (EUR o USD)
4. Ingresa el precio total
5. Guarda

### 4. Registrar un Pago

1. Ve a **Pagos → Registrar Pago**
2. Selecciona el proyecto
3. Elige la divisa de pago (VES, USD o USDT)
4. Ingresa el monto
5. El sistema convertirá automáticamente a la moneda base del proyecto
6. Para USDT: ingresa el hash de transacción
7. Guarda

El sistema:
- Convertirá el pago a la moneda base del proyecto
- Actualizará la barra de progreso
- Generará una factura automáticamente

## 🎨 Estructura del Proyecto

```
Facturas/
├── api/                    # APIs para AJAX
├── assets/
│   ├── css/               # Estilos personalizados
│   └── js/                # JavaScript
├── auth/                  # Autenticación
├── clientes/              # Módulo de clientes
├── config/                # Configuración
├── configuracion/         # Configuración de tasas
├── facturas/              # Módulo de facturas
├── includes/              # Archivos comunes
├── pagos/                 # Módulo de pagos
├── proyectos/             # Módulo de proyectos
├── vendor/                # Dependencias de Composer
├── composer.json
├── database.sql           # Script de base de datos
└── index.php              # Dashboard
```

## 💡 Ejemplos de Uso

### Ejemplo 1: Proyecto en EUR con pago en VES

1. Creas un proyecto de **100 EUR**
2. Cliente paga **5,000 VES**
3. Tasa EUR/VES = 50.00
4. Sistema convierte: 5,000 / 50 = **100 EUR**
5. Proyecto completado ✅

### Ejemplo 2: Proyecto en USD con pagos mixtos

1. Creas un proyecto de **200 USD**
2. Cliente paga **100 USD** en efectivo
3. Cliente paga **50 USDT**
4. Cliente paga **2,250 VES** (tasa USD/VES = 45)
5. Total: 100 + 50 + 50 = **200 USD**
6. Proyecto completado ✅

## 🔐 Seguridad

- Las contraseñas se almacenan con hash bcrypt
- Validación de sesiones en todas las páginas
- Sanitización de entradas de usuario
- Protección contra SQL injection con PDO

## 🐛 Solución de Problemas

### Error de conexión a la base de datos
- Verifica que MySQL esté corriendo
- Revisa las credenciales en `config/database.php`

### No se pueden enviar correos
- Verifica las credenciales SMTP en `config/email.php`
- Para Gmail, usa una contraseña de aplicación

### Las tasas no se actualizan
- Asegúrate de tener permisos de escritura en la base de datos
- Verifica que el trigger `before_tasa_insert` esté creado

## 📝 Notas Importantes

1. **Tasas de Cambio:** Actualiza las tasas regularmente para conversiones precisas
2. **Moneda Base:** Una vez creado el proyecto, no se puede cambiar la moneda base
3. **USDT:** Los pagos en USDT requieren el hash de transacción
4. **Backups:** Realiza backups regulares de la base de datos

## 🤝 Soporte

Para dudas o problemas, revisa:
- La documentación en `implementation_plan.md`
- Los comentarios en el código
- La estructura de la base de datos en `database.sql`

## 📄 Licencia

Este proyecto es de uso personal/comercial.

---

**Desarrollado con ❤️ usando PHP, MySQL y Bootstrap**

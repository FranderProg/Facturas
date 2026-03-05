# Guía Rápida de Instalación - Sin Composer

Si no tienes Composer instalado o PHP no está en el PATH, sigue estos pasos:

## Opción 1: Instalar Composer (Recomendado)

### Paso 1: Descargar Composer
1. Ve a: https://getcomposer.org/download/
2. Descarga **Composer-Setup.exe** para Windows
3. Ejecuta el instalador
4. El instalador detectará automáticamente PHP de WAMP

### Paso 2: Instalar Dependencias
Abre la terminal en `d:\wamp64\www\Facturas` y ejecuta:
```bash
composer install
```

---

## Opción 2: Instalación Manual (Sin Composer)

Si prefieres no instalar Composer, descarga las librerías manualmente:

### PHPMailer

1. Ve a: https://github.com/PHPMailer/PHPMailer/releases
2. Descarga la última versión (PHPMailer-X.X.X.zip)
3. Extrae el contenido
4. Copia la carpeta `PHPMailer` a: `d:\wamp64\www\Facturas\vendor\phpmailer\phpmailer\src\`

### TCPDF

1. Ve a: https://github.com/tecnickcom/TCPDF/releases
2. Descarga la última versión
3. Extrae el contenido
4. Copia todos los archivos a: `d:\wamp64\www\Facturas\vendor\tecnickcom\tcpdf\`

### Estructura final:
```
Facturas/
└── vendor/
    ├── autoload.php (crear manualmente)
    ├── phpmailer/
    │   └── phpmailer/
    │       └── src/
    │           ├── PHPMailer.php
    │           ├── SMTP.php
    │           └── Exception.php
    └── tecnickcom/
        └── tcpdf/
            └── tcpdf.php
```

---

## Opción 3: Usar WAMP PHP desde Terminal

### Paso 1: Agregar PHP al PATH temporalmente
Abre PowerShell en `d:\wamp64\www\Facturas` y ejecuta:

```powershell
$env:Path += ";D:\wamp64\bin\php\php8.2.13"
```

**Nota:** Ajusta la versión de PHP según la que tengas instalada en WAMP.

### Paso 2: Verificar PHP
```bash
php -v
```

### Paso 3: Instalar Composer localmente
```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php composer.phar install
```

---

## Verificar Instalación

Una vez instaladas las dependencias, verifica que exista:
- `d:\wamp64\www\Facturas\vendor\autoload.php`

Si existe, el sistema funcionará correctamente.

---

## Alternativa Temporal: Desactivar Módulo de Facturas

Si quieres probar el sistema sin las facturas PDF/Email temporalmente:

1. Comenta las líneas en `facturas/generar.php` y `facturas/enviar.php` que requieren vendor
2. El resto del sistema funcionará normalmente (clientes, proyectos, pagos, tasas)

---

## ¿Necesitas Ayuda?

Si tienes problemas, avísame y te ayudo a:
1. Encontrar la ruta correcta de PHP en tu WAMP
2. Crear el archivo autoload.php manualmente
3. Configurar las librerías sin Composer

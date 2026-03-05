<?php
/**
 * Configuración de PHPMailer
 * Sistema de Facturación
 */

// Configuración del servidor SMTP
define('SMTP_HOST', 'smtp.gmail.com');  // Cambiar según tu proveedor
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');  // tls o ssl
define('SMTP_AUTH', true);

// Credenciales de correo
define('SMTP_USERNAME', 'frander479@gmail.com');  // Tu correo
define('SMTP_PASSWORD', 'bckf hdqz gbrl yizk');     // Contraseña de aplicación

// Información del remitente
define('MAIL_FROM_EMAIL', 'frander479@gmail.com');
define('MAIL_FROM_NAME', 'Sistema de Facturación');

// Configuración adicional
define('MAIL_REPLY_TO', 'frander479@gmail.com');
define('MAIL_CHARSET', 'UTF-8');
?>

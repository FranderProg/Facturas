<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

verificarAutenticacion();

$pago_id = $_GET['id'] ?? 0;

if (empty($pago_id)) {
    header('Location: historial.php');
    exit;
}

// Obtener datos del pago
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.nombre as cliente_nombre,
        c.email as cliente_email,
        pr.nombre as proyecto_nombre,
        pr.moneda_base
    FROM pagos p
    INNER JOIN proyectos pr ON p.proyecto_id = pr.id
    INNER JOIN clientes c ON pr.cliente_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$pago_id]);
$pago = $stmt->fetch();

if (!$pago) {
    header('Location: historial.php');
    exit;
}

try {
    // Configurar PHPMailer
    $mail = new PHPMailer(true);
    
    // Configuración del servidor SMTP
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = SMTP_AUTH;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = MAIL_CHARSET;
    
    // Remitente
    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
    $mail->addReplyTo(MAIL_REPLY_TO);
    
    // Destinatario
    $mail->addAddress($pago['cliente_email'], $pago['cliente_nombre']);
    
    // Contenido del correo
    $mail->isHTML(true);
    $mail->Subject = 'Comprobante de Pago - Factura #' . $pago['id'];
    
    // Generar URL de la factura pública
    $factura_url = 'http://' . $_SERVER['HTTP_HOST'] . '/Facturas/facturas/publica.php?id=' . $pago['id'];
    
    // Cuerpo del correo
    $mail->Body = '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #0d6efd, #0a58ca); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f8f9fa; padding: 30px; }
            .info-box { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; border-left: 4px solid #0d6efd; }
            .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee; }
            .label { font-weight: bold; color: #6c757d; }
            .value { color: #212529; }
            .highlight { background: #0d6efd; color: white; padding: 15px; border-radius: 8px; text-align: center; margin: 20px 0; }
            .button { display: inline-block; background: #0d6efd; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 10px 0; }
            .footer { text-align: center; padding: 20px; color: #6c757d; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1 style="margin: 0;">Comprobante de Pago</h1>
                <p style="margin: 10px 0 0 0; font-size: 18px;">Factura #' . $pago['id'] . '</p>
            </div>
            
            <div class="content">
                <p>Estimado/a <strong>' . htmlspecialchars($pago['cliente_nombre']) . '</strong>,</p>
                
                <p>Le enviamos el comprobante de su pago realizado.</p>
                
                <div class="info-box">
                    <h3 style="margin-top: 0; color: #0d6efd;">Detalles del Pago</h3>
                    
                    <div class="info-row">
                        <span class="label">Proyecto:</span>
                        <span class="value">' . htmlspecialchars($pago['proyecto_nombre']) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="label">Fecha de Pago:</span>
                        <span class="value">' . formatearFecha($pago['fecha_pago']) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="label">Monto Pagado:</span>
                        <span class="value"><strong>' . formatearMoneda($pago['monto_original'], $pago['tipo_divisa']) . '</strong></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="label">Equivalente en ' . $pago['moneda_base'] . ':</span>
                        <span class="value"><strong>' . formatearMoneda($pago['monto_convertido'], $pago['moneda_base']) . '</strong></span>
                    </div>
                </div>
                
                <div class="highlight">
                    <p style="margin: 0; font-size: 14px;">Número de Factura</p>
                    <p style="margin: 5px 0 0 0; font-size: 24px; font-weight: bold;">#' . $pago['id'] . '</p>
                </div>
                
                <div style="text-align: center;">
                    <a href="' . $factura_url . '" class="button">Ver Factura Completa</a>
                </div>
                
                <p>Si tiene alguna pregunta o necesita asistencia, no dude en contactarnos.</p>
                
                <p>Gracias por su confianza.</p>
            </div>
            
            <div class="footer">
                <p>Sistema de Facturación - Gestión de Pagos Multidivisa</p>
                <p>Este es un correo automático, por favor no responder.</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    // Versión texto plano
    $mail->AltBody = "
    Comprobante de Pago - Factura #{$pago['id']}
    
    Estimado/a {$pago['cliente_nombre']},
    
    Le enviamos el comprobante de su pago realizado.
    
    Detalles del Pago:
    - Proyecto: {$pago['proyecto_nombre']}
    - Fecha de Pago: " . formatearFecha($pago['fecha_pago']) . "
    - Monto Pagado: " . formatearMoneda($pago['monto_original'], $pago['tipo_divisa']) . "
    - Equivalente en {$pago['moneda_base']}: " . formatearMoneda($pago['monto_convertido'], $pago['moneda_base']) . "
    
    Número de Factura: #{$pago['id']}
    
    Ver factura completa: {$factura_url}
    
    Gracias por su confianza.
    
    Sistema de Facturación
    ";
    
    // Enviar correo
    $mail->send();
    
    // Redirigir con mensaje de éxito
    header('Location: historial.php?mensaje=' . urlencode('Factura enviada exitosamente a ' . $pago['cliente_email']));
    exit;
    
} catch (Exception $e) {
    // Error al enviar
    $error = "Error al enviar el correo: {$mail->ErrorInfo}";
    header('Location: historial.php?error=' . urlencode($error));
    exit;
}
?>

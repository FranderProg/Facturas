<?php
/**
 * Vista Pública de Factura
 * No requiere autenticación - Acceso mediante ID
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$pago_id = $_GET['id'] ?? 0;

if (empty($pago_id)) {
    die('Factura no encontrada');
}

// Obtener información del pago
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.nombre as cliente_nombre,
        c.email as cliente_email,
        c.telefono as cliente_telefono,
        c.empresa as cliente_empresa,
        pr.nombre as proyecto_nombre,
        pr.descripcion as proyecto_descripcion,
        pr.moneda_base,
        pr.precio_total,
        pr.monto_pagado
    FROM pagos p
    INNER JOIN proyectos pr ON p.proyecto_id = pr.id
    INNER JOIN clientes c ON pr.cliente_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$pago_id]);
$pago = $stmt->fetch();

if (!$pago) {
    die('Factura no encontrada');
}

$porcentaje = calcularProgreso($pago['monto_pagado'], $pago['precio_total']);
$saldo_pendiente = $pago['precio_total'] - $pago['monto_pagado'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura #<?php echo $pago['id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .factura-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .factura-header {
            background: linear-gradient(135deg, #0d6efd, #0a58ca);
            color: white;
            padding: 40px;
        }
        .factura-body {
            padding: 40px;
        }
        .section-title {
            color: #0d6efd;
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .info-row {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .moneda-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .moneda-eur { background: #e3f2fd; color: #1976d2; }
        .moneda-usd { background: #e8f5e9; color: #388e3c; }
        .moneda-ves { background: #fff3e0; color: #f57c00; }
        .moneda-usdt { background: #f3e5f5; color: #7b1fa2; }
        .progress-custom {
            height: 30px;
            border-radius: 15px;
            background: #e9ecef;
        }
        .progress-bar {
            border-radius: 15px;
            font-weight: 600;
        }
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none !important; }
            .factura-container { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="factura-container">
        <!-- Header -->
        <div class="factura-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="mb-0"><i class="bi bi-receipt-cutoff"></i> FACTURA</h1>
                    <p class="mb-0 mt-2">Sistema de Facturación</p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <h2 class="mb-0">#<?php echo $pago['id']; ?></h2>
                    <p class="mb-0">Fecha: <?php echo formatearFecha($pago['fecha_pago'], 'd/m/Y'); ?></p>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="factura-body">
            <!-- Cliente -->
            <div class="mb-4">
                <h5 class="section-title"><i class="bi bi-person-badge"></i> INFORMACIÓN DEL CLIENTE</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong><?php echo htmlspecialchars($pago['cliente_nombre']); ?></strong></p>
                        <?php if ($pago['cliente_empresa']): ?>
                            <p class="mb-1"><?php echo htmlspecialchars($pago['cliente_empresa']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($pago['cliente_email']); ?></p>
                        <?php if ($pago['cliente_telefono']): ?>
                            <p class="mb-1"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($pago['cliente_telefono']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Proyecto -->
            <div class="mb-4">
                <h5 class="section-title"><i class="bi bi-folder"></i> PROYECTO</h5>
                <p class="mb-1"><strong><?php echo htmlspecialchars($pago['proyecto_nombre']); ?></strong></p>
                <?php if ($pago['proyecto_descripcion']): ?>
                    <p class="mb-0 text-muted"><?php echo htmlspecialchars($pago['proyecto_descripcion']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Detalles del Pago -->
            <div class="mb-4">
                <h5 class="section-title"><i class="bi bi-cash-coin"></i> DETALLES DEL PAGO</h5>
                <div class="table-responsive">
                    <table class="table table-borderless">
                        <tbody>
                            <tr class="info-row">
                                <td width="40%"><strong>Fecha de Pago</strong></td>
                                <td><?php echo formatearFecha($pago['fecha_pago'], 'd/m/Y'); ?></td>
                            </tr>
                            <tr class="info-row">
                                <td><strong>Divisa de Pago</strong></td>
                                <td>
                                    <span class="moneda-badge moneda-<?php echo strtolower($pago['tipo_divisa']); ?>">
                                        <?php echo $pago['tipo_divisa']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr class="info-row">
                                <td><strong>Monto Pagado</strong></td>
                                <td><h4 class="mb-0 text-success"><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></h4></td>
                            </tr>
                            <tr class="info-row">
                                <td><strong>Tasa de Cambio</strong></td>
                                <td><?php echo $pago['par_divisas_usado']; ?>: <?php echo number_format($pago['tasa_utilizada'], 2); ?></td>
                            </tr>
                            <tr class="info-row bg-light">
                                <td><strong>Equivalente en <?php echo $pago['moneda_base']; ?></strong></td>
                                <td><h4 class="mb-0 text-primary"><?php echo formatearMoneda($pago['monto_convertido'], $pago['moneda_base']); ?></h4></td>
                            </tr>
                            <?php if ($pago['referencia']): ?>
                            <tr class="info-row">
                                <td><strong>Referencia</strong></td>
                                <td><?php echo htmlspecialchars($pago['referencia']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($pago['hash_transaccion']): ?>
                            <tr class="info-row">
                                <td><strong>Hash USDT</strong></td>
                                <td><small class="font-monospace"><?php echo htmlspecialchars($pago['hash_transaccion']); ?></small></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Resumen del Proyecto -->
            <div class="mb-4">
                <h5 class="section-title"><i class="bi bi-bar-chart"></i> RESUMEN DEL PROYECTO</h5>
                <div class="row text-center mb-3">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <small class="text-muted d-block">Precio Total</small>
                                <h5 class="mb-0"><?php echo formatearMoneda($pago['precio_total'], $pago['moneda_base']); ?></h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <small class="d-block">Total Pagado</small>
                                <h5 class="mb-0"><?php echo formatearMoneda($pago['monto_pagado'], $pago['moneda_base']); ?></h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <small class="d-block">Saldo Pendiente</small>
                                <h5 class="mb-0"><?php echo formatearMoneda($saldo_pendiente, $pago['moneda_base']); ?></h5>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mb-2"><strong>Progreso de Pago: <?php echo $porcentaje; ?>%</strong></p>
                <div class="progress progress-custom">
                    <div class="progress-bar <?php 
                        if ($porcentaje >= 100) echo 'bg-success';
                        elseif ($porcentaje >= 75) echo 'bg-info';
                        elseif ($porcentaje >= 50) echo 'bg-primary';
                        elseif ($porcentaje >= 25) echo 'bg-warning';
                        else echo 'bg-danger';
                    ?>" style="width: <?php echo $porcentaje; ?>%">
                        <?php echo $porcentaje; ?>%
                    </div>
                </div>
            </div>

            <!-- Botón de Imprimir -->
            <div class="text-center no-print mt-4">
                <button onclick="window.print()" class="btn btn-primary btn-lg">
                    <i class="bi bi-printer"></i> Imprimir / Guardar como PDF
                </button>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center py-3 bg-light border-top">
            <small class="text-muted">
                Sistema de Facturación - Gestión de Pagos Multidivisa<br>
                Generado el <?php echo date('d/m/Y H:i:s'); ?>
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

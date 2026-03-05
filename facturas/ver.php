<?php
$titulo = 'Ver Factura';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

$pago_id = $_GET['id'] ?? 0;

if (empty($pago_id)) {
    header('Location: historial.php');
    exit;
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
    header('Location: historial.php');
    exit;
}

$porcentaje = calcularProgreso($pago['monto_pagado'], $pago['precio_total']);
$saldo_pendiente = $pago['precio_total'] - $pago['monto_pagado'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-file-invoice"></i> Factura #<?php echo $pago['id']; ?></h1>
    </div>
    <div class="col-auto">
        <a href="historial.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        <a href="enviar.php?id=<?php echo $pago['id']; ?>" 
           class="btn btn-success"
           onclick="return confirm('¿Enviar factura a <?php echo htmlspecialchars($pago['cliente_email']); ?>?')">
            <i class="fas fa-envelope"></i> Enviar por Correo
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Imprimir
        </button>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-receipt"></i> Factura #<?php echo $pago['id']; ?></h3>
            </div>
            <div class="card-body">
                <!-- Cliente -->
                <h5 class="text-primary"><i class="fas fa-user"></i> Cliente</h5>
                <p class="mb-1"><strong><?php echo htmlspecialchars($pago['cliente_nombre']); ?></strong></p>
                <?php if ($pago['cliente_empresa']): ?>
                    <p class="mb-1"><?php echo htmlspecialchars($pago['cliente_empresa']); ?></p>
                <?php endif; ?>
                <p class="mb-1"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($pago['cliente_email']); ?></p>
                <?php if ($pago['cliente_telefono']): ?>
                    <p class="mb-3"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($pago['cliente_telefono']); ?></p>
                <?php endif; ?>
                
                <hr>
                
                <!-- Proyecto -->
                <h5 class="text-primary"><i class="fas fa-folder"></i> Proyecto</h5>
                <p class="mb-1"><strong><?php echo htmlspecialchars($pago['proyecto_nombre']); ?></strong></p>
                <?php if ($pago['proyecto_descripcion']): ?>
                    <p class="mb-3 text-muted"><?php echo htmlspecialchars($pago['proyecto_descripcion']); ?></p>
                <?php endif; ?>
                
                <hr>
                
                <!-- Detalles del Pago -->
                <h5 class="text-primary"><i class="fas fa-cash-register"></i> Detalles del Pago</h5>
                <table class="table table-bordered">
                    <tr>
                        <td width="40%"><strong>Fecha de Pago</strong></td>
                        <td><?php echo formatearFecha($pago['fecha_pago'], 'd/m/Y'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Divisa de Pago</strong></td>
                        <td>
                            <span class="moneda-badge moneda-<?php echo strtolower($pago['tipo_divisa']); ?>">
                                <?php echo $pago['tipo_divisa']; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Monto Pagado</strong></td>
                        <td><h4 class="mb-0 text-success"><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></h4></td>
                    </tr>
                    <tr>
                        <td><strong>Tasa de Cambio</strong></td>
                        <td><?php echo $pago['par_divisas_usado']; ?>: <?php echo number_format($pago['tasa_utilizada'], 2); ?></td>
                    </tr>
                    <tr class="bg-light">
                        <td><strong>Equivalente en <?php echo $pago['moneda_base']; ?></strong></td>
                        <td><h4 class="mb-0 text-primary"><?php echo formatearMoneda($pago['monto_convertido'], $pago['moneda_base']); ?></h4></td>
                    </tr>
                    <?php if ($pago['referencia']): ?>
                    <tr>
                        <td><strong>Referencia</strong></td>
                        <td><?php echo htmlspecialchars($pago['referencia']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <hr>
                
                <!-- Resumen del Proyecto -->
                <h5 class="text-primary"><i class="fas fa-chart-pie"></i> Resumen del Proyecto</h5>
                <table class="table table-bordered">
                    <tr class="bg-light">
                        <td>Precio Total</td>
                        <td class="text-right"><strong><?php echo formatearMoneda($pago['precio_total'], $pago['moneda_base']); ?></strong></td>
                    </tr>
                    <tr class="bg-success">
                        <td>Total Pagado</td>
                        <td class="text-right"><strong><?php echo formatearMoneda($pago['monto_pagado'], $pago['moneda_base']); ?></strong></td>
                    </tr>
                    <tr class="bg-danger">
                        <td>Saldo Pendiente</td>
                        <td class="text-right"><strong><?php echo formatearMoneda($saldo_pendiente, $pago['moneda_base']); ?></strong></td>
                    </tr>
                </table>
                
                <p class="mb-2"><strong>Progreso: <?php echo $porcentaje; ?>%</strong></p>
                <div class="progress" style="height: 25px;">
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
            <div class="card-footer text-center text-muted">
                <small>Generado el <?php echo date('d/m/Y H:i:s'); ?></small>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Información</h3>
            </div>
            <div class="card-body">
                <p><strong>ID:</strong> #<?php echo $pago['id']; ?></p>
                <p><strong>Fecha:</strong> <?php echo formatearFecha($pago['fecha_pago']); ?></p>
                <p><strong>Estado:</strong> <span class="badge badge-success">Pagado</span></p>
                <hr>
                <button onclick="window.print()" class="btn btn-primary btn-block">
                    <i class="fas fa-print"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .card-footer, nav, aside, footer, .content-header { display: none !important; }
    .content-wrapper { margin: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
$titulo = 'Detalle del Proyecto';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

$proyecto_id = $_GET['id'] ?? 0;

if (empty($proyecto_id)) {
    header('Location: index.php');
    exit;
}

// Obtener información del proyecto
$stmt = $pdo->prepare("SELECT * FROM vista_proyectos_resumen WHERE id = ?");
$stmt->execute([$proyecto_id]);
$proyecto = $stmt->fetch();

if (!$proyecto) {
    header('Location: index.php');
    exit;
}

// Obtener pagos del proyecto
$stmt = $pdo->prepare("
    SELECT * FROM vista_pagos_detalle 
    WHERE proyecto = ? 
    ORDER BY fecha_pago DESC
");
$stmt->execute([$proyecto['proyecto']]);
$pagos = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-folder-open"></i> <?php echo htmlspecialchars($proyecto['proyecto']); ?></h2>
        <p class="text-muted">
            <i class="bi bi-person"></i> <?php echo htmlspecialchars($proyecto['cliente']); ?>
        </p>
    </div>
    <div class="col-auto">
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
        <a href="/Facturas/pagos/registrar.php?proyecto=<?php echo $proyecto['id']; ?>" class="btn btn-success">
            <i class="bi bi-cash-coin"></i> Registrar Pago
        </a>
    </div>
</div>

<div class="row">
    <!-- Información del Proyecto -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle"></i> Información del Proyecto
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Moneda Base</small>
                        <span class="moneda-badge moneda-<?php echo strtolower($proyecto['moneda_base']); ?>">
                            <?php echo $proyecto['moneda_base']; ?>
                        </span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Estado</small>
                        <span class="badge bg-<?php echo obtenerClaseEstado($proyecto['estado']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $proyecto['estado'])); ?>
                        </span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Fecha Inicio</small>
                        <strong><?php echo formatearFecha($proyecto['fecha_inicio']); ?></strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Creado</small>
                        <strong><?php echo formatearFecha($proyecto['fecha_creacion']); ?></strong>
                    </div>
                </div>
                
                <h5 class="mb-3">Progreso de Pago</h5>
                <div class="progress progress-large mb-3">
                    <div class="progress-bar bg-<?php echo obtenerClaseProgreso($proyecto['porcentaje_pagado']); ?>" 
                         role="progressbar" 
                         style="width: <?php echo $proyecto['porcentaje_pagado']; ?>%"
                         aria-valuenow="<?php echo $proyecto['porcentaje_pagado']; ?>" 
                         aria-valuemin="0" 
                         aria-valuemax="100">
                        <?php echo $proyecto['porcentaje_pagado']; ?>%
                    </div>
                </div>
                
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <small class="text-muted d-block">Precio Total</small>
                                <h4 class="mb-0"><?php echo formatearMoneda($proyecto['precio_total'], $proyecto['moneda_base']); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <small class="d-block">Monto Pagado</small>
                                <h4 class="mb-0"><?php echo formatearMoneda($proyecto['monto_pagado'], $proyecto['moneda_base']); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <small class="d-block">Saldo Pendiente</small>
                                <h4 class="mb-0"><?php echo formatearMoneda($proyecto['saldo_pendiente'], $proyecto['moneda_base']); ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Historial de Pagos -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="bi bi-clock-history"></i> Historial de Pagos
            </div>
            <div class="card-body">
                <?php if (count($pagos) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Divisa</th>
                                    <th>Monto Original</th>
                                    <th>Convertido</th>
                                    <th>Tasa</th>
                                    <th>Referencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pagos as $pago): ?>
                                    <tr>
                                        <td><?php echo formatearFecha($pago['fecha_pago']); ?></td>
                                        <td>
                                            <span class="moneda-badge moneda-<?php echo strtolower($pago['tipo_divisa']); ?>">
                                                <?php echo $pago['tipo_divisa']; ?>
                                            </span>
                                        </td>
                                        <td><strong><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></strong></td>
                                        <td><?php echo formatearMoneda($pago['monto_convertido'], $proyecto['moneda_base']); ?></td>
                                        <td><small><?php echo number_format($pago['tasa_utilizada'], 2); ?></small></td>
                                        <td><?php echo htmlspecialchars($pago['referencia'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <br>No hay pagos registrados para este proyecto
                    </p>
                    <div class="text-center">
                        <a href="/Facturas/pagos/registrar.php?proyecto=<?php echo $proyecto['id']; ?>" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Registrar Primer Pago
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Información del Cliente -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-person-badge"></i> Información del Cliente
            </div>
            <div class="card-body">
                <p><strong><?php echo htmlspecialchars($proyecto['cliente']); ?></strong></p>
                <p class="mb-1">
                    <i class="bi bi-envelope"></i> 
                    <a href="mailto:<?php echo htmlspecialchars($proyecto['cliente_email']); ?>">
                        <?php echo htmlspecialchars($proyecto['cliente_email']); ?>
                    </a>
                </p>
            </div>
        </div>
        
        <!-- Acciones Rápidas -->
        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-lightning"></i> Acciones
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/Facturas/pagos/registrar.php?proyecto=<?php echo $proyecto['id']; ?>" class="btn btn-success">
                        <i class="bi bi-cash-coin"></i> Registrar Pago
                    </a>
                    <a href="/Facturas/facturas/historial.php" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text"></i> Ver Facturas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

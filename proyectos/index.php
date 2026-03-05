<?php
$titulo = 'Proyectos';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener proyectos
$stmt = $pdo->query("SELECT * FROM vista_proyectos_resumen ORDER BY fecha_creacion DESC");
$proyectos = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-folder"></i> Gestión de Proyectos</h1>
    </div>
    <div class="col-auto">
        <a href="crear.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Nuevo Proyecto
        </a>
    </div>
</div>

<div class="row">
    <?php foreach ($proyectos as $proyecto): ?>
        <div class="col-md-4">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title"><strong><?php echo htmlspecialchars($proyecto['proyecto']); ?></strong></h3>
                    <div class="card-tools">
                        <span class="moneda-badge moneda-<?php echo strtolower($proyecto['moneda_base']); ?>">
                            <?php echo $proyecto['moneda_base']; ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-2">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($proyecto['cliente']); ?>
                    </p>
                    
                    <div class="progress mb-2" style="height: 25px;">
                        <div class="progress-bar <?php 
                            if ($proyecto['porcentaje_pagado'] >= 100) echo 'bg-success';
                            elseif ($proyecto['porcentaje_pagado'] >= 75) echo 'bg-info';
                            elseif ($proyecto['porcentaje_pagado'] >= 50) echo 'bg-primary';
                            elseif ($proyecto['porcentaje_pagado'] >= 25) echo 'bg-warning';
                            else echo 'bg-danger';
                        ?>" style="width: <?php echo $proyecto['porcentaje_pagado']; ?>%">
                            <?php echo $proyecto['porcentaje_pagado']; ?>%
                        </div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-4">
                            <small class="text-muted d-block">Total</small>
                            <strong><?php echo formatearMoneda($proyecto['precio_total'], $proyecto['moneda_base']); ?></strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Pagado</small>
                            <strong class="text-success"><?php echo formatearMoneda($proyecto['monto_pagado'], $proyecto['moneda_base']); ?></strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Pendiente</small>
                            <strong class="text-danger"><?php echo formatearMoneda($proyecto['saldo_pendiente'], $proyecto['moneda_base']); ?></strong>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="detalle.php?id=<?php echo $proyecto['id']; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-eye"></i> Ver Detalle
                    </a>
                    <a href="/Facturas/pagos/registrar.php?proyecto=<?php echo $proyecto['id']; ?>" class="btn btn-sm btn-success float-right">
                        <i class="fas fa-cash-register"></i> Registrar Pago
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    
    <?php if (count($proyectos) === 0): ?>
        <div class="col-12">
            <div class="callout callout-info">
                <h5><i class="fas fa-info"></i> No hay proyectos</h5>
                <p>No hay proyectos registrados. Crea uno nuevo para comenzar.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

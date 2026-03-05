<?php
$titulo = 'Dashboard';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
verificarAutenticacion();

// Estadísticas generales
$stats = [];

// Total clientes activos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes WHERE activo = 1");
$stats['clientes'] = $stmt->fetch()['total'];

// Proyectos activos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM proyectos WHERE activo = 1 AND estado != 'completado'");
$stats['proyectos_activos'] = $stmt->fetch()['total'];

// Total facturado en EUR y USD
$stmt = $pdo->query("
    SELECT 
        SUM(CASE WHEN moneda_base = 'EUR' THEN monto_pagado ELSE 0 END) as total_eur,
        SUM(CASE WHEN moneda_base = 'USD' THEN monto_pagado ELSE 0 END) as total_usd
    FROM proyectos WHERE activo = 1
");
$facturado = $stmt->fetch();
$stats['total_eur'] = $facturado['total_eur'] ?? 0;
$stats['total_usd'] = $facturado['total_usd'] ?? 0;

// Últimos pagos
$stmt = $pdo->query("SELECT * FROM vista_pagos_detalle LIMIT 5");
$ultimos_pagos = $stmt->fetchAll();

// Proyectos recientes
$stmt = $pdo->query("SELECT * FROM vista_proyectos_resumen ORDER BY fecha_creacion DESC LIMIT 6");
$proyectos_recientes = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/content_start.php';
?>

<!-- Info boxes -->
<div class="row">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Clientes Activos</span>
                <span class="info-box-number"><?php echo $stats['clientes']; ?></span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box mb-3">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-folder"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Proyectos Activos</span>
                <span class="info-box-number"><?php echo $stats['proyectos_activos']; ?></span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box mb-3">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-euro-sign"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Facturado EUR</span>
                <span class="info-box-number"><?php echo formatearMoneda($stats['total_eur'], 'EUR'); ?></span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box mb-3">
            <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-dollar-sign"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Facturado USD</span>
                <span class="info-box-number"><?php echo formatearMoneda($stats['total_usd'], 'USD'); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Proyectos Recientes -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-folder mr-1"></i> Proyectos Recientes</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($proyectos_recientes as $proyecto): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card card-outline card-primary">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($proyecto['proyecto']); ?></h6>
                                        <span class="moneda-badge moneda-<?php echo strtolower($proyecto['moneda_base']); ?>">
                                            <?php echo $proyecto['moneda_base']; ?>
                                        </span>
                                    </div>
                                    <small class="text-muted d-block mb-2">
                                        <?php echo htmlspecialchars($proyecto['cliente']); ?>
                                    </small>
                                    <div class="progress progress-custom mb-2">
                                        <div class="progress-bar bg-<?php 
                                            if ($proyecto['porcentaje_pagado'] >= 100) echo 'success';
                                            elseif ($proyecto['porcentaje_pagado'] >= 75) echo 'info';
                                            elseif ($proyecto['porcentaje_pagado'] >= 50) echo 'primary';
                                            elseif ($proyecto['porcentaje_pagado'] >= 25) echo 'warning';
                                            else echo 'danger';
                                        ?>" 
                                             style="width: <?php echo $proyecto['porcentaje_pagado']; ?>%">
                                            <?php echo $proyecto['porcentaje_pagado']; ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <?php echo formatearMoneda($proyecto['monto_pagado'], $proyecto['moneda_base']); ?> / 
                                        <?php echo formatearMoneda($proyecto['precio_total'], $proyecto['moneda_base']); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center mt-3">
                    <a href="/Facturas/proyectos/index.php" class="btn btn-primary">
                        Ver Todos los Proyectos <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Últimos Pagos y Accesos Rápidos -->
    <div class="col-md-4">
        <!-- Últimos Pagos -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-money-bill-wave mr-1"></i> Últimos Pagos</h3>
            </div>
            <div class="card-body p-0">
                <?php if (count($ultimos_pagos) > 0): ?>
                    <ul class="products-list product-list-in-card pl-2 pr-2">
                        <?php foreach ($ultimos_pagos as $pago): ?>
                            <li class="item">
                                <div class="product-info">
                                    <a href="#" class="product-title">
                                        <?php echo htmlspecialchars($pago['cliente']); ?>
                                        <span class="badge badge-info float-right"><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></span>
                                    </a>
                                    <span class="product-description">
                                        <?php echo htmlspecialchars($pago['proyecto']); ?>
                                        <br>
                                        <small class="text-muted"><?php echo formatearFecha($pago['fecha_pago']); ?></small>
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="card-footer text-center">
                        <a href="/Facturas/pagos/historial.php" class="btn btn-sm btn-outline-primary">
                            Ver Historial Completo
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted py-3">No hay pagos registrados</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bolt mr-1"></i> Accesos Rápidos</h3>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/Facturas/clientes/crear.php" class="btn btn-outline-primary btn-block">
                        <i class="fas fa-user-plus"></i> Nuevo Cliente
                    </a>
                    <a href="/Facturas/proyectos/crear.php" class="btn btn-outline-primary btn-block">
                        <i class="fas fa-folder-plus"></i> Nuevo Proyecto
                    </a>
                    <a href="/Facturas/pagos/registrar.php" class="btn btn-outline-success btn-block">
                        <i class="fas fa-cash-register"></i> Registrar Pago
                    </a>
                    <a href="/Facturas/configuracion/tasa_cambio.php" class="btn btn-outline-warning btn-block">
                        <i class="fas fa-exchange-alt"></i> Actualizar Tasas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

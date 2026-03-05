<?php
/**
 * Portal del Cliente - Vista de Pagos
 * Los clientes acceden mediante un token único
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die('Acceso no autorizado');
}

// Obtener información del cliente por token
$stmt = $pdo->prepare("SELECT * FROM clientes WHERE MD5(CONCAT(id, email)) = ? AND activo = 1");
$stmt->execute([$token]);
$cliente = $stmt->fetch();

if (!$cliente) {
    die('Token inválido o cliente no encontrado');
}

// Obtener proyectos del cliente
$stmt = $pdo->prepare("
    SELECT * FROM vista_proyectos_resumen 
    WHERE cliente = ? 
    ORDER BY fecha_creacion DESC
");
$stmt->execute([$cliente['nombre']]);
$proyectos = $stmt->fetchAll();

// Obtener todos los pagos del cliente
$stmt = $pdo->prepare("
    SELECT p.*, pr.nombre as proyecto_nombre, pr.moneda_base
    FROM pagos p
    INNER JOIN proyectos pr ON p.proyecto_id = pr.id
    WHERE pr.cliente_id = ?
    ORDER BY p.fecha_pago DESC
");
$stmt->execute([$cliente['id']]);
$pagos = $stmt->fetchAll();

$titulo = 'Portal del Cliente';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal del Cliente - <?php echo htmlspecialchars($cliente['nombre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Facturas/assets/css/custom.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-receipt-cutoff"></i> Portal del Cliente
            </a>
            <span class="navbar-text text-white">
                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($cliente['nombre']); ?>
            </span>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Bienvenida -->
        <div class="row mb-4">
            <div class="col">
                <h2>Bienvenido, <?php echo htmlspecialchars($cliente['nombre']); ?></h2>
                <p class="text-muted">Aquí puedes ver el estado de tus proyectos y pagos</p>
            </div>
        </div>

        <!-- Proyectos -->
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-3"><i class="bi bi-folder"></i> Mis Proyectos</h4>
            </div>
            
            <?php foreach ($proyectos as $proyecto): ?>
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title mb-0"><?php echo htmlspecialchars($proyecto['proyecto']); ?></h5>
                                <span class="moneda-badge moneda-<?php echo strtolower($proyecto['moneda_base']); ?>">
                                    <?php echo $proyecto['moneda_base']; ?>
                                </span>
                            </div>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <small>Progreso de Pago</small>
                                    <small><strong><?php echo $proyecto['porcentaje_pagado']; ?>%</strong></small>
                                </div>
                                <div class="progress progress-custom">
                                    <div class="progress-bar <?php echo 'bg-' . obtenerClaseProgreso($proyecto['porcentaje_pagado']); ?>" 
                                         style="width: <?php echo $proyecto['porcentaje_pagado']; ?>%">
                                        <?php echo $proyecto['porcentaje_pagado']; ?>%
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row text-center mb-3">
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
                            
                            <div class="d-grid">
                                <a href="registrar_pago.php?token=<?php echo $token; ?>&proyecto=<?php echo $proyecto['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="bi bi-cash-coin"></i> Registrar Pago
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (count($proyectos) === 0): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No tienes proyectos activos en este momento.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Historial de Pagos -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-clock-history"></i> Historial de Pagos
                    </div>
                    <div class="card-body">
                        <?php if (count($pagos) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Proyecto</th>
                                            <th>Divisa</th>
                                            <th>Monto Pagado</th>
                                            <th>Equivalente</th>
                                            <th>Referencia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pagos as $pago): ?>
                                            <tr>
                                                <td><?php echo formatearFecha($pago['fecha_pago']); ?></td>
                                                <td><?php echo htmlspecialchars($pago['proyecto_nombre']); ?></td>
                                                <td>
                                                    <span class="moneda-badge moneda-<?php echo strtolower($pago['tipo_divisa']); ?>">
                                                        <?php echo $pago['tipo_divisa']; ?>
                                                    </span>
                                                </td>
                                                <td><strong><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></strong></td>
                                                <td><?php echo formatearMoneda($pago['monto_convertido'], $pago['moneda_base']); ?></td>
                                                <td><?php echo htmlspecialchars($pago['referencia'] ?? '-'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <br>No hay pagos registrados aún
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-light text-center text-muted py-3 mt-5">
        <div class="container">
            <p class="mb-0">
                &copy; <?php echo date('Y'); ?> Sistema de Facturación
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

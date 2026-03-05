<?php
$titulo = 'Historial de Pagos';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener historial de pagos
$stmt = $pdo->query("SELECT * FROM vista_pagos_detalle");
$pagos = $stmt->fetchAll();

$mensaje = $_GET['mensaje'] ?? '';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fas fa-check"></i> <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-money-bill-wave"></i> Historial de Pagos</h1>
    </div>
    <div class="col-auto">
        <a href="registrar.php" class="btn btn-success">
            <i class="fas fa-plus-circle"></i> Registrar Pago
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Todos los Pagos</h3>
                <div class="card-tools">
                    <span class="badge badge-success"><?php echo count($pagos); ?> pagos</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Proyecto</th>
                            <th>Divisa Pago</th>
                            <th>Monto Original</th>
                            <th>Monto Convertido</th>
                            <th>Tasa</th>
                            <th>Referencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pagos) > 0): ?>
                            <?php foreach ($pagos as $pago): ?>
                                <tr>
                                    <td><?php echo $pago['id']; ?></td>
                                    <td><?php echo formatearFecha($pago['fecha_pago']); ?></td>
                                    <td><?php echo htmlspecialchars($pago['cliente']); ?></td>
                                    <td><?php echo htmlspecialchars($pago['proyecto']); ?></td>
                                    <td>
                                        <span class="moneda-badge moneda-<?php echo strtolower($pago['tipo_divisa']); ?>">
                                            <?php echo $pago['tipo_divisa']; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo formatearMoneda($pago['monto_original'], $pago['tipo_divisa']); ?></strong></td>
                                    <td><?php echo formatearMoneda($pago['monto_convertido'], $pago['moneda_base']); ?></td>
                                    <td>
                                        <small class="text-muted">
                                            <?php echo $pago['par_divisas_usado']; ?>: 
                                            <?php echo number_format($pago['tasa_utilizada'], 2); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($pago['referencia'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x"></i>
                                    <p class="mt-2">No hay pagos registrados</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

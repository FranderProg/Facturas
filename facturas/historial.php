<?php
$titulo = 'Historial de Facturas';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener todos los pagos (que funcionan como facturas)
$stmt = $pdo->query("
    SELECT 
        p.*,
        c.nombre as cliente_nombre,
        c.email as cliente_email,
        pr.nombre as proyecto_nombre,
        pr.moneda_base
    FROM pagos p
    INNER JOIN proyectos pr ON p.proyecto_id = pr.id
    INNER JOIN clientes c ON pr.cliente_id = c.id
    ORDER BY p.fecha_pago DESC
");
$pagos = $stmt->fetchAll();

$mensaje = $_GET['mensaje'] ?? '';
$error = $_GET['error'] ?? '';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fas fa-check"></i> <?php echo htmlspecialchars($mensaje); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fas fa-ban"></i> <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-file-invoice"></i> Historial de Facturas</h1>
        <p class="text-muted">Registro de todos los pagos realizados</p>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Todas las Facturas</h3>
                <div class="card-tools">
                    <span class="badge badge-primary"><?php echo count($pagos); ?> facturas</span>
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
                            <th>Divisa</th>
                            <th>Monto Original</th>
                            <th>Monto Convertido</th>
                            <th>Tasa</th>
                            <th>Referencia</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($pagos) > 0): ?>
                            <?php foreach ($pagos as $pago): ?>
                                <tr>
                                    <td><strong>#<?php echo $pago['id']; ?></strong></td>
                                    <td><?php echo formatearFecha($pago['fecha_pago']); ?></td>
                                    <td><?php echo htmlspecialchars($pago['cliente_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($pago['proyecto_nombre']); ?></td>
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
                                    <td>
                                        <div class="btn-group">
                                            <a href="ver.php?id=<?php echo $pago['id']; ?>" 
                                               class="btn btn-sm btn-primary" 
                                               title="Ver Detalle">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="enviar.php?id=<?php echo $pago['id']; ?>" 
                                               class="btn btn-sm btn-success" 
                                               title="Enviar por Correo"
                                               onclick="return confirm('¿Enviar factura a <?php echo htmlspecialchars($pago['cliente_email']); ?>?')">
                                                <i class="fas fa-envelope"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x"></i>
                                    <p class="mt-2">No hay facturas registradas</p>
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

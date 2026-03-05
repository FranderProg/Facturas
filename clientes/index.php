<?php
$titulo = 'Clientes';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener lista de clientes
$stmt = $pdo->query("
    SELECT c.*, 
           COUNT(DISTINCT p.id) as total_proyectos,
           COALESCE(SUM(p.precio_total), 0) as total_facturado
    FROM clientes c
    LEFT JOIN proyectos p ON c.id = p.cliente_id AND p.activo = 1
    WHERE c.activo = 1
    GROUP BY c.id
    ORDER BY c.fecha_registro DESC
");
$clientes = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-users"></i> Gestión de Clientes</h1>
    </div>
    <div class="col-auto">
        <a href="crear.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Nuevo Cliente
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Lista de Clientes</h3>
                <div class="card-tools">
                    <span class="badge badge-primary"><?php echo count($clientes); ?> clientes</span>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Empresa</th>
                            <th>Proyectos</th>
                            <th>Total Facturado</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($clientes) > 0): ?>
                            <?php foreach ($clientes as $cliente): ?>
                                <tr>
                                    <td><?php echo $cliente['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['telefono'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['empresa'] ?? '-'); ?></td>
                                    <td><span class="badge badge-info"><?php echo $cliente['total_proyectos']; ?></span></td>
                                    <td><?php echo formatearMoneda($cliente['total_facturado'], 'EUR'); ?></td>
                                    <td><?php echo formatearFecha($cliente['fecha_registro']); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="portal_link.php?id=<?php echo $cliente['id']; ?>" 
                                               class="btn btn-sm btn-success" 
                                               title="Portal del Cliente">
                                                <i class="fas fa-link"></i>
                                            </a>
                                            <a href="editar.php?id=<?php echo $cliente['id']; ?>" 
                                               class="btn btn-sm btn-warning" 
                                               title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="eliminar.php?id=<?php echo $cliente['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('¿Eliminar este cliente?')"
                                               title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-3x"></i>
                                    <p class="mt-2">No hay clientes registrados</p>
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

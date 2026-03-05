<?php
$titulo = 'Nuevo Proyecto';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener clientes activos
$stmt = $pdo->query("SELECT id, nombre, empresa FROM clientes WHERE activo = 1 ORDER BY nombre");
$clientes = $stmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente_id = $_POST['cliente_id'] ?? '';
    $nombre = limpiarEntrada($_POST['nombre'] ?? '');
    $descripcion = limpiarEntrada($_POST['descripcion'] ?? '');
    $moneda_base = $_POST['moneda_base'] ?? 'EUR';
    $precio_total = $_POST['precio_total'] ?? 0;
    $fecha_inicio = $_POST['fecha_inicio'] ?? date('Y-m-d');
    
    if (empty($cliente_id) || empty($nombre) || empty($precio_total)) {
        $error = 'Cliente, nombre y precio son obligatorios';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO proyectos (cliente_id, nombre, descripcion, moneda_base, precio_total, fecha_inicio)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$cliente_id, $nombre, $descripcion, $moneda_base, $precio_total, $fecha_inicio]);
            
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Error al crear proyecto: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-folder-plus"></i> Nuevo Proyecto</h2>
    </div>
    <div class="col-auto">
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<?php if ($error): ?>
    <?php echo mostrarAlerta($error, 'danger'); ?>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle"></i> Información del Proyecto
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="cliente_id" class="form-label">Cliente *</label>
                        <select class="form-select" id="cliente_id" name="cliente_id" required>
                            <option value="">Seleccionar cliente...</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>">
                                    <?php echo htmlspecialchars($cliente['nombre']); ?>
                                    <?php if ($cliente['empresa']): ?>
                                        - <?php echo htmlspecialchars($cliente['empresa']); ?>
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre del Proyecto *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Moneda Base del Proyecto *</label>
                        <div class="divisa-selector">
                            <div class="divisa-option">
                                <input type="radio" id="moneda_eur" name="moneda_base" value="EUR" checked>
                                <label for="moneda_eur">
                                    <span class="divisa-icon">€</span>
                                    <strong>Euro (EUR)</strong>
                                    <small class="d-block text-muted">Moneda principal</small>
                                </label>
                            </div>
                            <div class="divisa-option">
                                <input type="radio" id="moneda_usd" name="moneda_base" value="USD">
                                <label for="moneda_usd">
                                    <span class="divisa-icon">$</span>
                                    <strong>Dólar (USD)</strong>
                                    <small class="d-block text-muted">Moneda alternativa</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="precio_total" class="form-label">Precio Total *</label>
                            <input type="number" class="form-control" id="precio_total" name="precio_total" 
                                   step="0.01" min="0" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="fecha_inicio" class="form-label">Fecha de Inicio</label>
                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Guardar Proyecto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-lightbulb"></i> Ayuda
            </div>
            <div class="card-body">
                <p><strong>Moneda Base:</strong></p>
                <ul>
                    <li><strong>EUR:</strong> Todos los pagos se convertirán a Euros</li>
                    <li><strong>USD:</strong> Todos los pagos se convertirán a Dólares</li>
                </ul>
                <p class="mb-0"><small class="text-muted">Los clientes pueden pagar en VES, USD o USDT independientemente de la moneda base seleccionada.</small></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

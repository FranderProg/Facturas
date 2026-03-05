<?php
$titulo = 'Registrar Pago';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

// Obtener proyectos activos
$stmt = $pdo->query("
    SELECT p.id, p.nombre, p.moneda_base, p.precio_total, p.monto_pagado,
           c.nombre as cliente_nombre
    FROM proyectos p
    INNER JOIN clientes c ON p.cliente_id = c.id
    WHERE p.activo = 1 AND p.estado != 'completado'
    ORDER BY p.fecha_creacion DESC
");
$proyectos = $stmt->fetchAll();

$error = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proyecto_id = $_POST['proyecto_id'] ?? '';
    $tipo_divisa = $_POST['tipo_divisa'] ?? '';
    $monto_original = $_POST['monto_original'] ?? 0;
    $referencia = limpiarEntrada($_POST['referencia'] ?? '');
    $hash_transaccion = limpiarEntrada($_POST['hash_transaccion'] ?? '');
    $fecha_pago = $_POST['fecha_pago'] ?? date('Y-m-d');
    $notas = limpiarEntrada($_POST['notas'] ?? '');
    
    if (empty($proyecto_id) || empty($tipo_divisa) || empty($monto_original)) {
        $error = 'Proyecto, divisa y monto son obligatorios';
    } elseif ($tipo_divisa === 'USDT' && empty($hash_transaccion)) {
        $error = 'El hash de transacción es obligatorio para pagos en USDT';
    } elseif ($tipo_divisa === 'USDT' && !validarHashUSDT($hash_transaccion)) {
        $error = 'El hash de transacción no tiene un formato válido';
    } else {
        try {
            // Obtener información del proyecto
            $stmt = $pdo->prepare("SELECT moneda_base FROM proyectos WHERE id = ?");
            $stmt->execute([$proyecto_id]);
            $proyecto = $stmt->fetch();
            
            if (!$proyecto) {
                $error = 'Proyecto no encontrado';
            } else {
                // Convertir a moneda base
                $conversion = convertirAMonedaBase($pdo, $monto_original, $tipo_divisa, $proyecto['moneda_base']);
                
                if ($conversion['monto_convertido'] == 0) {
                    $error = 'No se pudo realizar la conversión. Verifica las tasas de cambio.';
                } else {
                    // Insertar pago
                    $stmt = $pdo->prepare("
                        INSERT INTO pagos (
                            proyecto_id, tipo_divisa, monto_original, monto_convertido,
                            tasa_utilizada, par_divisas_usado, referencia, hash_transaccion,
                            fecha_pago, notas
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $proyecto_id,
                        $tipo_divisa,
                        $monto_original,
                        $conversion['monto_convertido'],
                        $conversion['tasa_utilizada'],
                        $conversion['par_divisas'],
                        $referencia,
                        $hash_transaccion,
                        $fecha_pago,
                        $notas
                    ]);
                    
                    header('Location: historial.php?mensaje=Pago registrado exitosamente');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error = 'Error al registrar pago: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-cash-coin"></i> Registrar Pago</h2>
    </div>
    <div class="col-auto">
        <a href="historial.php" class="btn btn-secondary">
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
                <i class="bi bi-wallet2"></i> Información del Pago
            </div>
            <div class="card-body">
                <form method="POST" action="" id="form_pago">
                    <div class="mb-3">
                        <label for="proyecto_id" class="form-label">Proyecto *</label>
                        <select class="form-select" id="proyecto_id" name="proyecto_id" required>
                            <option value="">Seleccionar proyecto...</option>
                            <?php foreach ($proyectos as $proyecto): ?>
                                <option value="<?php echo $proyecto['id']; ?>" 
                                        data-moneda="<?php echo $proyecto['moneda_base']; ?>">
                                    <?php echo htmlspecialchars($proyecto['nombre']); ?> 
                                    (<?php echo htmlspecialchars($proyecto['cliente_nombre']); ?>) - 
                                    <?php echo $proyecto['moneda_base']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" id="moneda_base" value="">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Divisa de Pago *</label>
                        <div class="divisa-selector">
                            <div class="divisa-option">
                                <input type="radio" id="divisa_ves" name="tipo_divisa" value="VES" required>
                                <label for="divisa_ves">
                                    <span class="divisa-icon">Bs.</span>
                                    <strong>Bolívares (VES)</strong>
                                </label>
                            </div>
                            <div class="divisa-option">
                                <input type="radio" id="divisa_usd" name="tipo_divisa" value="USD">
                                <label for="divisa_usd">
                                    <span class="divisa-icon">$</span>
                                    <strong>Dólares (USD)</strong>
                                </label>
                            </div>
                            <div class="divisa-option">
                                <input type="radio" id="divisa_usdt" name="tipo_divisa" value="USDT">
                                <label for="divisa_usdt">
                                    <span class="divisa-icon">₮</span>
                                    <strong>USDT</strong>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div id="tasa_display" class="mb-3"></div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="monto_original" class="form-label">Monto *</label>
                            <input type="number" class="form-control" id="monto_original" name="monto_original" 
                                   step="0.01" min="0" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="fecha_pago" class="form-label">Fecha de Pago</label>
                            <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div id="resultado_conversion"></div>
                    
                    <div class="mb-3">
                        <label for="referencia" class="form-label">Referencia/Comprobante</label>
                        <input type="text" class="form-control" id="referencia" name="referencia">
                    </div>
                    
                    <div class="mb-3" id="hash_field" style="display: none;">
                        <label for="hash_transaccion" class="form-label">Hash de Transacción USDT *</label>
                        <input type="text" class="form-control" id="hash_transaccion" name="hash_transaccion" 
                               placeholder="0x..." maxlength="66">
                        <small class="text-muted">Debe ser un hash de 64 caracteres hexadecimales</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notas" class="form-label">Notas</label>
                        <textarea class="form-control" id="notas" name="notas" rows="2"></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="historial.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Registrar Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle"></i> Información
            </div>
            <div class="card-body">
                <p><strong>Divisas Aceptadas:</strong></p>
                <ul>
                    <li><strong>VES:</strong> Bolívares Venezolanos</li>
                    <li><strong>USD:</strong> Dólares en efectivo</li>
                    <li><strong>USDT:</strong> Tether (criptomoneda)</li>
                </ul>
                <p class="mb-0"><small class="text-muted">El sistema convertirá automáticamente el pago a la moneda base del proyecto.</small></p>
            </div>
        </div>
    </div>
</div>

<script>
// Actualizar moneda base al seleccionar proyecto
document.getElementById('proyecto_id').addEventListener('change', function() {
    const monedaBase = this.options[this.selectedIndex].dataset.moneda;
    document.getElementById('moneda_base').value = monedaBase;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

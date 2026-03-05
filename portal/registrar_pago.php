<?php
/**
 * Portal del Cliente - Registrar Pago
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? '';
$proyecto_id = $_GET['proyecto'] ?? 0;

if (empty($token)) {
    die('Acceso no autorizado');
}

// Obtener información del cliente
$stmt = $pdo->prepare("SELECT * FROM clientes WHERE MD5(CONCAT(id, email)) = ? AND activo = 1");
$stmt->execute([$token]);
$cliente = $stmt->fetch();

if (!$cliente) {
    die('Token inválido');
}

// Obtener información del proyecto
$stmt = $pdo->prepare("
    SELECT p.*, c.nombre as cliente_nombre
    FROM proyectos p
    INNER JOIN clientes c ON p.cliente_id = c.id
    WHERE p.id = ? AND p.cliente_id = ? AND p.activo = 1
");
$stmt->execute([$proyecto_id, $cliente['id']]);
$proyecto = $stmt->fetch();

if (!$proyecto) {
    header('Location: index.php?token=' . $token);
    exit;
}

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_divisa = $_POST['tipo_divisa'] ?? '';
    $monto_original = $_POST['monto_original'] ?? 0;
    $referencia = limpiarEntrada($_POST['referencia'] ?? '');
    $hash_transaccion = limpiarEntrada($_POST['hash_transaccion'] ?? '');
    $fecha_pago = $_POST['fecha_pago'] ?? date('Y-m-d');
    
    if (empty($tipo_divisa) || empty($monto_original)) {
        $error = 'Divisa y monto son obligatorios';
    } elseif ($tipo_divisa === 'USDT' && empty($hash_transaccion)) {
        $error = 'El hash de transacción es obligatorio para pagos en USDT';
    } else {
        try {
            // Convertir a moneda base
            $conversion = convertirAMonedaBase($pdo, $monto_original, $tipo_divisa, $proyecto['moneda_base']);
            
            if ($conversion['monto_convertido'] == 0) {
                $error = 'No se pudo realizar la conversión. Por favor contacta al administrador.';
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
                    'Pago registrado por el cliente'
                ]);
                
                $mensaje = 'Pago registrado exitosamente';
                
                // Redirigir después de 2 segundos
                header("refresh:2;url=index.php?token=$token");
            }
        } catch (PDOException $e) {
            $error = 'Error al registrar pago. Por favor intenta nuevamente.';
        }
    }
}

$titulo = 'Registrar Pago';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pago - <?php echo htmlspecialchars($proyecto['nombre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Facturas/assets/css/custom.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php?token=<?php echo $token; ?>">
                <i class="bi bi-receipt-cutoff"></i> Portal del Cliente
            </a>
            <span class="navbar-text text-white">
                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($cliente['nombre']); ?>
            </span>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h2><i class="bi bi-cash-coin"></i> Registrar Pago</h2>
                <p class="text-muted">Proyecto: <strong><?php echo htmlspecialchars($proyecto['nombre']); ?></strong></p>
            </div>
            <div class="col-auto">
                <a href="index.php?token=<?php echo $token; ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-wallet2"></i> Información del Pago
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" id="form_pago">
                            <input type="hidden" id="moneda_base" value="<?php echo $proyecto['moneda_base']; ?>">
                            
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
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-save"></i> Registrar Pago
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-info-circle"></i> Información del Proyecto
                    </div>
                    <div class="card-body">
                        <p><strong>Moneda Base:</strong> <?php echo $proyecto['moneda_base']; ?></p>
                        <p><strong>Precio Total:</strong><br>
                           <?php echo formatearMoneda($proyecto['precio_total'], $proyecto['moneda_base']); ?></p>
                        <p><strong>Pagado:</strong><br>
                           <span class="text-success"><?php echo formatearMoneda($proyecto['monto_pagado'], $proyecto['moneda_base']); ?></span></p>
                        <p><strong>Pendiente:</strong><br>
                           <span class="text-danger"><?php echo formatearMoneda($proyecto['precio_total'] - $proyecto['monto_pagado'], $proyecto['moneda_base']); ?></span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/Facturas/assets/js/main.js"></script>
</body>
</html>

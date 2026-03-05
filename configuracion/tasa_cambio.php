<?php
$titulo = 'Gestión de Tasas de Cambio';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

$mensaje = '';
$error = '';

// Procesar actualización de tasas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $par_divisas = $_POST['par_divisas'] ?? '';
    $tasa = $_POST['tasa'] ?? 0;
    $fuente = $_POST['fuente'] ?? 'manual';
    
    if (empty($par_divisas) || empty($tasa)) {
        $error = 'Par de divisas y tasa son obligatorios';
    } else {
        try {
            // Primero desactivar tasas anteriores del mismo par
            $stmt = $pdo->prepare("UPDATE tasas_cambio SET activa = 0 WHERE par_divisas = ? AND activa = 1");
            $stmt->execute([$par_divisas]);
            
            // Luego insertar la nueva tasa
            $stmt = $pdo->prepare("
                INSERT INTO tasas_cambio (par_divisas, tasa, usuario_id, fuente, activa)
                VALUES (?, ?, ?, ?, 1)
            ");
            $stmt->execute([$par_divisas, $tasa, $_SESSION['usuario_id'], $fuente]);
            
            $mensaje = 'Tasa actualizada correctamente';
        } catch (PDOException $e) {
            $error = 'Error al actualizar tasa: ' . $e->getMessage();
        }
    }
}

// Obtener tasas actuales
$tasas_actuales = [];
$pares = ['EUR/VES', 'USD/VES', 'USDT/VES', 'EUR/USD', 'USDT/USD'];
foreach ($pares as $par) {
    $tasas_actuales[$par] = obtenerTasaActual($pdo, $par);
}

// Obtener historial de tasas
$stmt = $pdo->query("
    SELECT * FROM tasas_cambio 
    ORDER BY fecha_actualizacion DESC 
    LIMIT 20
");
$historial = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<?php if ($mensaje): ?>
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fas fa-check"></i> <?php echo $mensaje; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fas fa-ban"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-exchange-alt"></i> Gestión de Tasas de Cambio</h1>
        <p class="text-muted">Administra las tasas de conversión entre divisas</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-success" onclick="actualizarTasasAutomaticas()">
            <i class="fas fa-sync-alt"></i> Actualizar Automáticamente
        </button>
    </div>
</div>

<!-- Tasas Actuales -->
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3 id="tasa-eur-ves"><?php echo $tasas_actuales['EUR/VES'] ? number_format($tasas_actuales['EUR/VES']['tasa'], 2) : 'N/A'; ?></h3>
                <p>EUR / VES</p>
            </div>
            <div class="icon">
                <i class="fas fa-euro-sign"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3 id="tasa-usd-ves"><?php echo $tasas_actuales['USD/VES'] ? number_format($tasas_actuales['USD/VES']['tasa'], 2) : 'N/A'; ?></h3>
                <p>USD / VES</p>
            </div>
            <div class="icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-2 col-6">
        <div class="small-box bg-purple">
            <div class="inner">
                <h3 id="tasa-usdt-ves"><?php echo $tasas_actuales['USDT/VES'] ? number_format($tasas_actuales['USDT/VES']['tasa'], 2) : 'N/A'; ?></h3>
                <p>USDT / VES</p>
            </div>
            <div class="icon">
                <i class="fas fa-coins"></i>
            </div>
        </div>
    </div>

    <div class="col-lg-2 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3 id="tasa-eur-usd"><?php echo $tasas_actuales['EUR/USD'] ? number_format($tasas_actuales['EUR/USD']['tasa'], 4) : 'N/A'; ?></h3>
                <p>EUR / USD</p>
            </div>
            <div class="icon">
                <i class="fas fa-exchange-alt"></i>
            </div>
        </div>
    </div>


</div>

<div class="row">
    <!-- Formulario de Actualización -->
    <div class="col-md-5">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Actualizar Tasa Manualmente</h3>
            </div>
            <form method="POST" action="" id="form-tasa-manual">
                <div class="card-body">
                    <div class="form-group">
                        <label for="par_divisas">Par de Divisas *</label>
                        <select class="form-control" id="par_divisas" name="par_divisas" required onchange="actualizarTasaDesdeAPI()">
                            <option value="">Seleccionar...</option>
                            <option value="EUR/VES">EUR / VES (Euro → Bolívares)</option>
                            <option value="USD/VES">USD / VES (Dólar → Bolívares)</option>
                            <option value="USDT/VES">USDT / VES (Tether → Bolívares)</option>
                            <option value="EUR/USD">EUR / USD (Euro → Dólar)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="tasa">Tasa de Cambio *</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="tasa" name="tasa" 
                                   step="0.000001" min="0" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-info" onclick="obtenerTasaAPI()" title="Obtener desde API">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <small class="form-text text-muted">Ejemplo: 1 EUR = 50.00 VES → Ingresa 50.00</small>
                        <small class="form-text text-info" id="tasa-info" style="display:none;">
                            <i class="fas fa-info-circle"></i> Tasa obtenida desde API
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="fuente">Fuente</label>
                        <select class="form-control" id="fuente" name="fuente" onchange="cambiarFuente()">
                            <option value="manual">Manual</option>
                            <option value="api">API Automática</option>
                        </select>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Tasa
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Historial de Tasas -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Historial de Actualizaciones</h3>
            </div>
            <div class="card-body table-responsive p-0" style="max-height: 500px;">
                <table class="table table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th>Par</th>
                            <th>Tasa</th>
                            <th>Fuente</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-historial">
                        <?php foreach ($historial as $registro): ?>
                            <tr>
                                <td><strong><?php echo $registro['par_divisas']; ?></strong></td>
                                <td><?php echo number_format($registro['tasa'], 6); ?></td>
                                <td><?php echo ucfirst($registro['fuente']); ?></td>
                                <td><?php echo formatearFecha($registro['fecha_actualizacion'], 'd/m/Y H:i'); ?></td>
                                <td>
                                    <?php if ($registro['activa']): ?>
                                        <span class="badge badge-success">Vigente</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Histórica</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
let tasasCache = null;

// Cambiar comportamiento según la fuente seleccionada
function cambiarFuente() {
    const fuente = document.getElementById('fuente').value;
    const parDivisas = document.getElementById('par_divisas').value;
    
    if (fuente === 'api' && parDivisas) {
        obtenerTasaAPI();
    }
}

// Actualizar tasa cuando cambia el par de divisas (si fuente es API)
function actualizarTasaDesdeAPI() {
    const fuente = document.getElementById('fuente').value;
    if (fuente === 'api') {
        obtenerTasaAPI();
    }
}

// Obtener tasa desde la API
function obtenerTasaAPI() {
    const parDivisas = document.getElementById('par_divisas').value;
    
    if (!parDivisas) {
        Swal.fire({
            icon: 'warning',
            title: 'Selecciona un par',
            text: 'Primero selecciona un par de divisas'
        });
        return;
    }
    
    // Mostrar loading en el input
    const tasaInput = document.getElementById('tasa');
    tasaInput.value = '';
    tasaInput.placeholder = 'Obteniendo...';
    tasaInput.disabled = true;
    
    // Si ya tenemos las tasas en cache, usarlas
    if (tasasCache && tasasCache[parDivisas]) {
        tasaInput.value = tasasCache[parDivisas];
        tasaInput.placeholder = '';
        tasaInput.disabled = false;
        document.getElementById('tasa-info').style.display = 'block';
        document.getElementById('fuente').value = 'api';
        return;
    }
    
    // Obtener tasas desde la API
    fetch('/Facturas/api/obtener_tasas_automaticas.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.tasas) {
                tasasCache = data.tasas;
                
                if (data.tasas[parDivisas]) {
                    tasaInput.value = data.tasas[parDivisas];
                    document.getElementById('tasa-info').style.display = 'block';
                    document.getElementById('fuente').value = 'api';
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Tasa no disponible',
                        text: `No se pudo obtener la tasa para ${parDivisas}`
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.error || 'No se pudieron obtener las tasas'
                });
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al conectar con la API: ' + error.message
            });
        })
        .finally(() => {
            tasaInput.placeholder = '';
            tasaInput.disabled = false;
        });
}

function actualizarTasasAutomaticas() {
    Swal.fire({
        title: 'Actualizando tasas...',
        html: 'Obteniendo datos de ExchangeRate-API',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    fetch('/Facturas/api/obtener_tasas_automaticas.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const tasas = data.tasas;
                const promises = [];
                
                // Actualizar cada tasa manualmente
                for (const [par, tasa] of Object.entries(tasas)) {
                    console.log(`Guardando ${par}: ${tasa}`); // Debug
                    
                    const formData = new FormData();
                    formData.append('par_divisas', par);
                    formData.append('tasa', tasa);
                    formData.append('fuente', 'api');
                    
                    promises.push(
                        fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        })
                    );
                }
                
                Promise.all(promises).then(() => {
                    console.log('Todas las tasas guardadas:', tasas); // Debug
                    Swal.fire({
                        icon: 'success',
                        title: '¡Tasas Actualizadas!',
                        html: `
                            <div class="text-left">
                                <strong>Tasas obtenidas:</strong><br>
                                <table class="table table-sm mt-2">
                                    <tr><td>EUR/VES:</td><td><strong>${tasas['EUR/VES'] ? tasas['EUR/VES'].toFixed(2) : 'N/A'} Bs</strong></td></tr>
                                    <tr><td>USD/VES:</td><td><strong>${tasas['USD/VES'] ? tasas['USD/VES'].toFixed(2) : 'N/A'} Bs</strong></td></tr>
                                    <tr><td>USDT/VES:</td><td><strong>${tasas['USDT/VES'] ? tasas['USDT/VES'].toFixed(2) : 'N/A'} Bs</strong></td></tr>
                                    <tr><td>EUR/USD:</td><td><strong>${tasas['EUR/USD'] ? tasas['EUR/USD'].toFixed(4) : 'N/A'}</strong></td></tr>
                                    <tr><td>USDT/USD:</td><td><strong>${tasas['USDT/USD'] ? tasas['USDT/USD'].toFixed(4) : 'N/A'}</strong></td></tr>
                                </table>
                                <small class="text-muted">Total: ${Object.keys(tasas).length} tasas guardadas</small>
                                <small class="text-info d-block mt-1"><i class="fas fa-info-circle"></i> USDT/VES desde Binance P2P</small>
                            </div>
                        `,
                        showConfirmButton: true
                    }).then(() => {
                        location.reload();
                    });
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.error || 'No se pudieron obtener las tasas'
                });
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al conectar con la API: ' + error.message
            });
        });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
$titulo = 'Generar Link de Portal';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

$cliente_id = $_GET['id'] ?? 0;

if (empty($cliente_id)) {
    header('Location: index.php');
    exit;
}

// Obtener datos del cliente
$stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ? AND activo = 1");
$stmt->execute([$cliente_id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    header('Location: index.php');
    exit;
}

// Generar token
$token = md5($cliente['id'] . $cliente['email']);
$portal_url = 'http://' . $_SERVER['HTTP_HOST'] . '/Facturas/portal/index.php?token=' . $token;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/content_start.php';
?>

<div class="row mb-3">
    <div class="col">
        <h1 class="m-0"><i class="fas fa-link"></i> Link del Portal del Cliente</h1>
    </div>
    <div class="col-auto">
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user"></i> Cliente: <?php echo htmlspecialchars($cliente['nombre']); ?></h3>
            </div>
            <div class="card-body">
                <div class="callout callout-info">
                    <h5><i class="fas fa-info-circle"></i> Comparte este link con tu cliente</h5>
                    <p>El cliente podrá ver sus proyectos, pagos y registrar nuevos pagos.</p>
                </div>
                
                <div class="form-group">
                    <label><strong>Link del Portal:</strong></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="portal_link" value="<?php echo $portal_url; ?>" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="button" onclick="copiarLink()">
                                <i class="fas fa-copy"></i> Copiar
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-6 mb-2">
                        <a href="<?php echo $portal_url; ?>" class="btn btn-success btn-block" target="_blank">
                            <i class="fas fa-external-link-alt"></i> Abrir Portal
                        </a>
                    </div>
                    <div class="col-md-6 mb-2">
                        <button class="btn btn-info btn-block" onclick="enviarPorCorreo()">
                            <i class="fas fa-envelope"></i> Enviar Link por Correo
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-lightbulb"></i> Información</h3>
            </div>
            <div class="card-body">
                <p><strong>¿Qué puede hacer el cliente?</strong></p>
                <ul class="pl-3">
                    <li>Ver todos sus proyectos</li>
                    <li>Ver el progreso de pago</li>
                    <li>Ver historial de pagos</li>
                    <li>Registrar nuevos pagos</li>
                </ul>
                <div class="callout callout-warning">
                    <p class="mb-0"><small><i class="fas fa-exclamation-triangle"></i> El link es único y permanente para este cliente.</small></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copiarLink() {
    const linkInput = document.getElementById('portal_link');
    linkInput.select();
    linkInput.setSelectionRange(0, 99999); // Para móviles
    
    try {
        document.execCommand('copy');
        // Mostrar notificación de éxito
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
        Toast.fire({
            icon: 'success',
            title: 'Link copiado al portapapeles'
        });
    } catch (err) {
        alert('Link copiado al portapapeles');
    }
}

function enviarPorCorreo() {
    const email = '<?php echo $cliente['email']; ?>';
    const subject = 'Acceso a tu Portal de Pagos';
    const body = `Hola <?php echo $cliente['nombre']; ?>,\n\nPuedes acceder a tu portal de pagos en el siguiente link:\n\n<?php echo $portal_url; ?>\n\nEn el portal podrás:\n- Ver tus proyectos\n- Ver el progreso de pagos\n- Registrar nuevos pagos\n\nSaludos`;
    
    window.location.href = `mailto:${email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
}
</script>

<!-- SweetAlert2 para notificaciones -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * Página pública para solicitud de nuevos proyectos
 */
require_once __DIR__ . '/config/database.php';

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar entradas
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $empresa = trim($_POST['empresa'] ?? '');
    
    $nombre_proyecto = trim($_POST['nombre_proyecto'] ?? '');
    $descripcion_proyecto = trim($_POST['descripcion_proyecto'] ?? '');
    // Moneda por defecto EUR (se puede cambiar luego en admin)
    
    if (empty($nombre) || empty($email) || empty($nombre_proyecto)) {
        $mensaje = 'Por favor complete los campos obligatorios.';
        $tipo_mensaje = 'danger';
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Verificar si el cliente ya existe
            $stmt = $pdo->prepare("SELECT id FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            $cliente = $stmt->fetch();
            
            if ($cliente) {
                $cliente_id = $cliente['id'];
                // Opcional: Actualizar datos del cliente si se desea
            } else {
                // Crear nuevo cliente
                $stmt = $pdo->prepare("INSERT INTO clientes (nombre, email, telefono, empresa) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $email, $telefono, $empresa]);
                $cliente_id = $pdo->lastInsertId();
            }
            
            // 2. Crear el proyecto (Estado: Pendiente, Precio: 0.00)
            $stmt = $pdo->prepare("
                INSERT INTO proyectos (cliente_id, nombre, descripcion, moneda_base, precio_total, estado) 
                VALUES (?, ?, ?, 'EUR', 0.00, 'pendiente')
            ");
            $stmt->execute([$cliente_id, $nombre_proyecto, $descripcion_proyecto]);
            
            $pdo->commit();
            
            $mensaje = '¡Solicitud recibida correctamente! Nos pondremos en contacto contigo pronto.';
            $tipo_mensaje = 'success';
            
            // Limpiar formulario
            $nombre = $email = $telefono = $empresa = $nombre_proyecto = $descripcion_proyecto = '';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $mensaje = 'Ocurrió un error al procesar la solicitud: ' . $e->getMessage();
            $tipo_mensaje = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitud de Proyecto | Facturación</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
<body class="hold-transition register-page">
<div class="register-box" style="width: 50% !important; min-width: 320px; max-width: 600px;">
    <div class="register-logo">
        <a href="#"><b>Solicitud de</b> Proyecto</a>
    </div>

    <div class="card">
        <div class="card-body register-card-body">
            <p class="login-box-msg">Completa el formulario para iniciar tu proyecto</p>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <!-- Icono según tipo -->
                    <i class="icon fas fa-<?php echo ($tipo_mensaje == 'success') ? 'check' : 'ban'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <form action="" method="post">
                <hr>
                <h5 class="mb-3 text-primary"><i class="fas fa-user-tie mr-2"></i> Datos del Cliente</h5>
                
                <div class="input-group mb-3">
                    <input type="text" name="nombre" class="form-control" placeholder="Nombre Completo *" required value="<?php echo htmlspecialchars($nombre ?? ''); ?>">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-user"></span>
                        </div>
                    </div>
                </div>
                
                <div class="input-group mb-3">
                    <input type="email" name="email" class="form-control" placeholder="Correo Electrónico *" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-envelope"></span>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="input-group mb-3">
                            <input type="text" name="telefono" class="form-control" placeholder="Teléfono / WhatsApp" value="<?php echo htmlspecialchars($telefono ?? ''); ?>">
                            <div class="input-group-append">
                                <div class="input-group-text">
                                    <span class="fas fa-phone"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group mb-3">
                            <input type="text" name="empresa" class="form-control" placeholder="Empresa / Negocio" value="<?php echo htmlspecialchars($empresa ?? ''); ?>">
                            <div class="input-group-append">
                                <div class="input-group-text">
                                    <span class="fas fa-building"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>
                <h5 class="mb-3 text-primary"><i class="fas fa-laptop-code mr-2"></i> Información del Proyecto</h5>

                <div class="form-group mb-3">
                    <label>Nombre o Idea del Proyecto *</label>
                    <div class="input-group">
                        <input type="text" name="nombre_proyecto" class="form-control" placeholder="Ej: Tienda Virtual de Ropa" required value="<?php echo htmlspecialchars($nombre_proyecto ?? ''); ?>">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lightbulb"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label>Descripción y Requerimientos</label>
                    <textarea name="descripcion_proyecto" class="form-control" rows="4" placeholder="Describe brevemente qué necesitas (Ej: Un sitio web con carrito de compras, blog y contacto)"><?php echo htmlspecialchars($descripcion_proyecto ?? ''); ?></textarea>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-paper-plane mr-2"></i> Enviar Solicitud
                        </button>
                    </div>
                </div>
            </form>
            
            <p class="mt-4 mb-0 text-center text-muted">
                <small>Nos pondremos en contacto contigo a la brevedad posible.</small>
            </p>
        </div>
        <!-- /.form-box -->
    </div><!-- /.card -->
</div>
<!-- /.register-box -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>

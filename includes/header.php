<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtener tasas actuales para mostrar en el navbar
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$tasaEURVES = obtenerTasaActual($pdo, 'EUR/VES');
$tasaUSDVES = obtenerTasaActual($pdo, 'USD/VES');

// Obtener página actual para marcar activa en el menú
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $titulo ?? 'Sistema de Facturación'; ?></title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- AdminLTE 3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    
    <style>
        .moneda-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.8rem;
        }
        .moneda-eur { background: #e3f2fd; color: #1976d2; }
        .moneda-usd { background: #e8f5e9; color: #388e3c; }
        .moneda-ves { background: #fff3e0; color: #f57c00; }
        .moneda-usdt { background: #f3e5f5; color: #7b1fa2; }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="/Facturas/index.php" class="nav-link">Inicio</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Tasas -->
            <li class="nav-item">
                <span class="nav-link">
                    <i class="fas fa-euro-sign text-primary"></i> 
                    <?php echo $tasaEURVES ? number_format($tasaEURVES['tasa'], 2) : 'N/A'; ?> Bs
                </span>
            </li>
            <li class="nav-item">
                <span class="nav-link">
                    <i class="fas fa-dollar-sign text-success"></i> 
                    <?php echo $tasaUSDVES ? number_format($tasaUSDVES['tasa'], 2) : 'N/A'; ?> Bs
                </span>
            </li>
            
            <!-- User Dropdown -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-user"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-item dropdown-header"><?php echo $_SESSION['usuario_nombre'] ?? 'Usuario'; ?></span>
                    <div class="dropdown-divider"></div>
                    <a href="/Facturas/auth/logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="/Facturas/index.php" class="brand-link">
            <i class="fas fa-receipt brand-image ml-3"></i>
            <span class="brand-text font-weight-light">Facturación</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    
                    <li class="nav-item">
                        <a href="/Facturas/index.php" class="nav-link <?php echo ($current_page == 'index.php' && $current_dir == 'Facturas') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="/Facturas/clientes/index.php" class="nav-link <?php echo ($current_dir == 'clientes') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Clientes</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="/Facturas/proyectos/index.php" class="nav-link <?php echo ($current_dir == 'proyectos') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-folder"></i>
                            <p>Proyectos</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="/Facturas/pagos/historial.php" class="nav-link <?php echo ($current_dir == 'pagos') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-money-bill-wave"></i>
                            <p>Pagos</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="/Facturas/facturas/historial.php" class="nav-link <?php echo ($current_dir == 'facturas') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-file-invoice"></i>
                            <p>Facturas</p>
                        </a>
                    </li>

                    <li class="nav-header">CONFIGURACIÓN</li>

                    <li class="nav-item">
                        <a href="/Facturas/configuracion/tasa_cambio.php" class="nav-link <?php echo ($current_dir == 'configuracion') ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-exchange-alt"></i>
                            <p>Tasas de Cambio</p>
                        </a>
                    </li>

                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">

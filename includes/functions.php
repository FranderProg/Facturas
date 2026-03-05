<?php
/**
 * Funciones auxiliares del sistema
 * Sistema de Facturación
 */

/**
 * Formatear moneda según el tipo
 */
function formatearMoneda($monto, $divisa = 'EUR') {
    $simbolos = [
        'EUR' => '€',
        'USD' => '$',
        'VES' => 'Bs.',
        'USDT' => 'USDT'
    ];
    
    $decimales = ($divisa === 'VES') ? 2 : 2;
    $simbolo = $simbolos[$divisa] ?? '';
    
    if ($divisa === 'VES' || $divisa === 'USDT') {
        return $simbolo . ' ' . number_format($monto, $decimales, ',', '.');
    } else {
        return $simbolo . number_format($monto, $decimales, '.', ',');
    }
}

/**
 * Obtener símbolo de divisa
 */
function obtenerSimboloDivisa($divisa) {
    $simbolos = [
        'EUR' => '€',
        'USD' => '$',
        'VES' => 'Bs.',
        'USDT' => 'USDT'
    ];
    return $simbolos[$divisa] ?? '';
}

/**
 * Calcular porcentaje de progreso
 */
function calcularProgreso($pagado, $total) {
    if ($total == 0) return 0;
    $porcentaje = ($pagado / $total) * 100;
    return min(100, round($porcentaje, 2));
}

/**
 * Obtener tasa de cambio actual
 */
function obtenerTasaActual($pdo, $parDivisas) {
    try {
        $stmt = $pdo->prepare("
            SELECT tasa, fecha_actualizacion 
            FROM tasas_cambio 
            WHERE par_divisas = ? AND activa = 1 
            LIMIT 1
        ");
        $stmt->execute([$parDivisas]);
        $resultado = $stmt->fetch();
        
        return $resultado ? $resultado : null;
    } catch (PDOException $e) {
        error_log("Error al obtener tasa: " . $e->getMessage());
        return null;
    }
}

/**
 * Convertir divisa a moneda base del proyecto
 */
function convertirAMonedaBase($pdo, $monto, $divisaPago, $monedaBase) {
    // Si son iguales, no hay conversión
    if ($divisaPago === $monedaBase) {
        return [
            'monto_convertido' => $monto,
            'tasa_utilizada' => 1.00,
            'par_divisas' => $divisaPago . '/' . $monedaBase
        ];
    }
    
    // USDT se trata como USD
    if ($divisaPago === 'USDT') {
        $divisaPago = 'USD';
    }
    
    // Intentar conversión directa
    $parDivisas = $divisaPago . '/' . $monedaBase;
    $tasa = obtenerTasaActual($pdo, $parDivisas);
    
    if ($tasa) {
        return [
            'monto_convertido' => $monto / $tasa['tasa'],
            'tasa_utilizada' => $tasa['tasa'],
            'par_divisas' => $parDivisas
        ];
    }
    
    // Intentar conversión inversa
    $parDivisasInverso = $monedaBase . '/' . $divisaPago;
    $tasa = obtenerTasaActual($pdo, $parDivisasInverso);
    
    if ($tasa) {
        $tasaInversa = 1 / $tasa['tasa'];
        return [
            'monto_convertido' => $monto / $tasaInversa,
            'tasa_utilizada' => $tasaInversa,
            'par_divisas' => $parDivisas
        ];
    }
    
    // Si no hay conversión directa, intentar a través de USD o EUR
    if ($divisaPago === 'VES' && $monedaBase === 'EUR') {
        // VES -> USD -> EUR
        $tasaVESUSD = obtenerTasaActual($pdo, 'USD/VES');
        $tasaEURUSD = obtenerTasaActual($pdo, 'EUR/USD');
        
        if ($tasaVESUSD && $tasaEURUSD) {
            $montoUSD = $monto / $tasaVESUSD['tasa'];
            $montoEUR = $montoUSD / $tasaEURUSD['tasa'];
            $tasaEquivalente = ($monto / $montoEUR);
            
            return [
                'monto_convertido' => $montoEUR,
                'tasa_utilizada' => $tasaEquivalente,
                'par_divisas' => 'VES/EUR (via USD)'
            ];
        }
    }
    
    if ($divisaPago === 'VES' && $monedaBase === 'USD') {
        // VES -> USD
        $tasaUSDVES = obtenerTasaActual($pdo, 'USD/VES');
        if ($tasaUSDVES) {
            return [
                'monto_convertido' => $monto / $tasaUSDVES['tasa'],
                'tasa_utilizada' => $tasaUSDVES['tasa'],
                'par_divisas' => 'USD/VES'
            ];
        }
    }
    
    // No se pudo convertir
    return [
        'monto_convertido' => 0,
        'tasa_utilizada' => 0,
        'par_divisas' => 'N/A'
    ];
}

/**
 * Generar código único de factura
 */
function generarCodigoFactura() {
    $fecha = date('Ymd');
    $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    return "FACT-{$fecha}-{$random}";
}

/**
 * Validar formato de hash USDT (básico)
 */
function validarHashUSDT($hash) {
    // Hash de transacción típico: 64 caracteres hexadecimales
    return preg_match('/^[a-fA-F0-9]{64}$/', $hash);
}

/**
 * Verificar si el usuario está autenticado
 */
function verificarAutenticacion() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: /Facturas/auth/login.php');
        exit;
    }
}

/**
 * Obtener clase de Bootstrap según estado del proyecto
 */
function obtenerClaseEstado($estado) {
    $clases = [
        'pendiente' => 'warning',
        'en_progreso' => 'info',
        'completado' => 'success',
        'cancelado' => 'danger'
    ];
    return $clases[$estado] ?? 'secondary';
}

/**
 * Obtener clase de color para barra de progreso
 */
function obtenerClaseProgreso($porcentaje) {
    if ($porcentaje >= 100) return 'success';
    if ($porcentaje >= 75) return 'info';
    if ($porcentaje >= 50) return 'primary';
    if ($porcentaje >= 25) return 'warning';
    return 'danger';
}

/**
 * Sanitizar entrada de usuario
 */
function limpiarEntrada($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Formatear fecha en español
 */
function formatearFecha($fecha, $formato = 'd/m/Y') {
    if (empty($fecha)) return '-';
    $timestamp = strtotime($fecha);
    return date($formato, $timestamp);
}

/**
 * Obtener nombre del mes en español
 */
function obtenerNombreMes($numeroMes) {
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    return $meses[$numeroMes] ?? '';
}

/**
 * Mostrar alerta de Bootstrap
 */
function mostrarAlerta($mensaje, $tipo = 'info') {
    return "
    <div class='alert alert-{$tipo} alert-dismissible fade show' role='alert'>
        {$mensaje}
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    ";
}

/**
 * Registrar actividad en log
 */
function registrarLog($mensaje, $tipo = 'INFO') {
    $fecha = date('Y-m-d H:i:s');
    $log = "[{$fecha}] [{$tipo}] {$mensaje}" . PHP_EOL;
    error_log($log, 3, __DIR__ . '/../logs/sistema.log');
}
?>

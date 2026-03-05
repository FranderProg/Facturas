<?php
/**
 * API: Obtener tasa de cambio actual
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$divisa = $_GET['divisa'] ?? '';
$monedaBase = $_GET['moneda_base'] ?? 'EUR';

if (empty($divisa)) {
    echo json_encode(['success' => false, 'message' => 'Divisa no especificada']);
    exit;
}

// USDT se trata como USD
$divisaConversion = ($divisa === 'USDT') ? 'USD' : $divisa;

// Si son iguales, no hay conversión
if ($divisaConversion === $monedaBase) {
    echo json_encode([
        'success' => true,
        'tasa' => 1.00,
        'par_divisas' => $divisaConversion . '/' . $monedaBase,
        'fecha_actualizacion' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Intentar obtener tasa directa
$parDivisas = $divisaConversion . '/' . $monedaBase;
$tasa = obtenerTasaActual($pdo, $parDivisas);

if ($tasa) {
    echo json_encode([
        'success' => true,
        'tasa' => floatval($tasa['tasa']),
        'par_divisas' => $parDivisas,
        'fecha_actualizacion' => $tasa['fecha_actualizacion']
    ]);
    exit;
}

// Intentar tasa inversa
$parDivisasInverso = $monedaBase . '/' . $divisaConversion;
$tasa = obtenerTasaActual($pdo, $parDivisasInverso);

if ($tasa) {
    $tasaInversa = 1 / floatval($tasa['tasa']);
    echo json_encode([
        'success' => true,
        'tasa' => $tasaInversa,
        'par_divisas' => $parDivisas,
        'fecha_actualizacion' => $tasa['fecha_actualizacion']
    ]);
    exit;
}

// No se encontró tasa
echo json_encode([
    'success' => false,
    'message' => 'No se encontró tasa de cambio para ' . $parDivisas
]);
?>

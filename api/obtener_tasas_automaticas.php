<?php
/**
 * API para obtener tasas de cambio automáticamente
 * Fuentes: AlCambio.app (Principal) + ExchangeRate-API (Respaldo)
 */
// Desactivar mostrar errores en la salida para evitar romper el JSON
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';

// Función para consultar AlCambio.app (GraphQL)
function obtenerTasasAlCambio() {
    try {
        $url = 'https://api.alcambio.app/graphql';
        
        $query = 'query {
            getCountryConversions(payload: {countryCode: "VE", amount: 1}) {
                type
                baseCurrency {
                    code
                }
                conversionRate
            }
        }';
        
        $data = json_encode(['query' => $query]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: Mozilla/5.0'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $result = json_decode($response, true);
            $tasas = [];
            
            if (isset($result['data']['getCountryConversions'])) {
                foreach ($result['data']['getCountryConversions'] as $conv) {
                    if ($conv['baseCurrency']['code'] === 'USD') {
                        if ($conv['type'] === 'DM') {
                            $tasas['Paralelo'] = floatval($conv['conversionRate']);
                        }
                        if ($conv['type'] === 'BCV') {
                            $tasas['BCV'] = floatval($conv['conversionRate']);
                        }
                    }
                }
                return $tasas;
            }
        }
    } catch (Exception $e) {
        // Silenciar error para no romper JSON
    }
    
    return null;
}

// Función para obtener tasas de ExchangeRate-API (Internacional)
function obtenerTasasExchangeRate() {
    try {
        $url = "https://api.exchangerate-api.com/v4/latest/USD";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (isset($data['rates'])) {
                $tasas = [];
                if (isset($data['rates']['VES'])) $tasas['USD/VES'] = round(floatval($data['rates']['VES']), 2);
                if (isset($data['rates']['EUR'])) $tasas['EUR/USD'] = round(1 / floatval($data['rates']['EUR']), 4);
                return $tasas;
            }
        }
    } catch (Exception $e) {
        // Silenciar error
    }
    return null;
}

// --- LÓGICA PRINCIPAL ---

$tasas = [];
$status = [];

// 1. Obtener datos de Venezuela (AlCambio.app)
$datosVenezuela = obtenerTasasAlCambio();

if ($datosVenezuela) {
    // USDT/VES = Tasa Paralelo (Reference)
    if (isset($datosVenezuela['Paralelo'])) {
        $tasas['USDT/VES'] = $datosVenezuela['Paralelo'];
        $status['USDT'] = 'AlCambio (Paralelo)';
    }
    
    // USD/VES Oficial
    if (isset($datosVenezuela['BCV'])) {
        $tasas['USD/VES'] = $datosVenezuela['BCV'];
        $status['USD'] = 'AlCambio (BCV)';
    } elseif (isset($datosVenezuela['Paralelo'])) {
        $tasas['USD/VES'] = $datosVenezuela['Paralelo'];
        $status['USD'] = 'AlCambio (Paralelo - Fallback)';
    }
}

// 2. Obtener datos internacionales (ExchangeRate)
$datosInternacionales = obtenerTasasExchangeRate();

if ($datosInternacionales) {
    $status['Internacional'] = 'OK';
    
    // Si no tenemos USD/VES de Venezuela, usar el de afuera
    if (!isset($tasas['USD/VES']) && isset($datosInternacionales['USD/VES'])) {
        $tasas['USD/VES'] = $datosInternacionales['USD/VES'];
        $status['USD'] = 'ExchangeRate (Oficial)';
    }
    
    // Si no tenemos USDT/VES, usar el USD/VES oficial como fallback
    if (!isset($tasas['USDT/VES']) && isset($tasas['USD/VES'])) {
        $tasas['USDT/VES'] = $tasas['USD/VES'];
        $status['USDT'] = 'Fallback (Igual a USD)';
    }
    
    // EUR/USD
    if (isset($datosInternacionales['EUR/USD'])) {
        $tasas['EUR/USD'] = $datosInternacionales['EUR/USD'];
    }
}

// 3. Calculados
$tasas['USDT/USD'] = 1.00; // Fijo

if (isset($tasas['USD/VES']) && isset($tasas['EUR/USD'])) {
    $tasas['EUR/VES'] = round($tasas['USD/VES'] * $tasas['EUR/USD'], 2);
}

// Enviar respuesta JSON
echo json_encode([
    'success' => !empty($tasas),
    'tasas' => $tasas,
    'debug' => $status
]);
?>

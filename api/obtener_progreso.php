<?php
/**
 * API: Obtener progreso de pago de un proyecto
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$proyectoId = $_GET['proyecto_id'] ?? 0;

if (empty($proyectoId)) {
    echo json_encode(['success' => false, 'message' => 'Proyecto no especificado']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT precio_total, monto_pagado 
        FROM proyectos 
        WHERE id = ?
    ");
    $stmt->execute([$proyectoId]);
    $proyecto = $stmt->fetch();
    
    if ($proyecto) {
        $porcentaje = calcularProgreso($proyecto['monto_pagado'], $proyecto['precio_total']);
        
        echo json_encode([
            'success' => true,
            'porcentaje' => $porcentaje,
            'monto_pagado' => floatval($proyecto['monto_pagado']),
            'precio_total' => floatval($proyecto['precio_total']),
            'saldo_pendiente' => floatval($proyecto['precio_total'] - $proyecto['monto_pagado'])
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Proyecto no encontrado']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener progreso']);
}
?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
verificarAutenticacion();

$cliente_id = $_GET['id'] ?? 0;

if (empty($cliente_id)) {
    header('Location: index.php');
    exit;
}

try {
    // Verificar si tiene proyectos asociados
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM proyectos WHERE cliente_id = ?");
    $stmt->execute([$cliente_id]);
    $resultado = $stmt->fetch();
    
    if ($resultado['total'] > 0) {
        header('Location: index.php?error=' . urlencode('No se puede eliminar el cliente porque tiene proyectos asociados'));
        exit;
    }
    
    // Eliminar (soft delete)
    $stmt = $pdo->prepare("UPDATE clientes SET activo = 0 WHERE id = ?");
    $stmt->execute([$cliente_id]);
    
    header('Location: index.php?mensaje=' . urlencode('Cliente eliminado exitosamente'));
    exit;
} catch (PDOException $e) {
    header('Location: index.php?error=' . urlencode('Error al eliminar cliente'));
    exit;
}
?>

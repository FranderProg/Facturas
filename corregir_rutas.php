<?php
// Script para corregir rutas hardcodeadas '/Facturas/' para que funcione en producción
// Ejecutar una sola vez

$directorio = __DIR__;
$archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directorio));

$contador = 0;

foreach ($archivos as $archivo) {
    if ($archivo->isFile() && in_array($archivo->getExtension(), ['php', 'html', 'js'])) {
        // Ignorar archivos del propio script o carpetas ocultas
        if (strpos($archivo->getPathname(), '.git') !== false || 
            $archivo->getFilename() === 'corregir_rutas.php' ||
            strpos($archivo->getFilename(), 'backup') !== false) {
            continue;
        }

        $contenido = file_get_contents($archivo->getPathname());
        $nuevoContenido = $contenido;

        // Reemplazar '/Facturas/' por una llamada php dinámica donde sea posible
        // Ojo, en JS no podemos usar PHP, así que hay que tener cuidado.
        
        // Estrategia: Reemplazar '/Facturas/' por '<?php echo APP_URL; ?>' en archivos PHP
        // En archivos PHP, buscar href="/Facturas/..." o src="/Facturas/..."
        if ($archivo->getExtension() === 'php') {
            $nuevoContenido = str_replace('href="/Facturas/', 'href="<?php echo APP_URL; ?>', $nuevoContenido);
            $nuevoContenido = str_replace("href='/Facturas/", "href='<?php echo APP_URL; ?>", $nuevoContenido);
            $nuevoContenido = str_replace('src="/Facturas/', 'src="<?php echo APP_URL; ?>', $nuevoContenido);
            $nuevoContenido = str_replace("src='/Facturas/", "src='<?php echo APP_URL; ?>", $nuevoContenido);
            
            // Reemplazar header('Location: /Facturas/
            $nuevoContenido = str_replace("header('Location: /Facturas/", "header('Location: ' . APP_URL . '", $nuevoContenido);
            $nuevoContenido = str_replace('header("Location: /Facturas/', 'header("Location: " . APP_URL . "', $nuevoContenido);
        } else if ($archivo->getExtension() === 'js') {
             // En JS, si es main.js, intentaremos detectar la base url o usar ruta relativa
             $nuevoContenido = str_replace('/Facturas/api/', 'api/', $nuevoContenido); 
        }

        if ($contenido !== $nuevoContenido) {
            file_put_contents($archivo->getPathname(), $nuevoContenido);
            echo "Corregido: " . $archivo->getPathname() . "\n";
            $contador++;
        }
    }
}

echo "\nTotal archivos corregidos: $contador\n";
echo "Ahora vuelve a subir los archivos a InfinityFree.\n";
?>

<?php
// debug_users.php - Script para verificar usuarios en la BD
require_once __DIR__ . '/../config/db_config.php';

header('Content-Type: text/html; charset=utf-8');

try {
    // Conectar a la base de datos
    $dsn = "mysql:host={$mysql_config['host']};dbname={$mysql_config['database']};charset=utf8mb4";
    $pdo = new PDO($dsn, $mysql_config['user'], $mysql_config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<h2>🔍 Debug de Usuarios para QR</h2>\n";
    echo "<style>body { font-family: Arial, sans-serif; } table { border-collapse: collapse; width: 100%; } th, td { border: 1px solid #ddd; padding: 8px; text-align: left; } .match { background-color: #d4edda; } .nomatch { background-color: #f8d7da; }</style>\n";
    
    // Nombres esperados desde QR codes
    $nombresQR = [
        'a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c' => 'JORGE NAVARRO',
        '9f8e7d6c5b4a39281716f0e1d2c3b4f0' => 'VICTOR GARCIA',
        '0123456789abcdef0123456789abcdef' => 'JOSE DOLORES MF270',
        'fedcba9876543210fedcba9876543210' => 'FERNANDO NAJERA',
        '1a2b3c4d5e6f708192a3b4c5d6e7f809' => 'JESUS SEGURA',
        'c0ffee1234567890deadbeefcafebabe' => 'JUAN MONCAYO',
        '89ab67cd45ef0123a1b2c3d4e5f60718' => 'CARLOS NAVARRO',
        '7e6d5c4b3a2918171625344556677889' => 'CARLOS GRIMALDO',
        'deadc0debeadfeedcafebabefaceb00c' => 'RICARDO ELI',
        'ab12cd34ef56ab78cd90ef12ab34cd56' => 'ABDIEL GUTIERREZ',
        '33445566778899aabbccddeeff001122' => 'Jose Luis Valdez cuellar',
        '5566778899aabbccddeeff0011223344' => 'Jose Luis Valdez menchaca' // ← El QR que falló
    ];
    
    echo "<h3>📋 Verificación de Usuarios QR vs Base de Datos</h3>\n";
    echo "<table>\n";
    echo "<tr><th>QR Code</th><th>Nombre Esperado</th><th>Estado</th><th>Usuario en BD</th><th>ID</th></tr>\n";
    
    $found = 0;
    $total = count($nombresQR);
    
    foreach ($nombresQR as $qrCode => $nombreEsperado) {
        // Buscar usuario exacto
        $stmt = $pdo->prepare("
            SELECT id, ficha, nombre_completo, estatus 
            FROM empleados 
            WHERE UPPER(TRIM(nombre_completo)) = UPPER(TRIM(?))
        ");
        $stmt->execute([$nombreEsperado]);
        $usuario = $stmt->fetch();
        
        $clase = $usuario ? 'match' : 'nomatch';
        $estado = $usuario ? '✅ Encontrado' : '❌ No encontrado';
        $nombreBD = $usuario ? $usuario['nombre_completo'] : '-';
        $id = $usuario ? $usuario['id'] : '-';
        $estatus = $usuario ? $usuario['estatus'] : '-';
        
        if ($usuario) $found++;
        
        echo "<tr class='{$clase}'>";
        echo "<td><code>" . substr($qrCode, 0, 16) . "...</code></td>";
        echo "<td><strong>{$nombreEsperado}</strong></td>";
        echo "<td>{$estado} {$estatus}</td>";
        echo "<td>{$nombreBD}</td>";
        echo "<td>{$id}</td>";
        echo "</tr>\n";
        
        // Si no encontró exacto, buscar similares
        if (!$usuario) {
            $stmt = $pdo->prepare("
                SELECT id, nombre_completo, estatus
                FROM empleados 
                WHERE UPPER(nombre_completo) LIKE UPPER(?) 
                AND estatus = 'A'
                LIMIT 3
            ");
            $stmt->execute(['%' . $nombreEsperado . '%']);
            $similares = $stmt->fetchAll();
            
            if ($similares) {
                echo "<tr style='background-color: #fff3cd;'>";
                echo "<td colspan='2'>Posibles coincidencias:</td>";
                echo "<td colspan='3'>";
                foreach ($similares as $similar) {
                    echo "ID: {$similar['id']} - {$similar['nombre_completo']}<br>";
                }
                echo "</td>";
                echo "</tr>\n";
            }
        }
    }
    
    echo "</table>\n";
    
    echo "<h4>📊 Resumen: {$found}/{$total} usuarios encontrados</h4>\n";
    
    // Mostrar algunos usuarios de la BD para referencia
    echo "<h3>👥 Usuarios Activos en la Base de Datos (muestra)</h3>\n";
    $stmt = $pdo->prepare("
        SELECT id, ficha, nombre_completo, tipo, estatus 
        FROM empleados 
        WHERE estatus = 'A' 
        ORDER BY nombre_completo 
        LIMIT 20
    ");
    $stmt->execute();
    $usuarios = $stmt->fetchAll();
    
    echo "<table>\n";
    echo "<tr><th>ID</th><th>Ficha</th><th>Nombre Completo</th><th>Tipo</th></tr>\n";
    
    foreach ($usuarios as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['ficha']}</td>";
        echo "<td>{$user['nombre_completo']}</td>";
        echo "<td>{$user['tipo']}</td>";
        echo "</tr>\n";
    }
    
    echo "</table>\n";
    
    // Test específico del QR que falló
    echo "<h3>🔍 Test Específico: QR 5566778899aabbccddeeff0011223344</h3>\n";
    $qrProblemático = '5566778899aabbccddeeff0011223344';
    $nombreProblemático = 'Jose Luis Valdez menchaca';
    
    echo "<p><strong>QR:</strong> {$qrProblemático}</p>\n";
    echo "<p><strong>Nombre esperado:</strong> {$nombreProblemático}</p>\n";
    
    // Búsquedas progresivas
    $busquedas = [
        "Exacta" => "UPPER(TRIM(nombre_completo)) = UPPER(TRIM('{$nombreProblemático}'))",
        "Contiene 'Valdez'" => "UPPER(nombre_completo) LIKE '%VALDEZ%'",
        "Contiene 'menchaca'" => "UPPER(nombre_completo) LIKE '%MENCHACA%'",
        "Contiene 'Jose Luis'" => "UPPER(nombre_completo) LIKE '%JOSE LUIS%'"
    ];
    
    foreach ($busquedas as $tipo => $condicion) {
        $stmt = $pdo->query("
            SELECT id, ficha, nombre_completo, estatus 
            FROM empleados 
            WHERE {$condicion}
        ");
        $resultados = $stmt->fetchAll();
        
        echo "<h4>{$tipo}:</h4>\n";
        if ($resultados) {
            echo "<ul>\n";
            foreach ($resultados as $resultado) {
                echo "<li>ID: {$resultado['id']} - {$resultado['nombre_completo']} (Estatus: {$resultado['estatus']})</li>\n";
            }
            echo "</ul>\n";
        } else {
            echo "<p>❌ Sin resultados</p>\n";
        }
    }
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>💥 Error: " . $e->getMessage() . "</h3>\n";
    echo "<p>Detalles: " . $e->getFile() . ":" . $e->getLine() . "</p>\n";
}
?>
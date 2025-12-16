<?php
// test_qr_specific.php - Test específico del QR que falla
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/db_config.php';

try {
    // Conectar a MySQL
    $dsn = "mysql:host={$mysql_config['host']};dbname={$mysql_config['database']};charset=utf8mb4";
    $pdo = new PDO($dsn, $mysql_config['user'], $mysql_config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // QR específico que está fallando
    $qrCode = '5566778899aabbccddeeff0011223344';
    $nombreEsperado = 'Jose Luis Valdez menchaca';
    
    $response = [
        'success' => true,
        'data' => [
            'qr_code' => $qrCode,
            'nombre_esperado' => $nombreEsperado,
            'database_connection' => 'OK',
            'searches' => []
        ]
    ];
    
    // Test 1: Búsqueda exacta
    $stmt = $pdo->prepare("
        SELECT id, ficha, nombre_completo, estatus, tipo, puesto
        FROM empleados 
        WHERE UPPER(TRIM(nombre_completo)) = UPPER(TRIM(?))
    ");
    $stmt->execute([$nombreEsperado]);
    $exactMatch = $stmt->fetch();
    
    $response['data']['searches']['exact_match'] = [
        'query' => "UPPER(TRIM(nombre_completo)) = UPPER(TRIM('{$nombreEsperado}'))",
        'found' => $exactMatch ? true : false,
        'result' => $exactMatch
    ];
    
    // Test 2: Búsquedas parciales
    $parciales = [
        'valdez' => '%VALDEZ%',
        'menchaca' => '%MENCHACA%',
        'jose_luis' => '%JOSE LUIS%',
        'jose luis valdez' => '%JOSE LUIS VALDEZ%'
    ];
    
    foreach ($parciales as $key => $pattern) {
        $stmt = $pdo->prepare("
            SELECT id, ficha, nombre_completo, estatus 
            FROM empleados 
            WHERE UPPER(nombre_completo) LIKE UPPER(?)
            LIMIT 5
        ");
        $stmt->execute([$pattern]);
        $resultados = $stmt->fetchAll();
        
        $response['data']['searches'][$key] = [
            'pattern' => $pattern,
            'found' => count($resultados),
            'results' => $resultados
        ];
    }
    
    // Test 3: Todos los usuarios activos que empiecen con "Jose"
    $stmt = $pdo->prepare("
        SELECT id, ficha, nombre_completo, estatus 
        FROM empleados 
        WHERE UPPER(nombre_completo) LIKE 'JOSE%' AND estatus = 'A'
        ORDER BY nombre_completo
    ");
    $stmt->execute();
    $josesActivos = $stmt->fetchAll();
    
    $response['data']['searches']['jose_users'] = [
        'query' => "Usuarios activos que empiecen con 'JOSE'",
        'found' => count($josesActivos),
        'results' => $josesActivos
    ];
    
    // Test 4: Sample de usuarios para ver formato de nombres
    $stmt = $pdo->prepare("
        SELECT id, ficha, nombre_completo, estatus 
        FROM empleados 
        WHERE estatus = 'A'
        ORDER BY nombre_completo 
        LIMIT 10
    ");
    $stmt->execute();
    $sample = $stmt->fetchAll();
    
    $response['data']['database_sample'] = $sample;
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}
?>
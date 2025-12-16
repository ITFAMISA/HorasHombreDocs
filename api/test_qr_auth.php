<?php
// test_qr_auth.php - Script de prueba para autenticación QR
header('Content-Type: application/json; charset=utf-8');

// Simular una petición POST al endpoint QR
function testQRAuth($qrCode) {
    $url = 'http://localhost/web/HorasHombre/api/auth/qr-login';
    
    $data = json_encode([
        'qr_code' => $qrCode
    ]);
    
    $options = [
        'http' => [
            'header' => "Content-type: application/json\r\n",
            'method' => 'POST',
            'content' => $data
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    return json_decode($result, true);
}

echo "<h2>🧪 Test de Autenticación QR</h2>\n";
echo "<style>body { font-family: Arial, sans-serif; } .success { color: green; } .error { color: red; } .info { color: blue; }</style>\n";

// Lista de códigos QR para probar
$testCodes = [
    'a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c' => 'JORGE NAVARRO',
    '9f8e7d6c5b4a39281716f0e1d2c3b4f0' => 'VICTOR GARCIA',
    'invalid_code_123456789012345678901' => 'CÓDIGO INVÁLIDO (debe fallar)',
    '0123456789abcdef0123456789abcdef' => 'JOSE DOLORES MF270'
];

foreach ($testCodes as $qrCode => $expectedUser) {
    echo "<hr>\n";
    echo "<h3>Probando: {$expectedUser}</h3>\n";
    echo "<p><strong>QR Code:</strong> <code>{$qrCode}</code></p>\n";
    
    try {
        $response = testQRAuth($qrCode);
        
        if ($response['success']) {
            echo "<p class='success'>✅ <strong>ÉXITO:</strong> {$response['message']}</p>\n";
            echo "<p class='info'>👤 Usuario: {$response['data']['user']['nombre_completo']}</p>\n";
            echo "<p class='info'>🎫 Token: " . substr($response['data']['token'], 0, 20) . "...</p>\n";
            echo "<p class='info'>⏰ Expira en: {$response['data']['expires_in']} segundos</p>\n";
        } else {
            echo "<p class='error'>❌ <strong>ERROR:</strong> {$response['message']}</p>\n";
            echo "<p class='error'>📊 Status: {$response['status_code']}</p>\n";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>💥 <strong>EXCEPCIÓN:</strong> {$e->getMessage()}</p>\n";
    }
    
    echo "\n";
}

echo "<hr>\n";
echo "<h3>📋 Resumen de Endpoints Disponibles</h3>\n";
echo "<ul>\n";
echo "<li><code>POST /auth/qr-login</code> - Autenticación por QR ✅</li>\n";
echo "<li><code>POST /auth/login</code> - Login tradicional</li>\n";
echo "<li><code>GET /auth/profile</code> - Perfil de usuario</li>\n";
echo "<li><code>POST /auth/logout</code> - Cerrar sesión</li>\n";
echo "</ul>\n";

echo "<h3>🔗 Códigos QR Válidos</h3>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th>Código QR</th><th>Usuario</th></tr>\n";

$validCodes = [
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
    '5566778899aabbccddeeff0011223344' => 'Jose Luis Valdez menchaca'
];

foreach ($validCodes as $code => $name) {
    echo "<tr><td><code>{$code}</code></td><td>{$name}</td></tr>\n";
}

echo "</table>\n";
?>
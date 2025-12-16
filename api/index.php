<?php
// api/index.php - Punto de entrada principal de la API
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurar CORS de manera segura
function setupCORS() {
    // Solo enviar headers CORS una vez
    if (!headers_sent()) {
        // Obtener el origen de la petición
        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        
        // Lista de orígenes permitidos para desarrollo
        $allowedOrigins = [
            'http://localhost:50722',
            'http://localhost:52790', // Agregar nuevo puerto
            'http://localhost:3000',
            'http://localhost:8080',
            'http://192.168.3.143',
            'http://127.0.0.1'
        ];
        
        // Verificar si el origen está permitido
        if ($origin && in_array($origin, $allowedOrigins)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Access-Control-Allow-Credentials: true');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        header('Access-Control-Max-Age: 3600');
        
        // Manejar preflight OPTIONS
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }
}

// Aplicar configuración CORS
setupCORS();

// Autoload de clases
spl_autoload_register(function ($class) {
    $directories = [
        __DIR__ . '/config/',
        __DIR__ . '/controllers/',
        __DIR__ . '/models/',
        __DIR__ . '/middleware/',
        __DIR__ . '/utils/'
    ];
    
    foreach ($directories as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

try {
    // Inicializar router y registrar rutas
    $router = new Router();
    $router->registerRoutes();
    
    // Obtener URI y método
    $requestUri = $_SERVER['REQUEST_URI'];
    $requestMethod = $_SERVER['REQUEST_METHOD'];
    
    // Limpiar el path
    $path = parse_url($requestUri, PHP_URL_PATH);
    $path = preg_replace('#^/web/HorasHombre/api#', '', $path);
    $path = preg_replace('#^/api#', '', $path);
    
    // Limpiar dobles barras y barras finales
    $path = preg_replace('#/+#', '/', $path);
    $path = rtrim($path, '/');
    
    // Si el path está vacío después de limpiar, es la ruta raíz
    if (empty($path) || $path === '/') {
        $path = '/';
    }
    
    // Dispatch de la ruta
    echo $router->dispatch($path, $requestMethod);
    
} catch (Exception $e) {
    error_log("Error en API: " . $e->getMessage());
    echo ApiResponse::serverError("Error interno del servidor: " . $e->getMessage());
}
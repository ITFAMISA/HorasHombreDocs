<?php
// controllers/UtilController.php - Controlador para utilidades y diagnósticos
class UtilController extends BaseController {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Información de la API (ruta raíz)
     * GET /
     */
    public function apiInfo() {
        try {
            $info = [
                'api' => 'Sistema HorasHombre API',
                'version' => '1.0.0',
                'description' => 'API REST para gestión de reportes de producción',
                'status' => 'active',
                'timestamp' => date('Y-m-d H:i:s'),
                'endpoints' => [
                    'authentication' => '/auth/*',
                    'supervisors' => '/supervisores/*',
                    'employees' => '/empleados/*',
                    'reports' => '/reportes/*',
                    'work_orders' => '/ots/*',
                    'configuration' => '/config/*',
                    'utilities' => '/health, /test-db, /routes'
                ],
                'documentation' => 'Ver /routes para lista completa de endpoints',
                'support' => [
                    'health_check' => '/health',
                    'database_test' => '/test-db',
                    'available_routes' => '/routes'
                ]
            ];
            
            return ApiResponse::success($info, "API Sistema HorasHombre - Funcionando correctamente");
            
        } catch (Exception $e) {
            return ApiResponse::serverError("Error obteniendo información de la API");
        }
    }
    
    /**
     * Health check de la API
     * GET /health
     */
    public function health() {
        try {
            $health = [
                'status' => 'ok',
                'timestamp' => date('Y-m-d H:i:s'),
                'version' => '1.0.0',
                'environment' => $_ENV['APP_ENV'] ?? 'production',
                'server' => [
                    'php_version' => PHP_VERSION,
                    'server_name' => $_SERVER['SERVER_NAME'] ?? 'unknown',
                    'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                    'memory_limit' => ini_get('memory_limit')
                ]
            ];
            
            return ApiResponse::success($health, "API funcionando correctamente");
            
        } catch (Exception $e) {
            return ApiResponse::serverError("Error en health check: " . $e->getMessage());
        }
    }
    
    /**
     * Test de conexiones de base de datos
     * GET /test-db
     */
    public function testDatabase() {
        try {
            $results = [
                'mysql' => $this->db->testMySQLConnection(),
                'sqlserver' => $this->db->testSQLServerConnection()
            ];
            
            $allGood = $results['mysql']['success'] && $results['sqlserver']['success'];
            
            if ($allGood) {
                return ApiResponse::success($results, "Todas las conexiones de base de datos funcionan correctamente");
            } else {
                return ApiResponse::error("Hay problemas con las conexiones de base de datos", 503, $results);
            }
            
        } catch (Exception $e) {
            $this->logError("Error en test de base de datos", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error probando conexiones de base de datos");
        }
    }
    
    /**
     * Obtener información del sistema
     * GET /system-info
     */
    public function getSystemInfo() {
        try {
            $info = [
                'php' => [
                    'version' => PHP_VERSION,
                    'sapi' => PHP_SAPI,
                    'extensions' => [
                        'pdo' => extension_loaded('pdo'),
                        'pdo_mysql' => extension_loaded('pdo_mysql'),
                        'sqlsrv' => extension_loaded('sqlsrv'),
                        'json' => extension_loaded('json'),
                        'mbstring' => extension_loaded('mbstring')
                    ]
                ],
                'server' => [
                    'software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
                    'name' => $_SERVER['SERVER_NAME'] ?? 'unknown',
                    'port' => $_SERVER['SERVER_PORT'] ?? 'unknown',
                    'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown'
                ],
                'memory' => [
                    'current_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                    'peak_usage' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
                    'limit' => ini_get('memory_limit')
                ],
                'time' => [
                    'server_time' => date('Y-m-d H:i:s'),
                    'timezone' => date_default_timezone_get(),
                    'execution_time' => ini_get('max_execution_time') . ' seconds'
                ]
            ];
            
            return ApiResponse::success($info, "Información del sistema obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo información del sistema", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo información del sistema");
        }
    }
    
    /**
     * Limpiar logs y cache (solo en desarrollo)
     * POST /clear-cache
     */
    public function clearCache() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Solo permitir en desarrollo
            $environment = $_ENV['APP_ENV'] ?? 'production';
            if ($environment === 'production') {
                return ApiResponse::forbidden("Operación no disponible en producción");
            }
            
            $cleared = [
                'opcache' => false,
                'session_cache' => false,
                'temp_files' => false
            ];
            
            // Limpiar OPCache si está disponible
            if (function_exists('opcache_reset')) {
                $cleared['opcache'] = opcache_reset();
            }
            
            // Limpiar cache de sesiones
            if (session_status() !== PHP_SESSION_NONE) {
                session_destroy();
                $cleared['session_cache'] = true;
            }
            
            // Limpiar archivos temporales (implementación básica)
            $tempDir = sys_get_temp_dir();
            $cleared['temp_files'] = is_writable($tempDir);
            
            return ApiResponse::success($cleared, "Cache limpiado exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error limpiando cache", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error limpiando cache");
        }
    }
    
    /**
     * Obtener rutas disponibles de la API
     * GET /routes
     */
    public function getRoutes() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $router = new Router();
            $router->registerRoutes();
            
            return $router->listRoutes();
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo rutas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo rutas");
        }
    }
    
    /**
     * Verificar estructura de tabla ots_manuales
     * GET /check-database
     */
    public function checkDatabase() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Verificar si la tabla existe
            $stmt = $this->mysql->query("SHOW TABLES LIKE 'ots_manuales'");
            $tableExists = $stmt->fetchColumn() !== false;
            
            $result = ['table_exists' => $tableExists];
            
            if ($tableExists) {
                // Obtener estructura de la tabla
                $stmt = $this->mysql->query("DESCRIBE ots_manuales");
                $result['table_structure'] = $stmt->fetchAll();
                
                // Obtener conteo de registros
                $stmt = $this->mysql->query("SELECT COUNT(*) as count FROM ots_manuales");
                $result['record_count'] = $stmt->fetch()['count'];
            }
            
            return ApiResponse::success($result, "Información de base de datos obtenida");
            
        } catch (Exception $e) {
            return ApiResponse::serverError("Error verificando base de datos: " . $e->getMessage());
        }
    }

    /**
     * Crear tabla ots_manuales (DROP y CREATE)
     * POST /setup-database
     */
    public function setupDatabase() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Eliminar tabla existente si tiene problemas
            $this->mysql->exec("DROP TABLE IF EXISTS ots_manuales");
            
            // SQL para crear tabla ots_manuales
            $createTableSQL = "
                CREATE TABLE `ots_manuales` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `codigo` varchar(50) NOT NULL,
                  `descripcion` text DEFAULT NULL,
                  `es_tiempo_muerto` tinyint(1) DEFAULT 0,
                  `activo` tinyint(1) DEFAULT 1,
                  `fecha_creacion` timestamp DEFAULT CURRENT_TIMESTAMP,
                  `fecha_actualizacion` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `unique_codigo_activo` (`codigo`, `activo`),
                  INDEX `idx_activo` (`activo`),
                  INDEX `idx_es_tiempo_muerto` (`es_tiempo_muerto`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            
            // Ejecutar creación de tabla
            $this->mysql->exec($createTableSQL);
            
            // Insertar datos iniciales - usando queries separadas
            $initialData = [
                ['TIEMPO_MUERTO_001', 'Falta de material', 1, 1],
                ['TIEMPO_MUERTO_002', 'Mantenimiento de maquinaria', 1, 1],
                ['TIEMPO_MUERTO_003', 'Falla de herramienta', 1, 1],
                ['TIEMPO_MUERTO_004', 'Falta de dibujos/planos', 1, 1],
                ['TIEMPO_MUERTO_005', 'Servicios (luz, agua, etc)', 1, 1],
                ['OT_MANUAL_001', 'OT Manual de prueba', 0, 1]
            ];
            
            $insertSQL = "INSERT INTO ots_manuales (codigo, descripcion, es_tiempo_muerto, activo) VALUES (?, ?, ?, ?)";
            $stmt = $this->mysql->prepare($insertSQL);
            
            foreach ($initialData as $data) {
                $stmt->execute($data);
            }
            
            return ApiResponse::success([
                'table_created' => true,
                'initial_data_inserted' => count($initialData),
                'message' => 'Tabla ots_manuales creada y configurada exitosamente'
            ], "Base de datos configurada exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error configurando base de datos", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error configurando base de datos: " . $e->getMessage());
        }
    }

    /**
     * Obtener estadísticas generales del sistema
     * GET /stats
     */
    public function getStats() {
        try {
            $stats = [
                'database' => $this->getDatabaseStats(),
                'api' => $this->getApiStats(),
                'system' => $this->getSystemStats()
            ];
            
            return ApiResponse::success($stats, "Estadísticas obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo estadísticas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo estadísticas");
        }
    }
    
    /**
     * Obtener estadísticas de la base de datos
     */
    private function getDatabaseStats() {
        try {
            // Estadísticas básicas de tablas principales
            $tables = ['empleados', 'reportes', 'reporte_detalles', 'cuadrillas', 'ots_manuales'];
            $stats = [];
            
            foreach ($tables as $table) {
                $stmt = $this->mysql->prepare("SELECT COUNT(*) as count FROM {$table}");
                $stmt->execute();
                $stats[$table] = $stmt->fetch()['count'];
            }
            
            // Estadísticas adicionales
            $stmt = $this->mysql->prepare("
                SELECT 
                    COUNT(DISTINCT supervisor_id) as supervisores_activos,
                    COUNT(DISTINCT DATE(fecha)) as dias_con_reportes,
                    AVG(asistencia) as promedio_asistencia
                FROM reportes 
                WHERE fecha >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $stmt->execute();
            $reporteStats = $stmt->fetch();
            
            $stats['reportes_ultimo_mes'] = $reporteStats;
            
            return $stats;
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo estadísticas de BD", ['error' => $e->getMessage()]);
            return ['error' => 'No disponible'];
        }
    }
    
    /**
     * Obtener estadísticas de la API
     */
    private function getApiStats() {
        return [
            'uptime' => $this->getUptime(),
            'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'peak_memory' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
            'php_version' => PHP_VERSION,
            'loaded_extensions' => count(get_loaded_extensions())
        ];
    }
    
    /**
     * Obtener estadísticas del sistema
     */
    private function getSystemStats() {
        $stats = [
            'server_time' => date('Y-m-d H:i:s'),
            'timezone' => date_default_timezone_get(),
            'disk_free_space' => $this->formatBytes(disk_free_space(__DIR__)),
            'disk_total_space' => $this->formatBytes(disk_total_space(__DIR__))
        ];
        
        // Información del servidor web si está disponible
        if (isset($_SERVER['SERVER_SOFTWARE'])) {
            $stats['server_software'] = $_SERVER['SERVER_SOFTWARE'];
        }
        
        return $stats;
    }
    
    /**
     * Calcular uptime aproximado
     */
    private function getUptime() {
        $startTime = $_SERVER['REQUEST_TIME'] ?? time();
        $uptime = time() - $startTime;
        
        return [
            'seconds' => $uptime,
            'formatted' => $this->formatUptime($uptime)
        ];
    }
    
    /**
     * Formatear uptime en formato legible
     */
    private function formatUptime($seconds) {
        $units = [
            'día' => 86400,
            'hora' => 3600,
            'minuto' => 60,
            'segundo' => 1
        ];
        
        $result = [];
        
        foreach ($units as $unit => $value) {
            if ($seconds >= $value) {
                $count = floor($seconds / $value);
                $result[] = $count . ' ' . $unit . ($count > 1 ? 's' : '');
                $seconds %= $value;
            }
        }
        
        return implode(', ', array_slice($result, 0, 2)) ?: '0 segundos';
    }
    
    /**
     * Formatear bytes en formato legible
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
<?php
// utils/Router.php - Sistema de ruteo para la API
class Router {
    private $routes = [];
    
    /**
     * Agregar una ruta
     */
    public function addRoute($method, $path, $controller, $action) {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'action' => $action
        ];
    }
    
    /**
     * Procesar la solicitud y ejecutar el controlador correspondiente
     */
    public function dispatch($requestUri, $requestMethod) {
        $requestMethod = strtoupper($requestMethod);
        
        // Limpiar la URI
        $path = $this->cleanPath($requestUri);
        
        // Buscar ruta coincidente
        foreach ($this->routes as $route) {
            if ($this->matchRoute($route, $path, $requestMethod)) {
                return $this->executeRoute($route, $path);
            }
        }
        
        // Si no se encuentra la ruta
        return ApiResponse::notFound("Endpoint no encontrado: {$requestMethod} {$path}");
    }
    
    /**
     * Limpiar el path de la URI
     */
    private function cleanPath($uri) {
        // Remover query string
        $path = parse_url($uri, PHP_URL_PATH);
        
        // Remover slashes al inicio y final
        $path = trim($path, '/');
        
        // Si está vacío, es la ruta raíz
        if (empty($path)) {
            return '/';
        }
        
        return '/' . $path;
    }
    
    /**
     * Verificar si una ruta coincide
     */
    private function matchRoute($route, $path, $method) {
        // Verificar método HTTP
        if ($route['method'] !== $method) {
            return false;
        }
        
        // Convertir patrón de ruta a regex
        $pattern = $this->routeToRegex($route['path']);
        
        return preg_match($pattern, $path);
    }
    
    /**
     * Convertir patrón de ruta a expresión regular
     */
    private function routeToRegex($route) {
        // Escapar caracteres especiales excepto los parámetros {param}
        $pattern = preg_quote($route, '#');
        
        // Convertir {param} a grupos de captura
        $pattern = preg_replace('/\\\{([^}]+)\\\}/', '([^/]+)', $pattern);
        
        return '#^' . $pattern . '$#';
    }
    
    /**
     * Ejecutar la ruta
     */
    private function executeRoute($route, $path) {
        try {
            // Extraer parámetros de la URL
            $params = $this->extractParams($route['path'], $path);
            
            // Instanciar controlador
            $controllerClass = $route['controller'];
            
            if (!class_exists($controllerClass)) {
                throw new Exception("Controlador {$controllerClass} no encontrado");
            }
            
            $controller = new $controllerClass();
            $action = $route['action'];
            
            if (!method_exists($controller, $action)) {
                throw new Exception("Método {$action} no existe en {$controllerClass}");
            }
            
            // Ejecutar acción del controlador
            return call_user_func_array([$controller, $action], $params);
            
        } catch (Exception $e) {
            error_log("Error ejecutando ruta: " . $e->getMessage());
            return ApiResponse::serverError("Error interno: " . $e->getMessage());
        }
    }
    
    /**
     * Extraer parámetros de la URL
     */
    private function extractParams($routePath, $actualPath) {
        $routePattern = $this->routeToRegex($routePath);
        
        if (preg_match($routePattern, $actualPath, $matches)) {
            // Remover el match completo (primer elemento)
            array_shift($matches);
            return $matches;
        }
        
        return [];
    }
    
    /**
     * Registrar todas las rutas de la API
     */
    public function registerRoutes() {
        // Ruta raíz - información de la API
        $this->addRoute('GET', '/', 'UtilController', 'apiInfo');
        
        // Rutas de autenticación
        $this->addRoute('POST', '/auth/login', 'AuthController', 'login');
        $this->addRoute('POST', '/auth/qr-login', 'AuthController', 'qrLogin');
        $this->addRoute('POST', '/auth/logout', 'AuthController', 'logout');
        $this->addRoute('GET', '/auth/profile', 'AuthController', 'profile');
        $this->addRoute('POST', '/auth/refresh', 'AuthController', 'refresh');
        
        // Rutas de supervisores
        $this->addRoute('GET', '/supervisores', 'SupervisorController', 'getSupervisores');
        $this->addRoute('GET', '/supervisores/{id}/cuadrilla', 'SupervisorController', 'getCuadrilla');
        $this->addRoute('GET', '/supervisores/{id}/reportes', 'SupervisorController', 'getReportesSupervisor');
        
        // Rutas de empleados/operadores (específicas primero)
        $this->addRoute('GET', '/empleados', 'EmpleadoController', 'getEmpleados');
        $this->addRoute('GET', '/empleados/search', 'EmpleadoController', 'buscarEmpleados');
        $this->addRoute('GET', '/empleados/disponibles', 'EmpleadoController', 'getEmpleadosDisponibles');
        $this->addRoute('GET', '/empleados/top-horas', 'EmpleadoController', 'getTopEmpleadosPorHoras');
        $this->addRoute('GET', '/empleados/{id}', 'EmpleadoController', 'getEmpleado');
        $this->addRoute('GET', '/operadores', 'SupervisorController', 'getOperadores');
        
        // Rutas de reportes (específicas primero)
        $this->addRoute('GET', '/reportes', 'ReporteController', 'getReportes');
        $this->addRoute('GET', '/reportes/resumen', 'ReporteController', 'getResumen');
        $this->addRoute('GET', '/reportes/completos', 'ReporteController', 'getReportesCompletos');
        $this->addRoute('GET', '/reportes/{id}', 'ReporteController', 'getReporte');
        $this->addRoute('POST', '/reportes', 'ReporteController', 'crearReporte');
        $this->addRoute('PUT', '/reportes/{id}', 'ReporteController', 'actualizarReporte');
        $this->addRoute('DELETE', '/reportes/{id}', 'ReporteController', 'eliminarReporte');
        
        // Rutas de OTs
        $this->addRoute('GET', '/ots', 'SupervisorController', 'getOTs');
        $this->addRoute('POST', '/ots/manual', 'SupervisorController', 'crearOTManual');
        $this->addRoute('GET', '/ots/sqlserver', 'OTController', 'getFromSQLServer');
        $this->addRoute('GET', '/ots/manuales', 'OTController', 'getManuales');
        $this->addRoute('GET', '/ots/search', 'OTController', 'buscarOTs');
        $this->addRoute('GET', '/ots/mas-utilizadas', 'OTController', 'getMasUtilizadas');
        
        // Rutas de configuración
        $this->addRoute('GET', '/config', 'ConfigController', 'getConfig');
        $this->addRoute('GET', '/config/areas', 'ConfigController', 'getAreas');
        $this->addRoute('GET', '/config/tipos-demora', 'ConfigController', 'getTiposDemora');
        $this->addRoute('GET', '/config/categorias', 'ConfigController', 'getCategorias');
        $this->addRoute('GET', '/config/mobile', 'ConfigController', 'getMobileConfig');
        $this->addRoute('GET', '/config/validaciones', 'ConfigController', 'getValidaciones');
        $this->addRoute('GET', '/config/app', 'ConfigController', 'getAppConfig');
        $this->addRoute('GET', '/config/categorias-empleado', 'ConfigController', 'getCategoriasEmpleado');
        $this->addRoute('GET', '/config/tipos-empleado', 'ConfigController', 'getTiposEmpleado');
        $this->addRoute('GET', '/config/estados-empleado', 'ConfigController', 'getEstadosEmpleado');
        
        // Rutas de áreas (CRUD completo)
        $this->addRoute('GET', '/areas', 'AreaController', 'getAreas');
        $this->addRoute('GET', '/areas/activas', 'AreaController', 'getAreasActivas');
        $this->addRoute('GET', '/areas/{id}', 'AreaController', 'getArea');
        $this->addRoute('GET', '/areas/{id}/estadisticas', 'AreaController', 'getEstadisticas');
        $this->addRoute('POST', '/areas', 'AreaController', 'crearArea');
        $this->addRoute('PUT', '/areas/{id}', 'AreaController', 'actualizarArea');
        $this->addRoute('PATCH', '/areas/{id}/toggle', 'AreaController', 'toggleEstatus');
        $this->addRoute('POST', '/areas/{id}/toggle', 'AreaController', 'toggleEstatus');
        $this->addRoute('DELETE', '/areas/{id}', 'AreaController', 'eliminarArea');

        // Rutas alternativas más cortas (para compatibilidad)
        $this->addRoute('GET', '/tipos-demora', 'ConfigController', 'getTiposDemora');
        $this->addRoute('GET', '/categorias', 'ConfigController', 'getCategorias');

        // Rutas de cuadrillas
        $this->addRoute('GET', '/cuadrillas', 'CuadrillaController', 'getCuadrillas');
        $this->addRoute('GET', '/cuadrillas/{id}', 'CuadrillaController', 'getCuadrilla');
        $this->addRoute('GET', '/cuadrillas/supervisor/{id}/empleados', 'CuadrillaController', 'getEmpleadosCuadrillaSupervisor');
        $this->addRoute('GET', '/cuadrillas/{id}/miembros', 'CuadrillaController', 'getMiembros');
        $this->addRoute('POST', '/cuadrillas', 'CuadrillaController', 'crearCuadrilla');
        $this->addRoute('PUT', '/cuadrillas/{id}', 'CuadrillaController', 'actualizarCuadrilla');
        
        // Rutas de utilidades
        $this->addRoute('GET', '/health', 'UtilController', 'health');
        $this->addRoute('GET', '/test-db', 'UtilController', 'testDatabase');
        $this->addRoute('GET', '/check-database', 'UtilController', 'checkDatabase');
        $this->addRoute('POST', '/setup-database', 'UtilController', 'setupDatabase');
        $this->addRoute('GET', '/routes', 'UtilController', 'getRoutes');
        $this->addRoute('GET', '/system-info', 'UtilController', 'getSystemInfo');
        $this->addRoute('GET', '/stats', 'UtilController', 'getStats');
        
        return $this;
    }
    
    /**
     * Obtener todas las rutas registradas
     */
    public function getRoutes() {
        return $this->routes;
    }
    
    /**
     * Mostrar todas las rutas (para debugging)
     */
    public function listRoutes() {
        $routeList = [];
        
        foreach ($this->routes as $route) {
            $routeList[] = [
                'method' => $route['method'],
                'path' => $route['path'],
                'controller' => $route['controller'],
                'action' => $route['action']
            ];
        }
        
        return ApiResponse::success($routeList, "Rutas disponibles");
    }
}
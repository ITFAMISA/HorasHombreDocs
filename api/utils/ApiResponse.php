<?php
// utils/ApiResponse.php - Clase para manejar respuestas estandarizadas de la API
class ApiResponse {
    
    /**
     * Respuesta exitosa
     */
    public static function success($data = null, $message = "Operación exitosa", $code = 200) {
        http_response_code($code);
        return json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s'),
            'status_code' => $code
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
    /**
     * Respuesta de error
     */
    public static function error($message = "Error en la operación", $code = 400, $errors = null, $data = null) {
        http_response_code($code);
        return json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s'),
            'status_code' => $code
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
    /**
     * Respuesta no autorizada (401)
     */
    public static function unauthorized($message = "No autorizado - Token inválido o expirado") {
        return self::error($message, 401);
    }
    
    /**
     * Respuesta prohibida (403)
     */
    public static function forbidden($message = "Acceso prohibido - Permisos insuficientes") {
        return self::error($message, 403);
    }
    
    /**
     * Respuesta no encontrado (404)
     */
    public static function notFound($message = "Recurso no encontrado") {
        return self::error($message, 404);
    }
    
    /**
     * Respuesta método no permitido (405)
     */
    public static function methodNotAllowed($message = "Método HTTP no permitido") {
        return self::error($message, 405);
    }
    
    /**
     * Respuesta datos inválidos (422)
     */
    public static function validationError($message = "Datos de entrada inválidos", $errors = null) {
        return self::error($message, 422, $errors);
    }
    
    /**
     * Respuesta error interno del servidor (500)
     */
    public static function serverError($message = "Error interno del servidor") {
        return self::error($message, 500);
    }
    
    /**
     * Respuesta personalizada
     */
    public static function custom($success, $message, $data = null, $code = 200, $errors = null) {
        http_response_code($code);
        return json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s'),
            'status_code' => $code
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    
    /**
     * Respuesta con paginación
     */
    public static function paginated($data, $total, $page, $limit, $message = "Datos obtenidos correctamente") {
        $totalPages = ceil($total / $limit);
        
        return self::success([
            'items' => $data,
            'pagination' => [
                'current_page' => (int)$page,
                'per_page' => (int)$limit,
                'total_items' => (int)$total,
                'total_pages' => (int)$totalPages,
                'has_next_page' => $page < $totalPages,
                'has_prev_page' => $page > 1
            ]
        ], $message);
    }
}
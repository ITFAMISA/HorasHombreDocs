<?php
// controllers/AuthController.php - Controlador de autenticación
class AuthController extends BaseController {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Login de usuario
     * POST /auth/login
     */
    public function login() {
        try {
            // Validar método
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Obtener datos de entrada
            $input = $this->getJsonInput();
            
            // Validar campos requeridos
            if (!$this->validator->validateLogin($input)) {
                return ApiResponse::validationError(
                    "Datos de login inválidos", 
                    $this->validator->getErrors()
                );
            }
            
            $username = $this->cleanInput($input['username']);
            $password = $input['password']; // No limpiar la contraseña para no alterar caracteres especiales
            
            // Buscar usuario (puede ser por ficha o username)
            $user = $this->findUser($username);
            
            if (!$user) {
                return ApiResponse::unauthorized("Credenciales inválidas");
            }
            
            // Verificar contraseña
            if (!$this->verifyPassword($password, $user)) {
                return ApiResponse::unauthorized("Credenciales inválidas");
            }
            
            // Verificar que el usuario esté activo
            if ($user['estatus'] !== 'A') {
                return ApiResponse::forbidden("Usuario inactivo");
            }
            
            // Generar token JWT (simulado por ahora)
            $token = $this->generateToken($user);
            
            // Preparar respuesta
            $responseData = [
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'ficha' => $user['ficha'],
                    'nombre_completo' => $user['nombre_completo'],
                    'tipo' => $user['tipo'],
                    'puesto' => $user['puesto']
                ],
                'expires_in' => 3600 // 1 hora
            ];
            
            return ApiResponse::success($responseData, "Login exitoso");
            
        } catch (Exception $e) {
            $this->logError("Error en login", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error interno del servidor");
        }
    }
    
    /**
     * Logout de usuario
     * POST /auth/logout
     */
    public function logout() {
        try {
            // En una implementación real, aquí invalidaríamos el token
            // Por ahora solo retornamos éxito
            
            return ApiResponse::success(null, "Logout exitoso");
            
        } catch (Exception $e) {
            $this->logError("Error en logout", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error interno del servidor");
        }
    }
    
    /**
     * Obtener perfil del usuario actual
     * GET /auth/profile
     */
    public function profile() {
        try {
            // Validar método
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // En una implementación real, extraeríamos el user_id del token JWT
            // Por ahora, obtenemos el ID de los headers o parámetros
            $userId = $_GET['user_id'] ?? $_SERVER['HTTP_USER_ID'] ?? null;
            
            if (!$userId) {
                return ApiResponse::unauthorized("Token requerido");
            }
            
            $user = $this->getUserById($userId);
            
            if (!$user) {
                return ApiResponse::notFound("Usuario no encontrado");
            }
            
            // Preparar datos del perfil
            $profile = [
                'id' => $user['id'],
                'ficha' => $user['ficha'],
                'nombres' => $user['nombres'],
                'apellido_paterno' => $user['apellido_paterno'],
                'apellido_materno' => $user['apellido_materno'],
                'nombre_completo' => $user['nombre_completo'],
                'tipo' => $user['tipo'],
                'puesto' => $user['puesto'],
                'fecha_ingreso' => $user['fecha_ingreso']
            ];
            
            // Si es supervisor, agregar información de cuadrilla
            if ($user['tipo'] === 'supervisor') {
                $profile['cuadrilla'] = $this->getCuadrillaInfo($user['id']);
            }
            
            return ApiResponse::success($profile, "Perfil obtenido exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo perfil", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error interno del servidor");
        }
    }
    
    /**
     * Autenticación mediante código QR
     * POST /auth/qr-login
     */
    public function qrLogin() {
        try {
            // Log de inicio de proceso
            $this->logInfo("QR Login iniciado", ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
            
            // Validar método
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // Obtener datos de entrada
            $input = $this->getJsonInput();
            $this->logInfo("Input recibido", ['input_keys' => array_keys($input)]);
            
            // Validar que venga el código QR
            if (!isset($input['qr_code']) || empty($input['qr_code'])) {
                $this->logError("QR code faltante en request", ['input' => $input]);
                return ApiResponse::validationError("Código QR requerido");
            }
            
            $qrCode = trim($input['qr_code']);
            $this->logInfo("QR code procesando", ['qr_length' => strlen($qrCode), 'qr_preview' => substr($qrCode, 0, 8) . '...']);

            // Buscar código QR en la base de datos
            $stmt = $this->mysql->prepare("
                SELECT
                    e.id,
                    e.ficha,
                    e.nombre_completo,
                    e.tipo,
                    e.puesto,
                    e.estatus
                FROM usuario_qr uq
                INNER JOIN empleados e ON uq.empleado_id = e.id
                WHERE uq.qr_code = ? AND uq.activo = 1 AND e.estatus = 'A'
            ");

            $stmt->execute([$qrCode]);
            $user = $stmt->fetch();
            
            if (!$user) {
                // Log del intento de acceso con QR no válido
                $this->logError("QR code no válido o inactivo", [
                    'qr_code' => substr($qrCode, 0, 16) . '...'
                ]);

                return ApiResponse::unauthorized("Código QR no válido o no autorizado");
            }

            $this->logInfo("Usuario encontrado vía QR", [
                'user_id' => $user['id'],
                'nombre' => $user['nombre_completo'],
                'ficha' => $user['ficha'],
                'tipo' => $user['tipo']
            ]);
            
            // Generar token JWT
            $token = $this->generateToken($user);
            
            // Log del acceso exitoso
            $this->logInfo("Acceso exitoso vía QR", [
                'user_id' => $user['id'],
                'ficha' => $user['ficha'],
                'nombre' => $user['nombre_completo'],
                'qr_code' => substr($qrCode, 0, 8) . '...' // Solo primeros 8 caracteres por seguridad
            ]);
            
            // Preparar respuesta
            $responseData = [
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'ficha' => $user['ficha'],
                    'nombre_completo' => $user['nombre_completo'],
                    'tipo' => $user['tipo'],
                    'puesto' => $user['puesto']
                ],
                'expires_in' => 3600, // 1 hora
                'login_method' => 'qr'
            ];
            
            return ApiResponse::success($responseData, "¡Bienvenido {$user['nombre_completo']}! Acceso autorizado");
            
        } catch (Exception $e) {
            $this->logError("Error en QR login", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error interno del servidor");
        }
    }

    /**
     * Refrescar token
     * POST /auth/refresh
     */
    public function refresh() {
        try {
            // Validar método
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            // En una implementación real JWT, validaríamos el refresh token
            $input = $this->getJsonInput();
            $refreshToken = $input['refresh_token'] ?? null;
            
            if (!$refreshToken) {
                return ApiResponse::unauthorized("Refresh token requerido");
            }
            
            // Simular validación del refresh token
            // En producción, verificaríamos el token en base de datos
            $userId = $this->validateRefreshToken($refreshToken);
            
            if (!$userId) {
                return ApiResponse::unauthorized("Refresh token inválido");
            }
            
            $user = $this->getUserById($userId);
            
            if (!$user || $user['estatus'] !== 'A') {
                return ApiResponse::unauthorized("Usuario no válido");
            }
            
            // Generar nuevo token
            $newToken = $this->generateToken($user);
            
            $responseData = [
                'token' => $newToken,
                'expires_in' => 3600
            ];
            
            return ApiResponse::success($responseData, "Token renovado exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error renovando token", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error interno del servidor");
        }
    }
    
    /**
     * Buscar usuario por username o ficha
     */
    private function findUser($username) {
        $stmt = $this->mysql->prepare("
            SELECT 
                id, ficha, nombres, apellido_paterno, apellido_materno, 
                nombre_completo, tipo, puesto, fecha_ingreso, estatus, 
                password_hash
            FROM empleados 
            WHERE (ficha = ? OR username = ?) AND estatus = 'A'
        ");
        
        $stmt->execute([$username, $username]);
        return $stmt->fetch();
    }
    
    /**
     * Buscar usuario por nombre completo (para autenticación QR)
     */
    private function findUserByName($nombreCompleto) {
        try {
            $stmt = $this->mysql->prepare("
                SELECT 
                    id, ficha, nombres, apellido_paterno, apellido_materno, 
                    nombre_completo, tipo, puesto, fecha_ingreso, estatus, 
                    password_hash
                FROM empleados 
                WHERE UPPER(TRIM(nombre_completo)) = UPPER(TRIM(?)) AND estatus = 'A'
            ");
            
            $stmt->execute([$nombreCompleto]);
            return $stmt->fetch();
        } catch (Exception $e) {
            $this->logError("Error en búsqueda de usuario por nombre", [
                'nombre' => $nombreCompleto,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Debug: Buscar variaciones del nombre para diagnosticar problemas
     */
    private function debugSearchUserVariations($nombreCompleto) {
        try {
            // Buscar nombres similares en la base de datos
            $stmt = $this->mysql->prepare("
                SELECT nombre_completo, estatus, id 
                FROM empleados 
                WHERE estatus = 'A'
                ORDER BY nombre_completo
                LIMIT 10
            ");
            $stmt->execute();
            $usuarios = $stmt->fetchAll();
            
            $this->logInfo("Usuarios disponibles en BD (primeros 10)", [
                'usuarios' => array_map(function($u) {
                    return ['id' => $u['id'], 'nombre' => $u['nombre_completo'], 'estatus' => $u['estatus']];
                }, $usuarios)
            ]);
            
            // Buscar coincidencias parciales
            $stmt = $this->mysql->prepare("
                SELECT nombre_completo, estatus, id 
                FROM empleados 
                WHERE UPPER(nombre_completo) LIKE UPPER(?) AND estatus = 'A'
                LIMIT 5
            ");
            $stmt->execute(['%' . $nombreCompleto . '%']);
            $coincidencias = $stmt->fetchAll();
            
            if ($coincidencias) {
                $this->logInfo("Coincidencias parciales encontradas", [
                    'nombre_buscado' => $nombreCompleto,
                    'coincidencias' => array_map(function($u) {
                        return ['id' => $u['id'], 'nombre' => $u['nombre_completo']];
                    }, $coincidencias)
                ]);
            }
            
        } catch (Exception $e) {
            $this->logError("Error en debug de variaciones", ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener usuario por ID
     */
    private function getUserById($id) {
        $stmt = $this->mysql->prepare("
            SELECT 
                id, ficha, nombres, apellido_paterno, apellido_materno, 
                nombre_completo, tipo, puesto, fecha_ingreso, estatus
            FROM empleados 
            WHERE id = ? AND estatus = 'A'
        ");
        
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Verificar contraseña
     */
    private function verifyPassword($password, $user) {
        // Si el usuario tiene hash de contraseña, usar password_verify
        if (!empty($user['password_hash'])) {
            return password_verify($password, $user['password_hash']);
        }
        
        // Fallback: comparación simple con ficha (para migración)
        // En producción, esto debería removerse después de migrar todas las contraseñas
        return $password === $user['ficha'];
    }
    
    /**
     * Generar token JWT (simulado)
     */
    private function generateToken($user) {
        // En una implementación real, usaríamos una librería JWT como Firebase JWT
        // Por ahora, generamos un token simple
        
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $user['id'],
            'ficha' => $user['ficha'],
            'tipo' => $user['tipo'],
            'iat' => time(),
            'exp' => time() + 3600 // 1 hora
        ]);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        // En producción, usar una clave secreta fuerte
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, 'tu_clave_secreta_aqui', true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Validar refresh token (simulado)
     */
    private function validateRefreshToken($refreshToken) {
        // En una implementación real, buscaríamos el token en la base de datos
        // Por ahora, extraemos el user_id de un token simulado
        
        if (empty($refreshToken)) {
            return false;
        }
        
        // Simulación: el refresh token contiene el user_id
        $parts = explode('.', $refreshToken);
        if (count($parts) !== 3) {
            return false;
        }
        
        try {
            $payload = json_decode(base64_decode($parts[1]), true);
            return $payload['user_id'] ?? false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    
    /**
     * Obtener información de cuadrilla del supervisor
     */
    private function getCuadrillaInfo($supervisorId) {
        $stmt = $this->mysql->prepare("
            SELECT 
                c.id,
                c.nombre,
                COUNT(cm.empleado_id) as total_miembros
            FROM cuadrillas c
            LEFT JOIN cuadrilla_miembros cm ON c.id = cm.cuadrilla_id
            WHERE c.supervisor_id = ?
            GROUP BY c.id, c.nombre
        ");
        
        $stmt->execute([$supervisorId]);
        return $stmt->fetchAll();
    }
}
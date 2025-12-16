<?php
// controllers/ConfigController.php - Controlador para configuraciones y catálogos
class ConfigController extends BaseController {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todas las configuraciones
     * GET /config
     */
    public function getConfig() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $config = [
                'areas' => $this->getAreas(),
                'tipos_demora' => $this->getTiposDemora(),
                'categorias_empleado' => $this->getCategoriasEmpleado(),
                'tipos_empleado' => $this->getTiposEmpleado(),
                'estados_empleado' => $this->getEstadosEmpleado()
            ];
            
            return ApiResponse::success($config, "Configuraciones obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo configuraciones", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo configuraciones");
        }
    }
    
    /**
     * Obtener áreas de trabajo
     * GET /config/areas
     */
    public function getAreas() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            // Obtener áreas desde la base de datos
            $areaModel = new Area($this->mysql);
            $areasDB = $areaModel->getActivas();

            // Convertir a array de strings para mantener compatibilidad
            $areas = array_map(function($area) {
                return $area['nombre'];
            }, $areasDB);

            return ApiResponse::success($areas, "Áreas obtenidas exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo áreas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo áreas");
        }
    }
    
    /**
     * Obtener tipos de demora
     * GET /config/tipos-demora
     */
    public function getTiposDemora() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $tipos = [
                [
                    'codigo' => 'MAQUINA',
                    'nombre' => 'Máquina',
                    'descripcion' => 'Demoras por fallas o mantenimiento de maquinaria'
                ],
                [
                    'codigo' => 'HERRAMIENTA',
                    'nombre' => 'Herramienta',
                    'descripcion' => 'Demoras por falta o falla de herramientas'
                ],
                [
                    'codigo' => 'MATERIAL',
                    'nombre' => 'Material',
                    'descripcion' => 'Demoras por falta de materiales o suministros'
                ],
                [
                    'codigo' => 'DIBUJO',
                    'nombre' => 'Dibujo',
                    'descripcion' => 'Demoras por falta de planos o especificaciones'
                ],
                [
                    'codigo' => 'SERVICIO',
                    'nombre' => 'Servicio',
                    'descripcion' => 'Demoras por servicios externos (luz, agua, etc.)'
                ],
                [
                    'codigo' => 'OTRO',
                    'nombre' => 'Otro',
                    'descripcion' => 'Otras demoras no clasificadas'
                ]
            ];
            
            return ApiResponse::success($tipos, "Tipos de demora obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo tipos de demora", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo tipos de demora");
        }
    }
    
    /**
     * Obtener categorías de empleado
     * GET /config/categorias
     */
    public function getCategorias() {
        $categorias = [
            [
                'codigo' => 'P',
                'nombre' => 'Peón',
                'descripcion' => 'Trabajador sin especialización'
            ],
            [
                'codigo' => 'A',
                'nombre' => 'Ayudante',
                'descripcion' => 'Ayudante de oficios varios'
            ],
            [
                'codigo' => 'S',
                'nombre' => 'Soldador',
                'descripcion' => 'Soldador especializado'
            ],
            [
                'codigo' => 'AG',
                'nombre' => 'Ayudante General',
                'descripcion' => 'Ayudante general de producción'
            ]
        ];
        
        return $categorias;
    }
    
    /**
     * Obtener categorías de empleado (alias para compatibilidad)
     * GET /config/categorias-empleado
     */
    public function getCategoriasEmpleado() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $categorias = $this->getCategorias();
            
            return ApiResponse::success($categorias, "Categorías de empleado obtenidas exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo categorías de empleado", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo categorías de empleado");
        }
    }
    
    /**
     * Obtener tipos de empleado
     * GET /config/tipos-empleado
     */
    public function getTiposEmpleado() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $tipos = ["supervisor", "operador"];
            
            return ApiResponse::success($tipos, "Tipos de empleado obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo tipos de empleado", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo tipos de empleado");
        }
    }
    
    /**
     * Obtener estados de empleado
     * GET /config/estados-empleado
     */
    public function getEstadosEmpleado() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $estados = [
                [
                    'codigo' => 'A',
                    'nombre' => 'Activo'
                ],
                [
                    'codigo' => 'I',
                    'nombre' => 'Inactivo'
                ]
            ];
            
            return ApiResponse::success($estados, "Estados de empleado obtenidos exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo estados de empleado", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo estados de empleado");
        }
    }
    
    /**
     * Obtener configuración de validaciones
     * GET /config/validaciones
     */
    public function getValidaciones() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $validaciones = [
                'tiempo_maximo_diario' => [
                    'valor' => 1440,
                    'unidad' => 'minutos',
                    'descripcion' => 'Tiempo máximo permitido por empleado por día'
                ],
                'porcentaje_ot' => [
                    'min' => 0,
                    'max' => 100,
                    'descripcion' => 'Rango válido para porcentaje de avance de OT'
                ],
                'asistencia_maxima' => [
                    'valor' => 50,
                    'descripcion' => 'Número máximo de empleados por reporte'
                ],
                'longitud_codigo_ot' => [
                    'min' => 3,
                    'max' => 20,
                    'patron' => '^[A-Z0-9\-_]+$',
                    'descripcion' => 'Formato válido para códigos de OT'
                ],
                'formatos_tiempo' => [
                    'hora' => 'H:i',
                    'fecha' => 'Y-m-d',
                    'fecha_hora' => 'Y-m-d H:i:s'
                ]
            ];
            
            return ApiResponse::success($validaciones, "Configuración de validaciones obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo validaciones", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo validaciones");
        }
    }
    
    /**
     * Obtener configuración de la aplicación
     * GET /config/app
     */
    public function getAppConfig() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $appConfig = [
                'nombre' => 'Sistema HorasHombre',
                'version' => '1.0.0',
                'descripcion' => 'Sistema de gestión de reportes de producción',
                'empresa' => 'FAMI',
                'timezone' => date_default_timezone_get(),
                'fecha_actual' => date('Y-m-d'),
                'hora_actual' => date('H:i:s'),
                'limites' => [
                    'max_empleados_por_reporte' => 50,
                    'max_ots_por_reporte' => 20,
                    'max_demoras_por_reporte' => 10,
                    'dias_historico' => 365
                ],
                'formatos' => [
                    'fecha' => 'Y-m-d',
                    'hora' => 'H:i',
                    'fecha_hora' => 'Y-m-d H:i:s'
                ]
            ];
            
            return ApiResponse::success($appConfig, "Configuración de aplicación obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo configuración de app", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo configuración de aplicación");
        }
    }
    
    /**
     * Obtener configuración completa para móviles
     * GET /config/mobile
     */
    public function getMobileConfig() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }
            
            $mobileConfig = [
                'app' => $this->getAppConfig()['data'] ?? [],
                'catalogos' => [
                    'areas' => $this->getAreas(),
                    'tipos_demora' => $this->getTiposDemora(),
                    'categorias_empleado' => $this->getCategorias(),
                    'tipos_empleado' => $this->getTiposEmpleado()
                ],
                'validaciones' => [
                    'tiempo_maximo_diario' => 1440,
                    'porcentaje_min' => 0,
                    'porcentaje_max' => 100,
                    'codigo_ot_pattern' => '^[A-Z0-9\-_]+$'
                ],
                'endpoints' => [
                    'base_url' => $this->getBaseUrl(),
                    'auth' => '/auth',
                    'reportes' => '/reportes',
                    'empleados' => '/empleados',
                    'ots' => '/ots',
                    'supervisores' => '/supervisores'
                ]
            ];
            
            return ApiResponse::success($mobileConfig, "Configuración móvil obtenida exitosamente");
            
        } catch (Exception $e) {
            $this->logError("Error obteniendo configuración móvil", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo configuración móvil");
        }
    }
    
    /**
     * Obtener URL base de la API
     */
    private function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
        $script = dirname($_SERVER['SCRIPT_NAME']);
        
        return $protocol . '://' . $host . $script;
    }
}
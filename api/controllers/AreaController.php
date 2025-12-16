<?php
// controllers/AreaController.php - Controlador para gestión de áreas
class AreaController extends BaseController {
    private $areaModel;

    public function __construct() {
        parent::__construct();
        $this->areaModel = new Area($this->mysql);
    }

    /**
     * Obtener todas las áreas
     * GET /areas
     */
    public function getAreas() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            $params = $this->getQueryParams([
                'activo' => null,
                'search' => null,
                'incluir_estadisticas' => false
            ]);

            $filters = [];

            if ($params['activo'] !== null) {
                $filters['activo'] = (int)$params['activo'];
            }

            if (!empty($params['search'])) {
                $filters['search'] = $params['search'];
            }

            $areas = $this->areaModel->getAll($filters);

            // Incluir estadísticas si se solicita
            if ($params['incluir_estadisticas']) {
                foreach ($areas as &$area) {
                    try {
                        $stats = $this->areaModel->getEstadisticas($area['id']);
                        $area['estadisticas'] = [
                            'total_reportes' => $stats['total_reportes'],
                            'total_demoras' => $stats['total_demoras'],
                            'ultimo_uso' => $stats['ultimo_uso']
                        ];
                    } catch (Exception $e) {
                        $area['estadisticas'] = null;
                    }
                }
            }

            return ApiResponse::success($areas, "Áreas obtenidas exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo áreas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo áreas");
        }
    }

    /**
     * Obtener solo áreas activas
     * GET /areas/activas
     */
    public function getAreasActivas() {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            $areas = $this->areaModel->getActivas();

            return ApiResponse::success($areas, "Áreas activas obtenidas exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo áreas activas", ['error' => $e->getMessage()]);
            return ApiResponse::serverError("Error obteniendo áreas activas");
        }
    }

    /**
     * Obtener área específica por ID
     * GET /areas/{id}
     */
    public function getArea($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de área inválido");
            }

            $area = $this->areaModel->getById($id);

            if (!$area) {
                return ApiResponse::notFound("Área no encontrada");
            }

            return ApiResponse::success($area, "Área obtenida exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo área", [
                'area_id' => $id,
                'error' => $e->getMessage()
            ]);
            return ApiResponse::serverError("Error obteniendo área");
        }
    }

    /**
     * Obtener estadísticas de uso de un área
     * GET /areas/{id}/estadisticas
     */
    public function getEstadisticas($id) {
        try {
            $methodValidation = $this->validateMethod(['GET']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de área inválido");
            }

            $estadisticas = $this->areaModel->getEstadisticas($id);

            return ApiResponse::success($estadisticas, "Estadísticas obtenidas exitosamente");

        } catch (Exception $e) {
            $this->logError("Error obteniendo estadísticas de área", [
                'area_id' => $id,
                'error' => $e->getMessage()
            ]);

            if ($e->getMessage() === "El área no existe") {
                return ApiResponse::notFound("Área no encontrada");
            }

            return ApiResponse::serverError("Error obteniendo estadísticas de área");
        }
    }

    /**
     * Crear nueva área
     * POST /areas
     */
    public function crearArea() {
        try {
            $methodValidation = $this->validateMethod(['POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            $input = $this->getJsonInput();

            // Validar campos requeridos
            $this->validateRequired($input, ['nombre']);

            $nombre = $this->cleanInput($input['nombre']);
            $activo = isset($input['activo']) ? (int)$input['activo'] : 1;

            // Validar que el nombre no esté vacío
            if (empty($nombre)) {
                return ApiResponse::validationError("El nombre del área no puede estar vacío");
            }

            // Validar longitud del nombre
            if (strlen($nombre) > 100) {
                return ApiResponse::validationError("El nombre del área no puede exceder 100 caracteres");
            }

            $datos = [
                'nombre' => $nombre,
                'activo' => $activo
            ];

            $areaCreada = $this->areaModel->crear($datos);

            return ApiResponse::success(
                $areaCreada,
                "Área creada exitosamente",
                201
            );

        } catch (Exception $e) {
            $this->logError("Error creando área", [
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);

            if (strpos($e->getMessage(), 'Ya existe') !== false) {
                return ApiResponse::validationError($e->getMessage());
            }

            return ApiResponse::serverError("Error creando área: " . $e->getMessage());
        }
    }

    /**
     * Actualizar área existente
     * PUT /areas/{id}
     */
    public function actualizarArea($id) {
        try {
            $methodValidation = $this->validateMethod(['PUT']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de área inválido");
            }

            $input = $this->getJsonInput();

            $datos = [];

            if (isset($input['nombre'])) {
                $nombre = $this->cleanInput($input['nombre']);

                if (empty($nombre)) {
                    return ApiResponse::validationError("El nombre del área no puede estar vacío");
                }

                if (strlen($nombre) > 100) {
                    return ApiResponse::validationError("El nombre del área no puede exceder 100 caracteres");
                }

                $datos['nombre'] = $nombre;
            }

            if (isset($input['activo'])) {
                $datos['activo'] = (int)$input['activo'];
            }

            if (empty($datos)) {
                return ApiResponse::validationError("No hay campos para actualizar");
            }

            $areaActualizada = $this->areaModel->actualizar($id, $datos);

            return ApiResponse::success(
                $areaActualizada,
                "Área actualizada exitosamente"
            );

        } catch (Exception $e) {
            $this->logError("Error actualizando área", [
                'area_id' => $id,
                'data' => $input ?? null,
                'error' => $e->getMessage()
            ]);

            if (strpos($e->getMessage(), 'no existe') !== false) {
                return ApiResponse::notFound($e->getMessage());
            }

            if (strpos($e->getMessage(), 'Ya existe') !== false) {
                return ApiResponse::validationError($e->getMessage());
            }

            return ApiResponse::serverError("Error actualizando área: " . $e->getMessage());
        }
    }

    /**
     * Cambiar estado activo/inactivo de un área
     * PATCH /areas/{id}/toggle
     */
    public function toggleEstatus($id) {
        try {
            $methodValidation = $this->validateMethod(['PATCH', 'POST']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de área inválido");
            }

            $resultado = $this->areaModel->toggleEstatus($id);

            return ApiResponse::success(
                $resultado,
                "Estado del área actualizado exitosamente"
            );

        } catch (Exception $e) {
            $this->logError("Error cambiando estado de área", [
                'area_id' => $id,
                'error' => $e->getMessage()
            ]);

            if (strpos($e->getMessage(), 'no existe') !== false) {
                return ApiResponse::notFound($e->getMessage());
            }

            return ApiResponse::serverError("Error cambiando estado de área: " . $e->getMessage());
        }
    }

    /**
     * Eliminar área (desactivar)
     * DELETE /areas/{id}
     */
    public function eliminarArea($id) {
        try {
            $methodValidation = $this->validateMethod(['DELETE']);
            if ($methodValidation !== true) {
                return $methodValidation;
            }

            if (!$id || !is_numeric($id)) {
                return ApiResponse::validationError("ID de área inválido");
            }

            $resultado = $this->areaModel->eliminar($id);

            return ApiResponse::success(
                $resultado,
                "Área eliminada exitosamente"
            );

        } catch (Exception $e) {
            $this->logError("Error eliminando área", [
                'area_id' => $id,
                'error' => $e->getMessage()
            ]);

            if (strpos($e->getMessage(), 'está siendo usada') !== false) {
                return ApiResponse::validationError($e->getMessage());
            }

            return ApiResponse::serverError("Error eliminando área: " . $e->getMessage());
        }
    }
}

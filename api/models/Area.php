<?php
// models/Area.php - Modelo para gestión de áreas
class Area {
    private $mysql;

    public function __construct($mysql) {
        $this->mysql = $mysql;
    }

    /**
     * Obtener todas las áreas con filtros opcionales
     */
    public function getAll($filters = []) {
        $where = [];
        $params = [];

        // Filtro por estado (activo/inactivo)
        if (isset($filters['activo'])) {
            $where[] = "activo = ?";
            $params[] = (int)$filters['activo'];
        } else {
            // Por defecto, solo áreas activas
            $where[] = "activo = 1";
        }

        // Filtro por búsqueda de nombre
        if (!empty($filters['search'])) {
            $where[] = "nombre LIKE ?";
            $params[] = '%' . $filters['search'] . '%';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $query = "
            SELECT
                id,
                nombre,
                activo,
                fecha_creacion,
                fecha_actualizacion
            FROM areas
            {$whereClause}
            ORDER BY nombre ASC
        ";

        $stmt = $this->mysql->prepare($query);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtener solo áreas activas (método helper)
     */
    public function getActivas() {
        return $this->getAll(['activo' => 1]);
    }

    /**
     * Obtener área por ID
     */
    public function getById($id) {
        $stmt = $this->mysql->prepare("
            SELECT
                id,
                nombre,
                activo,
                fecha_creacion,
                fecha_actualizacion
            FROM areas
            WHERE id = ?
        ");

        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Obtener área por nombre
     */
    public function getByNombre($nombre) {
        $stmt = $this->mysql->prepare("
            SELECT
                id,
                nombre,
                activo,
                fecha_creacion,
                fecha_actualizacion
            FROM areas
            WHERE nombre = ?
        ");

        $stmt->execute([$nombre]);
        return $stmt->fetch();
    }

    /**
     * Crear nueva área
     */
    public function crear($datos) {
        try {
            // Verificar que el nombre no exista
            if ($this->existeNombre($datos['nombre'])) {
                throw new Exception("Ya existe un área con ese nombre");
            }

            $stmt = $this->mysql->prepare("
                INSERT INTO areas (nombre, activo)
                VALUES (?, ?)
            ");

            $activo = isset($datos['activo']) ? (int)$datos['activo'] : 1;

            $stmt->execute([
                trim($datos['nombre']),
                $activo
            ]);

            return [
                'id' => $this->mysql->lastInsertId(),
                'nombre' => trim($datos['nombre']),
                'activo' => $activo
            ];

        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate key
                throw new Exception("Ya existe un área con ese nombre");
            }
            throw $e;
        }
    }

    /**
     * Actualizar área existente
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que el área exista
            if (!$this->exists($id)) {
                throw new Exception("El área no existe");
            }

            // Si se actualiza el nombre, verificar que no exista otro con ese nombre
            if (isset($datos['nombre'])) {
                $areaExistente = $this->getByNombre($datos['nombre']);
                if ($areaExistente && $areaExistente['id'] != $id) {
                    throw new Exception("Ya existe otra área con ese nombre");
                }
            }

            $campos = [];
            $valores = [];

            if (isset($datos['nombre'])) {
                $campos[] = "nombre = ?";
                $valores[] = trim($datos['nombre']);
            }

            if (isset($datos['activo'])) {
                $campos[] = "activo = ?";
                $valores[] = (int)$datos['activo'];
            }

            if (empty($campos)) {
                throw new Exception("No hay campos para actualizar");
            }

            $valores[] = $id;

            $query = "UPDATE areas SET " . implode(', ', $campos) . " WHERE id = ?";
            $stmt = $this->mysql->prepare($query);
            $stmt->execute($valores);

            return $this->getById($id);

        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate key
                throw new Exception("Ya existe un área con ese nombre");
            }
            throw $e;
        }
    }

    /**
     * Cambiar estado activo/inactivo de un área
     */
    public function toggleEstatus($id) {
        $area = $this->getById($id);

        if (!$area) {
            throw new Exception("El área no existe");
        }

        $nuevoEstatus = $area['activo'] == 1 ? 0 : 1;

        $stmt = $this->mysql->prepare("
            UPDATE areas
            SET activo = ?
            WHERE id = ?
        ");

        $stmt->execute([$nuevoEstatus, $id]);

        return [
            'id' => $id,
            'activo' => $nuevoEstatus
        ];
    }

    /**
     * Eliminar área (soft delete - desactivar)
     */
    public function eliminar($id) {
        // Verificar si el área está siendo usada en reportes
        $enUso = $this->estaEnUso($id);

        if ($enUso) {
            throw new Exception("No se puede eliminar el área porque está siendo usada en reportes");
        }

        // Desactivar en lugar de eliminar
        return $this->actualizar($id, ['activo' => 0]);
    }

    /**
     * Verificar si un área existe
     */
    public function exists($id) {
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count
            FROM areas
            WHERE id = ?
        ");

        $stmt->execute([$id]);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Verificar si existe un área con ese nombre
     */
    public function existeNombre($nombre) {
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count
            FROM areas
            WHERE nombre = ?
        ");

        $stmt->execute([trim($nombre)]);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Verificar si un área está siendo usada en reportes o demoras
     */
    public function estaEnUso($id) {
        $area = $this->getById($id);

        if (!$area) {
            return false;
        }

        // Verificar en reportes
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count
            FROM reportes
            WHERE area = ?
        ");
        $stmt->execute([$area['nombre']]);
        $reportesCount = $stmt->fetch()['count'];

        // Verificar en demoras
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as count
            FROM demoras
            WHERE area = ?
        ");
        $stmt->execute([$area['nombre']]);
        $demorasCount = $stmt->fetch()['count'];

        return ($reportesCount > 0 || $demorasCount > 0);
    }

    /**
     * Obtener estadísticas de uso de un área
     */
    public function getEstadisticas($id) {
        $area = $this->getById($id);

        if (!$area) {
            throw new Exception("El área no existe");
        }

        // Contar reportes
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as total
            FROM reportes
            WHERE area = ?
        ");
        $stmt->execute([$area['nombre']]);
        $totalReportes = $stmt->fetch()['total'];

        // Contar demoras
        $stmt = $this->mysql->prepare("
            SELECT COUNT(*) as total
            FROM demoras
            WHERE area = ?
        ");
        $stmt->execute([$area['nombre']]);
        $totalDemoras = $stmt->fetch()['total'];

        // Último reporte
        $stmt = $this->mysql->prepare("
            SELECT MAX(fecha) as ultima_fecha
            FROM reportes
            WHERE area = ?
        ");
        $stmt->execute([$area['nombre']]);
        $ultimaFecha = $stmt->fetch()['ultima_fecha'];

        return [
            'area' => $area,
            'total_reportes' => $totalReportes,
            'total_demoras' => $totalDemoras,
            'ultimo_uso' => $ultimaFecha
        ];
    }
}

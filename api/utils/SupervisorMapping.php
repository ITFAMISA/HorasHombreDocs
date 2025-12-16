<?php
/**
 * SupervisorMapping.php
 *
 * Helper para obtener IDs relacionados de supervisores con registros duplicados
 * Lee dinámicamente desde la tabla supervisor_duplicados (no hardcoded)
 *
 * Uso:
 *   $ids = SupervisorMapping::getRelatedIds($mysql, 68);
 *   // Retorna: [68, 9419] si tiene duplicados, o [68] si no tiene
 *
 * Fecha: 2025-10-28
 */

class SupervisorMapping {

    /**
     * Cache en memoria para evitar consultas repetidas en la misma request
     * @var array
     */
    private static $cache = [];

    /**
     * Obtener todos los IDs relacionados con un supervisor (principal + duplicados)
     *
     * @param PDO $mysql Conexión PDO a MySQL
     * @param int $supervisorId ID del supervisor principal
     * @return array Array de IDs relacionados (siempre incluye el principal)
     *
     * @example
     * // Supervisor con duplicados:
     * getRelatedIds($mysql, 68) → [68, 9419]
     *
     * // Supervisor sin duplicados:
     * getRelatedIds($mysql, 999) → [999]
     */
    public static function getRelatedIds($mysql, $supervisorId) {
        // Validar input
        if (!$supervisorId || !is_numeric($supervisorId)) {
            error_log("SupervisorMapping: ID inválido proporcionado: " . var_export($supervisorId, true));
            return [(int)$supervisorId];
        }

        $supervisorId = (int)$supervisorId;

        // Verificar cache
        $cacheKey = "supervisor_{$supervisorId}";
        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        try {
            // Consultar IDs relacionados desde la BD
            $stmt = $mysql->prepare("
                SELECT id_duplicado
                FROM supervisor_duplicados
                WHERE id_principal = :supervisor_id
                  AND activo = 1
                ORDER BY id_duplicado ASC
            ");

            $stmt->execute(['supervisor_id' => $supervisorId]);
            $results = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Si no hay resultados en la tabla, retornar solo el ID proporcionado
            if (empty($results)) {
                $relatedIds = [$supervisorId];
            } else {
                // Convertir a enteros
                $relatedIds = array_map('intval', $results);
            }

            // Guardar en cache
            self::$cache[$cacheKey] = $relatedIds;

            // Log para debugging (opcional - comentar en producción)
            if (count($relatedIds) > 1) {
                error_log("SupervisorMapping: Supervisor {$supervisorId} tiene " .
                         (count($relatedIds) - 1) . " duplicado(s): " .
                         implode(', ', array_slice($relatedIds, 1)));
            }

            return $relatedIds;

        } catch (PDOException $e) {
            error_log("SupervisorMapping ERROR: " . $e->getMessage());
            // En caso de error, retornar al menos el ID principal
            return [$supervisorId];
        }
    }

    /**
     * Verificar si un supervisor tiene registros duplicados
     *
     * @param PDO $mysql Conexión PDO a MySQL
     * @param int $supervisorId ID del supervisor
     * @return bool True si tiene duplicados, False si no
     */
    public static function hasDuplicates($mysql, $supervisorId) {
        $relatedIds = self::getRelatedIds($mysql, $supervisorId);
        return count($relatedIds) > 1;
    }

    /**
     * Obtener información detallada de un supervisor y sus duplicados
     *
     * @param PDO $mysql Conexión PDO a MySQL
     * @param int $supervisorId ID del supervisor principal
     * @return array Array con información completa
     */
    public static function getDetailedInfo($mysql, $supervisorId) {
        try {
            $stmt = $mysql->prepare("
                SELECT
                    sd.id_principal,
                    sd.id_duplicado,
                    sd.nota,
                    e.nombre_completo,
                    e.ficha
                FROM supervisor_duplicados sd
                INNER JOIN empleados e ON sd.id_duplicado = e.id
                WHERE sd.id_principal = :supervisor_id
                  AND sd.activo = 1
                ORDER BY sd.id_duplicado ASC
            ");

            $stmt->execute(['supervisor_id' => $supervisorId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("SupervisorMapping::getDetailedInfo ERROR: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Limpiar cache (útil para testing o después de modificar la BD)
     */
    public static function clearCache() {
        self::$cache = [];
    }

    /**
     * Obtener todos los supervisores que tienen duplicados
     *
     * @param PDO $mysql Conexión PDO a MySQL
     * @return array Array con información de todos los supervisores con duplicados
     */
    public static function getAllWithDuplicates($mysql) {
        try {
            $stmt = $mysql->query("
                SELECT
                    sd.id_principal,
                    e.nombre_completo,
                    e.ficha,
                    COUNT(*) as total_ids,
                    COUNT(*) - 1 as cantidad_duplicados,
                    GROUP_CONCAT(
                        CASE WHEN sd.id_duplicado != sd.id_principal
                        THEN sd.id_duplicado END
                        ORDER BY sd.id_duplicado
                        SEPARATOR ','
                    ) as ids_duplicados
                FROM supervisor_duplicados sd
                INNER JOIN empleados e ON sd.id_principal = e.id
                WHERE sd.activo = 1
                GROUP BY sd.id_principal, e.nombre_completo, e.ficha
                HAVING COUNT(*) > 1
                ORDER BY sd.id_principal
            ");

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("SupervisorMapping::getAllWithDuplicates ERROR: " . $e->getMessage());
            return [];
        }
    }
}

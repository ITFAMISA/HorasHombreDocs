<?php
/**
 * qr_usuarios_functions.php
 * Funciones para gestionar códigos QR de usuarios
 * Fecha: 2025-01-05
 */

require_once __DIR__ . '/db_connect.php';

// Crear conexión global para este módulo
$conn = connectMySQL();

if (!$conn) {
    error_log("Error: No se pudo conectar a MySQL en qr_usuarios_functions.php");
}

/**
 * Obtener todos los códigos QR con información del empleado
 * @param string $filtro Filtro opcional para buscar por nombre, ficha o ID
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function obtenerCodigosQR($filtro = '') {
    global $conn;

    try {
        $sql = "SELECT
                    uq.id,
                    uq.empleado_id,
                    uq.qr_code,
                    uq.activo,
                    uq.nota,
                    uq.fecha_creacion,
                    uq.fecha_modificacion,
                    e.ficha,
                    e.nombre_completo,
                    e.tipo,
                    e.puesto,
                    e.estatus as empleado_estatus
                FROM usuario_qr uq
                INNER JOIN empleados e ON uq.empleado_id = e.id";

        if (!empty($filtro)) {
            $sql .= " WHERE e.nombre_completo LIKE ?
                      OR e.ficha LIKE ?
                      OR uq.empleado_id LIKE ?
                      OR uq.qr_code LIKE ?";
        }

        $sql .= " ORDER BY e.nombre_completo";

        $stmt = $conn->prepare($sql);

        if (!empty($filtro)) {
            $filtroLike = "%{$filtro}%";
            $stmt->bind_param("ssss", $filtroLike, $filtroLike, $filtroLike, $filtroLike);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $codigos = [];
        while ($row = $result->fetch_assoc()) {
            $codigos[] = $row;
        }

        return ['status' => true, 'data' => $codigos, 'message' => 'OK'];

    } catch (Exception $e) {
        return ['status' => false, 'data' => [], 'message' => $e->getMessage()];
    }
}

/**
 * Obtener un código QR específico por ID
 * @param int $id
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function obtenerCodigoQRPorId($id) {
    global $conn;

    try {
        $sql = "SELECT
                    uq.*,
                    e.ficha,
                    e.nombre_completo,
                    e.tipo,
                    e.puesto
                FROM usuario_qr uq
                INNER JOIN empleados e ON uq.empleado_id = e.id
                WHERE uq.id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return ['status' => false, 'data' => null, 'message' => 'Código QR no encontrado'];
        }

        return ['status' => true, 'data' => $result->fetch_assoc(), 'message' => 'OK'];

    } catch (Exception $e) {
        return ['status' => false, 'data' => null, 'message' => $e->getMessage()];
    }
}

/**
 * Generar un código QR único aleatorio
 * @return string Código QR de 32 caracteres hexadecimales
 */
function generarCodigoQR() {
    global $conn;

    // Generar código hasta que sea único
    do {
        $qrCode = bin2hex(random_bytes(16)); // 32 caracteres hexadecimales

        $stmt = $conn->prepare("SELECT 1 FROM usuario_qr WHERE qr_code = ?");
        $stmt->bind_param("s", $qrCode);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;

    } while ($existe);

    return $qrCode;
}

/**
 * Agregar un nuevo código QR a un empleado
 * @param int $empleadoId
 * @param string $qrCode (opcional, si no se proporciona se genera uno automático)
 * @param string $nota (opcional)
 * @return array ['status' => bool, 'message' => string, 'qr_code' => string]
 */
function agregarCodigoQR($empleadoId, $qrCode = null, $nota = '') {
    global $conn;

    try {
        // Validar que el empleado exista y esté activo
        $stmt = $conn->prepare("SELECT id, nombre_completo, estatus FROM empleados WHERE id = ?");
        $stmt->bind_param("i", $empleadoId);
        $stmt->execute();
        $empleado = $stmt->get_result()->fetch_assoc();

        if (!$empleado) {
            return ['status' => false, 'message' => 'El empleado no existe'];
        }

        if ($empleado['estatus'] !== 'A') {
            return ['status' => false, 'message' => 'El empleado no está activo'];
        }

        // Verificar que el empleado no tenga ya un código QR activo
        $stmt = $conn->prepare("SELECT 1 FROM usuario_qr WHERE empleado_id = ? AND activo = 1");
        $stmt->bind_param("i", $empleadoId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return ['status' => false, 'message' => 'El empleado ya tiene un código QR activo'];
        }

        // Generar código QR si no se proporcionó
        if (empty($qrCode)) {
            $qrCode = generarCodigoQR();
        } else {
            // Validar que el código QR no exista
            $stmt = $conn->prepare("SELECT 1 FROM usuario_qr WHERE qr_code = ?");
            $stmt->bind_param("s", $qrCode);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                return ['status' => false, 'message' => 'El código QR ya existe'];
            }
        }

        // Insertar
        $stmt = $conn->prepare("
            INSERT INTO usuario_qr (empleado_id, qr_code, activo, nota, fecha_creacion)
            VALUES (?, ?, 1, ?, NOW())
        ");

        $stmt->bind_param("iss", $empleadoId, $qrCode, $nota);

        if ($stmt->execute()) {
            return [
                'status' => true,
                'message' => 'Código QR creado exitosamente',
                'qr_code' => $qrCode,
                'id' => $conn->insert_id
            ];
        } else {
            return ['status' => false, 'message' => 'Error al insertar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Actualizar nota de un código QR
 * @param int $id
 * @param string $nota
 * @return array ['status' => bool, 'message' => string]
 */
function actualizarNotaQR($id, $nota) {
    global $conn;

    try {
        $stmt = $conn->prepare("
            UPDATE usuario_qr
            SET nota = ?, fecha_modificacion = NOW()
            WHERE id = ?
        ");

        $stmt->bind_param("si", $nota, $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                return ['status' => true, 'message' => 'Nota actualizada'];
            } else {
                return ['status' => false, 'message' => 'No se encontró el registro o no hubo cambios'];
            }
        } else {
            return ['status' => false, 'message' => 'Error al actualizar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Cambiar estado activo/inactivo de un código QR
 * @param int $id
 * @param int $activo (0 o 1)
 * @return array ['status' => bool, 'message' => string]
 */
function cambiarEstadoQR($id, $activo) {
    global $conn;

    try {
        $stmt = $conn->prepare("
            UPDATE usuario_qr
            SET activo = ?, fecha_modificacion = NOW()
            WHERE id = ?
        ");

        $stmt->bind_param("ii", $activo, $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $mensaje = $activo ? 'Código QR activado' : 'Código QR desactivado';
                return ['status' => true, 'message' => $mensaje];
            } else {
                return ['status' => false, 'message' => 'No se encontró el registro o no hubo cambios'];
            }
        } else {
            return ['status' => false, 'message' => 'Error al actualizar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Eliminar permanentemente un código QR
 * @param int $id
 * @return array ['status' => bool, 'message' => string]
 */
function eliminarCodigoQR($id) {
    global $conn;

    try {
        $stmt = $conn->prepare("DELETE FROM usuario_qr WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                return ['status' => true, 'message' => 'Código QR eliminado permanentemente'];
            } else {
                return ['status' => false, 'message' => 'No se encontró el registro'];
            }
        } else {
            return ['status' => false, 'message' => 'Error al eliminar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Buscar empleados sin código QR asignado
 * @param string $termino Término de búsqueda
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function buscarEmpleadosSinQR($termino = '') {
    global $conn;

    try {
        $sql = "SELECT
                    e.id,
                    e.ficha,
                    e.nombre_completo,
                    e.tipo,
                    e.puesto
                FROM empleados e
                LEFT JOIN usuario_qr uq ON e.id = uq.empleado_id AND uq.activo = 1
                WHERE e.estatus = 'A'
                AND uq.id IS NULL";

        if (!empty($termino)) {
            $sql .= " AND (e.nombre_completo LIKE ? OR e.ficha LIKE ? OR e.id LIKE ?)";
        }

        $sql .= " ORDER BY e.nombre_completo";

        $stmt = $conn->prepare($sql);

        if (!empty($termino)) {
            $terminoLike = "%{$termino}%";
            $stmt->bind_param("sss", $terminoLike, $terminoLike, $terminoLike);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $empleados = [];
        while ($row = $result->fetch_assoc()) {
            $empleados[] = $row;
        }

        return ['status' => true, 'data' => $empleados, 'message' => 'OK'];

    } catch (Exception $e) {
        return ['status' => false, 'data' => [], 'message' => $e->getMessage()];
    }
}

/**
 * Obtener estadísticas de códigos QR
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function obtenerEstadisticasQR() {
    global $conn;

    try {
        // Total, activos e inactivos
        $stmt = $conn->query("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
                SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
            FROM usuario_qr
        ");

        $totales = $stmt->fetch_assoc();

        // Por tipo de empleado
        $stmt = $conn->query("
            SELECT
                e.tipo,
                COUNT(*) as total,
                SUM(CASE WHEN uq.activo = 1 THEN 1 ELSE 0 END) as activos
            FROM usuario_qr uq
            INNER JOIN empleados e ON uq.empleado_id = e.id
            GROUP BY e.tipo
        ");

        $porTipo = [];
        while ($row = $stmt->fetch_assoc()) {
            $porTipo[] = $row;
        }

        return [
            'status' => true,
            'data' => [
                'totales' => $totales,
                'por_tipo' => $porTipo
            ],
            'message' => 'OK'
        ];

    } catch (Exception $e) {
        return ['status' => false, 'data' => null, 'message' => $e->getMessage()];
    }
}

/**
 * Verificar si un código QR es válido y obtener el empleado asociado
 * @param string $qrCode
 * @return array|null Datos del empleado o null si no existe/inactivo
 */
function validarCodigoQR($qrCode) {
    global $conn;

    try {
        $stmt = $conn->prepare("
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

        $stmt->bind_param("s", $qrCode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        return $result->fetch_assoc();

    } catch (Exception $e) {
        error_log("Error validando código QR: " . $e->getMessage());
        return null;
    }
}

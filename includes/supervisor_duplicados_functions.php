<?php
// includes/supervisor_duplicados_functions.php
// Funciones para gestionar supervisores duplicados

require_once __DIR__ . '/db_connect.php';

// Crear conexión global para este módulo
$conn = connectMySQL();

if (!$conn) {
    error_log("Error: No se pudo conectar a MySQL en supervisor_duplicados_functions.php");
}

/**
 * Obtiene resumen de supervisores con duplicados (agrupado por id_principal)
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function obtenerResumenSupervisores() {
    global $conn;

    try {
        $sql = "SELECT
                    sd.id_principal,
                    e.nombre_completo AS nombre_principal,
                    e.ficha AS ficha_principal,
                    e.puesto AS puesto_principal,
                    COUNT(sd.id_duplicado) AS total_duplicados,
                    SUM(CASE WHEN sd.activo = 1 THEN 1 ELSE 0 END) AS duplicados_activos
                FROM supervisor_duplicados sd
                LEFT JOIN empleados e ON sd.id_principal = e.id
                GROUP BY sd.id_principal
                ORDER BY e.nombre_completo";

        $result = $conn->query($sql);

        if (!$result) {
            return ['status' => false, 'data' => [], 'message' => 'Error en query: ' . $conn->error];
        }

        $resumen = [];
        while ($row = $result->fetch_assoc()) {
            $resumen[] = $row;
        }

        return ['status' => true, 'data' => $resumen, 'message' => 'OK'];

    } catch (Exception $e) {
        return ['status' => false, 'data' => [], 'message' => $e->getMessage()];
    }
}

/**
 * Obtiene detalle completo de todos los duplicados
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function obtenerSupervisoresDuplicados() {
    global $conn;

    try {
        $sql = "SELECT
                    sd.id_principal,
                    sd.id_duplicado,
                    sd.nota,
                    sd.activo,
                    sd.fecha_creacion,
                    sd.fecha_modificacion,
                    ep.nombre_completo AS nombre_principal,
                    ep.ficha AS ficha_principal,
                    ed.nombre_completo AS nombre_duplicado,
                    ed.ficha AS ficha_duplicado,
                    GROUP_CONCAT(c.nombre ORDER BY c.nombre SEPARATOR ', ') AS cuadrillas_duplicado
                FROM supervisor_duplicados sd
                LEFT JOIN empleados ep ON sd.id_principal = ep.id
                LEFT JOIN empleados ed ON sd.id_duplicado = ed.id
                LEFT JOIN cuadrilla_miembros cm ON ed.id = cm.empleado_id
                LEFT JOIN cuadrillas c ON cm.cuadrilla_id = c.id
                GROUP BY sd.id_principal, sd.id_duplicado, sd.nota, sd.activo,
                         sd.fecha_creacion, sd.fecha_modificacion,
                         ep.nombre_completo, ep.ficha,
                         ed.nombre_completo, ed.ficha
                ORDER BY sd.id_principal, sd.id_duplicado";

        $result = $conn->query($sql);

        if (!$result) {
            return ['status' => false, 'data' => [], 'message' => 'Error en query: ' . $conn->error];
        }

        $duplicados = [];
        while ($row = $result->fetch_assoc()) {
            $duplicados[] = $row;
        }

        return ['status' => true, 'data' => $duplicados, 'message' => 'OK'];

    } catch (Exception $e) {
        return ['status' => false, 'data' => [], 'message' => $e->getMessage()];
    }
}

/**
 * Agregar un nuevo duplicado
 * @param int $idPrincipal
 * @param int $idDuplicado
 * @param string $nota
 * @return array ['status' => bool, 'message' => string]
 */
function agregarDuplicado($idPrincipal, $idDuplicado, $nota = '') {
    global $conn;

    try {
        // Validar que el ID principal exista y sea supervisor
        $sqlCheckPrincipal = "SELECT id, nombre_completo, tipo FROM empleados WHERE id = ? AND estatus = 'A'";
        $stmt = $conn->prepare($sqlCheckPrincipal);
        $stmt->bind_param("i", $idPrincipal);
        $stmt->execute();
        $resultPrincipal = $stmt->get_result();

        if ($resultPrincipal->num_rows === 0) {
            return ['status' => false, 'message' => 'El ID principal no existe o no está activo'];
        }

        $principal = $resultPrincipal->fetch_assoc();
        if ($principal['tipo'] !== 'supervisor') {
            return ['status' => false, 'message' => 'El ID principal debe ser un supervisor (actualmente es: ' . $principal['tipo'] . ')'];
        }

        // Validar que el ID duplicado exista
        $sqlCheckDuplicado = "SELECT id, nombre_completo FROM empleados WHERE id = ? AND estatus = 'A'";
        $stmt = $conn->prepare($sqlCheckDuplicado);
        $stmt->bind_param("i", $idDuplicado);
        $stmt->execute();
        $resultDuplicado = $stmt->get_result();

        if ($resultDuplicado->num_rows === 0) {
            return ['status' => false, 'message' => 'El ID duplicado no existe o no está activo'];
        }

        // Verificar que no exista ya
        $sqlExiste = "SELECT 1 FROM supervisor_duplicados WHERE id_principal = ? AND id_duplicado = ?";
        $stmt = $conn->prepare($sqlExiste);
        $stmt->bind_param("ii", $idPrincipal, $idDuplicado);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            return ['status' => false, 'message' => 'Este duplicado ya existe'];
        }

        // Insertar
        $sqlInsert = "INSERT INTO supervisor_duplicados (id_principal, id_duplicado, nota, activo, fecha_creacion)
                      VALUES (?, ?, ?, 1, NOW())";
        $stmt = $conn->prepare($sqlInsert);
        $stmt->bind_param("iis", $idPrincipal, $idDuplicado, $nota);

        if ($stmt->execute()) {
            return ['status' => true, 'message' => 'Duplicado agregado exitosamente'];
        } else {
            return ['status' => false, 'message' => 'Error al insertar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Editar nota de un duplicado
 * @param int $idPrincipal
 * @param int $idDuplicado
 * @param string $nota
 * @return array ['status' => bool, 'message' => string]
 */
function editarNota($idPrincipal, $idDuplicado, $nota) {
    global $conn;

    try {
        $sql = "UPDATE supervisor_duplicados
                SET nota = ?, fecha_modificacion = NOW()
                WHERE id_principal = ? AND id_duplicado = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $nota, $idPrincipal, $idDuplicado);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                return ['status' => true, 'message' => 'Nota actualizada'];
            } else {
                return ['status' => false, 'message' => 'No se encontró el registro'];
            }
        } else {
            return ['status' => false, 'message' => 'Error al actualizar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Cambiar estado activo/inactivo (soft delete)
 * @param int $idPrincipal
 * @param int $idDuplicado
 * @param int $activo (0 o 1)
 * @return array ['status' => bool, 'message' => string]
 */
function cambiarEstado($idPrincipal, $idDuplicado, $activo) {
    global $conn;

    try {
        $sql = "UPDATE supervisor_duplicados
                SET activo = ?, fecha_modificacion = NOW()
                WHERE id_principal = ? AND id_duplicado = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $activo, $idPrincipal, $idDuplicado);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $mensaje = $activo ? 'Duplicado activado' : 'Duplicado desactivado';
                return ['status' => true, 'message' => $mensaje];
            } else {
                return ['status' => false, 'message' => 'No se encontró el registro'];
            }
        } else {
            return ['status' => false, 'message' => 'Error al actualizar: ' . $conn->error];
        }

    } catch (Exception $e) {
        return ['status' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Eliminar permanentemente un duplicado
 * @param int $idPrincipal
 * @param int $idDuplicado
 * @return array ['status' => bool, 'message' => string]
 */
function eliminarDuplicado($idPrincipal, $idDuplicado) {
    global $conn;

    try {
        // Verificar que no sea el único registro del supervisor
        $sqlCount = "SELECT COUNT(*) as total FROM supervisor_duplicados WHERE id_principal = ?";
        $stmt = $conn->prepare($sqlCount);
        $stmt->bind_param("i", $idPrincipal);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if ($result['total'] <= 1) {
            return ['status' => false, 'message' => 'No se puede eliminar el único registro del supervisor'];
        }

        // Eliminar
        $sqlDelete = "DELETE FROM supervisor_duplicados WHERE id_principal = ? AND id_duplicado = ?";
        $stmt = $conn->prepare($sqlDelete);
        $stmt->bind_param("ii", $idPrincipal, $idDuplicado);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                return ['status' => true, 'message' => 'Duplicado eliminado permanentemente'];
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
 * Buscar empleados para autocompletar (tipo supervisor o trabajador)
 * @param string $term
 * @return array ['status' => bool, 'data' => array, 'message' => string]
 */
function buscarEmpleados($term) {
    global $conn;

    try {
        $searchTerm = "%{$term}%";
        $sql = "SELECT id, nombre_completo AS nombre, ficha, tipo
                FROM empleados
                WHERE (nombre_completo LIKE ? OR ficha LIKE ? OR id LIKE ?)
                AND estatus = 'A'
                ORDER BY nombre_completo
                LIMIT 20";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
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

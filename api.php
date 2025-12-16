<?php
// api.php - API para manejar las operaciones CRUD
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

// Obtener método HTTP y datos
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

// Inicializar base de datos y clase Reporte
$database = new Database();
$db = $database->getConnection();
$reporte = new Reporte($db);

// Respuesta por defecto
$response = array('success' => false, 'message' => '', 'data' => null);

try {
    switch ($method) {
        case 'GET':
            handleGet();
            break;
        case 'POST':
            handlePost();
            break;
        default:
            $response['message'] = 'Método no permitido';
            break;
    }
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);

function handleGet() {
    global $reporte, $response;
    
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'read':
            $stmt = $reporte->leer();
            $reportes = array();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $reportes[] = array(
                    'id' => $row['id'],
                    'supervisor_id' => $row['supervisor_id'],
                    'area' => $row['area'],
                    'asistencia' => $row['asistencia'],
                    'fecha' => $row['fecha'],
                    'actividades' => $row['actividades'],
                    'fecha_creacion' => $row['fecha_creacion']
                );
            }
            
            $response['success'] = true;
            $response['data'] = $reportes;
            $response['message'] = 'Reportes obtenidos correctamente';
            break;
            
        case 'read_one':
            $id = $_GET['id'] ?? 0;
            $reporte->id = $id;
            
            if ($reporte->leerUno()) {
                $response['success'] = true;
                $response['data'] = array(
                    'id' => $reporte->id,
                    'supervisor_id' => $reporte->supervisor_id,
                    'area' => $reporte->area,
                    'asistencia' => $reporte->asistencia,
                    'fecha' => $reporte->fecha,
                    'actividades' => $reporte->actividades,
                    'fecha_creacion' => $reporte->fecha_creacion
                );
                $response['message'] = 'Reporte encontrado';
            } else {
                $response['message'] = 'Reporte no encontrado';
            }
            break;
            
        case 'stats':
            handleStats();
            break;
            
        default:
            $response['message'] = 'Acción no especificada';
            break;
    }
}

function handlePost() {
    global $reporte, $response, $input;
    
    if (!$input || !isset($input['action'])) {
        $response['message'] = 'Datos inválidos';
        return;
    }
    
    $action = $input['action'];
    $data = $input['data'] ?? array();
    
    switch ($action) {
        case 'create':
            if (validateReporteData($data)) {
                $reporte->supervisor_id = $data['supervisor_id'];
                $reporte->area = $data['area'];
                $reporte->asistencia = $data['asistencia'];
                $reporte->fecha = $data['fecha'];
                $reporte->actividades = $data['actividades'];
                
                if ($reporte->crear()) {
                    $response['success'] = true;
                    $response['message'] = 'Reporte creado correctamente';
                } else {
                    $response['message'] = 'Error al crear el reporte';
                }
            } else {
                $response['message'] = 'Datos de reporte inválidos';
            }
            break;
            
        case 'update':
            if (isset($data['id'])) {
                $reporte->id = $data['id'];
                
                // Obtener datos actuales del reporte para conservar valores no enviados
                if ($reporte->leerUno()) {
                    // Solo actualizar campos que se envían y no están vacíos
                    $campos_a_actualizar = array();
                    
                    if (isset($data['supervisor_id']) && !empty($data['supervisor_id'])) {
                        $reporte->supervisor_id = $data['supervisor_id'];
                        $campos_a_actualizar[] = 'supervisor_id';
                    }
                    
                    if (isset($data['area']) && !empty($data['area'])) {
                        $reporte->area = $data['area'];
                        $campos_a_actualizar[] = 'area';
                    }
                    
                    if (isset($data['asistencia']) && $data['asistencia'] !== '') {
                        $reporte->asistencia = $data['asistencia'];
                        $campos_a_actualizar[] = 'asistencia';
                    }
                    
                    if (isset($data['fecha']) && !empty($data['fecha'])) {
                        $reporte->fecha = $data['fecha'];
                        $campos_a_actualizar[] = 'fecha';
                    }
                    
                    if (isset($data['actividades']) && !empty($data['actividades'])) {
                        $reporte->actividades = $data['actividades'];
                        $campos_a_actualizar[] = 'actividades';
                    }
                    
                    // Validar solo los campos que se van a actualizar
                    if (!empty($campos_a_actualizar) && validateUpdateData($data, $campos_a_actualizar)) {
                        if ($reporte->actualizar($campos_a_actualizar)) {
                            $response['success'] = true;
                            $response['message'] = 'Reporte actualizado correctamente';
                        } else {
                            $response['message'] = 'Error al actualizar el reporte';
                        }
                    } else {
                        $response['message'] = empty($campos_a_actualizar) ? 'No hay campos para actualizar' : 'Datos de actualización inválidos';
                    }
                } else {
                    $response['message'] = 'Reporte no encontrado';
                }
            } else {
                $response['message'] = 'ID de reporte faltante';
            }
            break;
            
        case 'delete':
            if (isset($data['id'])) {
                $reporte->id = $data['id'];
                
                if ($reporte->eliminar()) {
                    $response['success'] = true;
                    $response['message'] = 'Reporte eliminado correctamente';
                } else {
                    $response['message'] = 'Error al eliminar el reporte';
                }
            } else {
                $response['message'] = 'ID de reporte faltante';
            }
            break;
            
        default:
            $response['message'] = 'Acción no válida';
            break;
    }
}

function handleStats() {
    global $db, $response;
    
    try {
        // Total de reportes
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM reportes");
        $stmt->execute();
        $totalReportes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Reportes de hoy
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM reportes WHERE fecha = CURDATE()");
        $stmt->execute();
        $reportesHoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Promedio de asistencia
        $stmt = $db->prepare("SELECT AVG(asistencia) as promedio FROM reportes");
        $stmt->execute();
        $promedioAsistencia = round($stmt->fetch(PDO::FETCH_ASSOC)['promedio'] ?? 0);
        
        // Áreas únicas
        $stmt = $db->prepare("SELECT COUNT(DISTINCT area) as total FROM reportes");
        $stmt->execute();
        $areasActivas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Reportes por área
        $stmt = $db->prepare("SELECT area, COUNT(*) as total FROM reportes GROUP BY area ORDER BY total DESC");
        $stmt->execute();
        $reportesPorArea = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Asistencia por mes
        $stmt = $db->prepare("
            SELECT 
                DATE_FORMAT(fecha, '%Y-%m') as mes,
                AVG(asistencia) as promedio_asistencia,
                COUNT(*) as total_reportes
            FROM reportes 
            WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(fecha, '%Y-%m')
            ORDER BY mes DESC
        ");
        $stmt->execute();
        $asistenciaPorMes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['data'] = array(
            'totalReportes' => $totalReportes,
            'reportesHoy' => $reportesHoy,
            'promedioAsistencia' => $promedioAsistencia,
            'areasActivas' => $areasActivas,
            'reportesPorArea' => $reportesPorArea,
            'asistenciaPorMes' => $asistenciaPorMes
        );
        $response['message'] = 'Estadísticas obtenidas correctamente';
        
    } catch (Exception $e) {
        $response['message'] = 'Error al obtener estadísticas: ' . $e->getMessage();
    }
}

// Función para validar datos de actualización (campos opcionales)
function validateUpdateData($data, $campos_a_actualizar) {
    foreach ($campos_a_actualizar as $campo) {
        switch ($campo) {
            case 'supervisor_id':
                if (isset($data['supervisor_id']) && (!is_numeric($data['supervisor_id']) || $data['supervisor_id'] <= 0)) {
                    return false;
                }
                break;
                
            case 'asistencia':
                if (isset($data['asistencia']) && (!is_numeric($data['asistencia']) || $data['asistencia'] < 0)) {
                    return false;
                }
                break;
                
            case 'fecha':
                if (isset($data['fecha']) && !empty($data['fecha'])) {
                    $fecha = DateTime::createFromFormat('Y-m-d', $data['fecha']);
                    if (!$fecha || $fecha->format('Y-m-d') !== $data['fecha']) {
                        return false;
                    }
                }
                break;
                
            case 'area':
                // Validación eliminada - Las áreas ahora se gestionan dinámicamente desde la BD
                // Solo verificar que el campo no esté vacío si se proporciona
                if (isset($data['area']) && empty(trim($data['area']))) {
                    return false;
                }
                break;
                
            case 'actividades':
                if (isset($data['actividades']) && strlen($data['actividades']) > 1000) {
                    return false;
                }
                break;
        }
    }
    
    return true;
}

function validateReporteData($data) {
    // Validar que todos los campos requeridos estén presentes
    $required_fields = ['supervisor_id', 'area', 'asistencia', 'fecha', 'actividades'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            return false;
        }
    }
    
    // Validar tipos de datos
    if (!is_numeric($data['supervisor_id']) || $data['supervisor_id'] <= 0) {
        return false;
    }
    
    if (!is_numeric($data['asistencia']) || $data['asistencia'] < 0) {
        return false;
    }
    
    // Validar formato de fecha
    $fecha = DateTime::createFromFormat('Y-m-d', $data['fecha']);
    if (!$fecha || $fecha->format('Y-m-d') !== $data['fecha']) {
        return false;
    }
    
    // Validación de área eliminada - Las áreas ahora se gestionan dinámicamente desde la BD
    // Solo verificar que no esté vacío
    if (empty(trim($data['area']))) {
        return false;
    }
    
    // Validar longitud de actividades
    if (strlen($data['actividades']) > 1000) {
        return false;
    }
    
    return true;
}

// Función para limpiar entrada
function limpiarEntrada($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Función para log de errores (opcional)
function logError($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    file_put_contents('error.log', $logMessage, FILE_APPEND | LOCK_EX);
}
?>
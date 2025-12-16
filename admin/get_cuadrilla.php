<?php
// admin/get_cuadrilla.php
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Si se solicita por supervisor
if (isset($_GET['supervisor_id']) && !empty($_GET['supervisor_id'])) {
    $supervisorId = $_GET['supervisor_id'];
    
    // Obtener cuadrilla del supervisor
    $conn = connectMySQL();
    if (!$conn) {
        echo json_encode([
            'status' => false,
            'message' => 'Error de conexión a la base de datos'
        ]);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id FROM cuadrillas WHERE supervisor_id = ? LIMIT 1");
    $stmt->bind_param('i', $supervisorId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $cuadrilla = $result->fetch_assoc();
        $cuadrillaId = $cuadrilla['id'];
        $stmt->close();
        
        // Ahora obtener los miembros
        $miembros = obtenerMiembrosCuadrilla($cuadrillaId);
        
        if ($miembros['status']) {
            echo json_encode([
                'status' => true,
                'data' => $miembros['data']
            ]);
        } else {
            echo json_encode([
                'status' => false,
                'message' => 'Error al obtener miembros de la cuadrilla'
            ]);
        }
    } else {
        echo json_encode([
            'status' => false,
            'message' => 'No se encontró una cuadrilla para este supervisor'
        ]);
    }
    
    closeMySQL($conn);
    exit;
}

// Si se solicita una cuadrilla específica
if (isset($_GET['cuadrilla_id']) && !empty($_GET['cuadrilla_id'])) {
    $cuadrillaId = $_GET['cuadrilla_id'];
    
    $conn = connectMySQL();
    if (!$conn) {
        echo json_encode([
            'status' => false,
            'message' => 'Error de conexión a la base de datos'
        ]);
        exit;
    }
    
    // Obtener información de la cuadrilla
    $stmt = $conn->prepare("SELECT * FROM cuadrillas WHERE id = ?");
    $stmt->bind_param('i', $cuadrillaId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $cuadrilla = $result->fetch_assoc();
        $stmt->close();
        
        // Obtener miembros de la cuadrilla
        $miembros = obtenerMiembrosCuadrilla($cuadrillaId);
        
        if ($miembros['status']) {
            echo json_encode([
                'status' => true,
                'data' => [
                    'cuadrilla' => $cuadrilla,
                    'miembros' => $miembros['data']
                ]
            ]);
        } else {
            echo json_encode([
                'status' => false,
                'message' => 'Error al obtener miembros de la cuadrilla'
            ]);
        }
    } else {
        echo json_encode([
            'status' => false,
            'message' => 'Cuadrilla no encontrada'
        ]);
    }
    
    closeMySQL($conn);
    exit;
}

// Si no se proporciona ningún parámetro válido
echo json_encode([
    'status' => false,
    'message' => 'Parámetros incorrectos'
]);
<?php
// admin/guardar_cuadrilla.php
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar datos
    if (empty($_POST['nombre']) || empty($_POST['supervisor_id'])) {
        header('Location: cuadrillas.php?error=1&msg=Datos+incompletos');
        exit;
    }
    
    $nombre = $_POST['nombre'];
    $supervisorId = $_POST['supervisor_id'];
    $miembros = isset($_POST['miembros']) ? $_POST['miembros'] : [];
    $cuadrillaId = isset($_POST['id']) ? $_POST['id'] : null;
    
    if ($cuadrillaId) {
        // Actualizar cuadrilla existente
        // Primero eliminar miembros actuales y luego añadir los nuevos
        $conn = connectMySQL();
        
        if (!$conn) {
            header('Location: cuadrillas.php?error=2&msg=Error+de+conexión');
            exit;
        }
        
        try {
            // Comenzar transacción
            $conn->begin_transaction();
            
            // Actualizar datos básicos
            $stmt = $conn->prepare("UPDATE cuadrillas SET nombre = ?, supervisor_id = ? WHERE id = ?");
            $stmt->bind_param('sii', $nombre, $supervisorId, $cuadrillaId);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al actualizar cuadrilla: " . $stmt->error);
            }
            
            $stmt->close();
            
            // Eliminar miembros actuales
            $stmt = $conn->prepare("DELETE FROM cuadrilla_miembros WHERE cuadrilla_id = ?");
            $stmt->bind_param('i', $cuadrillaId);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al eliminar miembros actuales: " . $stmt->error);
            }
            
            $stmt->close();
            
            // Añadir nuevos miembros
            if (!empty($miembros)) {
                $stmt = $conn->prepare("INSERT INTO cuadrilla_miembros (cuadrilla_id, empleado_id) VALUES (?, ?)");
                
                foreach ($miembros as $miembroId) {
                    $stmt->bind_param('ii', $cuadrillaId, $miembroId);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Error al añadir miembro: " . $stmt->error);
                    }
                }
                
                $stmt->close();
            }
            
            // Confirmar transacción
            $conn->commit();
            
            closeMySQL($conn);
            
            header('Location: cuadrillas.php?success=1&msg=Cuadrilla+actualizada+correctamente');
            exit;
            
        } catch (Exception $e) {
            // Rollback en caso de error
            $conn->rollback();
            closeMySQL($conn);
            
            header('Location: cuadrillas.php?error=3&msg=' . urlencode($e->getMessage()));
            exit;
        }
    } else {
        // Crear nueva cuadrilla
        $resultado = crearCuadrilla($nombre, $supervisorId, $miembros);
        
        if ($resultado['status']) {
            header('Location: cuadrillas.php?success=1&msg=Cuadrilla+creada+correctamente');
            exit;
        } else {
            header('Location: cuadrillas.php?error=4&msg=' . urlencode($resultado['message']));
            exit;
        }
    }
    
} else {
    // Si no es POST, redireccionar
    header('Location: cuadrillas.php');
    exit;
}
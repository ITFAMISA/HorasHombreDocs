<?php
// validate_migration.php - Script para validar migración de tiempo_reparacion
// Ejecutar después de aplicar migration_tiempo_reparacion_individual.sql

require_once 'config/Database.php';
require_once 'utils/ApiResponse.php';

header('Content-Type: application/json');

try {
    $db = new Database();
    $mysql = $db->getMySQLConnection();
    
    $validaciones = [];
    
    // 1. Verificar que la columna tiempo_reparacion existe
    $stmt = $mysql->prepare("
        SELECT COUNT(*) as existe 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = 'sistema_produccion' 
        AND TABLE_NAME = 'reporte_detalles' 
        AND COLUMN_NAME = 'tiempo_reparacion'
    ");
    $stmt->execute();
    $columnaExiste = $stmt->fetch()['existe'] > 0;
    
    $validaciones['columna_tiempo_reparacion'] = [
        'existe' => $columnaExiste,
        'status' => $columnaExiste ? 'OK' : 'ERROR'
    ];
    
    // 2. Verificar migración de datos
    if ($columnaExiste) {
        // Comparar totales antes y después
        $stmt = $mysql->prepare("
            SELECT 
                COUNT(*) as reportes_con_reparacion_migrada,
                SUM(tiempo_reparacion) as total_tiempo_migrado
            FROM reporte_detalles 
            WHERE tiempo_reparacion > 0
        ");
        $stmt->execute();
        $migracion = $stmt->fetch();
        
        // Verificar tabla backup
        $stmt = $mysql->prepare("
            SELECT 
                COUNT(*) as reportes_originales,
                SUM(tiempo_reparacion) as total_tiempo_original
            FROM reporte_reparaciones_backup
        ");
        $stmt->execute();
        $original = $stmt->fetch();
        
        $validaciones['migracion_datos'] = [
            'reportes_originales' => $original['reportes_originales'] ?? 0,
            'total_original' => $original['total_tiempo_original'] ?? 0,
            'reportes_migrados' => $migracion['reportes_con_reparacion_migrada'],
            'total_migrado' => $migracion['total_tiempo_migrado'],
            'status' => 'OK'
        ];
    }
    
    // 3. Verificar vista actualizada
    $stmt = $mysql->prepare("
        SELECT COUNT(*) as existe 
        FROM INFORMATION_SCHEMA.VIEWS 
        WHERE TABLE_SCHEMA = 'sistema_produccion' 
        AND TABLE_NAME = 'vista_tiempos_por_ot'
    ");
    $stmt->execute();
    $vistaExiste = $stmt->fetch()['existe'] > 0;
    
    // Verificar si la vista incluye tiempo_reparacion
    if ($vistaExiste) {
        $stmt = $mysql->prepare("
            SELECT COUNT(*) as tiene_reparacion 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = 'sistema_produccion' 
            AND TABLE_NAME = 'vista_tiempos_por_ot' 
            AND COLUMN_NAME = 'total_tiempo_reparacion'
        ");
        $stmt->execute();
        $vistaActualizada = $stmt->fetch()['tiene_reparacion'] > 0;
        
        $validaciones['vista_actualizada'] = [
            'existe' => $vistaExiste,
            'incluye_reparacion' => $vistaActualizada,
            'status' => $vistaActualizada ? 'OK' : 'PENDIENTE'
        ];
    }
    
    // 4. Test de consulta completa
    if ($columnaExiste) {
        $stmt = $mysql->prepare("
            SELECT 
                reporte_id,
                ot_codigo,
                COUNT(*) as empleados,
                SUM(tiempo_ordinario) as total_ordinario,
                SUM(tiempo_extra) as total_extra,
                SUM(tiempo_reparacion) as total_reparacion,
                SUM(tiempo_ordinario + tiempo_extra + tiempo_reparacion) as total_general
            FROM reporte_detalles 
            WHERE tiempo_reparacion > 0
            GROUP BY reporte_id, ot_codigo
            LIMIT 5
        ");
        $stmt->execute();
        $ejemplos = $stmt->fetchAll();
        
        $validaciones['test_consulta'] = [
            'status' => 'OK',
            'ejemplos' => $ejemplos
        ];
    }
    
    // 5. Verificar índices
    $stmt = $mysql->prepare("
        SELECT COUNT(*) as existe 
        FROM INFORMATION_SCHEMA.STATISTICS 
        WHERE TABLE_SCHEMA = 'sistema_produccion' 
        AND TABLE_NAME = 'reporte_detalles' 
        AND INDEX_NAME = 'idx_reporte_detalles_tiempo_reparacion'
    ");
    $stmt->execute();
    $indiceExiste = $stmt->fetch()['existe'] > 0;
    
    $validaciones['indices'] = [
        'tiempo_reparacion_index' => $indiceExiste,
        'status' => $indiceExiste ? 'OK' : 'PENDIENTE'
    ];
    
    // Resumen general
    $todoOK = $columnaExiste && $vistaActualizada && $indiceExiste;
    $validaciones['resumen'] = [
        'migracion_completa' => $todoOK,
        'status' => $todoOK ? 'SUCCESS' : 'PENDING',
        'recomendaciones' => $todoOK ? 
            ['La migración se completó exitosamente. Puedes proceder a actualizar el frontend.'] :
            ['Ejecuta el script migration_tiempo_reparacion_individual.sql', 'Verifica que no haya errores en los logs']
    ];
    
    echo ApiResponse::success($validaciones, "Validación de migración completada");
    
} catch (Exception $e) {
    echo ApiResponse::serverError("Error validando migración: " . $e->getMessage());
}
?>
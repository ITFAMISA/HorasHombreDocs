<?php
// test_excel_export_ot3570.php - Script to test Excel export for OT 3570
require_once 'includes/functions.php';
require_once 'includes/functions_update.php';

$otCodigo = '3570';
$fechaInicio = '2025-06-01';
$fechaFin = '2025-08-31';

echo "<h1>Test Excel Export Logic para OT $otCodigo</h1>\n";
echo "<p><strong>Período:</strong> $fechaInicio a $fechaFin</p>\n";

// Usar exactamente la misma función que el Excel export
function obtenerReporteSupervisorOT_Excel($fechaInicio, $fechaFin, $supervisorIds = []) {
    $conn = connectMySQL();
    if (!$conn) {
        return [
            'status' => false,
            'message' => 'Error al conectar con la base de datos'
        ];
    }
    
    $whereConditions = ["r.fecha BETWEEN ? AND ?"];
    $paramTypes = 'ss';
    $params = [$fechaInicio, $fechaFin];
    
    if (!empty($supervisorIds)) {
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $whereConditions[] = "r.supervisor_id IN ($placeholders)";
        
        foreach ($supervisorIds as $id) {
            $params[] = $id;
            $paramTypes .= 'i';
        }
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $sql = "SELECT 
                e.ficha AS supervisor_ficha,
                e.nombre_completo AS supervisor_nombre,
                rd.ot_codigo AS orden_trabajo,
                SUM(rd.tiempo_ordinario) AS total_tiempo_ordinario_minutos,
                SUM(rd.tiempo_extra) AS total_tiempo_extra_minutos,
                SUM(rd.tiempo_ordinario + rd.tiempo_extra) AS total_tiempo_minutos,
                ROUND(SUM(rd.tiempo_ordinario + rd.tiempo_extra) / 60.0, 2) AS total_horas,
                COUNT(DISTINCT rd.empleado_id) AS total_empleados,
                COUNT(DISTINCT r.fecha) AS dias_trabajados,
                r.area AS area_trabajo,
                MIN(r.fecha) AS fecha_inicio_trabajo,
                MAX(r.fecha) AS fecha_fin_trabajo,
                COALESCE(otm.es_tiempo_muerto, 0) as es_tiempo_muerto
            FROM reportes r
            JOIN empleados e ON r.supervisor_id = e.id
            JOIN reporte_detalles rd ON r.id = rd.reporte_id
            LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
            WHERE $whereClause
            GROUP BY 
                r.supervisor_id, 
                rd.ot_codigo, 
                r.area,
                e.ficha,
                e.nombre_completo,
                otm.es_tiempo_muerto
            ORDER BY 
                e.nombre_completo,
                total_horas DESC,
                rd.ot_codigo";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $datos = [];
    $otsUnicas = [];
    
    // Recolectar datos y OTs únicas
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
        $otsUnicas[$row['orden_trabajo']] = true;
    }
    
    $stmt->close();
    closeMySQL($conn);
    
    return [
        'status' => true,
        'data' => $datos
    ];
}

function crearMatrizCruzada($datos) {
    $matriz = [];
    $supervisores = [];
    $ots = [];
    $otsInfo = [];
    
    // Recopilar supervisores únicos y OTs únicas
    foreach ($datos as $registro) {
        $supervisores[$registro['supervisor_nombre']] = true;
        $ots[$registro['orden_trabajo']] = true;
        $otsInfo[$registro['orden_trabajo']] = [
            'codigo' => $registro['orden_trabajo'],
            'nombre_equipo' => $registro['nombre_equipo'] ?? ''
        ];
    }
    
    $supervisores = array_keys($supervisores);
    $ots = array_keys($ots);
    sort($supervisores);
    sort($ots);
    
    // Inicializar matriz
    foreach ($ots as $ot) {
        $matriz[$ot] = [];
        foreach ($supervisores as $supervisor) {
            $matriz[$ot][$supervisor] = 0;
        }
    }
    
    // Llenar matriz con datos
    foreach ($datos as $registro) {
        $matriz[$registro['orden_trabajo']][$registro['supervisor_nombre']] = $registro['total_horas'];
    }
    
    return [
        'matriz' => $matriz,
        'supervisores' => $supervisores,
        'ots' => $ots,
        'ots_info' => $otsInfo
    ];
}

// Obtener datos como lo hace el Excel
$resultado = obtenerReporteSupervisorOT_Excel($fechaInicio, $fechaFin, []);
$datos = $resultado['status'] ? $resultado['data'] : [];

// Filtrar solo OT 3570
$datos_3570 = array_filter($datos, function($row) use ($otCodigo) {
    return $row['orden_trabajo'] === $otCodigo;
});

echo "<h2>Datos originales para OT $otCodigo:</h2>\n";
echo "<p><strong>Registros encontrados:</strong> " . count($datos_3570) . "</p>\n";

if (empty($datos_3570)) {
    echo "<div style='color: red; background: #ffe6e6; padding: 15px; border: 1px solid red;'>";
    echo "<h3>🚨 PROBLEMA ENCONTRADO:</h3>";
    echo "<p>¡No se encontraron registros para OT $otCodigo en el Excel export!</p>";
    echo "<p>Esto significa que <strong>el Excel está filtrando o excluyendo la OT 3570</strong>.</p>";
    echo "</div>\n";
    
    // Veamos todas las OTs disponibles
    echo "<h3>OTs disponibles en el período:</h3>\n";
    $ots_disponibles = array_unique(array_column($datos, 'orden_trabajo'));
    sort($ots_disponibles);
    echo "<ul>\n";
    foreach ($ots_disponibles as $ot) {
        $registros_ot = array_filter($datos, function($row) use ($ot) {
            return $row['orden_trabajo'] === $ot;
        });
        $total_horas_ot = array_sum(array_column($registros_ot, 'total_horas'));
        echo "<li><strong>$ot</strong>: " . number_format($total_horas_ot, 2) . " horas (" . count($registros_ot) . " registros)</li>\n";
    }
    echo "</ul>\n";
    
} else {
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Supervisor</th><th>Ficha</th><th>Área</th><th>Empleados</th><th>Días</th><th>Horas</th></tr>\n";
    
    $total_horas_excel = 0;
    foreach ($datos_3570 as $registro) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($registro['supervisor_nombre']) . "</td>";
        echo "<td>" . $registro['supervisor_ficha'] . "</td>";
        echo "<td>" . htmlspecialchars($registro['area_trabajo']) . "</td>";
        echo "<td>" . $registro['total_empleados'] . "</td>";
        echo "<td>" . $registro['dias_trabajados'] . "</td>";
        echo "<td><strong>" . number_format($registro['total_horas'], 2) . "</strong></td>";
        echo "</tr>\n";
        $total_horas_excel += $registro['total_horas'];
    }
    
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<td colspan='5'><strong>TOTAL</strong></td>";
    echo "<td><strong>" . number_format($total_horas_excel, 2) . "</strong></td>";
    echo "</tr>\n";
    echo "</table>\n";
    
    echo "<h2>Simulación de Matriz Excel:</h2>\n";
    $matrizDatos = crearMatrizCruzada($datos_3570);
    
    if (!empty($matrizDatos['ots']) && in_array($otCodigo, $matrizDatos['ots'])) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>OT</th>";
        foreach ($matrizDatos['supervisores'] as $supervisor) {
            echo "<th>" . htmlspecialchars($supervisor) . "</th>";
        }
        echo "<th>TOTAL</th></tr>\n";
        
        $row_total = 0;
        echo "<tr><td><strong>$otCodigo</strong></td>";
        foreach ($matrizDatos['supervisores'] as $supervisor) {
            $horas = $matrizDatos['matriz'][$otCodigo][$supervisor];
            echo "<td>" . ($horas > 0 ? number_format($horas, 2) : '') . "</td>";
            $row_total += $horas;
        }
        echo "<td><strong>" . number_format($row_total, 2) . "</strong></td></tr>\n";
        echo "</table>\n";
        
        echo "<h3>🎯 TOTAL EN EXCEL SERÍA: " . number_format($row_total, 2) . " horas</h3>\n";
    }
}

// Verificar si hay diferencias en los filtros
echo "<hr>\n";
echo "<h2>Diagnóstico Adicional:</h2>\n";

// Verificar si hay diferentes condiciones o filtros que estén afectando los datos
$conn = connectMySQL();
if ($conn) {
    echo "<h3>Verificando filtros adicionales...</h3>\n";
    
    // Query para verificar si hay registros de la OT que no estén apareciendo
    $debug_query = "
        SELECT 
            r.id as reporte_id,
            r.fecha,
            r.supervisor_id,
            e.nombre_completo as supervisor_nombre,
            rd.ot_codigo,
            rd.tiempo_ordinario,
            rd.tiempo_extra,
            (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
            otm.es_tiempo_muerto
        FROM reportes r
        JOIN empleados e ON r.supervisor_id = e.id
        JOIN reporte_detalles rd ON r.id = rd.reporte_id
        LEFT JOIN ots_manuales otm ON rd.ot_codigo = otm.codigo
        WHERE r.fecha BETWEEN ? AND ? 
        AND rd.ot_codigo = ?
        ORDER BY r.fecha, e.nombre_completo
    ";
    
    $stmt = $conn->prepare($debug_query);
    $stmt->bind_param('sss', $fechaInicio, $fechaFin, $otCodigo);
    $stmt->execute();
    $result = $stmt->get_result();
    $registros_debug = $result->fetch_all(MYSQLI_ASSOC);
    
    echo "<p><strong>Registros base encontrados:</strong> " . count($registros_debug) . "</p>\n";
    
    if (!empty($registros_debug)) {
        $total_minutos_debug = array_sum(array_column($registros_debug, 'tiempo_total'));
        echo "<p><strong>Total horas (sin agrupar):</strong> " . number_format($total_minutos_debug / 60, 2) . " horas</p>\n";
        
        // Verificar si hay registros marcados como tiempo muerto
        $tiempo_muerto = array_filter($registros_debug, function($row) {
            return $row['es_tiempo_muerto'] == 1;
        });
        
        if (!empty($tiempo_muerto)) {
            echo "<div style='background-color: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;'>\n";
            echo "<p><strong>⚠️ POSIBLE CAUSA:</strong> Algunos registros están marcados como 'tiempo muerto':</p>\n";
            echo "<ul>\n";
            foreach ($tiempo_muerto as $tm) {
                echo "<li>Fecha: " . $tm['fecha'] . ", Supervisor: " . $tm['supervisor_nombre'] . ", Tiempo: " . number_format($tm['tiempo_total'] / 60, 2) . "h</li>\n";
            }
            echo "</ul>\n";
            echo "</div>\n";
        }
    }
    
    $stmt->close();
    $conn->close();
}
?>
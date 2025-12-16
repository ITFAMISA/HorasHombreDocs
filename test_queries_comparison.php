<?php
// test_queries_comparison.php - Script to compare the two report queries
require_once 'includes/functions.php';

$fechaInicio = '2025-08-09';
$fechaFin = '2025-09-08';

echo "<h1>Comparación de Reportes - Período: $fechaInicio a $fechaFin</h1>\n";

$conn = connectMySQL();
if (!$conn) {
    die("Error de conexión a la base de datos");
}

// Query 1: Reporte Horas por Operador, Período y OT
echo "<h2>REPORTE 1: Horas por Operador, Período y OT</h2>\n";
$query1 = "
    SELECT 
        e.id as empleado_id,
        e.ficha,
        e.nombre_completo,
        e.puesto,
        r.fecha,
        r.area,
        rd.ot_codigo,
        rd.tiempo_ordinario,
        rd.tiempo_extra,
        (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
        s.nombre_completo as supervisor_nombre
    FROM empleados e
    INNER JOIN reporte_detalles rd ON e.id = rd.empleado_id
    INNER JOIN reportes r ON rd.reporte_id = r.id
    LEFT JOIN empleados s ON r.supervisor_id = s.id
    WHERE r.fecha BETWEEN ? AND ?
    ORDER BY e.nombre_completo, r.fecha, rd.ot_codigo
";

try {
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param('ss', $fechaInicio, $fechaFin);
    $stmt1->execute();
    $result1 = $stmt1->get_result();
    $datos1 = $result1->fetch_all(MYSQLI_ASSOC);
    
    echo "<p><strong>Total de registros:</strong> " . count($datos1) . "</p>\n";
    
    // Calcular concentrados para Query 1
    $concentrado1 = [
        'total_ordinario' => 0,
        'total_extra' => 0,
        'total_general' => 0,
        'total_empleados' => [],
        'total_ots' => [],
        'total_supervisores' => []
    ];
    
    foreach ($datos1 as $registro) {
        $concentrado1['total_ordinario'] += intval($registro['tiempo_ordinario']);
        $concentrado1['total_extra'] += intval($registro['tiempo_extra']);
        $concentrado1['total_general'] += intval($registro['tiempo_total']);
        $concentrado1['total_empleados'][$registro['empleado_id']] = true;
        $concentrado1['total_ots'][$registro['ot_codigo']] = true;
        if ($registro['supervisor_nombre']) {
            $concentrado1['total_supervisores'][$registro['supervisor_nombre']] = true;
        }
    }
    
    echo "<h3>Concentrado Query 1:</h3>\n";
    echo "<ul>\n";
    echo "<li>Total Tiempo Ordinario: " . $concentrado1['total_ordinario'] . " minutos (" . number_format($concentrado1['total_ordinario'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total Tiempo Extra: " . $concentrado1['total_extra'] . " minutos (" . number_format($concentrado1['total_extra'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total General: " . $concentrado1['total_general'] . " minutos (" . number_format($concentrado1['total_general'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total Empleados Únicos: " . count($concentrado1['total_empleados']) . "</li>\n";
    echo "<li>Total OTs Únicas: " . count($concentrado1['total_ots']) . "</li>\n";
    echo "<li>Total Supervisores: " . count($concentrado1['total_supervisores']) . "</li>\n";
    echo "</ul>\n";
    
    $stmt1->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error en Query 1: " . $e->getMessage() . "</p>\n";
}

echo "<hr>\n";

// Query 2: Reporte Supervisor OT
echo "<h2>REPORTE 2: Tiempo por Supervisor por OT</h2>\n";
$query2 = "
    SELECT 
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
    WHERE r.fecha BETWEEN ? AND ?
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
        rd.ot_codigo
";

try {
    $stmt2 = $conn->prepare($query2);
    $stmt2->bind_param('ss', $fechaInicio, $fechaFin);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    $datos2 = $result2->fetch_all(MYSQLI_ASSOC);
    
    echo "<p><strong>Total de registros:</strong> " . count($datos2) . "</p>\n";
    
    // Calcular concentrados para Query 2
    $concentrado2 = [
        'total_ordinario' => 0,
        'total_extra' => 0,
        'total_general' => 0,
        'total_empleados' => 0,
        'total_ots' => [],
        'total_supervisores' => []
    ];
    
    foreach ($datos2 as $registro) {
        $concentrado2['total_ordinario'] += intval($registro['total_tiempo_ordinario_minutos']);
        $concentrado2['total_extra'] += intval($registro['total_tiempo_extra_minutos']);
        $concentrado2['total_general'] += intval($registro['total_tiempo_minutos']);
        $concentrado2['total_empleados'] += intval($registro['total_empleados']);
        $concentrado2['total_ots'][$registro['orden_trabajo']] = true;
        $concentrado2['total_supervisores'][$registro['supervisor_nombre']] = true;
    }
    
    echo "<h3>Concentrado Query 2:</h3>\n";
    echo "<ul>\n";
    echo "<li>Total Tiempo Ordinario: " . $concentrado2['total_ordinario'] . " minutos (" . number_format($concentrado2['total_ordinario'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total Tiempo Extra: " . $concentrado2['total_extra'] . " minutos (" . number_format($concentrado2['total_extra'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total General: " . $concentrado2['total_general'] . " minutos (" . number_format($concentrado2['total_general'] / 60, 2) . " horas)</li>\n";
    echo "<li>Total Empleados (suma): " . $concentrado2['total_empleados'] . "</li>\n";
    echo "<li>Total OTs Únicas: " . count($concentrado2['total_ots']) . "</li>\n";
    echo "<li>Total Supervisores: " . count($concentrado2['total_supervisores']) . "</li>\n";
    echo "</ul>\n";
    
    $stmt2->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error en Query 2: " . $e->getMessage() . "</p>\n";
}

echo "<hr>\n";

// Comparación
echo "<h2>COMPARACIÓN DE CONCENTRADOS</h2>\n";
echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
echo "<tr><th>Métrica</th><th>Query 1 (Operador)</th><th>Query 2 (Supervisor)</th><th>Diferencia</th></tr>\n";

$dif_ordinario = $concentrado1['total_ordinario'] - $concentrado2['total_ordinario'];
$dif_extra = $concentrado1['total_extra'] - $concentrado2['total_extra'];
$dif_general = $concentrado1['total_general'] - $concentrado2['total_general'];
$dif_ots = count($concentrado1['total_ots']) - count($concentrado2['total_ots']);
$dif_supervisores = count($concentrado1['total_supervisores']) - count($concentrado2['total_supervisores']);

echo "<tr><td>Tiempo Ordinario (min)</td><td>" . $concentrado1['total_ordinario'] . "</td><td>" . $concentrado2['total_ordinario'] . "</td><td style='color:" . ($dif_ordinario != 0 ? 'red' : 'green') . ";'>" . $dif_ordinario . "</td></tr>\n";
echo "<tr><td>Tiempo Extra (min)</td><td>" . $concentrado1['total_extra'] . "</td><td>" . $concentrado2['total_extra'] . "</td><td style='color:" . ($dif_extra != 0 ? 'red' : 'green') . ";'>" . $dif_extra . "</td></tr>\n";
echo "<tr><td>Tiempo Total (min)</td><td>" . $concentrado1['total_general'] . "</td><td>" . $concentrado2['total_general'] . "</td><td style='color:" . ($dif_general != 0 ? 'red' : 'green') . ";'>" . $dif_general . "</td></tr>\n";
echo "<tr><td>Tiempo Total (horas)</td><td>" . number_format($concentrado1['total_general'] / 60, 2) . "</td><td>" . number_format($concentrado2['total_general'] / 60, 2) . "</td><td style='color:" . ($dif_general != 0 ? 'red' : 'green') . ";'>" . number_format($dif_general / 60, 2) . "</td></tr>\n";
echo "<tr><td>Empleados Únicos</td><td>" . count($concentrado1['total_empleados']) . "</td><td>N/A (suma)</td><td>-</td></tr>\n";
echo "<tr><td>OTs Únicas</td><td>" . count($concentrado1['total_ots']) . "</td><td>" . count($concentrado2['total_ots']) . "</td><td style='color:" . ($dif_ots != 0 ? 'red' : 'green') . ";'>" . $dif_ots . "</td></tr>\n";
echo "<tr><td>Supervisores</td><td>" . count($concentrado1['total_supervisores']) . "</td><td>" . count($concentrado2['total_supervisores']) . "</td><td style='color:" . ($dif_supervisores != 0 ? 'red' : 'green') . ";'>" . $dif_supervisores . "</td></tr>\n";
echo "</table>\n";

// Mostrar detalles de las diferencias si las hay
if ($dif_general != 0) {
    echo "<h3>ANÁLISIS DE LAS DIFERENCIAS:</h3>\n";
    echo "<h4>Posibles causas de las diferencias:</h4>\n";
    echo "<ol>\n";
    echo "<li><strong>GROUP BY en Query 2:</strong> El segundo reporte agrupa por supervisor_id, ot_codigo y area. Si hay múltiples registros para la misma combinación, se suman los tiempos.</li>\n";
    echo "<li><strong>JOIN vs INNER JOIN:</strong> Query 1 usa INNER JOIN en empleados, Query 2 usa JOIN (que es equivalente).</li>\n";
    echo "<li><strong>LEFT JOIN ots_manuales:</strong> Query 2 incluye información adicional de ots_manuales que Query 1 no tiene.</li>\n";
    echo "<li><strong>Filtros adicionales:</strong> Query 2 podría estar excluyendo algunos registros debido a la lógica de agrupación.</li>\n";
    echo "</ol>\n";
    
    echo "<h4>OTs en Query 1 que no están en Query 2:</h4>\n";
    $ots_solo_q1 = array_diff(array_keys($concentrado1['total_ots']), array_keys($concentrado2['total_ots']));
    if (empty($ots_solo_q1)) {
        echo "<p>Ninguna</p>\n";
    } else {
        echo "<ul>\n";
        foreach ($ots_solo_q1 as $ot) {
            echo "<li>" . htmlspecialchars($ot) . "</li>\n";
        }
        echo "</ul>\n";
    }
    
    echo "<h4>OTs en Query 2 que no están en Query 1:</h4>\n";
    $ots_solo_q2 = array_diff(array_keys($concentrado2['total_ots']), array_keys($concentrado1['total_ots']));
    if (empty($ots_solo_q2)) {
        echo "<p>Ninguna</p>\n";
    } else {
        echo "<ul>\n";
        foreach ($ots_solo_q2 as $ot) {
            echo "<li>" . htmlspecialchars($ot) . "</li>\n";
        }
        echo "</ul>\n";
    }
}

$conn->close();
?>
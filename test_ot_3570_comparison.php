<?php
// test_ot_3570_comparison.php - Script to compare OT 3570 between tiempo_ot.php and reporte_supervisor_ot.php
require_once 'includes/functions.php';
require_once 'includes/functions_update.php';

$otCodigo = '3570';
$fechaInicio = '2025-06-01';
$fechaFin = '2025-08-31';

echo "<h1>Comparación OT $otCodigo - Período: $fechaInicio a $fechaFin</h1>\n";
echo "<p><strong>Diferencia reportada:</strong> 1,633.7h vs 1,413.34h = <span style='color:red;'>220.36h de diferencia</span></p>\n";

$conn = connectMySQL();
if (!$conn) {
    die("Error de conexión a la base de datos");
}

// ===== MÉTODO 1: tiempo_ot.php (obtenerDetallesTiempoPorOT) =====
echo "<h2>MÉTODO 1: tiempo_ot.php (Con Reparaciones)</h2>\n";

// Query principal de tiempo_ot.php
$query_tiempo_ot = "
    SELECT 
        rd.id,
        r.id as reporte_id,
        r.fecha,
        r.area,
        e.ficha,
        e.nombre_completo,
        e.puesto,
        rd.tiempo_ordinario,
        rd.tiempo_extra,
        (rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_total,
        em_sup.nombre_completo as supervisor_nombre
    FROM 
        reporte_detalles rd
    JOIN 
        reportes r ON rd.reporte_id = r.id
    JOIN 
        empleados e ON rd.empleado_id = e.id
    JOIN
        empleados em_sup ON r.supervisor_id = em_sup.id
    WHERE 
        rd.ot_codigo = ? 
        AND r.fecha >= ? 
        AND r.fecha <= ?
    ORDER BY r.fecha DESC, e.nombre_completo ASC
";

$stmt1 = $conn->prepare($query_tiempo_ot);
$stmt1->bind_param('sss', $otCodigo, $fechaInicio, $fechaFin);
$stmt1->execute();
$result1 = $stmt1->get_result();
$datos_tiempo_ot = $result1->fetch_all(MYSQLI_ASSOC);

$totalOrdinario1 = 0;
$totalExtra1 = 0;
$totalGeneral1 = 0;

foreach ($datos_tiempo_ot as $detalle) {
    $totalOrdinario1 += $detalle['tiempo_ordinario'];
    $totalExtra1 += $detalle['tiempo_extra'];
    $totalGeneral1 += $detalle['tiempo_total'];
}

echo "<p><strong>Registros encontrados:</strong> " . count($datos_tiempo_ot) . "</p>\n";
echo "<ul>\n";
echo "<li>Total Ordinario: " . $totalOrdinario1 . " minutos (" . number_format($totalOrdinario1 / 60, 2) . " horas)</li>\n";
echo "<li>Total Extra: " . $totalExtra1 . " minutos (" . number_format($totalExtra1 / 60, 2) . " horas)</li>\n";
echo "<li>Total Horas Normales: " . number_format($totalGeneral1 / 60, 2) . " horas</li>\n";
echo "</ul>\n";

$stmt1->close();

// Query de reparaciones para OT 3570
echo "<h3>Reparaciones para OT $otCodigo:</h3>\n";
$query_reparaciones = "
    SELECT 
        rr.id,
        rr.tiempo_reparacion,
        rr.descripcion,
        rr.fecha_creacion,
        r.fecha as fecha_reporte,
        em_sup.nombre_completo as supervisor_nombre,
        em_sup.ficha as supervisor_ficha,
        r.area
    FROM 
        reporte_reparaciones rr
    JOIN 
        reportes r ON rr.reporte_id = r.id
    JOIN
        empleados em_sup ON r.supervisor_id = em_sup.id
    WHERE 
        rr.ot_codigo = ? 
        AND r.fecha >= ? 
        AND r.fecha <= ?
    ORDER BY r.fecha DESC, rr.fecha_creacion DESC
";

$stmt_rep = $conn->prepare($query_reparaciones);
$stmt_rep->bind_param('sss', $otCodigo, $fechaInicio, $fechaFin);
$stmt_rep->execute();
$result_rep = $stmt_rep->get_result();
$datos_reparaciones = $result_rep->fetch_all(MYSQLI_ASSOC);

$totalReparaciones = 0;
foreach ($datos_reparaciones as $rep) {
    $totalReparaciones += $rep['tiempo_reparacion'];
}

echo "<p><strong>Registros de reparación:</strong> " . count($datos_reparaciones) . "</p>\n";
echo "<p><strong>Total Tiempo Reparación:</strong> " . $totalReparaciones . " minutos (" . number_format($totalReparaciones / 60, 2) . " horas)</p>\n";

$totalConReparaciones = $totalGeneral1 + $totalReparaciones;
echo "<p><strong>TOTAL CON REPARACIONES:</strong> " . number_format($totalConReparaciones / 60, 2) . " horas</p>\n";

$stmt_rep->close();

echo "<hr>\n";

// ===== MÉTODO 2: reporte_supervisor_ot.php =====
echo "<h2>MÉTODO 2: reporte_supervisor_ot.php (Agrupado por Supervisor)</h2>\n";

$query_supervisor_ot = "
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
      AND rd.ot_codigo = ?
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

$stmt2 = $conn->prepare($query_supervisor_ot);
$stmt2->bind_param('sss', $fechaInicio, $fechaFin, $otCodigo);
$stmt2->execute();
$result2 = $stmt2->get_result();
$datos_supervisor_ot = $result2->fetch_all(MYSQLI_ASSOC);

$totalOrdinario2 = 0;
$totalExtra2 = 0;
$totalGeneral2 = 0;

foreach ($datos_supervisor_ot as $registro) {
    $totalOrdinario2 += $registro['total_tiempo_ordinario_minutos'];
    $totalExtra2 += $registro['total_tiempo_extra_minutos'];
    $totalGeneral2 += $registro['total_tiempo_minutos'];
}

echo "<p><strong>Registros agrupados:</strong> " . count($datos_supervisor_ot) . "</p>\n";
echo "<ul>\n";
echo "<li>Total Ordinario: " . $totalOrdinario2 . " minutos (" . number_format($totalOrdinario2 / 60, 2) . " horas)</li>\n";
echo "<li>Total Extra: " . $totalExtra2 . " minutos (" . number_format($totalExtra2 / 60, 2) . " horas)</li>\n";
echo "<li>Total Horas: " . number_format($totalGeneral2 / 60, 2) . " horas</li>\n";
echo "</ul>\n";

echo "<h3>Detalle por Supervisor:</h3>\n";
echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
echo "<tr><th>Supervisor</th><th>Ficha</th><th>Área</th><th>Empleados</th><th>Días</th><th>Horas</th></tr>\n";
foreach ($datos_supervisor_ot as $registro) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($registro['supervisor_nombre']) . "</td>";
    echo "<td>" . $registro['supervisor_ficha'] . "</td>";
    echo "<td>" . htmlspecialchars($registro['area_trabajo']) . "</td>";
    echo "<td>" . $registro['total_empleados'] . "</td>";
    echo "<td>" . $registro['dias_trabajados'] . "</td>";
    echo "<td>" . number_format($registro['total_horas'], 2) . "</td>";
    echo "</tr>\n";
}
echo "</table>\n";

$stmt2->close();

echo "<hr>\n";

// ===== COMPARACIÓN =====
echo "<h2>COMPARACIÓN Y ANÁLISIS</h2>\n";

$diferencia_sin_reparaciones = $totalGeneral1 - $totalGeneral2;
$diferencia_con_reparaciones = $totalConReparaciones - $totalGeneral2;

echo "<table border='1' cellpadding='10' cellspacing='0' style='margin: 20px 0;'>\n";
echo "<tr style='background-color: #f0f0f0;'><th>Concepto</th><th>Método 1 (tiempo_ot.php)</th><th>Método 2 (supervisor_ot.php)</th><th>Diferencia</th></tr>\n";

echo "<tr><td>Horas Normales (sin reparaciones)</td><td>" . number_format($totalGeneral1 / 60, 2) . "</td><td>" . number_format($totalGeneral2 / 60, 2) . "</td><td style='color:" . ($diferencia_sin_reparaciones != 0 ? 'red' : 'green') . ";'>" . number_format($diferencia_sin_reparaciones / 60, 2) . "</td></tr>\n";

echo "<tr><td>Horas de Reparación</td><td>" . number_format($totalReparaciones / 60, 2) . "</td><td>0 (no incluidas)</td><td style='color:red;'>" . number_format($totalReparaciones / 60, 2) . "</td></tr>\n";

echo "<tr style='background-color: #ffe6e6;'><td><strong>TOTAL FINAL</strong></td><td><strong>" . number_format($totalConReparaciones / 60, 2) . "</strong></td><td><strong>" . number_format($totalGeneral2 / 60, 2) . "</strong></td><td style='color:red; font-weight:bold;'><strong>" . number_format($diferencia_con_reparaciones / 60, 2) . "</strong></td></tr>\n";

echo "</table>\n";

echo "<h3>🔍 CAUSA DE LA DIFERENCIA:</h3>\n";
echo "<div style='background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>\n";
echo "<p><strong>La diferencia de " . number_format($diferencia_con_reparaciones / 60, 2) . " horas se debe a:</strong></p>\n";
echo "<ol>\n";
echo "<li><strong>Inclusión de Reparaciones:</strong> El reporte <code>tiempo_ot.php</code> INCLUYE las horas de reparación (" . number_format($totalReparaciones / 60, 2) . "h), mientras que <code>reporte_supervisor_ot.php</code> NO las incluye en el cálculo principal.</li>\n";

if ($diferencia_sin_reparaciones != 0) {
    echo "<li><strong>Diferencia en datos base:</strong> Existe una pequeña diferencia de " . number_format($diferencia_sin_reparaciones / 60, 2) . "h en las horas normales, posiblemente debido a diferencias en el filtrado o agrupación.</li>\n";
}

echo "</ol>\n";
echo "<p><strong>Recomendación:</strong> Para consistencia, ambos reportes deberían manejar las reparaciones de la misma manera (incluirlas o excluirlas, pero de forma consistente).</p>\n";
echo "</div>\n";

if (count($datos_reparaciones) > 0) {
    echo "<h3>📋 Detalle de Reparaciones encontradas:</h3>\n";
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Fecha Reporte</th><th>Supervisor</th><th>Área</th><th>Tiempo (min)</th><th>Tiempo (h)</th><th>Descripción</th></tr>\n";
    foreach ($datos_reparaciones as $rep) {
        echo "<tr>";
        echo "<td>" . date('d/m/Y', strtotime($rep['fecha_reporte'])) . "</td>";
        echo "<td>" . htmlspecialchars($rep['supervisor_nombre']) . " (" . $rep['supervisor_ficha'] . ")</td>";
        echo "<td>" . htmlspecialchars($rep['area']) . "</td>";
        echo "<td>" . $rep['tiempo_reparacion'] . "</td>";
        echo "<td>" . number_format($rep['tiempo_reparacion'] / 60, 2) . "</td>";
        echo "<td>" . htmlspecialchars($rep['descripcion'] ?: 'Sin descripción') . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
}

$conn->close();
?>
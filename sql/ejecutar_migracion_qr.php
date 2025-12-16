<?php
/**
 * Script para ejecutar la migración de la tabla usuario_qr
 * Ejecutar desde navegador: http://localhost/web/HorasHombre/sql/ejecutar_migracion_qr.php
 */

require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Migración usuario_qr</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #dc3545; }
        .success { background: #d4edda; color: #155724; padding: 10px; margin: 10px 0; border-radius: 4px; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 4px; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; padding: 10px; margin: 10px 0; border-radius: 4px; border: 1px solid #bee5eb; }
        .query { background: #f8f9fa; padding: 10px; margin: 10px 0; border-left: 3px solid #6c757d; font-family: monospace; font-size: 12px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #dc3545; color: white; }
        tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-success { background: #28a745; color: white; }
        .badge-warning { background: #ffc107; color: #212529; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔄 Migración: Sistema de Gestión de Códigos QR</h1>

    <?php
    $conn = connectMySQL();

    if (!$conn) {
        echo '<div class="error">❌ <strong>Error:</strong> No se pudo conectar a la base de datos.</div>';
        exit;
    }

    echo '<div class="success">✅ Conexión a base de datos establecida</div>';

    // Leer archivo SQL
    $sqlFile = __DIR__ . '/create_usuario_qr_table.sql';

    if (!file_exists($sqlFile)) {
        echo '<div class="error">❌ <strong>Error:</strong> No se encontró el archivo SQL.</div>';
        exit;
    }

    $sql = file_get_contents($sqlFile);

    // Separar queries (método más robusto)
    $queries = [];
    $currentQuery = '';
    $lines = explode("\n", $sql);

    foreach ($lines as $line) {
        $line = trim($line);

        // Ignorar comentarios
        if (empty($line) || substr($line, 0, 2) === '--') {
            continue;
        }

        $currentQuery .= $line . ' ';

        // Si termina en punto y coma, es el fin del query
        if (substr(rtrim($line), -1) === ';') {
            $queries[] = trim($currentQuery);
            $currentQuery = '';
        }
    }

    echo '<h2>📝 Ejecutando Migración...</h2>';

    $success = 0;
    $errors = 0;

    foreach ($queries as $query) {
        if (empty(trim($query, "; \t\n\r"))) {
            continue;
        }

        // Solo ejecutar CREATE e INSERT, no SELECT
        if (preg_match('/^(CREATE|INSERT)/i', $query)) {
            echo '<div class="query">' . htmlspecialchars(substr($query, 0, 100)) . '...</div>';

            if ($conn->query($query)) {
                echo '<div class="success">✅ Query ejecutado exitosamente</div>';
                $success++;
            } else {
                echo '<div class="error">❌ <strong>Error:</strong> ' . htmlspecialchars($conn->error) . '</div>';
                $errors++;
            }
        }
    }

    echo '<h2>📊 Resumen</h2>';
    echo '<div class="info">';
    echo "✅ Queries exitosos: <strong>$success</strong><br>";
    echo "❌ Errores: <strong>$errors</strong>";
    echo '</div>';

    // Verificar datos migrados
    echo '<h2>🔍 Verificación de Datos Migrados</h2>';

    $result = $conn->query("
        SELECT
            uq.id,
            uq.empleado_id,
            e.ficha,
            e.nombre_completo,
            e.tipo,
            LEFT(uq.qr_code, 16) as qr_preview,
            uq.activo,
            uq.fecha_creacion
        FROM usuario_qr uq
        INNER JOIN empleados e ON uq.empleado_id = e.id
        ORDER BY e.nombre_completo
    ");

    if ($result && $result->num_rows > 0) {
        echo '<div class="success">✅ Se encontraron ' . $result->num_rows . ' códigos QR migrados</div>';

        echo '<table>';
        echo '<tr>
                <th>ID</th>
                <th>Empleado ID</th>
                <th>Ficha</th>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>QR Code</th>
                <th>Estado</th>
              </tr>';

        while ($row = $result->fetch_assoc()) {
            $badge = $row['activo'] == 1 ? 'badge-success' : 'badge-warning';
            $estado = $row['activo'] == 1 ? 'ACTIVO' : 'INACTIVO';

            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . $row['empleado_id'] . '</td>';
            echo '<td>' . $row['ficha'] . '</td>';
            echo '<td>' . htmlspecialchars($row['nombre_completo']) . '</td>';
            echo '<td>' . htmlspecialchars($row['tipo']) . '</td>';
            echo '<td><code>' . htmlspecialchars($row['qr_preview']) . '...</code></td>';
            echo '<td><span class="badge ' . $badge . '">' . $estado . '</span></td>';
            echo '</tr>';
        }

        echo '</table>';
    } else {
        echo '<div class="error">❌ No se encontraron códigos QR en la tabla</div>';
    }

    // Estadísticas
    $stats = $conn->query("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
            SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
        FROM usuario_qr
    ")->fetch_assoc();

    echo '<h2>📈 Estadísticas</h2>';
    echo '<div class="info">';
    echo "📦 Total códigos QR: <strong>{$stats['total']}</strong><br>";
    echo "✅ Activos: <strong>{$stats['activos']}</strong><br>";
    echo "❌ Inactivos: <strong>{$stats['inactivos']}</strong>";
    echo '</div>';

    echo '<div class="success">';
    echo '<h3>✅ Migración Completada</h3>';
    echo '<p>La tabla <strong>usuario_qr</strong> ha sido creada y los datos han sido migrados exitosamente.</p>';
    echo '<p><a href="../admin/index.php">← Volver al Panel de Administración</a></p>';
    echo '</div>';

    $conn->close();
    ?>
</div>
</body>
</html>

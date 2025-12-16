<?php
/**
 * qr_usuarios_ajax.php
 * Handler AJAX para operaciones CRUD de códigos QR de usuarios
 * Fecha: 2025-01-05
 */

require_once __DIR__ . '/../includes/qr_usuarios_functions.php';

// Configurar header JSON
header('Content-Type: application/json');

// Obtener acción
$action = $_REQUEST['action'] ?? '';

// Procesar según acción
switch ($action) {
    case 'buscar_empleados_sin_qr':
        $termino = $_GET['termino'] ?? '';
        $resultado = buscarEmpleadosSinQR($termino);
        echo json_encode($resultado);
        break;

    case 'agregar':
        $empleadoId = (int)($_POST['empleado_id'] ?? 0);
        $nota = trim($_POST['nota'] ?? '');

        if ($empleadoId <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'ID de empleado inválido'
            ]);
            break;
        }

        $resultado = agregarCodigoQR($empleadoId, null, $nota);
        echo json_encode($resultado);
        break;

    case 'toggle_activo':
        $id = (int)($_POST['id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'ID inválido'
            ]);
            break;
        }

        $resultado = cambiarEstadoQR($id, $activo);
        echo json_encode($resultado);
        break;

    case 'eliminar':
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'ID inválido'
            ]);
            break;
        }

        $resultado = eliminarCodigoQR($id);
        echo json_encode($resultado);
        break;

    case 'actualizar_nota':
        $id = (int)($_POST['id'] ?? 0);
        $nota = trim($_POST['nota'] ?? '');

        if ($id <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'ID inválido'
            ]);
            break;
        }

        $resultado = actualizarNotaQR($id, $nota);
        echo json_encode($resultado);
        break;

    case 'regenerar_qr':
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'ID inválido'
            ]);
            break;
        }

        // Obtener el código QR actual
        $qrActual = obtenerCodigoQRPorId($id);

        if (!$qrActual['status']) {
            echo json_encode($qrActual);
            break;
        }

        // Eliminar el código actual
        eliminarCodigoQR($id);

        // Crear uno nuevo
        $resultado = agregarCodigoQR(
            $qrActual['data']['empleado_id'],
            null,
            $qrActual['data']['nota']
        );

        echo json_encode($resultado);
        break;

    case 'obtener_estadisticas':
        $resultado = obtenerEstadisticasQR();
        echo json_encode($resultado);
        break;

    default:
        echo json_encode([
            'status' => false,
            'message' => 'Acción no válida'
        ]);
        break;
}

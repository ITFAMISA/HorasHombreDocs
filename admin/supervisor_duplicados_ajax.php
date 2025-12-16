<?php
/**
 * supervisor_duplicados_ajax.php
 * Handler AJAX para operaciones CRUD de supervisores duplicados
 * Fecha: 2025-10-28
 */

require_once __DIR__ . '/../includes/supervisor_duplicados_functions.php';

// Configurar header JSON
header('Content-Type: application/json');

// Obtener acción
$action = $_REQUEST['action'] ?? '';

// Procesar según acción
switch ($action) {
    case 'buscar_supervisores':
        $termino = $_GET['termino'] ?? '';
        $resultado = buscarEmpleados($termino);
        echo json_encode($resultado);
        break;

    case 'buscar_empleados':
        $termino = $_GET['termino'] ?? '';
        $resultado = buscarEmpleados($termino);
        echo json_encode($resultado);
        break;

    case 'agregar':
        $idPrincipal = (int)($_POST['id_principal'] ?? 0);
        $idDuplicado = (int)($_POST['id_duplicado'] ?? 0);
        $nota = trim($_POST['nota'] ?? '');

        if ($idPrincipal <= 0 || $idDuplicado <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'IDs inválidos'
            ]);
            break;
        }

        if ($idPrincipal == $idDuplicado) {
            echo json_encode([
                'status' => false,
                'message' => 'El ID principal y duplicado no pueden ser iguales'
            ]);
            break;
        }

        $resultado = agregarDuplicado($idPrincipal, $idDuplicado, $nota);
        echo json_encode($resultado);
        break;

    case 'toggle_activo':
        $idPrincipal = (int)($_POST['id_principal'] ?? 0);
        $idDuplicado = (int)($_POST['id_duplicado'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);

        if ($idPrincipal <= 0 || $idDuplicado <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'IDs inválidos'
            ]);
            break;
        }

        $resultado = cambiarEstado($idPrincipal, $idDuplicado, $activo);
        echo json_encode($resultado);
        break;

    case 'eliminar':
        $idPrincipal = (int)($_POST['id_principal'] ?? 0);
        $idDuplicado = (int)($_POST['id_duplicado'] ?? 0);

        if ($idPrincipal <= 0 || $idDuplicado <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'IDs inválidos'
            ]);
            break;
        }

        if ($idPrincipal == $idDuplicado) {
            echo json_encode([
                'status' => false,
                'message' => 'No se puede eliminar el registro principal del supervisor'
            ]);
            break;
        }

        $resultado = eliminarDuplicado($idPrincipal, $idDuplicado);
        echo json_encode($resultado);
        break;

    case 'actualizar_nota':
        $idPrincipal = (int)($_POST['id_principal'] ?? 0);
        $idDuplicado = (int)($_POST['id_duplicado'] ?? 0);
        $nota = trim($_POST['nota'] ?? '');

        if ($idPrincipal <= 0 || $idDuplicado <= 0) {
            echo json_encode([
                'status' => false,
                'message' => 'IDs inválidos'
            ]);
            break;
        }

        $resultado = editarNota($idPrincipal, $idDuplicado, $nota);
        echo json_encode($resultado);
        break;

    default:
        echo json_encode([
            'status' => false,
            'message' => 'Acción no válida'
        ]);
        break;
}

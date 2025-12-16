<?php
// admin/get_miembros_cuadrilla.php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['cuadrilla_id']) || empty($_GET['cuadrilla_id'])) {
    echo json_encode([
        'status' => false,
        'message' => 'ID de cuadrilla no proporcionado'
    ]);
    exit;
}

$cuadrillaId = $_GET['cuadrilla_id'];
$resultado = obtenerMiembrosCuadrilla($cuadrillaId);

echo json_encode($resultado);
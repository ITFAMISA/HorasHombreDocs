<?php
// admin/get_empleados.php
require_once '../includes/functions.php';

header('Content-Type: application/json');

$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : '';
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';

$resultado = obtenerEmpleados($filtro, $tipo);

echo json_encode($resultado);
<?php
// admin/guardar_empleado.php
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar datos
    if (empty($_POST['ficha']) || empty($_POST['nombres'])) {
        header('Location: empleados.php?error=1&msg=Datos+incompletos');
        exit;
    }
    
    // Preparar datos
    $datos = [
        'ficha' => $_POST['ficha'],
        'nombres' => $_POST['nombres'],
        'apellido_paterno' => $_POST['apellido_paterno'],
        'apellido_materno' => $_POST['apellido_materno'],
        'fecha_ingreso' => $_POST['fecha_ingreso'],
        'estatus' => $_POST['estatus'],
        'puesto' => $_POST['puesto'],
        'tipo' => $_POST['tipo']
    ];
    
    // Si es actualización, agregar ID
    if (!empty($_POST['id'])) {
        $datos['id'] = $_POST['id'];
    }
    
    // Guardar empleado
    $resultado = guardarEmpleado($datos);
    
    if ($resultado['status']) {
        header('Location: empleados.php?success=1&msg=' . urlencode($resultado['message']));
        exit;
    } else {
        header('Location: empleados.php?error=2&msg=' . urlencode($resultado['message']));
        exit;
    }
    
} else {
    // Si no es POST, redireccionar
    header('Location: empleados.php');
    exit;
}
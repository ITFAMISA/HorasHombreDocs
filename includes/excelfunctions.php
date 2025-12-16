<?php
require_once __DIR__ . '/db_connect.php';

// Función para importar empleados desde JSON
function importarEmpleadosDesdeJSONExcel($filepath) {
    try {
        // Verificar que el archivo existe
        if (!file_exists($filepath)) {
            return [
                'status' => false,
                'message' => 'El archivo no existe: ' . $filepath
            ];
        }

        // Leer y corregir el archivo JSON
        $jsonContent = file_get_contents($filepath);
        
        // Intentar diferentes estrategias de corrección
        // 1. Forzar UTF-8
        $jsonContent = utf8_encode($jsonContent);
        
        // 2. Eliminar BOM si existe
        $bom = pack('H*', 'EFBBBF');
        $jsonContent = preg_replace("/^$bom/", '', $jsonContent);
        
        $empleados = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Si aún hay error, intentar estrategia alternativa
            $jsonContent = mb_convert_encoding($jsonContent, 'UTF-8', 'AUTO');
            $empleados = json_decode($jsonContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'status' => false,
                    'message' => 'Error al decodificar JSON: ' . json_last_error_msg()
                ];
            }
        }
        

        // Conectar a la base de datos
        $conn = connectMySQL();
        if (!$conn) {
            return [
                'status' => false,
                'message' => 'Error al conectar con la base de datos'
            ];
        }

        $totalImportados = 0;
        $errores = [];

        // Procesar cada empleado
        foreach ($empleados as $empleado) {
            // Verificar campos requeridos
            if (!isset($empleado['NUMERO']) || !isset($empleado['NOMBRES']) || 
                !isset($empleado['APELLIDO_PATERNO']) || !isset($empleado['APELLIDO_MATERNO'])) {
                $errores[] = 'Empleado con datos incompletos: ' . json_encode($empleado);
                continue;
            }

            // Crear nombre completo
            $nombreCompleto = trim(ucfirst(strtolower($empleado['NOMBRES'])) . ' ' . 
                              ucfirst(strtolower($empleado['APELLIDO_PATERNO'])) . ' ' . 
                              ucfirst(strtolower($empleado['APELLIDO_MATERNO'])));

            // Preparar consulta
            $stmt = $conn->prepare("INSERT INTO empleados 
                                    (ficha, nombres, apellido_paterno, apellido_materno, nombre_completo, 
                                     fecha_ingreso, estatus, puesto) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                    ON DUPLICATE KEY UPDATE 
                                    nombres=VALUES(nombres), 
                                    apellido_paterno=VALUES(apellido_paterno),
                                    apellido_materno=VALUES(apellido_materno),
                                    nombre_completo=VALUES(nombre_completo),
                                    fecha_ingreso=VALUES(fecha_ingreso),
                                    estatus=VALUES(estatus),
                                    puesto=VALUES(puesto)");

            if (!$stmt) {
                $errores[] = 'Error al preparar la consulta: ' . $conn->error;
                continue;
            }

            $ficha = $empleado['NUMERO'];
            $nombres = $empleado['NOMBRES'];
            $apellidoPaterno = $empleado['APELLIDO_PATERNO'];
            $apellidoMaterno = $empleado['APELLIDO_MATERNO'];
            $fechaIngreso = isset($empleado['FECHA_INGRESO']) ? $empleado['FECHA_INGRESO'] : date('Y-m-d');
            $estatus = isset($empleado['ESTATUS']) ? $empleado['ESTATUS'] : 'A';
            $puesto = isset($empleado['NOMBRE_PUESTO']) ? $empleado['NOMBRE_PUESTO'] : '';

            $stmt->bind_param('isssssss', 
                $ficha, $nombres, $apellidoPaterno, $apellidoMaterno, 
                $nombreCompleto, $fechaIngreso, $estatus, $puesto);

            if ($stmt->execute()) {
                $totalImportados++;
            } else {
                $errores[] = "Error al insertar empleado {$ficha}: " . $stmt->error;
            }

            $stmt->close();
        }

        closeMySQL($conn);

        return [
            'status' => true,
            'total' => $totalImportados,
            'errores' => $errores
        ];

    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

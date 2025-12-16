# Actualización API - Reparaciones con Empleados Asignados

## Cambios Implementados para Soporte de Asignación de Empleados en Reparaciones

### 1. Modelo Reporte (models/Reporte.php) ✅

#### Cambios en `insertarReparaciones()`:
- **Añadido**: Soporte para campo `empleado_id` en reparaciones
- **Validación**: Verifica que el empleado existe y está activo antes de asignar
- **Compatibilidad**: Permite `empleado_id` como opcional (null) para mantener compatibilidad

```php
// Nuevo esquema de inserción
INSERT INTO reporte_reparaciones 
(reporte_id, ot_codigo, tiempo_reparacion, descripcion, empleado_id) 
VALUES (?, ?, ?, ?, ?)
```

#### Cambios en `getReparaciones()`:
- **Añadido**: LEFT JOIN con tabla empleados para obtener información completa
- **Campos nuevos**: empleado_nombre, empleado_ficha, empleado_puesto
- **Retrocompatibilidad**: Funciona con registros antiguos sin empleado_id

### 2. Validaciones (utils/Validator.php) ✅

#### Nuevos métodos agregados:
- `validateReparacion($reparacion)` - Valida reparación individual
- `validateReparaciones($reparaciones)` - Valida array de reparaciones

#### Reglas de validación para reparaciones:
```php
'ot_codigo' => 'required|string|max:50',
'tiempo_reparacion' => 'required|integer|min:1|max:1440',
'descripcion' => 'string|max:500',
'empleado_id' => 'integer|min:1'  // Opcional
```

### 3. Controlador de Cuadrillas (controllers/CuadrillaController.php) ✅

#### Nuevo endpoint:
**GET** `/cuadrillas/supervisor/{supervisor_id}/empleados`

- Obtiene empleados de la cuadrilla activa del supervisor
- Filtra solo operadores y ayudantes activos
- Retorna: id, ficha, nombre_completo, puesto, categoria, cuadrilla_nombre
- Ordenado por categoria (operadores primero) y nombre

### 4. Router (utils/Router.php) ✅

#### Nueva ruta registrada:
```php
$this->addRoute('GET', '/cuadrillas/supervisor/{id}/empleados', 'CuadrillaController', 'getEmpleadosCuadrillaSupervisor');
```

## Nuevos Endpoints Disponibles

### Obtener Empleados de Cuadrilla
```bash
GET /api/cuadrillas/supervisor/{supervisor_id}/empleados
```

**Respuesta exitosa:**
```json
{
  "success": true,
  "message": "Empleados de cuadrilla obtenidos exitosamente",
  "data": [
    {
      "id": 15,
      "ficha": "OP-001",
      "nombre_completo": "Juan Pérez López",
      "puesto": "Operador de Soldadura",
      "categoria": "operador",
      "cuadrilla_nombre": "Cuadrilla Soldadura A"
    }
  ]
}
```

## Estructura JSON para Crear Reportes con Reparaciones

### Ejemplo de request POST /reportes con reparaciones:
```json
{
  "supervisor_id": 1,
  "area": "Soldadura",
  "asistencia": 5,
  "fecha": "2024-01-15",
  "actividades": "Reparaciones varias en estructuras",
  "reparaciones": [
    {
      "ot_codigo": "OT-2024-001",
      "tiempo_reparacion": 120,
      "descripcion": "Reparación soldadura estructura principal",
      "empleado_id": 15
    },
    {
      "ot_codigo": "OT-2024-002", 
      "tiempo_reparacion": 90,
      "descripcion": "Reparación menor en soporte",
      "empleado_id": null
    }
  ]
}
```

### Respuesta GET /reportes/{id} con reparaciones:
```json
{
  "success": true,
  "data": {
    "id": 123,
    "supervisor_id": 1,
    "area": "Soldadura",
    "fecha": "2024-01-15",
    "reparaciones": [
      {
        "id": 45,
        "ot_codigo": "OT-2024-001",
        "tiempo_reparacion": 120,
        "descripcion": "Reparación soldadura estructura principal",
        "empleado_id": 15,
        "empleado_nombre": "Juan Pérez López",
        "empleado_ficha": "OP-001",
        "empleado_puesto": "Operador de Soldadura",
        "fecha_creacion": "2024-01-15 10:30:00"
      }
    ]
  }
}
```

## Compatibilidad y Migración

### ✅ Compatibilidad Retroactiva
- Reportes existentes sin empleado_id funcionan normalmente
- Campo empleado_id es opcional en nuevas reparaciones
- Validaciones permiten valores null para empleado_id

### ✅ Base de Datos
- Requiere que la tabla `reporte_reparaciones` tenga la columna `empleado_id`
- Si no existe, ejecutar: `ALTER TABLE reporte_reparaciones ADD COLUMN empleado_id INT(11) NULL`

### ✅ Aplicación Móvil
- Puede enviar reparaciones con o sin empleado_id
- Debe usar nuevo endpoint `/cuadrillas/supervisor/{id}/empleados` para obtener lista de empleados
- Mantiene compatibilidad con versiones anteriores

## Flujo Recomendado para App Móvil

1. **Login supervisor** → Obtener supervisor_id
2. **Obtener empleados de cuadrilla**: 
   `GET /cuadrillas/supervisor/{supervisor_id}/empleados`
3. **Crear reporte con reparaciones**: 
   `POST /reportes` (incluir empleado_id en reparaciones si aplica)
4. **Validación automática** de empleados asignados

## Estados de Implementación

- ✅ Modelo actualizado para soportar empleado_id
- ✅ Validaciones implementadas
- ✅ Endpoint para obtener empleados de cuadrilla
- ✅ Compatibilidad retroactiva garantizada
- ✅ Documentación actualizada
- ⚠️ Pendiente: Pruebas de integración con base de datos real

## Notas Técnicas

- Los tiempos de reparación se siguen manejando en minutos
- Validación máxima: 1440 minutos (24 horas) por reparación
- Campo descripción es opcional con máximo 500 caracteres
- Empleado debe existir y estar activo (estatus='A') para ser asignado
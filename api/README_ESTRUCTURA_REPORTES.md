# 📋 Sistema de Reportes de Horas Hombre - Documentación Completa

## 🚀 **Contexto General del Sistema**

### **¿Qué es el sistema HorasHombre?**
Sistema para registrar y gestionar el tiempo de trabajo de empleados en órdenes de trabajo (OTs), incluyendo:
- ⏰ **Tiempo productivo** (ordinario + extra)
- 🔧 **Tiempo de reparaciones** por empleado específico  
- ⏸️ **Demoras** con causas detalladas
- 📊 **Avance de OTs** y métricas de desempeño
- 👥 **Gestión por supervisores** y áreas de trabajo

### **🆕 Nueva funcionalidad: Reparaciones por Empleado**

#### **📅 ANTES (sistema anterior):**
```
Reparación → OT-3419 → 120 minutos → "Sin empleado específico"
❌ No se sabía quién hizo la reparación
❌ No se podían calcular métricas individuales
❌ Reportes generales poco precisos
```

#### **🎉 AHORA (nueva funcionalidad):**
```
Reparación → OT-3419 → 60 min → Juan González (Ficha: 3234)
Reparación → OT-3419 → 60 min → María López (Ficha: 1567)
✅ Trazabilidad completa por empleado
✅ Métricas individuales de eficiencia  
✅ Reportes detallados por persona
✅ Análisis de especialización en reparaciones
```

#### **💡 Casos de uso reales:**
- **Empleado mixto**: 7h productivo + 1h reparación = 8h total
- **Especialista reparaciones**: 0h productivo + 4h reparación = 4h total
- **Empleado eficiente**: 8h productivo + 0h reparación = 8h total

## 🎯 **Cómo funciona el sistema de reportes**

### **📊 Estructura de datos para `POST /api/reportes`**

```json
{
    "supervisor_id": 123,
    "area": "Pintura", 
    "asistencia": 8,
    "fecha": "2025-09-05",
    "actividades": "Trabajos de mantenimiento",
    
    "detalles": [
        {
            "empleado_id": 456,
            "ot_codigo": "3419", 
            "tiempo_ordinario": 480,  // minutos
            "tiempo_extra": 60        // minutos
            // ❌ NO incluir tiempo_reparacion aquí
        }
    ],
    
    "ots": [
        {
            "ot_codigo": "3419",
            "porcentaje_avance": 85
        }
    ],
    
    "reparaciones": [
        {
            "ot_codigo": "3419",
            "tiempo_reparacion": 60,      // minutos
            "descripcion": "Reparación de equipo",
            "empleado_id": 789            // empleado que hizo la reparación
        }
    ],
    
    "demoras": [
        {
            "tipo_demora": "Falta de materiales",
            "area": "Pintura",
            "hora_inicio": "08:00",
            "hora_final": "09:30", 
            "tiempo_transcurrido": 90,
            "motivo": "Esperando materiales del almacén"
        }
    ]
}
```

## 🔧 **Separación de responsabilidades**

### **📂 `detalles[]` - Tabla `reporte_detalles`**
**Propósito:** Tiempo PRODUCTIVO de cada empleado por OT
```sql
reporte_detalles:
- empleado_id: Quién trabajó
- ot_codigo: En qué OT
- tiempo_ordinario: Horas normales (en minutos)  
- tiempo_extra: Horas extra (en minutos)
```

### **🔧 `reparaciones[]` - Tabla `reporte_reparaciones`** 
**Propósito:** Tiempo de REPARACIÓN con empleado asignado específico
```sql
reporte_reparaciones:
- ot_codigo: En qué OT se reparó
- tiempo_reparacion: Tiempo de reparación (en minutos)
- empleado_id: Quién hizo la reparación 
- descripcion: Qué se reparó
```

## ✅ **Ejemplos prácticos**

### **Caso 1: Solo tiempo productivo**
```json
{
    "detalles": [
        {
            "empleado_id": 123,
            "ot_codigo": "3419",
            "tiempo_ordinario": 480,  // 8 horas
            "tiempo_extra": 0
        }
    ],
    "reparaciones": []  // No hay reparaciones
}
```

### **Caso 2: Tiempo productivo + reparación**
```json
{
    "detalles": [
        {
            "empleado_id": 123,
            "ot_codigo": "3419", 
            "tiempo_ordinario": 420,  // 7 horas productivo
            "tiempo_extra": 0
        }
    ],
    "reparaciones": [
        {
            "ot_codigo": "3419",
            "tiempo_reparacion": 60,  // 1 hora reparando
            "empleado_id": 123,       // El mismo empleado
            "descripcion": "Reparación de motor"
        }
    ]
}
```

### **Caso 3: Solo reparación (empleado especialista)**
```json
{
    "detalles": [],  // No trabajó productivamente
    "reparaciones": [
        {
            "ot_codigo": "3419",
            "tiempo_reparacion": 120,  // 2 horas solo reparando
            "empleado_id": 789,        // Especialista en reparaciones
            "descripcion": "Mantenimiento completo"
        }
    ]
}
```

## 🎯 **Para desarrolladores de App Móvil**

### **✅ Formato correcto:**
- **Tiempo ordinario/extra**: Va en `detalles[]` 
- **Tiempo reparación**: Va en `reparaciones[]` con empleado asignado
- **Todos los tiempos**: En minutos (no horas)

### **❌ NO hacer:**
- ~~Incluir `tiempo_reparacion` en `detalles[]`~~
- ~~Crear reparaciones sin `empleado_id`~~
- ~~Mezclar tiempo productivo con reparación en el mismo registro~~

### **🏆 Beneficios de esta estructura:**
- ✅ Reportes por empleado más precisos
- ✅ Separación clara entre trabajo productivo vs reparaciones  
- ✅ Métricas de eficiencia individuales
- ✅ Historial detallado de reparaciones
- ✅ Compatible con sistema web existente

## 🗄️ **Estructura de Base de Datos**

### **📋 Tabla `reportes` (Reporte principal)**
```sql
CREATE TABLE reportes (
    id INT PRIMARY KEY,
    supervisor_id INT,           -- FK a empleados (tipo='supervisor')
    area VARCHAR(100),           -- Área de trabajo
    asistencia INT,              -- Número de empleados presentes
    fecha DATE,                  -- Fecha del reporte
    actividades TEXT,            -- Descripción de actividades
    fecha_creacion TIMESTAMP
);
```

### **👥 Tabla `reporte_detalles` (Tiempo productivo por empleado)**
```sql
CREATE TABLE reporte_detalles (
    id INT PRIMARY KEY,
    reporte_id INT,              -- FK a reportes
    empleado_id INT,             -- FK a empleados (operador)
    ot_codigo VARCHAR(50),       -- Código de orden de trabajo
    tiempo_ordinario INT,        -- Minutos de tiempo ordinario
    tiempo_extra INT             -- Minutos de tiempo extra
    -- ❌ NO tiene tiempo_reparacion (se maneja en tabla separada)
);
```

### **🔧 Tabla `reporte_reparaciones` (Reparaciones individuales)**
```sql
CREATE TABLE reporte_reparaciones (
    id INT PRIMARY KEY,
    reporte_id INT,              -- FK a reportes
    ot_codigo VARCHAR(50),       -- En qué OT se reparó
    tiempo_reparacion INT,       -- Minutos de reparación
    descripcion TEXT,            -- Qué se reparó
    empleado_id INT,             -- 🆕 NUEVO: Quién hizo la reparación
    fecha_creacion TIMESTAMP
);
```

### **📊 Tabla `reporte_estatus_ot` (Avance de OTs)**
```sql
CREATE TABLE reporte_estatus_ot (
    id INT PRIMARY KEY,
    reporte_id INT,              -- FK a reportes
    ot_codigo VARCHAR(50),       -- Código de OT
    porcentaje_avance INT        -- % de avance (0-100)
);
```

### **⏸️ Tabla `demoras` (Tiempos muertos)**
```sql
CREATE TABLE demoras (
    id INT PRIMARY KEY,
    reporte_id INT,              -- FK a reportes
    tipo_demora VARCHAR(100),    -- Tipo de demora
    area VARCHAR(100),           -- Área afectada
    hora_inicio TIME,            -- Hora de inicio
    hora_final TIME,             -- Hora de fin
    tiempo_transcurrido INT,     -- Duración en minutos
    motivo TEXT                  -- Causa de la demora
);
```

## 🎯 **Flujo de Datos Completo**

### **📱 App Móvil → 🌐 API → 🗄️ Base de Datos**

```mermaid
graph TD
    A[App Móvil] -->|POST /api/reportes| B[ReporteController]
    B --> C[Reporte Model]
    C --> D[Transacción BD]
    D --> E[INSERT reportes]
    D --> F[INSERT reporte_detalles]
    D --> G[INSERT reporte_reparaciones]
    D --> H[INSERT reporte_estatus_ot]
    D --> I[INSERT demoras]
    I --> J[COMMIT/ROLLBACK]
```

## 📊 **Reportes y Consultas Disponibles**

### **🔍 Consultas por empleado:**
```sql
-- Tiempo total por empleado incluyendo reparaciones
SELECT 
    e.nombre_completo,
    SUM(rd.tiempo_ordinario + rd.tiempo_extra) as tiempo_productivo,
    COALESCE(SUM(rr.tiempo_reparacion), 0) as tiempo_reparacion,
    SUM(rd.tiempo_ordinario + rd.tiempo_extra) + COALESCE(SUM(rr.tiempo_reparacion), 0) as tiempo_total
FROM empleados e
LEFT JOIN reporte_detalles rd ON e.id = rd.empleado_id
LEFT JOIN reporte_reparaciones rr ON e.id = rr.empleado_id
GROUP BY e.id, e.nombre_completo;
```

### **🔧 Análisis de reparaciones:**
```sql
-- Top empleados en reparaciones
SELECT 
    e.nombre_completo,
    COUNT(rr.id) as total_reparaciones,
    SUM(rr.tiempo_reparacion) as minutos_reparacion,
    AVG(rr.tiempo_reparacion) as promedio_por_reparacion
FROM empleados e
INNER JOIN reporte_reparaciones rr ON e.id = rr.empleado_id
GROUP BY e.id, e.nombre_completo
ORDER BY minutos_reparacion DESC;
```

### **📈 Métricas de eficiencia:**
```sql
-- Eficiencia por empleado (productivo vs total)
SELECT 
    e.nombre_completo,
    tiempo_productivo,
    tiempo_reparacion,
    tiempo_total,
    ROUND((tiempo_productivo * 100.0 / tiempo_total), 2) as eficiencia_porcentaje
FROM vista_empleados_consolidado;
```

## 🔐 **Validaciones y Reglas de Negocio**

### **✅ Validaciones aplicadas:**
- **Empleado debe existir y estar activo** (`estatus = 'A'`)
- **Supervisor debe ser de tipo 'supervisor'**
- **Tiempos en minutos** (1-1440 min = 1-24 horas)
- **Fechas válidas** (no futuras)
- **OT codes alfanuméricos** (máximo 50 caracteres)
- **Porcentajes 0-100** para avance de OTs

### **🔄 Transacciones:**
- **Atomicidad**: Todo se guarda o nada (rollback automático)
- **Consistencia**: Validaciones antes de insertar
- **Aislamiento**: Transacciones independientes
- **Durabilidad**: Confirmación con COMMIT

## 🔍 **Respuesta de la API**

**Éxito (201):**
```json
{
    "status": "success",
    "message": "Reporte creado exitosamente", 
    "data": {
        "id": 456,
        "supervisor": {
            "id": 123,
            "nombre": "Carlos Navarro",
            "ficha": 1836
        },
        "area": "Pintura",
        "fecha": "2025-09-05",
        "total_empleados": 8,
        "total_ots": 3,
        "tiempo_total_productivo": 3840,  // minutos
        "tiempo_total_reparacion": 180,   // minutos
        "eficiencia_general": 95.5        // porcentaje
    }
}
```

**Error (400) - Validación:**
```json
{
    "status": "error",
    "message": "Datos del reporte inválidos",
    "errors": {
        "supervisor_id": ["El supervisor no existe o no está activo"],
        "detalles.0.empleado_id": ["Empleado ID 999 no existe"],
        "reparaciones.0.tiempo_reparacion": ["Debe ser entre 1 y 1440 minutos"]
    }
}
```

**Error (500) - Sistema:** 
```json
{
    "status": "error", 
    "message": "Error interno al crear reporte: Duplicate entry for key 'PRIMARY'"
}
```

## 🎨 **Integración con Sistema Web**

### **📋 Reportes disponibles en la web:**
1. **Reporte de Reparaciones** (`admin/reporte_reparaciones.php`)
   - Lista todas las reparaciones con empleado asignado
   - Filtros por fecha, supervisor, área
   - Export a Excel con formato profesional

2. **Concentrado por Operador** (`admin/reporte_horas_operador_periodo_ot_nuevo.php`) 
   - Métricas individuales por empleado
   - Tiempo productivo vs reparación
   - Análisis de eficiencia

3. **Reporte Supervisor-OT** (`admin/reporte_supervisor_ot.php`)
   - Vista por supervisor y orden de trabajo
   - Incluye detalle de reparaciones en modales
   - Métricas consolidadas

### **📊 Dashboards y métricas:**
- Total de reparaciones por período
- Horas totales (productivo + reparación) 
- OTs con reparación vs sin reparación
- Top supervisores y operadores
- Análisis de eficiencia por área

## 🚨 **Troubleshooting**

### **Errores comunes:**
1. **Error 500**: "Column 'tiempo_reparacion' doesn't exist"
   - ✅ **Solucionado**: API actualizada para usar estructura correcta

2. **Empleado no encontrado**: 
   - Verificar que `empleado_id` existe en tabla `empleados`
   - Verificar que `estatus = 'A'` (activo)

3. **Reparación sin empleado**:
   - Desde nueva funcionalidad, **obligatorio** asignar empleado
   - No se permiten reparaciones "generales"

### **📝 Logs importantes:**
- Errores de validación se logean en `api/logs/`
- Transacciones fallidas incluyen stack trace completo
- Debug disponible en `api/debug_report.php`
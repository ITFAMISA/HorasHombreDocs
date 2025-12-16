# API Sistema HorasHombre

API REST para el sistema de gestión de reportes de producción HorasHombre, diseñada para ser consumida por aplicaciones móviles Flutter.

## Características

- **Arquitectura REST**: Endpoints bien estructurados siguiendo convenciones REST
- **Dual Database**: Soporte para MySQL (principal) y SQL Server (OTs externas)
- **Validación robusta**: Validación de datos de entrada con mensajes de error descriptivos
- **Manejo de errores**: Sistema centralizado de manejo de errores y logging
- **Documentación**: Endpoints documentados con ejemplos de uso
- **Seguridad**: Validación de datos, prepared statements, limpieza de entrada

## Estructura del Proyecto

```
api/
├── config/
│   └── Database.php          # Configuración de conexiones DB
├── controllers/
│   ├── BaseController.php    # Controlador base
│   ├── AuthController.php    # Autenticación
│   ├── SupervisorController.php
│   ├── ReporteController.php
│   ├── EmpleadoController.php
│   ├── OTController.php
│   ├── CuadrillaController.php
│   ├── ConfigController.php
│   └── UtilController.php
├── models/
│   ├── Empleado.php
│   ├── Reporte.php
│   └── OT.php
├── utils/
│   ├── ApiResponse.php       # Respuestas estandarizadas
│   ├── Validator.php         # Validación de datos
│   └── Router.php           # Sistema de ruteo
├── .htaccess                # Configuración Apache
├── index.php                # Punto de entrada
└── README.md               # Este archivo
```

## Endpoints Principales

### Autenticación
```
POST   /auth/login           # Login de usuario
POST   /auth/logout          # Logout
GET    /auth/profile         # Perfil del usuario
POST   /auth/refresh         # Renovar token
```

### Supervisores
```
GET    /supervisores                    # Lista de supervisores
GET    /supervisores/{id}/cuadrilla     # Cuadrilla de supervisor
GET    /supervisores/{id}/reportes      # Reportes de supervisor
```

### Empleados
```
GET    /empleados                      # Lista de empleados
GET    /empleados/{id}                 # Empleado específico
GET    /empleados/search               # Buscar empleados
GET    /operadores                     # Solo operadores
```

### Reportes
```
GET    /reportes                       # Lista de reportes
GET    /reportes/{id}                  # Reporte específico
POST   /reportes                       # Crear reporte
PUT    /reportes/{id}                  # Actualizar reporte
DELETE /reportes/{id}                  # Eliminar reporte
GET    /reportes/resumen               # Resumen estadístico
```

### Órdenes de Trabajo (OTs)
```
GET    /ots                           # Todas las OTs
GET    /ots/sqlserver                 # OTs desde SQL Server
GET    /ots/manuales                  # OTs manuales
POST   /ots/manual                    # Crear OT manual
PUT    /ots/manual/{id}               # Actualizar OT manual
DELETE /ots/manual/{id}               # Desactivar OT manual
```

### Configuración
```
GET    /config/areas                  # Áreas de trabajo
GET    /config/tipos-demora           # Tipos de demora
GET    /config/categorias             # Categorías de empleado
GET    /config/mobile                 # Config completa para móviles
```

### Utilidades
```
GET    /health                        # Health check
GET    /test-db                       # Test conexiones DB
GET    /system-info                   # Información del sistema
GET    /routes                        # Lista de rutas disponibles
```

## Instalación

1. **Copiar archivos**: Colocar la carpeta `/api` en el directorio del proyecto
2. **Configurar base de datos**: Editar `config/Database.php` con las credenciales correctas
3. **Configurar Apache**: Asegurar que mod_rewrite esté habilitado
4. **Permisos**: Dar permisos de escritura para logs si es necesario

## Configuración

### Base de Datos

Editar `config/Database.php`:

```php
// MySQL - Base principal
private $mysql_host = "localhost";
private $mysql_db = "sistema_produccion";
private $mysql_user = "root";
private $mysql_pass = "tu_password";

// SQL Server - OTs externas
private $sqlserver_host = "SERV_SYSTEM";
private $sqlserver_db = "dbProyectManagement";
private $sqlserver_user = "sa";
private $sqlserver_pass = "tu_password";
```

### Apache (.htaccess)

El archivo `.htaccess` está configurado para:
- Redirigir todas las rutas a `index.php`
- Configurar headers CORS
- Manejar requests OPTIONS (preflight)
- Seguridad básica

## Uso

### Ejemplo de Request - Login

```bash
curl -X POST "http://localhost/api/auth/login" \
  -H "Content-Type: application/json" \
  -d '{
    "username": "supervisor1",
    "password": "password123"
  }'
```

### Ejemplo de Response

```json
{
  "success": true,
  "message": "Login exitoso",
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "user": {
      "id": 1,
      "ficha": "001",
      "nombre_completo": "Juan Pérez",
      "tipo": "supervisor",
      "puesto": "Supervisor de Producción"
    },
    "expires_in": 3600
  },
  "timestamp": "2024-01-15 10:30:00",
  "status_code": 200
}
```

### Ejemplo de Request - Crear Reporte

```bash
curl -X POST "http://localhost/api/reportes" \
  -H "Content-Type: application/json" \
  -d '{
    "supervisor_id": 1,
    "area": "Pintura",
    "asistencia": 5,
    "fecha": "2024-01-15",
    "actividades": "Pintura de estructuras principales",
    "detalles": [
      {
        "empleado_id": 10,
        "ot_codigo": "OT-2024-001",
        "tiempo_ordinario": 480,
        "tiempo_extra": 60
      }
    ],
    "ots": [
      {
        "ot_codigo": "OT-2024-001",
        "porcentaje_avance": 25
      }
    ],
    "demoras": [
      {
        "tipo_demora": "Material",
        "area": "Almacén",
        "hora_inicio": "08:30",
        "hora_final": "09:15",
        "tiempo_transcurrido": 45,
        "motivo": "Falta de soldadura"
      }
    ]
  }'
```

## Estructura de Respuestas

Todas las respuestas siguen el formato estándar:

```json
{
  "success": boolean,
  "message": string,
  "data": object|array|null,
  "errors": object|null,
  "timestamp": string,
  "status_code": integer
}
```

### Códigos de Estado HTTP

- `200 OK`: Operación exitosa
- `201 Created`: Recurso creado exitosamente
- `400 Bad Request`: Datos de entrada inválidos
- `401 Unauthorized`: No autorizado
- `403 Forbidden`: Acceso prohibido
- `404 Not Found`: Recurso no encontrado
- `422 Unprocessable Entity`: Errores de validación
- `500 Internal Server Error`: Error interno del servidor

## Validaciones

### Reporte
- `supervisor_id`: Requerido, entero, debe existir y ser supervisor
- `area`: Requerida, string, debe estar en catálogo de áreas
- `asistencia`: Requerida, entero, mínimo 0
- `fecha`: Requerida, formato Y-m-d
- `detalles`: Array opcional de tiempos trabajados
- `ots`: Array opcional de OTs con porcentajes
- `demoras`: Array opcional de demoras

### Tiempo de Trabajo
- `tiempo_ordinario`: Entero, mínimo 0, máximo 1440 minutos
- `tiempo_extra`: Entero, mínimo 0, máximo 1440 minutos
- Total por empleado no debe exceder 1440 minutos (24 horas)

### OT Manual
- `codigo`: Requerido, solo letras, números, guiones
- `descripcion`: Opcional, string
- `es_tiempo_muerto`: Opcional, boolean

## Manejo de Errores

Los errores se registran automáticamente y se devuelven en formato JSON:

```json
{
  "success": false,
  "message": "Error en la operación",
  "errors": {
    "campo": ["Mensaje de error específico"]
  },
  "timestamp": "2024-01-15 10:30:00",
  "status_code": 422
}
```

## Logging

Los errores se registran en el log de errores de PHP. Para desarrollo, se pueden ver en la consola o archivo de log configurado.

## Seguridad

- **Validación de entrada**: Todos los datos se validan y limpian
- **Prepared Statements**: Prevención de SQL injection
- **CORS configurado**: Para acceso desde aplicaciones móviles
- **Headers de seguridad**: Configurados en .htaccess

## Testing

### Health Check
```bash
curl "http://localhost/api/health"
```

### Test de Base de Datos
```bash
curl "http://localhost/api/test-db"
```

### Ver Rutas Disponibles
```bash
curl "http://localhost/api/routes"
```

## Desarrollo

Para agregar nuevos endpoints:

1. Crear método en el controlador apropiado
2. Agregar ruta en `Router::registerRoutes()`
3. Implementar validaciones necesarias
4. Agregar tests manuales
5. Documentar el endpoint

## Notas

- Los tiempos se manejan en minutos internamente
- Las fechas deben estar en formato ISO (Y-m-d)
- Los tokens JWT son simulados (implementar librería JWT en producción)
- La conexión SQL Server es opcional; la API funciona solo con MySQL si no está disponible

## Soporte

Para problemas o dudas sobre la API, revisar:
1. Logs de errores de PHP
2. Respuesta del endpoint `/health`
3. Respuesta del endpoint `/test-db`
4. Configuración de base de datos en `config/Database.php`
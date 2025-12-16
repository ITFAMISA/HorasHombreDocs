# Documentación Técnica - Sistema de Reporte Diario de Producción

## 🔹 Descripción General del Proyecto

Sistema web de gestión de reportes diarios de producción para FAMI (Fabricaciones y Maquinados para la Industria). Los supervisores registran asistencia, horas trabajadas (ordinarias/extra), avances en órdenes de trabajo, demoras y reparaciones. Los administradores consultan, filtran y exportan reportes en PDF/Excel. Integra MySQL para datos operativos y SQL Server para metadatos en vivo de OTs. Incluye API REST para cliente móvil Flutter con autenticación, validaciones y endpoints documentados.

---

## 🔹 Backend (PHP / APIs / Procesos)

### Raíz del Proyecto

#### config.php
Clase Database para conexión MySQL/PDO y clase Reporte con operaciones CRUD básicas (crear, leer, actualizar, eliminar reportes).

```php
$conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
```

#### api.php
API legacy CRUD para tabla reportes con endpoints GET/POST y métodos handleGet (read, read_one, stats), handlePost (create, update, delete).

```php
switch ($method) {
    case 'GET': handleGet(); break;
    case 'POST': handlePost(); break;
}
```

---

### Módulo Supervisor (/supervisor)

#### supervisor/reporte.php
Formulario extenso de captura diaria: selección de supervisor, área, cuadrilla, matriz de empleados/OTs con horas ordinarias/extra, demoras, reparaciones y modales dinámicos.

```php
$resultSupervisores = obtenerEmpleados('', 'supervisor');
$resultOtsSQL = obtenerOTsDesdeSQL();
```

#### supervisor/guardar_reporte.php
Procesa POST del formulario, valida campos requeridos, limpia datos, calcula horas, persiste reporte con detalles de empleados/OTs/demoras/reparaciones.

```php
$camposRequeridos = ['supervisor_id', 'area', 'asistencia', 'fecha'];
if (!isset($_POST[$campo])) throw new Exception("Campo requerido");
```

---

### Módulo Admin (/admin)

#### admin/index.php
Dashboard administrativo con tarjetas de acceso a módulos: empleados, cuadrillas, supervisores duplicados, códigos QR, OTs y reportes con filtros/exportaciones.

```php
<a href="empleados.php" class="btn btn-primary">
    <i class="fas fa-user-cog"></i> Empleados
</a>
```

#### admin/empleados.php
Gestiona empleados con importación desde JSON, filtros por nombre/ficha/tipo y formulario de alta/edición individual.

```php
$resultado = importarEmpleadosDesdeJSON('C:\Auths\DatosEmpleados.json');
$empleados = obtenerEmpleados($filtro);
```

#### admin/cuadrillas.php
Administra cuadrillas asignando supervisor y operadores con select2 multiselección para miembros.

```php
$resultadoCuadrillas = obtenerCuadrillas();
$resultadoSupervisores = obtenerEmpleados('', 'supervisor');
```

#### admin/reportes.php
Visualiza tabla de reportes con filtros por supervisor, fecha y modales de detalle ampliado con empleados/OTs/demoras.

```php
$resultadoReportes = obtenerReportes($supervisorId, $fechaInicio, $fechaFin);
```

#### admin/ots.php
Consulta OTs de SQL Server y permite registro manual de OTs con código/descripción.

```php
$resultOtsSQL = obtenerOTsDesdeSQL();
$resultOtsManuales = obtenerOTsManuales();
```

#### admin/supervisor_duplicados.php
Resuelve duplicados de supervisores marcando registro principal y marcando/desmarcando duplicados para consolidar datos.

```php
$resultadoEmpleados = obtenerEmpleados('', 'supervisor');
```

#### admin/qr_usuarios.php
Administra usuarios de acceso por QR con nombre de usuario, contraseña, vinculación a empleado/supervisor y token único.

```php
$resultadoQrUsuarios = obtenerQrUsuarios();
```

#### admin/export_pdf.php
Genera reportes PDF con mPDF: individual por ID, múltiples filtrados, tiempo por OT con detalles de empleados y totales.

```php
$mpdf = new \Mpdf\Mpdf(['orientation' => 'L']);
$resultado = obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio, $fechaFin);
```

#### admin/export_excel.php
Exporta a Excel con PhpSpreadsheet: reportes individuales, múltiples, tiempo por OT con estilos de encabezado y cálculos.

```php
$spreadsheet = new Spreadsheet();
$sheet->setTitle('Tiempo OT');
```

#### admin/export_horas_excel.php
Genera Excel con horas ordinarias/extra por empleado en rango de fechas con totales y validaciones de supervisor duplicado.

```php
$resultado = obtenerDetallesPorEmpleado($empleadoId, $fechaInicio, $fechaFin);
```

#### admin/export_horas_periodo_excel.php
Excel de concentrado de horas por periodo: filas de empleados, columnas de fechas, totales por día y operador.

```php
$resultado = obtenerHorasPorPeriodo($fechaInicio, $fechaFin, $supervisorId, $area);
```

#### admin/export_horas_operador_periodo_ot_excel.php
Excel detallado de operador con OTs individuales, horas ordinarias/extra por fecha y totales.

```php
$resultado = obtenerHorasOperadorPorOT($empleadoId, $fechaInicio, $fechaFin);
```

#### admin/export_horas_operador_concentrado_excel.php
Excel simplificado de operador con concentrado de horas sin detalle de OTs.

```php
$resultado = obtenerHorasOperadorConcentrado($empleadoId, $fechaInicio, $fechaFin);
```

#### admin/export_ot_mensual_excel.php
Excel mensual de OT con avance por día, totales, gráfico de progreso.

```php
$resultado = obtenerAvanceOTMensual($otCodigo, $mes, $anio);
```

#### admin/export_supervisor_ot_excel.php
Excel de supervisor con OTs trabajadas, horas ordinarias/extra acumuladas.

```php
$resultado = obtenerOTsPorSupervisor($supervisorId, $fechaInicio, $fechaFin);
```

#### admin/export_reparaciones_excel.php
Excel con reparaciones registradas: fecha, OT, empleado, descripción, tiempo invertido.

```php
$resultado = obtenerReparaciones($fechaInicio, $fechaFin);
```

#### admin/export_concentrado_excel_simple.php
Excel de concentrado simple de horas por empleado sin desglose de OTs.

```php
$resultado = obtenerConcentradoSimple($fechaInicio, $fechaFin, $supervisorId);
```

#### admin/reporte_horas_empleados.php
Vista HTML de reporte de horas por empleado con filtros y exportación.

```php
$resultado = obtenerDetallesPorEmpleado($empleadoId, $fechaInicio, $fechaFin);
```

#### admin/reporte_horas_periodo.php
Vista HTML de concentrado de horas por periodo con matriz empleado-fecha.

```php
$resultado = obtenerHorasPorPeriodo($fechaInicio, $fechaFin, $supervisorId, $area);
```

#### admin/reporte_horas_operador_periodo_ot.php
Vista HTML de operador con OTs individuales y horas por fecha.

```php
$resultado = obtenerHorasOperadorPorOT($empleadoId, $fechaInicio, $fechaFin);
```

#### admin/reporte_ot_mensual.php
Vista HTML mensual de OT con gráfico de avance.

```php
$resultado = obtenerAvanceOTMensual($otCodigo, $mes, $anio);
```

#### admin/reporte_supervisor_ot.php
Vista HTML de supervisor con OTs trabajadas.

```php
$resultado = obtenerOTsPorSupervisor($supervisorId, $fechaInicio, $fechaFin);
```

#### admin/reporte_reparaciones.php
Vista HTML de reparaciones con filtros de fecha.

```php
$resultado = obtenerReparaciones($fechaInicio, $fechaFin);
```

#### admin/tiempo_ot.php
Vista HTML de tiempo por OT con filtros y detalles.

```php
$resultado = obtenerDetallesTiempoPorOT($otCodigo, $fechaInicio, $fechaFin);
```

#### admin/cuadrillas_visual.php
Vista visual avanzada de cuadrillas con árboles de supervisores y operadores.

```php
$resultadoCuadrillas = obtenerCuadrillasAgrupadas();
```

#### admin/guardar_empleado.php
Endpoint AJAX para guardar/actualizar empleado.

```php
$stmt = $conn->prepare("INSERT INTO empleados SET ficha=?, nombre_completo=?");
```

#### admin/guardar_cuadrilla.php
Endpoint AJAX para guardar/actualizar cuadrilla con miembros.

```php
$stmt = $conn->prepare("INSERT INTO cuadrillas SET nombre=?, supervisor_id=?");
```

#### admin/get_empleados.php
Endpoint AJAX que retorna lista de empleados en JSON.

```php
$resultado = obtenerEmpleados();
echo json_encode($resultado);
```

#### admin/get_cuadrilla.php
Endpoint AJAX que retorna datos de una cuadrilla específica.

```php
$resultado = obtenerCuadrillaPorId($_GET['id']);
```

#### admin/get_miembros_cuadrilla.php
Endpoint AJAX que retorna miembros de una cuadrilla.

```php
$resultado = obtenerMiembrosCuadrilla($_GET['cuadrilla_id']);
```

#### admin/get_reporte.php
Endpoint AJAX que retorna datos completos de un reporte.

```php
$resultado = obtenerReportePorId($_GET['id']);
```

#### admin/ajax_detalle_operador.php
Endpoint AJAX que retorna detalle de horas de operador para modal.

```php
$resultado = obtenerDetalleOperador($_GET['empleado_id'], $_GET['fecha']);
```

#### admin/qr_usuarios_ajax.php
Endpoint AJAX para operaciones CRUD de usuarios QR.

```php
switch($_POST['action']) {
    case 'guardar': guardarQrUsuario($_POST); break;
    case 'eliminar': eliminarQrUsuario($_POST['id']); break;
}
```

#### admin/supervisor_duplicados_ajax.php
Endpoint AJAX para marcar/desmarcar duplicados de supervisores.

```php
$stmt = $conn->prepare("UPDATE empleados SET duplicado_de=? WHERE id=?");
```

---

### API REST (/api)

#### api/index.php
Punto de entrada de API REST con configuración CORS, autoload de clases, Router, dispatch de rutas y manejo de errores.

```php
$router = new Router();
$router->registerRoutes();
echo $router->dispatch($path, $requestMethod);
```

#### api/controllers/AuthController.php
Autenticación con login (valida credenciales, genera token), logout, validación QR y verificación de tokens JWT simulados.

```php
public function login() {
    $user = $this->findUser($username);
    if (!$this->verifyPassword($password, $user)) return ApiResponse::unauthorized();
}
```

#### api/controllers/ReporteController.php
CRUD de reportes con getReportes (filtros, paginación), getReporte, createReporte (validaciones), updateReporte, deleteReporte y expansión de supervisor duplicados.

```php
$supervisorIds = SupervisorMapping::getRelatedIds($this->mysql, $params['supervisor_id']);
$reportes = $this->reporteModel->getAll($filters);
```

#### api/controllers/EmpleadoController.php
CRUD de empleados con getEmpleados (filtros por tipo, búsqueda), getEmpleado, createEmpleado, updateEmpleado.

```php
public function getEmpleados() {
    $filters = ['tipo' => $params['tipo'], 'search' => $params['search']];
    return $this->empleadoModel->getAll($filters);
}
```

#### api/controllers/SupervisorController.php
Gestión de supervisores con getSupervisores, marcarDuplicado, consolidarDatos de duplicados.

```php
$stmt = $this->mysql->prepare("UPDATE empleados SET duplicado_de=? WHERE id=?");
```

#### api/controllers/OTController.php
Gestión de OTs con getOTs (SQL Server + manuales), getOT, createOTManual.

```php
$resultado = obtenerOTsDesdeSQL();
$otsManuales = obtenerOTsManuales();
```

#### api/controllers/CuadrillaController.php
CRUD de cuadrillas con getCuadrillas, getCuadrilla, createCuadrilla, updateCuadrilla, getMiembros.

```php
public function getCuadrilla($id) {
    return $this->cuadrillaModel->getById($id);
}
```

#### api/controllers/ConfigController.php
Configuración de app móvil con getAreas, getConfig (lista de áreas).

```php
public function getAreas() {
    return ['Pintura', 'Subensambles Nave 1', 'Torres PV'];
}
```

#### api/controllers/UtilController.php
Utilidades con health check, obtener empleados por cuadrilla, info de base de datos.

```php
public function health() {
    return ApiResponse::success(['status' => 'ok', 'timestamp' => time()]);
}
```

#### api/controllers/BaseController.php
Clase base con validación de métodos, sanitización de entrada, logging de errores y gestión de conexiones MySQL/SQLServer.

```php
protected function validateMethod($allowedMethods) {
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods)) return ApiResponse::methodNotAllowed();
}
```

#### api/controllers/AreaController.php
CRUD de áreas con getAreas, getArea, createArea, updateArea.

```php
public function getAreas() {
    return $this->areaModel->getAll();
}
```

#### api/models/Reporte.php
Modelo de datos para reportes con getAll (filtros complejos), getById, create, update, delete y queries de JOIN con empleados/cuadrillas.

```php
$stmt = $this->db->prepare("SELECT r.*, e.nombre_completo FROM reportes r LEFT JOIN empleados e ON r.supervisor_id=e.id");
```

#### api/models/Empleado.php
Modelo de empleados con getAll (filtro tipo, búsqueda), getById, create, update y queries a tabla empleados.

```php
$stmt = $this->db->prepare("SELECT * FROM empleados WHERE tipo=? AND nombre_completo LIKE ?");
```

#### api/models/OT.php
Modelo de OTs con getFromSQLServer, getManual, createManual y queries duales (SQL Server + MySQL).

```php
$connSQL = connectSQLServer();
$stmt = sqlsrv_query($connSQL, "SELECT NUMERO, DESCRIPCION FROM OTs");
```

#### api/models/Area.php
Modelo de áreas con getAll, getById, create, update.

```php
$stmt = $this->db->prepare("SELECT * FROM areas WHERE activo=1");
```

#### api/utils/Router.php
Router REST con registerRoutes (define endpoints), dispatch (mapea URL a controladores), parseParams.

```php
$this->routes['GET']['/reportes'] = ['controller' => 'ReporteController', 'method' => 'getReportes'];
```

#### api/utils/ApiResponse.php
Clase helper para respuestas JSON estandarizadas con success, error, validationError, unauthorized, notFound, serverError.

```php
public static function success($data, $message = '') {
    return json_encode(['success' => true, 'data' => $data, 'message' => $message]);
}
```

#### api/utils/Validator.php
Validaciones de entrada con validateLogin, validateReporte, validateEmpleado, validateRequired.

```php
public function validateReporte($data) {
    if (empty($data['supervisor_id'])) $this->errors[] = 'supervisor_id requerido';
}
```

#### api/utils/SupervisorMapping.php
Mapeo de supervisores duplicados con getRelatedIds (retorna IDs agrupados).

```php
public static function getRelatedIds($db, $supervisorId) {
    $stmt = $db->prepare("SELECT id FROM empleados WHERE id=? OR duplicado_de=?");
}
```

---

### Includes (/includes)

#### includes/db_connect.php
Funciones de conexión a bases de datos: connectMySQL (mysqli), connectSQLServer (sqlsrv), closeMySQL, closeSQLServer.

```php
function connectMySQL() {
    return new mysqli($mysql_config['host'], $mysql_config['user'], $mysql_config['password'], $mysql_config['database']);
}
```

#### includes/functions.php
Librería extensa de funciones de negocio: importarEmpleadosDesdeJSON, obtenerEmpleados, obtenerCuadrillas, obtenerReportes, obtenerOTsDesdeSQL, obtenerOTsManuales y múltiples funciones de reporte.

```php
function obtenerEmpleados($filtro = '', $tipo = null) {
    $conn = connectMySQL();
    $sql = "SELECT * FROM empleados WHERE nombre_completo LIKE ?";
}
```

#### includes/functions_update.php
Funciones actualizadas/extendidas para reportes complejos: obtenerDetallesPorEmpleado, obtenerHorasPorPeriodo, obtenerHorasOperadorPorOT con lógica de supervisor duplicado.

```php
function obtenerDetallesPorEmpleado($empleadoId, $fechaInicio, $fechaFin) {
    $supervisorIds = obtenerIdsRelacionados($empleadoId);
}
```

#### includes/excel_styles.php
Estilos predefinidos para PhpSpreadsheet con arrays de configuración de encabezados, bordes, alineación, colores corporativos.

```php
$headerStyle = [
    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DC3545']],
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']]
];
```

#### includes/excelfunctions.php
Funciones helper para Excel con formatoHoras (decimal a HH:MM), aplicarEstilos, configurarAnchoColumnas.

```php
function formatoHoras($minutos) {
    return floor($minutos / 60) . ':' . str_pad($minutos % 60, 2, '0', STR_PAD_LEFT);
}
```

#### includes/qr_usuarios_functions.php
Funciones específicas de usuarios QR: obtenerQrUsuarios, guardarQrUsuario, eliminarQrUsuario, generarToken.

```php
function generarToken() {
    return bin2hex(random_bytes(32));
}
```

#### includes/supervisor_duplicados_functions.php
Funciones de supervisores duplicados: obtenerIdsRelacionados, marcarDuplicado, consolidarDatos.

```php
function obtenerIdsRelacionados($supervisorId) {
    $stmt = $conn->prepare("SELECT id FROM empleados WHERE id=? OR duplicado_de=?");
}
```

---

## 🔹 Frontend (HTML / Vistas PHP)

### index.php
Página de inicio con hero section, tarjetas de módulos (Supervisor/Admin) y navegación principal del sistema.

```html
<a href="supervisor/reporte.php" class="app-card-link">
    <div class="app-card">
        <h3>Generar Reporte Diario</h3>
    </div>
</a>
```

### supervisor/reporte.php
Vista principal de captura de reporte: formulario extenso con selects (supervisor, área, cuadrilla), tabla matricial dinámica (empleados x OTs), inputs de horas ordinarias/extra, botones de demoras/reparaciones con modales, validación client-side y envío AJAX.

```html
<select id="supervisorSelect" name="supervisor_id" required>
<table id="tablaCuadrilla">
    <tr data-empleado-id="<?php echo $emp['id']; ?>">
```

### admin/index.php
Dashboard de administración con tarjetas organizadas por categoría (Personal, OTs, Reportes) con iconos Font Awesome y enlaces a submódulos.

```html
<div class="card">
    <h5>Gestión de Personal</h5>
    <a href="empleados.php">Empleados</a>
</div>
```

### admin/empleados.php
Vista CRUD de empleados con tabla filtrable, buscador, botón de importación JSON y modal de edición.

```html
<button data-bs-toggle="modal" data-bs-target="#modalEmpleado">Nuevo Empleado</button>
<table class="table table-hover">
```

### admin/cuadrillas.php
Vista CRUD de cuadrillas con tabla, select2 multiselección para miembros y modal de edición.

```html
<select id="miembros" multiple class="select2">
<table id="tablaCuadrillas">
```

### admin/reportes.php
Vista de consulta de reportes con filtros (supervisor, rango fecha), tabla de resultados, modal fullwidth de detalle y botones de exportación PDF/Excel.

```html
<form method="GET">
    <select name="supervisor_id">
    <input type="date" name="fecha_inicio">
</form>
```

### admin/ots.php
Vista de OTs con pestañas (SQL Server / Manuales), tabla de OTs live, formulario de registro manual.

```html
<ul class="nav nav-tabs">
    <li><a data-bs-toggle="tab" href="#sqlserver">SQL Server</a></li>
</ul>
```

### admin/supervisor_duplicados.php
Vista de resolución de duplicados con tabla de supervisores, checkboxes de duplicado, select de principal y botón de consolidar.

```html
<input type="checkbox" class="duplicado-check" data-id="<?php echo $emp['id']; ?>">
<select class="principal-select">
```

### admin/qr_usuarios.php
Vista CRUD de usuarios QR con tabla, botones de generar QR, modal de edición con username/password/vinculación empleado.

```html
<button onclick="generarQR('<?php echo $usuario['token']; ?>')">Generar QR</button>
```

### admin/tiempo_ot.php
Vista de reporte de tiempo por OT con filtros (OT, rango fecha), tabla de detalles con empleados, totales y botón de exportación.

```html
<form method="GET">
    <select name="ot_codigo">
    <table class="table">
        <tr><td>Empleado</td><td>Horas</td></tr>
    </table>
</form>
```

### admin/reporte_horas_empleados.php
Vista de horas por empleado con filtros (empleado, rango fecha), tablas de horas ordinarias/extra por OT y totales.

```html
<select name="empleado_id">
<table><tr><td>OT</td><td>Horas Ordinarias</td><td>Horas Extra</td></tr></table>
```

### admin/reporte_horas_periodo.php
Vista de concentrado de periodo con matriz empleado-fecha, totales por columna/fila y exportación.

```html
<table>
    <thead><tr><th>Empleado</th><th>01</th><th>02</th>...</tr></thead>
</table>
```

### admin/reporte_horas_operador_periodo_ot.php
Vista detallada de operador con pestañas por OT, tabla fecha-horas y totales.

```html
<ul class="nav nav-tabs">
    <li><a href="#ot-<?php echo $ot; ?>">OT <?php echo $ot; ?></a></li>
</ul>
```

### admin/reporte_ot_mensual.php
Vista mensual de OT con calendario de avance, gráfico de progreso y tabla de totales.

```html
<canvas id="graficoOT"></canvas>
<table><tr><td>Día</td><td>Horas</td></tr></table>
```

### admin/reporte_supervisor_ot.php
Vista de supervisor con tabla de OTs trabajadas, horas acumuladas y filtros de fecha.

```html
<table><tr><td>OT</td><td>Horas Ordinarias</td><td>Horas Extra</td></tr></table>
```

### admin/reporte_reparaciones.php
Vista de reparaciones con tabla fecha-OT-empleado-descripción-tiempo y filtros de fecha.

```html
<table><tr><td>Fecha</td><td>OT</td><td>Empleado</td><td>Descripción</td></tr></table>
```

### admin/cuadrillas_visual.php
Vista visual avanzada de cuadrillas con árboles jerárquicos (supervisor > operadores) y tarjetas colapsables.

```html
<div class="accordion">
    <div class="accordion-item">
        <h5><?php echo $supervisor; ?></h5>
        <ul><?php foreach($operadores as $op) echo "<li>$op</li>"; ?></ul>
    </div>
</div>
```

### editar.html
Formulario de edición standalone (propósito/contexto no claro en el código).

```html
<form id="formEditar">
    <input type="text" name="campo">
</form>
```

---

## 🔹 JavaScript

El proyecto NO contiene archivos JavaScript separados en directorio `/js`. Todo el JavaScript está embebido en las vistas PHP mediante tags `<script>` al final de cada archivo.

### Funcionalidad JavaScript Embebida

Las vistas PHP incluyen scripts inline que realizan:

- **Validaciones de formulario**: Validación client-side de campos requeridos, formatos de fecha, rangos numéricos en supervisor/reporte.php.
- **Manipulación DOM**: Agregar/eliminar filas de tabla cuadrilla, actualizar totales, mostrar/ocultar secciones según selección.
- **AJAX**: Peticiones fetch/XMLHttpRequest a endpoints PHP (guardar_reporte.php, ajax_detalle_operador.php, get_empleados.php).
- **Modales Bootstrap**: Control de modales de demoras, reparaciones, detalle de reporte con Bootstrap 5 API.
- **Select2**: Inicialización de selects multiselección en cuadrillas.php para búsqueda y selección de miembros.
- **Animaciones**: FadeIn, toggle de menú móvil en index.php.
- **Charts**: Canvas de gráficos de progreso en reporte_ot_mensual.php (presumiblemente Chart.js).

```js
document.getElementById('formReporte').addEventListener('submit', function(e) {
    fetch('guardar_reporte.php', { method: 'POST', body: formData });
});
```

---

## 🔹 CSS

### css/styles.css
Estilos globales del sistema con variables CSS (colores corporativos FAMI rojo DC3545), navbar personalizado, cards con shadow y hover, tablas con header sticky rojo, formularios con focus rojo, animaciones fadeIn, estilos de reporte con logo/header/título, responsive mobile y clases utility (.table-container, .page-header).

```css
:root {
    --primary-color: #dc3545;
}
.card:hover {
    transform: translateY(-5px);
}
```

---

## 🔹 Configuración y Bases de Datos

### config/db_config.php
Configuración de credenciales MySQL (host, user, password, database) y SQL Server (server, username, password, database).

```php
$mysql_config = ['host' => '127.0.0.1', 'database' => 'sistema_produccion'];
$sqlserver_config = ['server' => 'SERVER\INSTANCE', 'database' => 'OTs'];
```

### Archivos SQL
Múltiples scripts de migración y schema en raíz y `/sql`: `sistema_produccion(1).sql`, `migrar_bd_produccion.sql`, `crear_tabla_reparaciones.sql`, `crear_tabla_supervisor_duplicados.sql`, `rollback_migracion.sql`, `validar_migracion.sql`.

---

## 🔹 Dependencias Composer

### composer.json
Dependencias: `mpdf/mpdf` para generación de PDFs, `phpoffice/phpspreadsheet` para Excel, autoload PSR-4.

```json
{
    "require": {
        "mpdf/mpdf": "^8.0",
        "phpoffice/phpspreadsheet": "^1.23"
    }
}
```

---

## 🔹 Estructura de Directorios

```
/
├── admin/              # Módulo administración (empleados, cuadrillas, reportes, exports)
├── api/                # API REST para cliente móvil
│   ├── controllers/    # Controladores de endpoints
│   ├── models/         # Modelos de datos
│   ├── utils/          # Router, ApiResponse, Validator, SupervisorMapping
│   └── config/         # Configuración API
├── supervisor/         # Módulo supervisor (reporte.php, guardar_reporte.php)
├── includes/           # Lógica de negocio compartida (functions, db_connect)
├── css/                # Estilos globales (styles.css)
├── assets/             # Recursos estáticos (logos, imágenes)
├── config/             # Configuración de BD (db_config.php)
├── vendor/             # Dependencias Composer
├── basededatos/        # Scripts SQL
├── sql/                # Scripts SQL adicionales
├── config.php          # Configuración legacy BD + clase Reporte
├── api.php             # API legacy CRUD reportes
└── index.php           # Página de inicio
```

---

## 🔹 Flujo de Datos Principal

1. **Supervisor** accede a `supervisor/reporte.php` y captura reporte diario (cuadrilla, horas, OTs, demoras).
2. **Submit** envía POST a `guardar_reporte.php` que valida, calcula totales y persiste en MySQL.
3. **Admin** consulta `admin/reportes.php` con filtros, obtiene datos de `functions.php` que query MySQL.
4. **Exportación** desde admin a `export_pdf.php` o `export_excel.php` que usan mPDF/PhpSpreadsheet.
5. **API Mobile** consulta `api/index.php` → Router → Controller → Model → MySQL/SQLServer → JSON response.
6. **OTs live** se obtienen de SQL Server via `obtenerOTsDesdeSQL()` con driver sqlsrv.
7. **Supervisores duplicados** se resuelven en `admin/supervisor_duplicados.php` y consolidan datos con `obtenerIdsRelacionados()`.

---

**Fin de la Documentación Técnica**

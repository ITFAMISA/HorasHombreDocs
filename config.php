<?php
// config.php - Configuración de la base de datos
class Database {
    private $host = "127.0.0.1";
    private $db_name = "sistema_produccion";
    private $username = "root";
    private $password = "fami123.";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                                $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Error de conexión: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Clase para manejar los reportes
class Reporte {
    private $conn;
    private $table_name = "reportes";

    // Propiedades del reporte según la estructura de tu tabla
    public $id;
    public $supervisor_id;
    public $area;
    public $asistencia;
    public $fecha;
    public $actividades;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear reporte
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET supervisor_id=:supervisor_id, area=:area, asistencia=:asistencia, 
                     fecha=:fecha, actividades=:actividades";
        
        $stmt = $this->conn->prepare($query);
        
        // Limpiar datos
        $this->supervisor_id = htmlspecialchars(strip_tags($this->supervisor_id));
        $this->area = htmlspecialchars(strip_tags($this->area));
        $this->asistencia = htmlspecialchars(strip_tags($this->asistencia));
        $this->fecha = htmlspecialchars(strip_tags($this->fecha));
        $this->actividades = htmlspecialchars(strip_tags($this->actividades));
        
        // Vincular valores
        $stmt->bindParam(":supervisor_id", $this->supervisor_id);
        $stmt->bindParam(":area", $this->area);
        $stmt->bindParam(":asistencia", $this->asistencia);
        $stmt->bindParam(":fecha", $this->fecha);
        $stmt->bindParam(":actividades", $this->actividades);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Leer todos los reportes
    public function leer() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY fecha_creacion DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Leer un reporte específico
    public function leerUno() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->supervisor_id = $row['supervisor_id'];
            $this->area = $row['area'];
            $this->asistencia = $row['asistencia'];
            $this->fecha = $row['fecha'];
            $this->actividades = $row['actividades'];
            $this->fecha_creacion = $row['fecha_creacion'];
            return true;
        }
        return false;
    }

    // Actualizar reporte (permite actualizaciones parciales)
    public function actualizar($campos_a_actualizar = array()) {
        // Si no se especifican campos, actualizar todos
        if (empty($campos_a_actualizar)) {
            $campos_a_actualizar = ['supervisor_id', 'area', 'asistencia', 'fecha', 'actividades'];
        }
        
        // Construir query dinámicamente solo con los campos a actualizar
        $set_clause = array();
        foreach ($campos_a_actualizar as $campo) {
            if (property_exists($this, $campo) && !empty($this->$campo)) {
                $set_clause[] = "$campo = :$campo";
            }
        }
        

        if (empty($set_clause)) {
            return false;
        }
        
        $query = "UPDATE " . $this->table_name . " 
                 SET " . implode(', ', $set_clause) . "
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        

        foreach ($campos_a_actualizar as $campo) {
            if (property_exists($this, $campo) && !empty($this->$campo)) {
                $valor_limpio = htmlspecialchars(strip_tags($this->$campo));
                $stmt->bindParam(":$campo", $valor_limpio);
            }
        }
        
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(':id', $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Eliminar reporte
    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
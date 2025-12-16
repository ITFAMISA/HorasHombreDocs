<?php
// utils/Validator.php - Clase para validación de datos
class Validator {
    private $errors = [];
    
    /**
     * Validar datos según reglas
     */
    public function validate($data, $rules) {
        $this->errors = [];
        
        foreach ($rules as $field => $rule) {
            $this->validateField($field, $data[$field] ?? null, $rule);
        }
        
        return empty($this->errors);
    }
    
    /**
     * Validar un campo específico
     */
    private function validateField($field, $value, $rules) {
        $rulesArray = is_string($rules) ? explode('|', $rules) : $rules;
        
        foreach ($rulesArray as $rule) {
            $this->applyRule($field, $value, $rule);
        }
    }
    
    /**
     * Aplicar una regla específica
     */
    private function applyRule($field, $value, $rule) {
        if (strpos($rule, ':') !== false) {
            list($ruleName, $ruleValue) = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $ruleValue = null;
        }
        
        switch ($ruleName) {
            case 'required':
                if (empty($value) && $value !== '0' && $value !== 0) {
                    $this->addError($field, "El campo {$field} es requerido");
                }
                break;
                
            case 'string':
                if (!is_string($value) && !is_null($value)) {
                    $this->addError($field, "El campo {$field} debe ser una cadena de texto");
                }
                break;
                
            case 'integer':
                if (!is_numeric($value) || (int)$value != $value) {
                    $this->addError($field, "El campo {$field} debe ser un número entero");
                }
                break;
                
            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, "El campo {$field} debe ser numérico");
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "El campo {$field} debe ser un email válido");
                }
                break;
                
            case 'date':
                if (!$this->isValidDate($value)) {
                    $this->addError($field, "El campo {$field} debe ser una fecha válida (Y-m-d)");
                }
                break;
                
            case 'datetime':
                if (!$this->isValidDateTime($value)) {
                    $this->addError($field, "El campo {$field} debe ser una fecha y hora válida (Y-m-d H:i:s)");
                }
                break;
                
            case 'time':
                if (!$this->isValidTime($value)) {
                    $this->addError($field, "El campo {$field} debe ser una hora válida (H:i)");
                }
                break;
                
            case 'array':
                if (!is_array($value)) {
                    $this->addError($field, "El campo {$field} debe ser un array");
                }
                break;
                
            case 'min':
                if (is_numeric($value) && $value < $ruleValue) {
                    $this->addError($field, "El campo {$field} debe ser mayor o igual a {$ruleValue}");
                } elseif (is_string($value) && strlen($value) < $ruleValue) {
                    $this->addError($field, "El campo {$field} debe tener al menos {$ruleValue} caracteres");
                }
                break;
                
            case 'max':
                if (is_numeric($value) && $value > $ruleValue) {
                    $this->addError($field, "El campo {$field} debe ser menor o igual a {$ruleValue}");
                } elseif (is_string($value) && strlen($value) > $ruleValue) {
                    $this->addError($field, "El campo {$field} no debe exceder {$ruleValue} caracteres");
                }
                break;
                
            case 'in':
                $allowedValues = explode(',', $ruleValue);
                if (!in_array($value, $allowedValues)) {
                    $this->addError($field, "El campo {$field} debe ser uno de: " . implode(', ', $allowedValues));
                }
                break;
        }
    }
    
    /**
     * Agregar error
     */
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    /**
     * Obtener errores
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Validar fecha
     */
    private function isValidDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Validar fecha y hora
     */
    private function isValidDateTime($datetime, $format = 'Y-m-d H:i:s') {
        $d = DateTime::createFromFormat($format, $datetime);
        return $d && $d->format($format) === $datetime;
    }
    
    /**
     * Validar hora
     */
    public function isValidTime($time) {
        return preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $time);
    }
    
    /**
     * Limpiar datos de entrada
     */
    public static function clean($data) {
        if (is_array($data)) {
            return array_map([self::class, 'clean'], $data);
        }
        return htmlspecialchars(strip_tags(trim($data ?? '')), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validar estructura de reporte
     */
    public function validateReporte($data) {
        $rules = [
            'supervisor_id' => 'required|integer|min:1',
            'area' => 'required|string|max:100',
            'asistencia' => 'required|integer|min:0',
            'fecha' => 'required|date',
            'actividades' => 'string|max:1000',
            'detalles' => 'array',
            'ots' => 'array',
            'demoras' => 'array',
            'reparaciones' => 'array'
        ];
        
        return $this->validate($data, $rules);
    }
    
    /**
     * Validar credenciales de login
     */
    public function validateLogin($data) {
        $rules = [
            'username' => 'required|string|min:3|max:50',
            'password' => 'required|string|min:4'
        ];
        
        return $this->validate($data, $rules);
    }
    
    /**
     * Validar reparación individual
     */
    public function validateReparacion($reparacion) {
        $rules = [
            'ot_codigo' => 'required|string|max:50',
            'tiempo_reparacion' => 'required|integer|min:1|max:1440',
            'descripcion' => 'string|max:500',
            'empleado_id' => 'integer|min:1'
        ];
        
        return $this->validate($reparacion, $rules);
    }
    
    /**
     * Validar lista de reparaciones
     */
    public function validateReparaciones($reparaciones) {
        if (!is_array($reparaciones)) {
            $this->addError('reparaciones', 'Las reparaciones deben ser un array');
            return false;
        }
        
        foreach ($reparaciones as $index => $reparacion) {
            if (!$this->validateReparacion($reparacion)) {
                foreach ($this->getErrors() as $field => $errors) {
                    $this->addError("reparaciones.{$index}.{$field}", implode(', ', $errors));
                }
                $this->errors = array_filter($this->errors, function($key) {
                    return !in_array($key, ['ot_codigo', 'tiempo_reparacion', 'descripcion', 'empleado_id']);
                }, ARRAY_FILTER_USE_KEY);
            }
        }
        
        return empty($this->errors);
    }
}
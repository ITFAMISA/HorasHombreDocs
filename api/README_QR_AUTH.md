# 📱 Autenticación por QR - API Documentation

## 🎯 **Descripción**
Endpoint para autenticar usuarios mediante códigos QR escaneados desde la aplicación móvil. Los códigos QR contienen identificadores únicos que se mapean a usuarios específicos del sistema.

## 🔗 **Endpoint**
```
POST /auth/qr-login
```

## 📤 **Request**

### Headers
```
Content-Type: application/json
Accept: application/json
```

### Body
```json
{
    "qr_code": "a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c"
}
```

### Parámetros
| Campo | Tipo | Requerido | Descripción |
|-------|------|-----------|-------------|
| `qr_code` | string | ✅ | Código QR escaneado (32 caracteres hexadecimales) |

## 📥 **Responses**

### ✅ **Éxito (200)**
```json
{
    "success": true,
    "message": "¡Bienvenido JORGE NAVARRO! Acceso autorizado",
    "data": {
        "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
        "user": {
            "id": 123,
            "ficha": "3309",
            "nombre_completo": "JORGE NAVARRO",
            "tipo": "supervisor",
            "puesto": "Supervisor de Producción"
        },
        "expires_in": 3600,
        "login_method": "qr"
    },
    "timestamp": "2025-09-08 18:30:15",
    "status_code": 200
}
```

### ❌ **QR Inválido (401)**
```json
{
    "success": false,
    "message": "Código QR no válido o no autorizado",
    "errors": null,
    "data": null,
    "timestamp": "2025-09-08 18:30:15",
    "status_code": 401
}
```

### ❌ **Usuario no encontrado (404)**
```json
{
    "success": false,
    "message": "Usuario no encontrado en el sistema",
    "errors": null,
    "data": null,
    "timestamp": "2025-09-08 18:30:15",
    "status_code": 404
}
```

### ❌ **Usuario inactivo (403)**
```json
{
    "success": false,
    "message": "Usuario inactivo",
    "errors": null,
    "data": null,
    "timestamp": "2025-09-08 18:30:15",
    "status_code": 403
}
```

### ❌ **Validación (400)**
```json
{
    "success": false,
    "message": "Código QR requerido",
    "errors": null,
    "data": null,
    "timestamp": "2025-09-08 18:30:15",
    "status_code": 400
}
```

## 🗝️ **Códigos QR Válidos**

| Código QR | Usuario |
|-----------|---------|
| `a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c` | JORGE NAVARRO |
| `9f8e7d6c5b4a39281716f0e1d2c3b4f0` | VICTOR GARCIA |
| `0123456789abcdef0123456789abcdef` | JOSE DOLORES MF270 |
| `fedcba9876543210fedcba9876543210` | FERNANDO NAJERA |
| `1a2b3c4d5e6f708192a3b4c5d6e7f809` | JESUS SEGURA |
| `c0ffee1234567890deadbeefcafebabe` | JUAN MONCAYO |
| `89ab67cd45ef0123a1b2c3d4e5f60718` | CARLOS NAVARRO |
| `7e6d5c4b3a2918171625344556677889` | CARLOS GRIMALDO |
| `deadc0debeadfeedcafebabefaceb00c` | RICARDO ELI |
| `ab12cd34ef56ab78cd90ef12ab34cd56` | ABDIEL GUTIERREZ |
| `33445566778899aabbccddeeff001122` | Jose Luis Valdez cuellar |
| `5566778899aabbccddeeff0011223344` | Jose Luis Valdez menchaca |

## 🔄 **Flujo de Autenticación**

1. **Escaneo QR**: La app móvil escanea el código QR del usuario
2. **Envío a API**: Se envía el código a `POST /auth/qr-login`
3. **Validación**: La API verifica que el código QR esté en la lista autorizada
4. **Búsqueda en BD**: Se busca el usuario por nombre completo en la base de datos
5. **Verificación**: Se confirma que el usuario esté activo
6. **Token**: Se genera un JWT válido por 1 hora
7. **Respuesta**: Se retorna token y datos del usuario

## 🛡️ **Seguridad**

- ✅ Los códigos QR son únicos e inmutables por usuario
- ✅ Se valida que el usuario exista y esté activo en la BD
- ✅ Se genera un token JWT con expiración de 1 hora
- ✅ Se registra cada intento de acceso en logs
- ✅ Los códigos QR no válidos son rechazados inmediatamente

## 🔧 **Uso en Flutter**

```dart
// Ejemplo de implementación en Flutter
Future<AuthResult> loginWithQR(String qrCode) async {
  final response = await dio.post(
    '/auth/qr-login',
    data: {
      'qr_code': qrCode,
    },
  );
  
  if (response.data['success']) {
    final token = response.data['data']['token'];
    final user = response.data['data']['user'];
    
    // Guardar token para futuras requests
    await storage.write(key: 'auth_token', value: token);
    
    return AuthResult.success(user: user, token: token);
  } else {
    return AuthResult.error(response.data['message']);
  }
}
```

## 📊 **Logging**

El endpoint registra automáticamente:
- ✅ Intentos de acceso exitosos
- ❌ Códigos QR inválidos
- ❌ Usuarios no encontrados
- ❌ Errores del servidor

Los logs incluyen información relevante sin exponer datos sensibles.

## 🚀 **Testing**

### Curl Example
```bash
curl -X POST "http://localhost/web/HorasHombre/api/auth/qr-login" \
  -H "Content-Type: application/json" \
  -d '{
    "qr_code": "a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c"
  }'
```

### Postman Collection
```json
{
  "name": "QR Login",
  "request": {
    "method": "POST",
    "header": [
      {
        "key": "Content-Type",
        "value": "application/json"
      }
    ],
    "body": {
      "mode": "raw",
      "raw": "{\n  \"qr_code\": \"a3f4b2c9d1e6f7089b2c4d5e6f7a8b1c\"\n}"
    },
    "url": {
      "raw": "{{base_url}}/auth/qr-login",
      "host": ["{{base_url}}"],
      "path": ["auth", "qr-login"]
    }
  }
}
```
# API de Boletas — Guía para sistemas externos

Documentación para que otros sistemas (apps, portales, servicios) generen boletas en PDF consultando Informix vía esta API.

## URL base

En producción (subdominio):

```
https://boletas.tudominio.gob.mx
```

Sustituye por la URL real que te entregue el administrador.

---

## Autenticación

Todas las peticiones requieren **API Key**. Dos formas equivalentes:

### Opción 1 — Header recomendado

```http
X-API-Key: TU_SECRETO_AQUI
```

### Opción 2 — Bearer

```http
Authorization: Bearer TU_SECRETO_AQUI
```

El administrador te asigna:

| Dato | Descripción |
|------|-------------|
| **Client ID** | Identificador interno (ej. `seiem`, `app_padres`) — solo para auditoría |
| **API Secret** | La clave que envías en el header — **trátala como contraseña** |

Ejemplo de configuración del servidor (no la compartas):

```env
BOLETAS_API_KEYS=seiem:secreto_largo_seiem,app_padres:secreto_largo_app
```

Cada integrador recibe **solo su secreto** (la parte después de `:`).

---

## Endpoint: generar boleta PDF

### `POST /api/boletas/pdf`

Genera el PDF de la boleta de un alumno.

#### Headers

| Header | Obligatorio | Valor |
|--------|-------------|-------|
| `Content-Type` | Sí | `application/json` |
| `Accept` | Recomendado | `application/pdf` |
| `X-API-Key` | Sí* | Secreto asignado |

\* O `Authorization: Bearer <secreto>`.

#### Body (JSON)

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `curp` | string | **Sí** | 18 caracteres, formato CURP válido |
| `nivel` | string | **Recomendado** | `preescolar`, `primaria` o `secundaria` |
| `grado` | integer | **Recomendado** | Preescolar: 1–3. Primaria: 1–6. Secundaria: 1–3 |

**Importante:** Enviar `nivel` y `grado` reduce tiempo de respuesta y evita errores. Deben coincidir con el grado real del alumno.

#### Ejemplo de petición

```json
{
  "curp": "GOCJ190106MMCNNNA6",
  "nivel": "preescolar",
  "grado": 3
}
```

#### Respuesta exitosa — `200 OK`

- **Content-Type:** `application/pdf`
- **Body:** archivo PDF binario
- **Headers útiles:**
  - `Content-Disposition`: nombre sugerido del archivo
  - `X-Boleta-Source-Key`: query usado (ej. `primaria_6`)
  - `X-Request-Id`: ID para soporte / logs

#### Respuestas de error (JSON)

| HTTP | code | Cuándo |
|------|------|--------|
| 401 | `UNAUTHORIZED` | Falta API key o es inválida |
| 422 | `VALIDATION_ERROR` | CURP mal formada o parámetros inválidos |
| 404 | `NOT_FOUND` | No hay boleta para esa CURP en nivel/grado indicado |
| 429 | — | Límite de peticiones por minuto excedido |
| 500 | `INTERNAL_ERROR` | Error del servidor o Informix |

Ejemplo 404:

```json
{
  "ok": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "No se encontró boleta para la CURP capturada"
  },
  "request_id": "uuid-para-soporte"
}
```

---

## Ejemplos por lenguaje

### cURL

```bash
curl -X POST "https://boletas.tudominio.gob.mx/api/boletas/pdf" \
  -H "Content-Type: application/json" \
  -H "Accept: application/pdf" \
  -H "X-API-Key: TU_SECRETO" \
  -d "{\"curp\":\"GOCJ190106MMCNNNA6\",\"nivel\":\"preescolar\",\"grado\":3}" \
  --output boleta.pdf
```

### PowerShell

```powershell
$body = @{
  curp  = "GOCJ190106MMCNNNA6"
  nivel = "preescolar"
  grado = 3
} | ConvertTo-Json

Invoke-WebRequest `
  -Uri "https://boletas.tudominio.gob.mx/api/boletas/pdf" `
  -Method POST `
  -Headers @{ "X-API-Key" = "TU_SECRETO" } `
  -ContentType "application/json" `
  -Body $body `
  -OutFile "boleta.pdf"
```

### PHP

```php
$ch = curl_init('https://boletas.tudominio.gob.mx/api/boletas/pdf');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/pdf',
        'X-API-Key: TU_SECRETO',
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'curp' => 'GOCJ190106MMCNNNA6',
        'nivel' => 'preescolar',
        'grado' => 3,
    ]),
    CURLOPT_RETURNTRANSFER => true,
]);
$pdf = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code === 200) {
    file_put_contents('boleta.pdf', $pdf);
}
```

### JavaScript (fetch)

```javascript
const res = await fetch('https://boletas.tudominio.gob.mx/api/boletas/pdf', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/pdf',
    'X-API-Key': 'TU_SECRETO',
  },
  body: JSON.stringify({
    curp: 'GOCJ190106MMCNNNA6',
    nivel: 'preescolar',
    grado: 3,
  }),
});

if (res.ok) {
  const blob = await res.blob();
  // guardar o mostrar PDF
} else {
  const err = await res.json();
  console.error(err);
}
```

---

## Límites y buenas prácticas

| Tema | Detalle |
|------|---------|
| Rate limit | Por defecto ~30 peticiones/minuto por cliente + IP (configurable en servidor) |
| Timeout | Consultas Informix pueden tardar 5–30 s; configure timeout del cliente ≥ 120 s |
| HTTPS | Obligatorio en producción |
| CURP | Mayúsculas/minúsculas aceptadas; se normaliza a mayúsculas |
| Grado incorrecto | Respuesta 404 aunque la CURP exista en otro grado |

---

## Alta de un nuevo integrador (administrador)

1. Generar secreto aleatorio (ej. 48 caracteres).
2. Agregar en `.env` del servidor:

   ```env
   BOLETAS_API_KEYS=cliente_existente:secreto1,nuevo_cliente:NUEVO_SECRETO_LARGO
   ```

3. En el servidor:

   ```bash
   php artisan config:clear
   php artisan config:cache
   ```

4. Entregar al integrador:
   - URL: `https://boletas.tudominio.gob.mx`
   - Secreto: solo `NUEVO_SECRETO_LARGO` (vía canal seguro)
   - Este documento

---

## Soporte

En errores, reportar:

- `request_id` de la respuesta JSON
- Fecha/hora aproximada
- CURP (puede enmascararse: `XXXX**********XXXX`)
- `nivel` y `grado` enviados

No enviar la API key por correo ni chat público.

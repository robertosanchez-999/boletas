# Plantilla: entregar credenciales a un integrador

Copia y completa (un documento por cliente). **No subas este archivo con secretos reales al repositorio.**

---

## Acceso API Boletas SEIEM

**URL base:** `https://boletas.tudominio.gob.mx`

**Endpoint:** `POST /api/boletas/pdf`

**Tu API Key (secreto):**  
`________________________________________________`

**Client ID (referencia interna):** `nombre_cliente`

**Documentación técnica:** [API-INTEGRADORES.md](./API-INTEGRADORES.md)

### Ejemplo rápido

```bash
curl -X POST "https://boletas.tudominio.gob.mx/api/boletas/pdf" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: TU_API_KEY" \
  -d '{"curp":"CURP18CARACTERES","nivel":"primaria","grado":3}' \
  --output boleta.pdf
```

### Contacto soporte

- Correo: soporte@tudominio.gob.mx
- Incluir `X-Request-Id` si hay error

---

## Generar un secreto seguro (PowerShell)

```powershell
-join ((48..57) + (65..90) + (97..122) | Get-Random -Count 48 | ForEach-Object { [char]$_ })
```

## Ejemplo de línea en `.env` del servidor

```env
BOLETAS_API_KEYS=seiem:abc123...,escuela_xyz:def456...
```

Cada par `id:secreto` es un cliente independiente con el mismo límite de uso.

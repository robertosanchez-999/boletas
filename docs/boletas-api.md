# API de Boletas PDF (Informix)

Documentación para integradores: **[API-INTEGRADORES.md](./API-INTEGRADORES.md)**

Despliegue en subdominio: **[DESPLIEGUE-SUBDOMINIO.md](./DESPLIEGUE-SUBDOMINIO.md)**

Plantilla para entregar credenciales: **[API-KEYS-EJEMPLO.md](./API-KEYS-EJEMPLO.md)**

## Resumen

- **POST** `/api/boletas/pdf`
- Auth: header `X-API-Key` o `Authorization: Bearer`
- Body: `curp` (obligatorio), `nivel` y `grado` (recomendados)
- Respuesta OK: PDF binario (`application/pdf`)

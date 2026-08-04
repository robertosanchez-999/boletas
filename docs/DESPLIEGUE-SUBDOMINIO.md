# Despliegue en subdominio (producción)

Ejemplo de URL pública: `https://boletas.tudominio.gob.mx`

## 1. DNS y subdominio

En el panel DNS de tu dominio, crea un registro:

| Tipo | Nombre | Valor |
|------|--------|-------|
| A o CNAME | `boletas` | IP o hostname del servidor |

Resultado: `boletas.tudominio.gob.mx` → servidor.

## 2. Subir el proyecto

```bash
cd /var/www/boletas   # o la ruta que uses
git clone <repo> .
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edita `.env` (ver sección 3).

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
chmod -R 775 storage bootstrap/cache
mkdir -p storage/app/temp && chmod 775 storage/app/temp
```

**DocumentRoot del virtual host debe ser** `.../boletas/public` (no la raíz del proyecto).

## 3. Variables `.env` en producción

```env
APP_NAME=Boletas
APP_ENV=production
APP_DEBUG=false
APP_URL=https://boletas.tudominio.gob.mx

INFORMIX_DSN=odbc:SINCE
INFORMIX_USER=usuario_informix
INFORMIX_PASSWORD=contraseña_segura

# Claves API: id_cliente:secreto (varios separados por coma)
BOLETAS_API_KEYS=seiem:CAMBIAR_SECRETO_SEIEM,app_padres:CAMBIAR_SECRETO_APP

BOLETAS_API_RATE_LIMIT_PER_MIN=60
BOLETA_QR_PORTAL_BASE=https://www.seiem.gob.mx
```

Genera secretos largos (32+ caracteres). **Nunca** subas `.env` al repositorio.

## 4. Apache (ejemplo)

```apache
<VirtualHost *:443>
    ServerName boletas.tudominio.gob.mx
    DocumentRoot "C:/ruta/boletas/public"

    <Directory "C:/ruta/boletas/public">
        AllowOverride All
        Require all granted
    </Directory>

    SSLEngine on
    # Certificado SSL...
</VirtualHost>
```

## 5. Comprobar

- Web: `https://boletas.tudominio.gob.mx/`
- API (sin clave → 401): `POST https://boletas.tudominio.gob.mx/api/boletas/pdf`
- Con clave: ver [API-INTEGRADORES.md](./API-INTEGRADORES.md)

## 6. Entregar a sistemas externos

Comparte solo:

1. URL base: `https://boletas.tudominio.gob.mx`
2. Documentación: `docs/API-INTEGRADORES.md`
3. **Una API key por cliente** (id + secreto que tú defines en `BOLETAS_API_KEYS`)

No compartas usuario/contraseña de Informix.

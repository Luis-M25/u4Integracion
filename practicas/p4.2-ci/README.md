# Práctica 4.2 – Despliegue y automatización de flujos (CI)

Flujo de GitHub Actions del backend: [`.github/workflows/ci.yml`](../../.github/workflows/ci.yml).
Guía de referencia: Grupo 04 (IS-803).

| Job | Qué hace |
|---|---|
| `pruebas` | PHP 8.3, `composer validate`, `composer install`, `php -l` sobre todo el código PHP, `.env.example` → `.env`, `key:generate` y `php artisan test` (informe JUnit como artefacto) |
| `imagen` | Construye la imagen Docker de la práctica 4.1, arranca un contenedor, espera a que esté *healthy* y consulta `/api/health` |

Se dispara con `push` y `pull_request` que modifiquen `backend-api/` o el propio flujo.
No usa secretos: `phpunit.xml` fuerza SQLite en memoria y la `APP_KEY` se genera en el job.

Prueba del endpoint: [`backend-api/tests/Feature/SaludApiTest.php`](../../backend-api/tests/Feature/SaludApiTest.php).

## Ejecutar las pruebas en local

Con PHP instalado (necesita las extensiones `gd`, `zip`, `pdo_sqlite`):

```bash
cd backend-api
composer install
cp .env.example .env && php artisan key:generate
php artisan test
```

O con Docker, en el mismo entorno Linux que el runner ([`Dockerfile.pruebas`](Dockerfile.pruebas)):

```powershell
docker build -t u4-php-pruebas -f practicas/p4.2-ci/Dockerfile.pruebas practicas/p4.2-ci
docker run --rm -v "${PWD}/backend-api:/app" -w /app u4-php-pruebas php artisan test
```

# Práctica 4.1 – Arquitecturas de ejecución y aislamiento

API Laravel (`backend-api`) empaquetada en la imagen `u4-api:v1` y ejecutada en dos
contenedores independientes. Guía de referencia: Grupo 03 (IS-803).

| Archivo | Para qué sirve |
|---|---|
| [`backend-api/Dockerfile`](../../backend-api/Dockerfile) | Imagen en tres etapas: `base` (PHP 8.3 + extensiones), `vendor` (Composer `--no-dev`), `runtime` |
| [`backend-api/.dockerignore`](../../backend-api/.dockerignore) | Deja fuera del contexto `.env`, credenciales, `vendor`, `tests` y datos locales |
| [`backend-api/.env.docker.example`](../../backend-api/.env.docker.example) | Plantilla de variables; la copia real `.env.docker` no se versiona |

## Comandos (desde la raíz del repositorio)

```powershell
# 0. Variables: copiar la plantilla y generar la clave
Copy-Item backend-api/.env.docker.example backend-api/.env.docker
docker run --rm u4-api:v1 php artisan key:generate --show   # pegar en APP_KEY

# 1. Imagen
docker build -t u4-api:v1 backend-api

# 2. Dos contenedores, mismos archivos, distinto puerto y nombre de instancia
docker run -d --init --name instancia-1 -p 8101:8000 --env-file backend-api/.env.docker -e BACKEND_INSTANCE=instancia-1 u4-api:v1
docker run -d --init --name instancia-2 -p 8102:8000 --env-file backend-api/.env.docker -e BACKEND_INSTANCE=instancia-2 u4-api:v1

# 3. Comprobación
curl.exe http://localhost:8101/api/health     # "instancia":"instancia-1"
curl.exe http://localhost:8102/api/health     # "instancia":"instancia-2"

# 4. Aislamiento: al detener una, la otra sigue respondiendo
docker stop instancia-2
curl.exe http://localhost:8101/api/health     # 200
curl.exe http://localhost:8102/api/health     # sin respuesta (HTTP 000)
docker start instancia-2

# Limpieza
docker rm -f instancia-1 instancia-2
```

Cada contenedor tiene su propio hostname, IP interna, sistema de archivos y proceso.
`artisan serve` es el servidor de desarrollo de Laravel: solo para laboratorio.

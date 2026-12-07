# Práctica 4.3 – Configuraciones y aprovisionamiento de entornos

Guía del Grupo 05: arquitectura lógica de cinco nodos con un proxy inverso como único punto de entrada.
Cada nodo es un contenedor y los nodos se reparten en tres redes de Docker.

| # | Nodo | Contenedor | IP | Puerto | Redes |
|---|------|-----------|----|--------|-------|
| 1 | Cliente / frontend | `u4-cliente` | 172.29.1.10 | – | publica |
| 2 | Proxy inverso NGINX | `u4-proxy` | 172.29.1.20 · 172.29.2.20 | 80 (anfitrión: **8085**) | publica, aplicacion |
| 3 | Backend Laravel | `u4-backend` (imagen `u4-api:v1`, práctica 4.1) | 172.29.2.30 · 172.29.3.30 | 8000 | aplicacion, datos |
| 4 | PostgreSQL 16 | `u4-postgres` | 172.29.3.40 | 5432 (no publicado) | datos |
| 5 | Servidor de archivos (FTP del proyecto) | `u4-archivos` | 172.29.3.50 | 2121, pasivo 60000-60010 | datos |

`aplicacion` y `datos` son redes `internal: true`: no tienen salida al anfitrión, y el cliente no tiene ruta
hacia ellas. El servidor FTP, además, solo acepta la IP del backend (`FTP_ALLOWED_IPS`).

Ruta de una solicitud: cliente → `proxy:80/api/…` → `backend:8000` → PostgreSQL / FTP.
Dependencia crítica: PostgreSQL. Sin él, `/api/health` responde 503 (`base_datos: caido`).

## Uso

```bash
cp .env.example .env          # completar APP_KEY, DB_PASSWORD y FTP_PASSWORD (no se sube)
docker compose up -d --build
docker compose exec proxy nginx -t
docker compose exec proxy nginx -s reload
curl -i http://localhost:8085/api/health
docker compose exec backend php artisan migrate --force
```

## Comprobaciones

```bash
# El backend responde desde el nodo proxy
docker compose exec proxy wget -qO- http://172.29.2.30:8000/api/health
# Por la dirección del proxy, desde el nodo cliente
docker compose exec cliente curl -i http://172.29.1.20/api/health
# Puertos alcanzables desde el cliente: solo 172.29.1.20:80
docker compose exec cliente nmap -Pn -p 80,8000,5432,2121 172.29.1.20 172.29.2.30 172.29.3.40 172.29.3.50
# PostgreSQL no publica puertos en el anfitrión (salida vacía)
docker port u4-postgres
```

Archivos: `docker-compose.yml`, `proxy/u4.conf` (NGINX), `cliente/Dockerfile`, `.env.example`.

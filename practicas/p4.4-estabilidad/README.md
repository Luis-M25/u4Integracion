# Práctica 4.4 – Estabilidad operativa de servicios distribuidos

Guías G06 (sondas live/ready ante la caída de la base de datos) y G07 (dos instancias detrás
de NGINX y conmutación por error). Parte del entorno de la práctica 4.3 y añade `backend-2`.

| Nodo | Contenedor | IP | Notas |
|------|-----------|----|-------|
| Cliente | `u4e-cliente` | 172.30.1.10 | `sondear` envía cada petición con su `X-Request-ID` |
| Proxy NGINX | `u4e-proxy` | 172.30.1.20 · 172.30.2.20 | anfitrión: puerto **8086** |
| Backend 1 | `u4e-backend-1` | 172.30.2.31 · 172.30.3.31 | `BACKEND_INSTANCE=backend-1` |
| Backend 2 | `u4e-backend-2` | 172.30.2.32 · 172.30.3.32 | `BACKEND_INSTANCE=backend-2` |
| PostgreSQL 16 | `u4e-postgres` | 172.30.3.40 | sin puerto publicado |
| Servidor de archivos | `u4e-archivos` | 172.30.3.50 | solo acepta a los dos backends |

## Sondas del backend

| Ruta | Responde 200 cuando… | Si falla PostgreSQL |
|------|----------------------|---------------------|
| `GET /api/live` | el proceso PHP atiende | **200** (la instancia está viva; no hay que reiniciarla) |
| `GET /api/ready` | además llega a PostgreSQL | **503** + `Retry-After: 5` |
| `GET /api/health` | diagnóstico completo (BD y FTP con latencias) | **503**, `base_datos: caido` |

## Balanceo (`proxy/u4-balanceo.conf`)

- `zone` compartida: todos los workers de NGINX ven el mismo turno y los mismos fallos.
- `max_fails=1 fail_timeout=10s`: una instancia que no acepta la conexión se aparta 10 s.
- `proxy_next_upstream error timeout` + `proxy_connect_timeout 2s`: la petición que encuentra la
  instancia caída se reintenta en la otra; el cliente recibe 200 con unos 2 s de retraso.
- Un 503 del backend no se reintenta: indica que falta la base de datos y la otra instancia
  respondería lo mismo.
- `X-Request-ID`: se respeta el del cliente o NGINX genera uno; aparece en la respuesta, en el
  registro de NGINX (`id=`) y en el de Laravel (`request_id`). `X-Upstream` dice qué instancia respondió.

## Uso

```bash
cp .env.example .env              # completar (no se sube)
docker compose up -d --build
docker compose exec backend-1 php artisan migrate --force

# G06
docker compose exec cliente sondear /api/ready 2 g06-antes
docker compose stop basedatos
docker compose exec cliente sondear /api/live 2 g06-durante-live
docker compose exec cliente sondear /api/ready 2 g06-durante
docker compose exec cliente sondear POST:/api/auth/login 2 g06-durante-login
docker compose start basedatos

# G07
docker compose exec cliente sondear /api/health 6 g07-reparto
docker compose stop backend-2
docker compose exec cliente sondear /api/health 14 g07-fallo 1
docker compose start backend-2
docker compose logs proxy | grep g07-fallo
```

Hallazgo durante G06: con PostgreSQL detenido, el login respondía **500** porque la conexión falla
al abrir la transacción y Laravel lanza un `PDOException` sin envolver. Corregido en `593780b`
(responde 503 con `Retry-After: 30`); prueba en `tests/Feature/ConexionBaseDatosTest.php`.

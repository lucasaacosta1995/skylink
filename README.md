# SkyLink — Laravel API (Realtime + Dashboard)

API de reservas y pasajeros para la aerolínea ficticia **SkyLink**, con **actualización en tiempo real** a un dashboard vía WebSocket (servicio Node).  
Arquitectura limpia (Controller → Service → Repository → Eloquent), principios **SOLID** y patrón **Pub/Sub** (Observer distribuido).

---

## 📦 Requerimientos

- **PHP** 8.2+  
- **Composer** 2.x  
- **MySQL** 8.x (o MariaDB compatible)  
- **Node.js** 18+ (para el servicio realtime)  
- **Redis** (opcional para pub/sub) – en Windows podés usar Docker/WSL; si no, hay **fallback HTTP** incluido.

---

## ⚙️ Variables de entorno

Crear `.env` (o copiar desde `.env.example`) y configurar:

```env
APP_NAME="SkyLink"
APP_ENV=local
APP_KEY=base64:CHANGE_ME
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skylink
DB_USERNAME=root
DB_PASSWORD=

# Realtime (elegí uno de estos dos caminos)

# Opción A — Redis (recomendado en prod)
REDIS_CLIENT=phpredis    # o predis si lo instalaste
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
SKYLINK_EVENTS_CHANNEL=skylink.events

# Opción B — Fallback HTTP (sin Redis, ideal en Windows/WAMP)
NODE_HTTP_INGEST=http://127.0.0.1:3001/ingest

# Dashboard Laravel (cliente de Socket.io)
NODE_WS_URL=http://127.0.0.1:3001
```

> Si tu MySQL da error de índices (motores viejos), en `App\Providers\AppServiceProvider` agregá:
> ```php
> use Illuminate\Support\Facades\Schema;
> public function boot(): void { Schema::defaultStringLength(191); }
> ```

---

## 🚀 Puesta en marcha (Quickstart)

```bash
# 1) Instalar dependencias
composer install
php artisan key:generate

# 2) Migrar base
php artisan migrate

# 3) (Opcional) Instalar predis si no tenés phpredis
# composer require predis/predis

# 4) Levantar API y dashboard (Laravel)
php artisan serve
# http://127.0.0.1:8000

# 5) Levantar servicio realtime (Node) en ../node-realtime
# cd ../node-realtime && npm i && node server.js
# WebSocket: http://127.0.0.1:3001
```

### Demo rápida

Crear una reserva:
```bash
curl -X POST http://127.0.0.1:8000/api/reservations \
  -H "Content-Type: application/json" \
  -d "{\"flight_number\":\"SKY101\",\"departure_time\":\"2025-12-01 18:00:00\",\"passengers\":[{\"first_name\":\"Ana\",\"last_name\":\"P.\"}]}"
```

Cambiar estado (reemplazar `{ID}`):
```bash
curl -X PATCH http://127.0.0.1:8000/api/reservations/{ID}/status \
  -H "Content-Type: application/json" \
  -d "{\"status\":\"CONFIRMED\"}"
```

Simulador de eventos (cambia estados cada 5s):
```bash
php artisan skylink:simulate --interval=5
```

Abrí el **dashboard**:
```
http://127.0.0.1:8000/
```

---

## 🔌 Servicio Realtime (Node)

### Opción A — Redis (prod)
- Laravel `EventPublisher` → `Redis::publish(SKYLINK_EVENTS_CHANNEL, payload)`  
- Node suscribe a Redis y emite por **Socket.io**.

### Opción B — HTTP ingest (Windows/WAMP — demo)
- Laravel `EventPublisher` → `POST /ingest` al Node.  
- Node recibe y emite por **Socket.io** (sin Redis).

> Cambiar entre A/B es **intercambiar la implementación** de `EventPublisher` (Pub/Sub vs HTTP).

---

## 🧭 Endpoints (resumen)

- `POST /api/reservations` — Crea reserva con pasajeros. Estado inicial: `PENDING`.
- `PATCH /api/reservations/{id}/status` — Cambia estado a `CONFIRMED | CANCELLED | CHECKED_IN`.
- `GET /api/reservations?status=&from=&to=` — Lista con filtros por estado/rango de fecha (paginada).
- `GET /api/passengers/{id}` — Detalle de pasajero.
- (Interno dashboard) `GET /api/dashboard/reservations/{id}` — Detalle con pasajeros para la vista.

---

## 📚 OpenAPI (Swagger)

1) Guardar el YAML en `public/swagger.yaml`.  
2) Crear `public/docs/index.html` con Swagger UI (CDN).  
3) Abrir `http://127.0.0.1:8000/docs/`.

> Consejo: en `swagger.yaml` usá `servers: - url: /api` para evitar CORS.

Ejemplo mínimo:
```yaml
openapi: 3.0.3
info:
  title: SkyLink API
  version: 1.0.0
servers:
  - url: /api
paths:
  /reservations:
    get: { summary: Listar reservas, responses: { '200': { description: OK } } }
```

---

## 🧱 Mini ERD

```
Reservation (id UUID, flight_number, departure_time, status, created_at, updated_at)
  1 ──< Passenger (id BIGINT, reservation_id UUID(FK), first_name, last_name, document_number, email)

Notification (id BIGINT, type, payload JSON, created_at, updated_at)
```

---

## 🗄️ Migraciones e índices (justificación)

- **reservations**
  - `id` UUID (PK) — listo para ingesta distribuida/sharding.
  - Índices:  
    - `flight_number` — búsqueda por vuelo.  
    - `(status, departure_time)` — listado por estado/fecha + `ORDER BY departure_time DESC` eficiente.
- **passengers**
  - `reservation_id` con **índice + FK** — JOIN rápido 1→N.
- **notifications**
  - `(type, created_at)` — feed por tipo y recientes.

> `departure_time` es DATETIME. Eloquent castea ISO-8601 a `Y-m-d H:i:s` con `protected $casts = ['departure_time' => 'datetime'];` en el modelo.

---

## 🧩 Arquitectura y patrones

- **Capas**: Controller → **Service** → **Repository** → Eloquent.  
  - **Controller**: I/O HTTP + validación.  
  - **Service**: casos de uso (cambia estado, guarda notificación, **publica evento**).  
  - **Repository**: queries/filters y transacciones.  
  - **Eloquent**: entidades del dominio.
- **Patrones**:
  - **Repository** (persistencia desacoplada).  
  - **Service** (orquestador; **SRP**, **DIP**).  
  - **Pub/Sub** (Observer distribuido): Laravel publica → Node suscribe → Socket.io emite.  
  - (Ligero **CQRS**): comandos en Service, lecturas filtradas en Repository.

**Decisiones**:
- Node para WebSocket (pedido por enunciado; I/O concurrente óptimo).
- Redis Pub/Sub en prod y **HTTP ingest** para demos sin Redis (Windows/WAMP).
- `notifications` como JSON para auditar/evolucionar payloads sin romper esquema.

---

## 🧪 Tests

### Laravel
- **Unit**: `tests/Unit/ReservationServiceTest.php`  
  - `create()` setea `PENDING`, crea pasajeros y **publica evento** (mock).
- **Feature**: `tests/Feature/ReservationStatusTest.php`  
  - `PATCH /api/reservations/{id}/status` → `CONFIRMED`.

```bash
php artisan test
# o vendor/bin/phpunit
```

### Node
- **Integración mínima** (`node-realtime/test/redis-to-socket.test.js`):
  - Verifica el **shape del evento** (`reservation.updated`).

---

## 🧰 Troubleshooting

- **Datetime inválido (T/Z)**:  
  - Modelo `Reservation`:  
    ```php
    protected $casts = ['departure_time' => 'datetime'];
    ```
  - O normalizar en controller con `Carbon::parse(...)->format('Y-m-d H:i:s')`.

- **Swagger “Failed to fetch”**:  
  - `servers: - url: /api` en `swagger.yaml` y abrir `/docs/` por HTTP (no `file://`).

- **Índice muy largo (1000 bytes)**:  
  - `Schema::defaultStringLength(191);` en `AppServiceProvider`.

- **Clase no encontrada (`App\Domain\Entities\...`)**:  
  - Ajustar namespace a `App\Models\...` o mover archivos y `composer dump-autoload -o`.

- **Sin Redis en Windows**:  
  - Usar **fallback HTTP** (`NODE_HTTP_INGEST`) y volver a Redis cuando esté disponible.

---

## 📄 Licencia
Uso educativo/demostrativo para la prueba técnica de **SkyLink**.

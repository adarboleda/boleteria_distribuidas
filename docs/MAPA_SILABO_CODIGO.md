# Mapa del sílabo en el código y en la interfaz

Boletería en línea · Aplicaciones Distribuidas · NRC 36881

Este documento indica, para cada tema del sílabo, en qué archivo está implementado, qué se ve en la interfaz y su estado. Está verificado con búsquedas en el código. Donde algo no existe, se dice claramente.

Estados: **Implementado** = funciona y tiene prueba o revisión del código. **Parcial** = funciona con una diferencia frente al tema. **No implementado** = el tema no se aplica en esta versión.

---

## Unidad 1: fundamentos y concurrencia

| Tema | En el código | Qué se ve en la interfaz | Estado |
|---|---|---|---|
| Concurrencia (bloqueo de filas) | `app/Repositories/AsientoRepository.php` (`lockForUpdate`), `app/Services/ReservaService.php` | Si dos personas eligen el mismo asiento, la segunda ve "Ese asiento ya no está disponible" (`resources/views/eventos/mapa.blade.php`, función `mostrarError`) | Implementado |
| Sockets (Reverb, puerto 8080) | `docker-compose.yml` (servicio `reverb`), `config/boleteria.php` (`reverb_publico`) | No se ve directamente; el mapa se actualiza solo | Implementado |
| WebSockets en tiempo real | `app/Events/AsientoActualizado.php` (`ShouldBroadcastNow`), canal `evento.{id}` | `mapa.blade.php` se suscribe con Laravel Echo y repinta los asientos sin recargar. Se nota al reservar desde dos navegadores | Implementado |
| Teorema CAP | Decisión de diseño: se prioriza consistencia con bloqueos en la base de datos | No es visual. Ver sección 3.1 del documento de implementación | Implementado (decisión documentada) |
| Desafíos y falacias distribuidas | Sección 3.1 del documento de implementación | No es visual | Conceptual |

## Unidad 2: tecnologías y patrones

| Tema | En el código | Qué se ve en la interfaz | Estado |
|---|---|---|---|
| **ACID: transacciones** | `DB::transaction` en `CompraService::confirmar` y `cancelar`, `ReservaService` (reservar, liberar), `EventoService` (crear, actualizar, eliminar). Prueba de reversión: `tests/Feature/TransaccionTest.php` | Si la compra falla, el asiento vuelve a quedar reservado y no se crea la compra. La compra aparece en "Compras realizadas" solo si se completó | Implementado |
| ACID: atomicidad | Los mismos métodos, dentro de `DB::transaction`. Se prueba forzando una falla a mitad de la compra | Igual que la fila anterior | Implementado |
| ACID: consistencia | Migraciones de `asientos` y `compras`: clave única (evento, localidad, bloque, fila, número) y claves foráneas | El sistema rechaza un asiento duplicado | Implementado |
| ACID: aislamiento | `lockForUpdate` en `AsientoRepository` | Igual que concurrencia | Implementado |
| ACID: durabilidad | PostgreSQL 17 con volumen `pgdata` en `docker-compose.yml` | Las compras sobreviven a reiniciar los contenedores | Implementado |
| SOLID: S y O | `ReservaService`, `CompraService` y `EventoService` separan responsabilidades. `app/Exceptions/NegocioException.php` permite agregar errores sin cambiar el manejador | No es visual | Implementado |
| SOLID: D | `CompraService` recibe `EstrategiaPrecio` (interfaz) por inyección; la implementación se elige en `app/Providers/AppServiceProvider.php`. Los repositorios aún no tienen interfaz | No es visual | Parcial (falta interfaz para el repositorio, RNF-04) |
| Patrón Repository | `app/Repositories/AsientoRepository.php` | No es visual | Implementado |
| Patrón Service Layer | `app/Services/*.php` | No es visual | Implementado |
| Patrón Observer | Eventos (`AsientoActualizado`) y notificaciones (`CompraRealizada`, `EventoCancelado`). No hay carpeta `Observers`; se usan eventos y notificaciones de Laravel | Las notificaciones aparecen en "Compras realizadas" (`resources/views/compras/index.blade.php`) | Implementado con eventos y notificaciones |
| **Patrón Strategy** | Interfaz `app/Services/Precios/EstrategiaPrecio.php` con dos implementaciones: `SinDescuento` (general) y `DescuentoPorGrupo` (10 % desde 4 asientos). Se elige con `ESTRATEGIA_PRECIO` en `config/boleteria.php`. Pruebas: `tests/Feature/EstrategiaPrecioTest.php` | En "Compras realizadas" aparece la línea "Descuento −$X" cuando la compra tiene descuento | Implementado |
| Manejo de excepciones en servicios | `app/Exceptions/*`: `NegocioException` y subclases (`AsientoNoDisponibleException`, `LimiteAsientosException`, `EventoSolapadoException`, `CompraNoCancelableException`). `render()` responde 409 con `{error, codigo}` | Mensajes de error en el mapa y en el formulario de administración | Implementado |
| Validación de entradas (422) | `app/Http/Requests/StoreEventoRequest.php` y solicitudes similares | Errores debajo de cada campo en crear y editar evento | Implementado |
| Logs y observabilidad | `Log::info` en los servicios (`asiento.reservado`, `compra.confirmada`, `evento.eliminado`, entre otros). `NegocioException::report()` registra `negocio.rechazado` con código y usuario. Pruebas: `tests/Feature/LogsTest.php` | No se ve; se revisa en `storage/logs/laravel.log` | Implementado (sin panel de métricas) |
| Identificador de trazabilidad | `app/Http/Middleware/IdentificarPeticion.php` (web y API) | No se ve en la página. En la pestaña Red del navegador aparece la cabecera `X-Request-Id` | Implementado |
| Límite de reservas (RF-15) | `app/Providers/AppServiceProvider.php` (`RateLimiter 'reservas'`) y `routes/web.php`, `routes/api.php` | Tras 10 reservas por minuto aparece "Hiciste demasiadas reservas seguidas" | Implementado |
| **Autenticación con JWT** | `config/jwt.php` (tymon/jwt-auth), guard `api` en `config/auth.php`, `app/Models/User.php` (implementa `JWTSubject`), `app/Http/Controllers/Api/AuthController.php` (login, me, logout), rutas protegidas con `auth:api` en `routes/api.php`. Pruebas: `tests/Feature/JwtTest.php` | No hay pantalla de token. Se prueba con `curl` o con una herramienta de API. El token se guarda en el cliente, no en el servidor | Implementado |

## Unidad 3: arquitectura distribuida

| Tema | En el código | Qué se ve en la interfaz | Estado |
|---|---|---|---|
| Comunicación síncrona | Peticiones HTTP en `AsientoController`, `CompraController` y la API en `app/Http/Controllers/Api/` | Reservar y comprar esperan la respuesta del servidor | Implementado |
| Comunicación asíncrona | Scheduler `reservas:liberar` cada 10 s (`routes/console.php`) y notificaciones guardadas en la base de datos | Un asiento vencido vuelve a aparecer libre sin que nadie haga nada | Parcial (sin colas ni broker) |
| RPC y colas de mensajes | No existe broker ni trabajadores de cola | No se ve | No implementado |
| Alta disponibilidad y nodos | `docker-compose.yml` con 4 servicios: app, db, reverb, scheduler. La API no guarda sesión en el servidor, así que podría correr en varias instancias | El mapa en tiempo real depende del servicio reverb | Parcial (una sola instancia de la aplicación) |
| Clúster y balanceo de carga | No existe | No se ve | No implementado |
| **Dashboard** | No hay dashboard analítico (ventas, métricas). RF-16 está fuera de alcance. Sí existen dos paneles: el **panel principal** de eventos (`app/Http/Controllers/HomeController.php`, ruta `/`) y el **panel de administración** (`/admin/eventos`) | Carrusel y tarjetas en la página principal; tabla con Editar y Eliminar en el admin | No hay dashboard de métricas |

---

## Resumen de lo no implementado

- Colas de mensajes y RPC.
- Clúster y balanceo de carga.
- Dashboard de métricas (RF-16).
- Interfaz para repositorios (SOLID D, RNF-04), que está parcial.
- OAuth 2.0: no se usa; JWT cubre la autenticación de la API.

## Pruebas que respaldan los temas implementados

`docker compose exec app php artisan test` ejecuta 48 pruebas en `tests/Feature`:
- `RequisitosTest.php` y `ValidacionTest.php`: requisitos, validación y eliminación en cascada.
- `JwtTest.php`: login, rutas protegidas, token falso o vencido, usuario desde el token.
- `EstrategiaPrecioTest.php`: descuento por grupo y precio general.
- `TransaccionTest.php`: una falla a mitad de la compra no deja nada a medias.
- `LogsTest.php`: errores de negocio y operaciones quedan en el log.

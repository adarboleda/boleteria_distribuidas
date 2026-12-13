# Guion de sustentación: Boletería en línea

Segundo parcial · Aplicaciones Distribuidas · NRC 36881

La calificación es grupal. El docente elige al expositor en el momento, así que **todos deben poder explicar y hacer cualquier parte del proyecto**. Este guion es para repasarlo entre todos.

Estructura de la sustentación (según la rúbrica):
- **Explicación (10 min):** el expositor elegido muestra el sistema funcionando y explica dónde y cómo se aplica cada tema.
- **Cambio solicitado (20 min):** el docente pide un cambio relacionado con los temas. Se califica el funcionamiento y que cada parte esté en su lugar.

---

## Antes de empezar (checklist, 10 minutos antes)

1. Levantar los contenedores: `docker compose up -d` (los 4 servicios deben estar en `Up`).
2. Datos cargados: `docker compose exec app php artisan migrate --seed` (si la base ya tiene datos, no duplica nada).
3. Clave JWT generada: `JWT_SECRET` debe existir en `.env`. Si no: `docker compose exec app php artisan jwt:secret`.
4. Pruebas en verde: `docker compose exec app php artisan test` (deben pasar 48).
5. Abrir `http://localhost:8000` y tener una terminal con los comandos de la sección "Demostración" a la mano.
6. Tener abierto el archivo `storage/logs/laravel.log` en otra terminal con `tail -f`.

---

## Parte 1: explicación (10 minutos)

### 1. Qué es y cómo está armado (1 min)

> "La boletería vende asientos de dos escenarios de Quito: el Estadio Olímpico Atahualpa y el Teatro Bolívar. Está hecha con Laravel 13, PostgreSQL 17 y Docker Compose, con cuatro servicios: app, db, reverb para tiempo real y scheduler para tareas periódicas."

### 2. Capa de servicios y SOLID (2 min)

*Tema de la rúbrica: "Capa de servicios y SOLID".*

> "Las reglas de negocio no están en los controladores. Están en servicios: `ReservaService` reserva y libera asientos, `CompraService` confirma y cancela compras, `EventoService` crea, edita y elimina eventos."

Mostrar `app/Services/ReservaService.php` y `app/Http/Controllers/Api/ReservaController.php`:
> "El controlador solo recibe la petición, valida y llama al servicio. El servicio llega por el constructor, es decir por **inyección de dependencias**."

SOLID, en una frase cada uno:
- **S:** cada servicio tiene una sola responsabilidad.
- **O:** para un nuevo error basta una subclase nueva; el manejador no cambia.
- **D:** `CompraService` recibe una `EstrategiaPrecio` (interfaz). La implementación se elige en `AppServiceProvider`.

### 3. Excepciones propias (2 min)

*Tema: "Excepciones propias".*

> "Los errores de negocio no son `RuntimeException` con un texto. Son clases propias: `NegocioException` y sus subclases (`AsientoNoDisponibleException`, `LimiteAsientosException`, `EventoSolapadoException`, `CompraNoCancelableException`). Cada una tiene un código."

Mostrar `app/Exceptions/NegocioException.php`. Explicar que `render()` responde **409** con `{error, codigo}`.

La autenticación tiene su propio caso: un token inválido o vencido responde **401**. Eso lo maneja el framework con el guard `api`, y `bootstrap/app.php` lo convierte en JSON.

### 4. Logs (1.5 min)

*Tema: "Logs".*

> "Las operaciones importantes quedan registradas con contexto. Los errores de negocio también: el log dice qué código, qué mensaje y qué usuario."

Mostrar en `app/Services/ReservaService.php` y `CompraService.php` los `Log::info('asiento.reservado', [...])` y `Log::info('compra.confirmada', [...])`. Mostrar `NegocioException::report()` (registra `negocio.rechazado`).

Cada petición de la web y de la API lleva un `X-Request-Id` (`app/Http/Middleware/IdentificarPeticion.php`). Así se puede seguir una petición entre sus líneas de log.

### 5. Transacciones ACID (2 min)

*Tema: "Transacciones ACID".*

> "Confirmar una compra escribe varias cosas: la compra, el estado de cada asiento, el boleto y la notificación. Si una falla, nada queda guardado a medias."

Mostrar `CompraService::confirmar()`: está dentro de `DB::transaction`. La reserva usa `lockForUpdate()` (`AsientoRepository::buscarBloqueados`): dos personas no pueden tomar el mismo asiento.

Mostrar la prueba `tests/Feature/TransaccionTest.php`: fuerza una falla en el segundo asiento y comprueba que no hay compra y que los dos asientos siguen reservados.

### 6. Autenticación con JWT (1.5 min)

*Tema: "Autenticación con JWT".*

> "La API no usa sesiones. El cliente pide un token con su correo y contraseña, y lo manda en cada petición en la cabecera `Authorization: Bearer`. Las rutas protegidas exigen el token, y el usuario sale del token, no de lo que envía el cliente."

Mostrar `routes/api.php` (grupo `auth:api`), `config/auth.php` (guard `api` con driver `jwt`) y `app/Models/User.php` (implementa `JWTSubject`).

Mostrar en la demostración que el cuerpo de la petición no puede cambiar el usuario.

### 7. Estrategia de precio (0.5 min, extra)

> "El descuento por grupo es una estrategia intercambiable. Cambiar de precio general a descuento por grupo es un cambio de configuración: `ESTRATEGIA_PRECIO` en `.env`."

---

## Demostración (dentro de los 10 minutos)

Ejecutar desde la terminal del proyecto. Cada comando muestra un tema.

**a) JWT: sin token, token falso y token válido**

```bash
# Inicio de sesión: devuelve access_token
curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"email":"cliente@boleteria.test","password":"cliente123"}'

# Sin token: 401
curl -s -w " [%{http_code}]\n" http://localhost:8000/api/me -H "Accept: application/json"

# Token falso: 401
curl -s -w " [%{http_code}]\n" http://localhost:8000/api/me -H "Accept: application/json" -H "Authorization: Bearer abc"

# Con token válido: 200 y el usuario que dice el token
curl -s -w " [%{http_code}]\n" http://localhost:8000/api/me -H "Accept: application/json" -H "Authorization: Bearer TOKEN"
```

**b) Excepción propia: asiento ocupado (409)**

Con el token de un cliente, reservar un asiento que ya tiene otra persona. La respuesta es `409` con `"codigo":"ASIENTO_NO_DISPONIBLE"`.

**c) Logs: ver el registro**

```bash
docker compose exec app tail -n 20 storage/logs/laravel.log
```
Deben aparecer `asiento.reservado`, `compra.confirmada` o `negocio.rechazado`, con `request_id` y `user_id`.

**d) Transacción: la prueba que lo demuestra**

```bash
docker compose exec app php artisan test --filter=TransaccionTest
```

**e) Todo junto**

```bash
docker compose exec app php artisan test
```
Deben pasar las 48 pruebas.

---

## Parte 2: cambio solicitado (20 minutos)

El docente pide un cambio. La regla para ubicarlo es la de la rúbrica: **cada parte del cambio va en el lugar que le corresponde**. No se pone lógica de negocio en el controlador.

### Pasos generales (siempre)

1. Correr las pruebas antes de cambiar nada: `php artisan test` (48 en verde).
2. Ubicar el lugar según la tabla de abajo.
3. Hacer el cambio y agregar una prueba si es una regla nueva.
4. Correr las pruebas otra vez. Si algo se rompió, arreglarlo antes de mostrar.
5. Mostrar el cambio funcionando y decir en qué archivo está.

### Tabla de cambios probables

| Si el docente pide... | Dónde va | Qué hacer |
|---|---|---|
| Una nueva regla de negocio (por ejemplo, "máximo 4 asientos por persona") | Servicio (`ReservaService`) y configuración (`config/boleteria.php`) | Cambiar el valor de configuración o agregar la validación en el servicio. **No** en el controlador |
| Un error nuevo (por ejemplo, "el evento ya empezó") | Excepción propia en `app/Exceptions/` | Crear una clase que extienda `NegocioException`, con `$codigo`. Lanzarla desde el servicio |
| Registrar una operación nueva (por ejemplo, "cancelación de asiento") | Servicio, con `Log::info` y contexto | Agregar el `Log::info('...', [...])` dentro del servicio |
| Hacer que varias escrituras se guarden juntas | Servicio, dentro de `DB::transaction` | Envolver las escrituras en la transacción. Probar con una falla forzada |
| Proteger una ruta nueva con JWT (por ejemplo, `GET /api/eventos`) | `routes/api.php`, dentro del grupo `auth:api` | Mover la ruta al grupo. Usar `$request->user()` o `auth('api')->user()` |
| Cambiar el precio o el descuento (por ejemplo, "2x1" o "preventa") | Nueva clase que implemente `EstrategiaPrecio` | Crear la clase, agregarla al `match` de `AppServiceProvider` y cambiar `ESTRATEGIA_PRECIO` |
| Cambiar el IVA | `config/boleteria.php` | Cambiar `iva` |

### Frases para explicar el cambio

- "El controlador solo recibe la petición. La regla está en el servicio, y el servicio recibe sus dependencias por el constructor."
- "El error lo lanzo como excepción propia, y el framework lo convierte en una respuesta con código."
- "Lo que pasa queda en el log, con el usuario y el identificador de la petición."
- "Si una escritura falla, la transacción revierte todo. Lo pruebo con esta prueba."

---

## Preguntas probables

- **¿Por qué `tymon/jwt-auth` y no Sanctum?** Es la librería de la guía de la materia, y es compatible con Laravel 13. Sanctum usa tokens guardados en base de datos; JWT es autocontenido y verificable sin consultar sesiones.
- **¿Qué pasa si el token vence?** La API responde 401. El cliente debe iniciar sesión otra vez. El tiempo de vida está en `JWT_TTL` (60 minutos).
- **¿Por qué 409 y no 422 para un asiento ocupado?** 422 es para datos inválidos. Un asiento ocupado es un conflicto con el estado actual, por eso 409.
- **¿Qué pasa si la base de datos se cae en medio de una compra?** La transacción revierte todo. Ningún asiento queda vendido a medias.
- **¿Se puede escalar a varias instancias?** Con JWT, la autenticación no depende de sesiones en memoria, así que sí. Falta el balanceador y la prueba de carga (pendientes del SRS).
- **¿Cuál es la diferencia entre el web y la API?** Las dos usan los mismos servicios. La web usa sesión y la API usa JWT. No hay lógica duplicada.

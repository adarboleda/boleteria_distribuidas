# Verificación de requisitos (SRS IEEE 830 - v11)

Estado: **Cumple** = implementado y comprobado con prueba automática o con inspección del código.
**Parcial** = implementado, pero con diferencia frente al texto del SRS o sin prueba automática.
**No cumple** = no implementado o no medido.
**Fuera de alcance** = fuera de esta versión, según el SRS.

Pruebas automáticas: `docker compose exec app php artisan test` (48 pruebas, todas en verde).
- `tests/Feature/RequisitosTest.php`: requisitos RF-01 a RF-22 y RNF-10, RNF-12, RNF-13.
- `tests/Feature/ValidacionTest.php`: fechas de evento, sanitización, edición, eliminación en cascada y entradas inválidas.
- `tests/Feature/JwtTest.php`: login de la API, rutas protegidas, token falso o vencido, usuario desde el token, logout.
- `tests/Feature/EstrategiaPrecioTest.php`: precio general y descuento por grupo.
- `tests/Feature/TransaccionTest.php`: una falla a mitad de la compra revierte todo.
- `tests/Feature/LogsTest.php`: rechazos de negocio y operaciones quedan en el log.

## Cambios desde la versión 9

- v10: fechas y horas con precisión de minuto, duración de reserva configurable, zona horaria America/Guayaquil, planificador con bloqueo de 1 minuto.
- v11: autenticación de la API con JWT (RF-27 y RF-28), estrategia de precio (RF-29), registro de rechazos de negocio (RF-30). Casos de uso CU-14 y CU-15. Diagramas de clases, secuencia y despliegue. RF-14 y RF-20 pasan a Cumple porque ahora tienen prueba automática.
- Perspectiva: no hay balanceador, varias instancias ni Redis. Las sesiones de la web siguen en archivos del servidor; la API no usa sesión.

## Requisitos funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RF-01 | Registro e inicio de sesión en la web con sesión de Laravel | Cumple | `test_RF01`. La API usa JWT (RF-27). |
| RF-02 | Crear evento con nombre, escenario, fechas, imagen por URL, publicado | Cumple | `test_RF02_RF03`; fechas pasadas y fin anterior al inicio en `ValidacionTest`. |
| RF-03 | Generar asientos a partir de la distribución fija del escenario | Cumple | `test_RF02_RF03` |
| RF-04 | Panel con eventos activos; franja de destacados que cambia cada 4 s | Parcial | Lista de eventos: `test_RF04`. El cambio automático de la franja se comprobó a mano en el navegador. |
| RF-05 | Mapa con localidades, hover (nombre y precio), estados | Parcial | Estados: `test_RF05`. Hover y colores: comprobados a mano. |
| RF-06 | Reservar con hold configurable (5 min por defecto); máximo 6 asientos por persona | Cumple | `test_RF06_limite` |
| RF-07 | Dos solicitudes sobre el mismo asiento: solo una lo logra | Cumple | `test_RF06_RF07` (con `lockForUpdate`) |
| RF-08 | Liberar holds vencidos en máximo 10 s | Cumple | `test_RF08`; scheduler cada 10 s con `withoutOverlapping` |
| RF-09 | Notificación en tiempo real (WebSocket) con latencia < 1 s | Parcial | El evento `AsientoActualizado` se emite por Reverb. Latencia no medida. |
| RF-10 | Pago simulado que cambia asientos a vendido | Cumple | `test_RF10_RF11` |
| RF-11 | Boleto con código único y notificación local (sin correo) | Cumple | `test_RF10_RF11` (`Mail::assertNothingSent`) |
| RF-12 | Cancelar compra antes del evento y liberar asientos | Cumple | `test_RF12` |
| RF-13 | Compras realizadas: historial, boletos y notificaciones | Cumple | `test_RF13` |
| RF-14 | Log de reservas, pagos, liberaciones, cancelaciones, ediciones y eliminaciones | Cumple | `LogsTest` comprueba `asiento.reservado` y `negocio.rechazado`. Las demás operaciones se registran con `Log::info` en los servicios. |
| RF-15 | Máximo 10 reservas por minuto por usuario; respuesta 429 | Cumple | `test_RF15` |
| RF-16 | Panel de ventas, ingresos y estado de nodos | Fuera de alcance | Trabajo futuro. No existe dashboard de métricas. |
| RF-17 | Errores de regla de negocio: 409 con código, sin cambiar asientos | Cumple | `test_RF17`. El error también queda en el log (`LogsTest`). |
| RF-18 | Validación de entrada: 422 indicando el campo | Cumple | `test_RF18` y `ValidacionTest` |
| RF-19 | Error no controlado: 500 genérico, sin trazas, con log completo | Parcial | Con `APP_DEBUG=false` cumple. Con `APP_DEBUG=true` (desarrollo) muestra trazas. No probado. |
| RF-20 | Si la compra falla a mitad, revertir la transacción completa | Cumple | `TransaccionTest`: se fuerza una falla al guardar el segundo asiento; no queda compra y los asientos siguen reservados. |
| RF-21 | No permitir horarios cruzados en el mismo escenario (409) | Cumple | `test_RF21`; también al editar (`ValidacionTest`). |
| RF-22 | Detalle del pedido: asientos, precio, quitar, subtotal, IVA 15 %, total | Parcial | IVA comprobado en el servidor (`test_RF10_RF11`). El panel visual se revisó a mano. |
| RF-23 | Editar evento sin cambiar el escenario | Cumple | `ValidacionTest` |
| RF-24 | Eliminar evento en cascada con aviso y registro de devolución | Cumple | `ValidacionTest` |
| RF-25 | Sanitización de entradas de texto | Cumple | `ValidacionTest` |
| RF-26 | Inicio de sesión al reservar sin cuenta y regreso al mapa | Parcial | Implementado (401 → `/login?next=...` → `url.intended`). Comprobado en el navegador; sin prueba automática. |
| RF-27 | La API emite un token JWT con correo y contraseña; credenciales incorrectas responden 401 | Cumple | `JwtTest` (login correcto y credenciales incorrectas). Librería: tymon/jwt-auth. |
| RF-28 | Rutas protegidas de la API exigen token válido; el usuario sale del token | Cumple | `JwtTest`: sin token, token falso, token vencido, usuario desde el token (aunque el cuerpo diga otro), logout. |
| RF-29 | Descuento configurable: precio general o 10 % desde 4 asientos; IVA después del descuento | Cumple | `EstrategiaPrecioTest`. Se configura con `ESTRATEGIA_PRECIO`. |
| RF-30 | Rechazos de negocio registrados con código y usuario; autenticación fallida sin datos sensibles | Cumple | `LogsTest`. El intento de login fallido registra `jwt.login_fallido` sin el correo ni la contraseña. |

## Requisitos no funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RNF-01 | Soportar al menos 25 clientes concurrentes sin errores ni duplicados | Cumple | Prueba de carga con 25 clientes: en 4 rondas de contienda y 1 ronda sin contienda no hubo errores de servidor ni asientos duplicados (la base coincide con las reservas exitosas). Sección 6 de `Implementacion_Silabo_Boleteria.docx`. |
| RNF-02 | Respuesta de reserva < 2 s (percentil 95) con 25 clientes | Parcial | Sin contienda: p95 = 613 ms. Con contienda: p95 = 548 a 552 ms en tres rondas; 1 323 ms en la segunda; 2 145 ms en la primera, justo después de arrancar la aplicación. |
| RNF-03 | Actualización de asientos visible en < 1 s en red local | Parcial | No medido. |
| RNF-04 | Principios SOLID; servicios dependen de abstracciones | Parcial | `CompraService` depende de la interfaz `EstrategiaPrecio`. Los servicios de reserva dependen de la clase concreta `AsientoRepository`. Falta interfaz para el repositorio. |
| RNF-05 | Compra en transacción con bloqueo | Cumple | `DB::transaction`, `lockForUpdate` y `TransaccionTest` |
| RNF-06 | Levantar con `docker compose up` | Parcial | Funciona. Hay que tener libres los puertos 8000 y 8080. Requiere `php artisan jwt:secret` la primera vez. |
| RNF-07 | Disponibilidad con varias instancias | Fuera de alcance | Una sola instancia (SRS v11). La API sin sesión facilita pasar a varias. |
| RNF-08 | Escalabilidad | Fuera de alcance | Sesiones de la web en archivos del servidor. La API no depende de sesión. |
| RNF-09 | Seguridad: hash de contraseñas, sesión que expira, rutas de admin por rol, token JWT con vencimiento | Parcial | Hash y rol admin comprobados (`test_RF03`). El token JWT vence en 60 minutos (`JWT_TTL`). |
| RNF-10 | Identificador de trazabilidad en los logs | Cumple | Cabecera `X-Request-Id` en web y API (`test_RF14_RNF10`). `LogsTest` comprueba el registro con `user_id`. |
| RNF-11 | Usable en pantallas de 360 px sin desplazamiento horizontal | Parcial | Diseño responsivo aplicado. No comprobado a 360 px. |
| RNF-12 | Repository, Service Layer y Observer (eventos) | Cumple | `test_RNF12_RNF13` y revisión del código |
| RNF-13 | Excepciones de dominio como clases propias | Cumple | `test_RNF12_RNF13`; `NegocioException` responde 409 y registra el error. |

## Pendientes

1. RNF-02: repetir la prueba de carga y confirmar que el p95 de la primera petición tras arrancar queda bajo 2 s.
2. RNF-03 y RF-09: medir la latencia de WebSocket.
3. RNF-04: interfaz para los repositorios (inyección de dependencias completa).
4. RF-19: probar con `APP_DEBUG=false`.
5. RF-26 y la franja de destacados: pruebas automáticas de navegador, si se quieren cubrir.
6. RF-22: pruebas del panel visual del pedido.

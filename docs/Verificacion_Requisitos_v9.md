# Verificación de requisitos (SRS IEEE 830 - v9)

Estado: **Cumple** = implementado y comprobado con prueba automática o con inspección del código.
**Parcial** = implementado, pero con diferencia frente al texto del SRS o sin prueba automática.
**No cumple** = no implementado o no medido.

Pruebas automáticas: `docker compose exec app php artisan test` (33 pruebas, todas en verde).
- `tests/Feature/RequisitosTest.php`: requisitos RF-01 a RF-22 y RNF-10, RNF-12, RNF-13.
- `tests/Feature/ValidacionTest.php`: fechas de evento, sanitización, edición, eliminación en cascada y entradas inválidas.

## Cambios desde la versión 8

- RF-02 y RF-23: la fecha de inicio y la de fin no pueden ser anteriores a hoy; el fin debe ser posterior al inicio.
- RF-04: franja de eventos destacados con cambio automático cada 4 segundos.
- RF-23 (nuevo): editar eventos. El escenario no se cambia.
- RF-24 (nuevo): eliminar eventos en cascada, con aviso y registro de devolución a los clientes.
- RF-25 (nuevo): sanitización de entradas de texto.
- RF-26 (nuevo): inicio de sesión al reservar sin cuenta, con regreso al mapa del evento.
- CU-12 y CU-13 agregados; diagrama general regenerado.
- Perspectiva: se quitaron balanceador, dos instancias y Redis, que no existen en esta versión.

## Requisitos funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RF-01 | Registro e inicio de sesión con sesión de Laravel | Cumple | `test_RF01`. El JWT queda fuera de esta versión. |
| RF-02 | Crear evento con nombre, escenario, fechas, imagen por URL, publicado | Cumple | `test_RF02_RF03`; fechas pasadas y fin anterior al inicio en `ValidacionTest`. |
| RF-03 | Generar asientos a partir de la distribución fija del escenario | Cumple | `test_RF02_RF03` |
| RF-04 | Panel con eventos activos; franja de destacados que cambia cada 4 s | Parcial | Lista de eventos: `test_RF04`. El cambio automático de la franja se comprobó a mano en el navegador. |
| RF-05 | Mapa con localidades, hover (nombre y precio), estados | Parcial | Estados: `test_RF05`. Hover y colores: comprobados a mano. |
| RF-06 | Reservar con hold de 5 min; máximo 6 asientos por persona | Cumple | `test_RF06_limite` |
| RF-07 | Dos solicitudes sobre el mismo asiento: solo una lo logra | Cumple | `test_RF06_RF07` (con `lockForUpdate`) |
| RF-08 | Liberar holds vencidos en máximo 10 s | Cumple | `test_RF08`; scheduler cada 10 s con `withoutOverlapping` |
| RF-09 | Notificación en tiempo real (WebSocket) con latencia < 1 s | Parcial | El evento `AsientoActualizado` se emite por Reverb. Latencia no medida. |
| RF-10 | Pago simulado que cambia asientos a vendido | Cumple | `test_RF10_RF11` |
| RF-11 | Boleto con código único y notificación local (sin correo) | Cumple | `test_RF10_RF11` (`Mail::assertNothingSent`) |
| RF-12 | Cancelar compra antes del evento y liberar asientos | Cumple | `test_RF12` |
| RF-13 | Compras realizadas: historial, boletos y notificaciones | Cumple | `test_RF13` |
| RF-14 | Log de reservas, pagos, liberaciones, cancelaciones, ediciones y eliminaciones | Parcial | Se registran con `Log::info` y `request_id`. El contenido de los logs no se prueba. |
| RF-15 | Máximo 10 reservas por minuto por usuario; respuesta 429 | Cumple | `test_RF15` |
| RF-16 | Panel de ventas, ingresos y estado de nodos | Fuera de alcance | Trabajo futuro (SRS v9). |
| RF-17 | Errores de regla de negocio: 409 con código, sin cambiar asientos | Cumple | `test_RF17` |
| RF-18 | Validación de entrada: 422 indicando el campo | Cumple | `test_RF18` y `ValidacionTest` |
| RF-19 | Error no controlado: 500 genérico, sin trazas, con log completo | Parcial | Con `APP_DEBUG=false` cumple. Con `APP_DEBUG=true` (desarrollo) muestra trazas. No probado. |
| RF-20 | Si la compra falla a mitad, revertir la transacción completa | Parcial | Compra dentro de `DB::transaction`. No hay prueba que fuerce el fallo. |
| RF-21 | No permitir horarios cruzados en el mismo escenario (409) | Cumple | `test_RF21`; también al editar (`ValidacionTest`). |
| RF-22 | Detalle del pedido: asientos, precio, quitar, subtotal, IVA 15 %, total | Parcial | IVA comprobado en el servidor (`test_RF10_RF11`). El panel visual se revisó a mano. |
| RF-23 | Editar evento sin cambiar el escenario | Cumple | `ValidacionTest` (edición correcta, escenario sin cambios y choque de horarios rechazado; página de edición responde 200). |
| RF-24 | Eliminar evento en cascada con aviso y registro de devolución | Cumple | `ValidacionTest` (con compra: compra borrada y aviso con devolución; con reserva en curso: aviso de liberación). |
| RF-25 | Sanitización de entradas de texto | Cumple | `ValidacionTest` (etiquetas HTML quitadas, caracteres no permitidos rechazados, URL de imagen solo http/https). |
| RF-26 | Inicio de sesión al reservar sin cuenta y regreso al mapa | Parcial | Implementado (401 → `/login?next=...` → `url.intended`). Comprobado en el navegador; sin prueba automática. |

## Requisitos no funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RNF-01 | Soportar al menos 25 clientes concurrentes sin errores ni duplicados | Parcial | Duplicados bloqueados (`test_RF06_RF07`). **Prueba de carga con 25 clientes no hecha.** |
| RNF-02 | Respuesta de reserva < 2 s (percentil 95) con 25 clientes | No cumple | No medido. |
| RNF-03 | Actualización de asientos visible en < 1 s en red local | Parcial | No medido. |
| RNF-04 | Principios SOLID; servicios dependen del repositorio AsientoRepository | Parcial | La separación existe. Los servicios dependen de la clase concreta `AsientoRepository`. |
| RNF-05 | Compra en transacción con bloqueo | Cumple | `DB::transaction` y `lockForUpdate` |
| RNF-06 | Levantar con `docker compose up` | Parcial | Funciona. Hay que tener libres los puertos 8000 y 8080. |
| RNF-07 | Disponibilidad con varias instancias | Fuera de alcance | Una sola instancia (SRS v9). |
| RNF-08 | Escalabilidad | Fuera de alcance | Sesiones en archivos del servidor (SRS v9). |
| RNF-09 | Seguridad: hash de contraseñas, sesión que expira, rutas de admin por rol | Parcial | Hash y rol admin comprobados (`test_RF03`). Expiración de sesión según `SESSION_LIFETIME`. |
| RNF-10 | Identificador de trazabilidad en los logs | Parcial | Cabecera `X-Request-Id` comprobada (`test_RF14_RNF10`). |
| RNF-11 | Usable en pantallas de 360 px sin desplazamiento horizontal | Parcial | Diseño responsivo aplicado. No comprobado a 360 px. |
| RNF-12 | Repository, Service Layer y Observer (eventos) | Cumple | `test_RNF12_RNF13` y revisión del código |
| RNF-13 | Excepciones de dominio como clases propias | Cumple | `test_RNF12_RNF13`; `NegocioException` responde 409 |

## Pendientes

1. RNF-01 y RNF-02: prueba de carga con 25 clientes concurrentes.
2. RNF-03: medir la latencia de WebSocket (RF-09 y RNF-03).
3. RF-19: probar con `APP_DEBUG=false`.
4. RF-26 y la franja de destacados: pruebas automáticas de navegador, si se quieren cubrir.

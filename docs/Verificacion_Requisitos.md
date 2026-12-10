# Verificación de requisitos (SRS IEEE 830 - v7)

Estado: **Cumple** = implementado y comprobado con prueba automática (`tests/Feature/RequisitosTest.php`, 18 pruebas, todas en verde).
**Parcial** = implementado, pero con diferencia frente al texto del SRS o sin prueba automática.
**No cumple** = no implementado.

Comando: `docker compose exec app php artisan test --filter=RequisitosTest`

## Requisitos funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RF-01 | Registro e inicio de sesión con **JWT** | Parcial | Registro e inicio de sesión comprobados (`test_RF01`). Se usan **sesiones de Laravel**, no JWT. |
| RF-02 | Crear evento con nombre, escenario, fechas, imagen por URL, publicado | Cumple | `test_RF02_RF03` |
| RF-03 | Generar asientos a partir de la distribución fija del escenario | Cumple | `test_RF02_RF03` (cuenta igual a la configuración) |
| RF-04 | Panel con eventos activos; mapa solo de eventos publicados | Cumple | `test_RF04` (x2) |
| RF-05 | Mapa con localidades, hover (nombre y precio), estados libre / tu asiento / no disponible | Parcial | Estados y asientos propios: `test_RF05`. Hover y colores: comprobado a mano en el navegador, sin prueba automática. |
| RF-06 | Reservar con hold de 5 min; máximo 6 asientos por persona | Cumple | `test_RF06_limite`; hold en `config/boleteria.php` |
| RF-07 | Si dos compiten por el mismo asiento, solo uno lo logra | Cumple | `test_RF06_RF07` (con `lockForUpdate`) |
| RF-08 | Liberar holds vencidos en máximo 10 s | Cumple | `test_RF08` (comando); el scheduler corre cada 10 s con `withoutOverlapping` |
| RF-09 | Notificación en tiempo real (WebSocket) con latencia < 1 s | Parcial | El evento `AsientoActualizado` se emite por Reverb. Latencia no medida; sin prueba automática. |
| RF-10 | Pago simulado que cambia asientos a vendido | Cumple | `test_RF10_RF11` |
| RF-11 | Boleto con código único y notificación local (sin correo) | Cumple | `test_RF10_RF11` (`Mail::assertNothingSent`) |
| RF-12 | Cancelar compra antes del evento y liberar asientos | Cumple | `test_RF12` |
| RF-13 | Compras realizadas: historial de compras, boletos y notificaciones | Cumple | `test_RF13` |
| RF-14 | Log de reservas, pagos, liberaciones y cancelaciones con identificador de trazabilidad | Parcial | Se registran con `Log::info` y `request_id` (`test_RF14`). El contenido de los logs no se prueba. |
| RF-15 | Máximo 10 reservas por minuto por usuario; respuesta 429 | Cumple | `test_RF15` |
| RF-16 | Panel del administrador con ventas, ingresos por evento y estado de nodos | **No cumple** | Solo hay listado de eventos. Falta el panel de ventas, ingresos y estado de nodos. |
| RF-17 | Errores de regla de negocio: 409 con código, sin cambiar asientos | Cumple | `test_RF17` |
| RF-18 | Validación de entrada: 422 indicando el campo | Cumple | `test_RF18` |
| RF-19 | Error no controlado: 500 genérico, sin trazas, con log completo | Parcial | En desarrollo (`APP_DEBUG=true`) se muestran trazas. Con `APP_DEBUG=false` cumple. No probado. |
| RF-20 | Si la compra falla a mitad, revertir la transacción completa | Parcial | Compra dentro de `DB::transaction`. No hay prueba que fuerce el fallo. |
| RF-21 | No permitir horarios cruzados en el mismo escenario (409) | Cumple | `test_RF21` |
| RF-22 | Detalle del pedido: asientos, precio, quitar, subtotal, IVA 15 %, total | Parcial | IVA 15 % comprobado con `test_RF10_RF11` (lado servidor). El panel visual se revisó a mano. |

## Requisitos no funcionales

| ID | Requisito (resumen) | Estado | Evidencia / observación |
|---|---|---|---|
| RNF-01 | Soportar al menos 25 clientes concurrentes sin errores ni duplicados | Parcial | Duplicados bloqueados (`test_RF06_RF07`). **Prueba de carga con 25 clientes no hecha.** |
| RNF-02 | Respuesta de reserva < 2 s (percentil 95) con 25 clientes | **No cumple** | No medido. En este equipo, el montaje de Windows hace que cada petición tarde varios segundos (ver nota abajo). |
| RNF-03 | Actualización de asientos visible en < 1 s en red local | Parcial | No medido. |
| RNF-04 | Principios SOLID; servicios de reserva y compra dependen de **interfaces** de repositorio | Parcial | Hay separación en controladores, servicios y repositorio. **Los servicios dependen de la clase concreta `AsientoRepository`, no de una interfaz.** |
| RNF-05 | Compra en transacción ACID con bloqueo | Cumple | `DB::transaction` y `lockForUpdate` en `ReservaService`, `CompraService` y `AsientoRepository` |
| RNF-06 | Levantar con `docker compose up` | Parcial | Funciona. El puerto 8000 puede estar ocupado por otro proyecto (ver nota). |
| RNF-07 | Disponibilidad con dos instancias detrás de un balanceador | **No cumple** | Hay una sola instancia de la aplicación y no hay balanceador. |
| RNF-08 | Aplicación stateless | Parcial | Las sesiones están en archivos (`SESSION_DRIVER=file`), así que dos instancias no las compartirían. |
| RNF-09 | Seguridad: contraseñas con hash; JWT que expiran; rutas de admin por rol | Parcial | Contraseñas con hash y rol admin comprobados (`test_RF03`). **No hay JWT.** |
| RNF-10 | Identificador de trazabilidad en los logs | Parcial | Cabecera `X-Request-Id` comprobada (`test_RF14_RNF10`). |
| RNF-11 | Usable en pantallas de 360 px sin desplazamiento horizontal | Parcial | Revisado solo en escritorio. |
| RNF-12 | Patrones Repository, Service Layer, Observer (eventos) y Strategy | Parcial | Repository, Service Layer y eventos (Observer) están. **No hay Strategy** para el precio. |
| RNF-13 | Excepciones de dominio como clases propias, capturadas en servicios o manejador global | Cumple | `test_RNF12_RNF13`; `NegocioException` responde 409 |

## Nota sobre el rendimiento en este equipo

Las respuestas tardan entre 5 y 19 segundos por dos causas, sin relación con el código:

1. **Montaje de Windows en Docker Desktop.** Desde una copia dentro del contenedor, `php artisan --version` tarda 0,46 s. Desde la carpeta montada de Windows tarda 13 a 19 s.
2. **Otro proyecto ocupa el puerto 8000.** `subastas-clase-2` corre un scheduler que ejecuta `subastas:cerrar` cada 10 s y cada corrida tarda unos 20 s, con uso alto de CPU.

Para la presentación se recomienda mover el proyecto al sistema de archivos de WSL2 (que es rápido con Docker) y detener los contenedores de `subastas-clase-2` mientras se hace la demo. Esto no es un problema del código.

## Pendientes para cumplir del todo

1. RF-16: panel de ventas, ingresos y estado de nodos.
2. RNF-07: segunda instancia y balanceador. Sin esto, RNF-07 y RNF-08 no se cumplen.
3. RNF-02 y RNF-01: prueba de carga con 25 clientes concurrentes.
4. RF-01 / RNF-09: JWT, si el requisito se mantiene tal cual.
5. RNF-04: depender de una interfaz de repositorio, no de la clase concreta.
6. RNF-12: patrón Strategy para el precio por localidad.

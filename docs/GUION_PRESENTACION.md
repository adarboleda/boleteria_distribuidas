# Guion de presentación (15 minutos, sin diapositivas)

Presentadores: Marcelo, Abner, Christian y Andres.
Se presenta con el proyecto en vivo y la clase conectada al enlace del puerto 8000.

## Antes de empezar (checklist)

- Stack arriba (`docker compose up -d`) y túnel abierto con los puertos 8000 y 8080 en **Public**.
- `.env` con `APP_URL` y `REVERB_PUBLIC_*` correctos; probado desde un celular.
- Contraseña del administrador cambiada.
- Un evento abierto para la clase (por ejemplo, "Concierto de verano en Quito") con asientos libres.
- Enlace del **8000** escrito en la pizarra o en el chat de la clase antes de empezar.
- Capturas y video de respaldo, por si falla internet.

## Guion

### 1. Marcelo: el problema y la propuesta (0:00 – 2:30)

*Sílabo: Unidad 1 (sistemas distribuidos, concurrencia). Di una frase: "el problema real es que muchas personas toquen el mismo asiento al mismo tiempo".*

> "Quien ha intentado comprar entradas para un concierto en Quito sabe lo que pasa: la página se cae, el mapa no se actualiza y, cuando eliges un asiento, ya está vendido. Esa frustración es lo que queremos resolver."
>
> "Nuestra boletería reserva asientos reales de dos escenarios de la ciudad: el Estadio Olímpico Atahualpa y el Teatro Bolívar. Cada persona ve el mapa, elige su lugar y paga, y el asiento es suyo sin que nadie más lo tome."
>
> "En los próximos minutos no vamos a mostrar diapositivas: van a entrar ustedes y van a comprar."
>
> Comparte el enlace del 8000 y pide a la clase que entre.

### 2. Abner: la experiencia del cliente, con la clase conectada (2:30 – 6:30)

*Sílabo: Unidad 1 (sockets y WebSockets). La demostración en vivo es la prueba: dos navegadores y un asiento disputado.*

> "Esta es la pantalla principal: eventos destacados que cambian solos, y un buscador por nombre o escenario."
>
> Pide a alguien de la clase que elija un evento y reserve dos asientos. Mientras tanto, explica:
> "Al pasar el mouse sobre una localidad, aparecen su nombre y su precio. El detalle del pedido calcula el IVA del 15 % y el total."
>
> Cuando otro estudiante reserve el mismo asiento, dilo en voz alta:
> "Miren el mapa: el asiento cambió para todos al mismo tiempo, sin recargar. Ese es el tiempo real."
>
> Deja que alguien pierda una reserva sin pagar:
> "La reserva dura 20 segundos en esta demostración. Si no se paga, el asiento vuelve a estar libre para todos."

### 3. Christian: el administrador y lo que hay detrás (6:30 – 10:00)

*Sílabo: Unidad 2 (SOLID, patrones, transacciones ACID, excepciones en la capa de servicios, logs). Nombra cada tema al mostrarlo: la transacción en `ReservaService`, el error de negocio en `NegocioException` y el `X-Request-Id` en los registros.*

> "Ahora cambiamos de lado: el administrador crea y edita eventos. El formulario no deja elegir una hora que ya pasó, y el fin siempre va después del inicio."
>
> Muestra la vista previa de la tarjeta mientras escribes el nombre y la URL de la imagen.
>
> "Si eliminamos un evento que ya tiene compras, los clientes reciben un aviso con la devolución del total."
>
> Abre `app/Services/ReservaService.php` y di:
> "Esta transacción garantiza que dos personas no compren el mismo asiento. Si algo falla, nada queda a medias."
>
> "Los errores del negocio se responden con un código claro, y cada operación queda registrada con un identificador de trazabilidad."

### 4. Andres: por qué esto vale la pena (10:00 – 13:00)

*Sílabo: Unidad 3 (arquitectura distribuida). Di en voz alta lo que está y lo que no: Docker Compose con cuatro servicios sí; balanceo de carga, clúster y colas no. Decirlo con claridad suma credibilidad.*

> "Lo que hace distinta esta boletería es que está pensada para la concurrencia real: muchas personas, un mismo evento y ningún asiento vendido dos veces."
>
> "Para quien organiza eventos, el sistema hace tres cosas que hoy cuestan tiempo y dinero: vende en línea sin que el cliente tenga que llamar, muestra en vivo qué queda disponible, y avisa a los compradores cuando hay un cambio."
>
> "Lo instalamos con un solo comando y todo el código está probado: 33 pruebas automáticas que pasan."
>
> "Somos honestos con lo que falta: la autenticación con tokens, el clúster y la prueba de carga con 25 clientes. Lo tenemos documentado, y son el siguiente paso para crecer."

### 5. Cierre y preguntas (13:00 – 15:00)

> Los cuatro presentadores, juntos:
> "Hoy mostramos una boletería que funciona en tiempo real, con reglas de negocio que protegen cada asiento. Si quieren seguir probándola, el enlace queda abierto hasta el final de la clase."
>
> Abre el espacio de preguntas. Si alguien pregunta por JWT o el clúster, responde con lo que está documentado, sin prometer lo que no existe.

## Detalle del sílabo

Para responder preguntas sobre cada tema, consulta `docs/Implementacion_Silabo_Boleteria.docx`: indica el archivo donde está cada tema, cómo se usa y si está implementado por completo, de forma parcial o no implementado.

## Respuestas rápidas para preguntas probables

- **¿Por qué 20 segundos?** Es la duración de demostración. El SRS define 5 minutos por defecto.
- **¿Qué pasa si se cae la base de datos?** La compra falla completa, porque todo va en una transacción. Ningún asiento queda a medias.
- **¿Cuánta gente soporta?** Hoy no lo medimos con carga. Lo tenemos como pendiente en el SRS.
- **¿Se puede usar en otra ciudad?** Sí, agregando escenarios en la configuración de recintos. Hoy solo tenemos dos, en Quito.

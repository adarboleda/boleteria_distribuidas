# Presentación en vivo con VS Code (Dev Tunnels)

Objetivo: que el ingeniero y el curso entren desde sus celulares o computadoras, reserven asientos y vean los cambios en tiempo real.

## Antes de la presentación (hazlo un día antes)

1. **Cambia la contraseña del administrador.** No compartas las credenciales de prueba con el curso.
   ```bash
   cd ~/proyectos/boleteria
   docker compose exec app php artisan tinker --execute='\App\Models\User::where("email","admin@boleteria.test")->update(["password"=>bcrypt("NUEVA-CLAVE-SEGURA")]);'
   ```
2. **Pide a cada estudiante que cree su cuenta** con el botón "Crear cuenta" de la aplicación.
3. **Decide la duración de la reserva.** Para la demo, `HOLD_SEGUNDOS=20` en `.env`. Para el SRS, 300 (5 minutos).
4. **Verifica las pruebas:** `docker compose exec app php artisan test` (deben pasar 33).

## El día de la presentación

### Paso 1. Levantar el proyecto (terminal de WSL)

```bash
cd ~/proyectos/boleteria
docker compose up -d
```

Comprueba http://localhost:8000.

### Paso 2. Abrir la carpeta en VS Code

Abre VS Code con la extensión **WSL** y entra a `~/proyectos/boleteria`.

### Paso 3. Publicar los puertos 8000 y 8080

1. Abre el panel **Ports** (en la barra inferior, o Ctrl+Shift+P y escribe "Ports: Focus on Ports View").
2. Pulsa **Forward a Port** y escribe `8000`. Repite con `8080`.
3. En cada puerto, haz clic derecho → **Port Visibility → Public**.

> Si dejas la visibilidad en **Private**, los compañeros tendrían que iniciar sesión con una cuenta de Microsoft o GitHub. Para la demo, usa **Public**.

Copia las dos direcciones que aparecen. Tienen esta forma:

- Aplicación: `https://<nombre>-8000.<region>.devtunnels.ms`
- Tiempo real: `https://<nombre>-8080.<region>.devtunnels.ms`

### Paso 4. Decirle a la aplicación cuáles son las direcciones públicas

Edita `~/proyectos/boleteria/.env` y agrega o cambia estas líneas. El host de tiempo real va **sin** `https://`:

```env
APP_URL=https://<nombre>-8000.<region>.devtunnels.ms
REVERB_PUBLIC_HOST=<nombre>-8080.<region>.devtunnels.ms
REVERB_PUBLIC_PORT=443
REVERB_PUBLIC_SCHEME=https
```

Luego reinicia la aplicación:

```bash
docker compose restart app
```

### Paso 5. Prueba antes de que lleguen los demás

1. Abre la URL de la aplicación en tu celular (con datos móviles, no con tu Wi-Fi).
2. Entra con una cuenta y abre un evento.
3. Abre el mismo evento en otro dispositivo o en una ventana privada.
4. Reserva un asiento en uno y comprueba que en el otro aparece como no disponible **sin recargar**.
5. Espera a que venza la reserva y comprueba que vuelve a aparecer libre en los dos.

### Si el mapa no se actualiza sin recargar

1. **Revisa el host:** `REVERB_PUBLIC_HOST` debe ser la dirección del **8080** (no la del 8000), sin `https://` ni barra final.
2. **Revisa el puerto y el esquema:** `REVERB_PUBLIC_PORT=443` y `REVERB_PUBLIC_SCHEME=https`.
3. **Reinicia la aplicación** después de cambiar el `.env`: `docker compose restart app`.
4. **Revisa la consola del navegador** (F12) y busca errores de WebSocket.
5. **Comprueba el puerto 8080:** debe estar en **Public** en el panel Ports. Una respuesta 404 en la raíz de su dirección es normal, porque Reverb solo responde a conexiones WebSocket.

## Cambia las direcciones cada vez que recreas el túnel

Las direcciones de Dev Tunnels cambian cuando cierras el túnel y lo vuelves a abrir. Si eso pasa:

- Actualiza `APP_URL`, `REVERB_PUBLIC_HOST` con las nuevas direcciones.
- Reinicia la aplicación con `docker compose restart app`.
- Avisa a los estudiantes del enlace nuevo del 8000.

## Durante la presentación

- Los asientos se reservan por 20 segundos (si así lo dejaste). Cuenta con que alguien pierda la reserva; eso también muestra que el sistema funciona.
- Cada persona puede tener máximo 6 asientos por evento.
- Si el túnel se cae, vuelve al Paso 3 y revisa si las direcciones cambiaron (ver "Cambia las direcciones" más abajo). Docker no necesita reiniciarse.

## Después de la presentación

- Quita la visibilidad pública de los puertos o cierra el túnel en el panel Ports.
- Si ya no necesitas el acceso, detén el proyecto: `docker compose down`.
- Vuelve la duración de la reserva a 300 segundos si quieres dejarla como en el SRS.

## Riesgos a tener en cuenta

- Quien tenga la URL puede crear cuentas y reservar. No hay límite de cuentas nuevas.
- La base de datos no está expuesta a internet: su puerto no se publica en `docker-compose.yml`.
- Si el curso reserva al mismo tiempo, la reserva de 20 segundos se libera rápido. Es útil para mostrar la concurrencia.

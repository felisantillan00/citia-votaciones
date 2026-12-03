# Subir el sistema a Railway (entorno de prueba)

Guía paso a paso para dejar el sistema online y que otras personas lo prueben sin que tu PC esté prendida.
Railway toma el código de GitHub, arma la imagen con el `Dockerfile` del proyecto y le suma una base MySQL.
Cada vez que hagas `git push` a `main`, se actualiza solo.

Tiempo estimado: 15–20 minutos la primera vez.

> Los nombres de botones pueden variar un poco si Railway cambia su interfaz. La idea de cada paso es la misma.

---

## Antes de empezar: generar la clave de la app

En tu PC, dentro de la carpeta del proyecto:

```powershell
php artisan key:generate --show
```

Copiá lo que imprime (empieza con `base64:`). Lo vas a pegar en el paso 4 como `APP_KEY`.
Usá **una clave nueva para Railway**, no la de tu `.env` local.

---

## Paso 1 · Crear la cuenta

1. Entrá a **https://railway.com** y tocá **Login** → **Login with GitHub**.
2. Aceptá los permisos con tu cuenta de GitHub (`felisantillan00`).
3. Railway te ofrece un período de prueba con crédito. Revisá en **Account → Plans / Usage** cuánto crédito tenés y el precio vigente: para 12 días de prueba con poco tráfico debería alcanzar, pero conviene confirmarlo.

## Paso 2 · Crear el proyecto desde GitHub

1. En el panel, tocá **New Project** (o **+ New**).
2. Elegí **Deploy from GitHub repo**.
3. La primera vez te pide instalar la app de Railway en GitHub: tocá **Configure GitHub App**, elegí **Only select repositories** y marcá **citia-votaciones**. Guardá.
4. Volvé a Railway y elegí **felisantillan00/citia-votaciones**.

Railway crea un "servicio" (un recuadro en el lienzo) y empieza a construir. **Este primer intento va a fallar**: todavía no tiene la base ni las variables. Es normal, seguí.

## Paso 3 · Agregar la base de datos MySQL

1. En el lienzo del proyecto tocá **+ Create** (o **+ New**, arriba a la derecha).
2. Elegí **Database → Add MySQL**.
3. Aparece un segundo recuadro llamado **MySQL**. Esperá a que diga *Active* / *Online*.

No hace falta configurar nada más en la base: Railway genera usuario y contraseña solo.

## Paso 4 · Cargar las variables de la app

1. Tocá el recuadro de la app (**citia-votaciones**, no el de MySQL).
2. Andá a la pestaña **Variables**.
3. Tocá **Raw Editor** (editor de texto) y pegá esto completo:

```env
APP_NAME="CITIA Votaciones"
APP_ENV=production
APP_DEBUG=false
APP_KEY=PEGAR_ACA_LA_CLAVE_BASE64
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_TIMEZONE=America/Argentina/Buenos_Aires
PORT=8080

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_LIFETIME=480
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

ADMIN_NAME="Administración CITIA"
ADMIN_EMAIL=tu-correo@citialapampa.ar
ADMIN_PASSWORD=UNA_CLAVE_LARGA_Y_DIFERENTE

SEED_DEMO=true
```

4. Reemplazá:
   - `PEGAR_ACA_LA_CLAVE_BASE64` → la clave del paso previo (con el `base64:` incluido).
   - `ADMIN_EMAIL` y `ADMIN_PASSWORD` → el usuario con el que vas a entrar como administrador.
5. Tocá **Update Variables** / **Save**.

Qué significa lo que tiene `${{ }}`: son referencias que Railway completa solo. `${{MySQL.MYSQLHOST}}` toma el host de la base del paso 3 (si al recuadro de la base le cambiaste el nombre, cambiá `MySQL` por ese nombre). `${{RAILWAY_PUBLIC_DOMAIN}}` es la dirección pública que se crea en el paso 5.

`SEED_DEMO=true` carga la convocatoria de demostración (5 proyectos, 4 jurados con votos) **sólo si la base está vacía**. Si querés arrancar sin datos de ejemplo, borrá esa línea.

## Paso 5 · Generar la dirección pública

1. En el recuadro de la app, pestaña **Settings**.
2. Buscá la sección **Networking → Public Networking** y tocá **Generate Domain**.
3. Si pregunta el puerto, poné **8080**.
4. Te queda una dirección del tipo `citia-votaciones-production.up.railway.app`.

## Paso 6 · Desplegar y revisar

1. Railway vuelve a desplegar solo al guardar variables. Si no, en la pestaña **Deployments** tocá los tres puntos del último → **Redeploy**.
2. Abrí el despliegue y mirá **Deploy Logs**. Tiene que aparecer, en este orden:
   - `Running migrations` … `DONE`
   - `Administrador creado: …`
   - `CITIA Votaciones escuchando en el puerto 8080`
3. Cuando el despliegue diga **Success / Active**, abrí la dirección del paso 5.

Es normal ver al principio un par de líneas `Base de datos no disponible todavía, reintentando…`: la app espera a que MySQL termine de arrancar.

## Paso 7 · Preparar la prueba para tu jefe

1. Entrá con el `ADMIN_EMAIL` / `ADMIN_PASSWORD` que pusiste.
2. Si cargaste la demo, los jurados de prueba son `jurado1@demo.test` … `jurado4@demo.test` con clave `jurado1234`. **Esa clave está escrita en el repo**: antes de pasar el link, entrá a **Jurados → Editar** y poneles claves nuevas, o creá jurados con los correos reales de quienes van a probar.
3. Pasale a cada persona: la dirección, su correo y su clave. Desde el celular conviene que la agreguen a la pantalla de inicio (menú del navegador → *Agregar a pantalla de inicio*).

---

## Uso diario

| Quiero… | Cómo |
|---|---|
| Subir cambios | `git push` a `main`: Railway reconstruye y publica solo (2–4 min). |
| Ver errores | Recuadro de la app → **Deployments** → último → **Deploy Logs** / **HTTP Logs**. |
| Volver la base a cero con la demo | Recuadro **MySQL** → **Data** → borrar las tablas (o borrar y recrear el servicio MySQL), y **Redeploy** de la app. |
| Ver cuánto se gastó | **Account → Usage**. |
| Apagarlo al terminar la prueba | **Project Settings → Danger → Delete Project** (borra todo, incluida la base). |

## Si algo sale mal

| Síntoma en los logs | Causa probable |
|---|---|
| `ERROR: falta la variable APP_KEY` | No cargaste `APP_KEY` o quedó vacía. |
| `falta configurar la base de datos` / `faltan variables de la base` | No se pegaron las líneas `DB_*` del paso 4 en el servicio de la app. |
| Cambiaste variables y no pasa nada | Railway las deja pendientes: tocá **Deploy** en la barra de cambios de arriba del lienzo. |
| `no se pudo conectar a la base de datos` | El recuadro MySQL no está activo, o las referencias `${{MySQL.…}}` no coinciden con el nombre del servicio de la base. |
| *Application failed to respond* / 502 | El puerto del dominio (paso 5) no es el mismo que `PORT` (8080). |
| La página carga sin estilos o con enlaces `http://` | `APP_URL` no quedó con `https://${{RAILWAY_PUBLIC_DOMAIN}}`. |
| Falla el build | Copiá el final de **Build Logs** y revisalo (o pasáselo a quien te ayude). |

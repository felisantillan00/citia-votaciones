# CITIA · Votación de proyectos "El Polo Incuba"

Sistema web para que el jurado de la convocatoria **El Polo Incuba** (Centro de Incubación del Polo Científico Tecnológico de La Pampa) evalúe los proyectos postulados, y para que la administración vea el ranking final.

Pensado para usarse **desde el celular**.

## Roles

| Rol | Qué puede hacer |
|---|---|
| **Administrador** | Crear la convocatoria del año · ABM de proyectos · ABM de jurados · ABM de criterios y ponderaciones · abrir/cerrar la votación · ver avance por jurado · ver ranking (general y por categoría) · marcar proyectos seleccionados · exportar CSV |
| **Jurado** | Ver los proyectos de la convocatoria vigente y puntuar cada uno en los 6 criterios. Puede cambiar sus votos hasta que se cierre la votación. No ve los votos de los demás. |

## Cómo se calcula el puntaje

Según las Bases y Condiciones, cada jurado puntúa cada criterio del 1 (muy en desacuerdo) al 5 (muy de acuerdo).

| Criterio | Ponderación |
|---|---|
| C1 · Calidad y amplitud del equipo | 30 % (× 0,30) |
| C2 · Mercado objetivo y escalabilidad | 20 % (× 0,20) |
| C3 · Implementación y escalabilidad | 20 % (× 0,20) |
| C4 · Innovación | 15 % (× 0,15) |
| C5 · Impacto regional | 10 % (× 0,10) |
| C6 · Perspectiva de género e inclusión | 5 % (× 0,05) |

1. **Promedio por criterio:** `promedio_Cn = suma de los puntajes de Cn / cantidad de jurados que lo votaron` → siempre entre 1 y 5.
2. **Puntaje final:** `Σ promedio_Cn × peso_Cn` → también entre 1 y 5 (se muestra además como %).
3. **Desempate:** por el promedio de los criterios de mayor peso (C1, luego C2…).

Los criterios y pesos se pueden editar mientras la convocatoria está *en preparación*; la votación no se abre si los pesos no suman 100 %. La lógica está en [`app/Services/Ranking.php`](app/Services/Ranking.php).

## Ciclo de una convocatoria

1. **En preparación:** el admin carga proyectos, jurados y revisa criterios.
2. **Votación abierta:** los jurados votan (y pueden corregir).
3. **Cerrada:** el ranking queda fijo; se marcan los seleccionados y se exporta.

Se trabaja siempre sobre la **convocatoria más reciente**. Al crear la del año siguiente se puede borrar la anterior (opción por defecto) para guardar sólo la última, y copiar sus criterios.

## Entorno de prueba online (Railway)

Paso a paso en [docs/DEPLOY-RAILWAY.md](docs/DEPLOY-RAILWAY.md). Con la variable `SEED_DEMO=true` se carga la convocatoria de demostración si la base está vacía.

## Instalación con Docker (recomendado para el servidor)

Requisitos: Docker y Docker Compose.

```bash
cp .env.docker.example .env
# Editar .env: contraseñas de la base, ADMIN_EMAIL / ADMIN_PASSWORD y APP_URL
docker compose run --rm --no-deps app php artisan key:generate --show
# Pegar la clave que imprime en APP_KEY= dentro de .env
docker compose up -d --build
```

Queda en `http://servidor:8080` (cambiar con `APP_PORT`). En cada arranque se aplican las migraciones y, si no existe, se crea el administrador con `ADMIN_EMAIL` / `ADMIN_PASSWORD`. **Cambiá esa contraseña después del primer ingreso** (ícono de llave, arriba a la derecha).

Actualizar a una nueva versión:

```bash
git pull
docker compose up -d --build
```

Backup de la base:

```bash
docker compose exec db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" citia_votaciones' > backup.sql
```

Para publicarlo con HTTPS, poner delante un proxy (nginx, Caddy, Traefik o el que use CITIA) apuntando al puerto de la app.

## Desarrollo local (sin Docker)

Requisitos: PHP 8.3+, Composer, Node 20+.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder   # datos de prueba
php artisan serve
```

Usuarios de la demo: admin con `ADMIN_EMAIL`/`ADMIN_PASSWORD` del `.env`; jurados `jurado1@demo.test` … `jurado4@demo.test`, clave `jurado1234`.

Tests: `php artisan test`

## Stack

Laravel 13 · Blade · Tailwind CSS 4 · MySQL 8 (SQLite en desarrollo) · Docker (PHP 8.3 + Apache).
Paleta: blanco `#FFFFFF` (60 %), azul índigo `#3B45DB` (30 %), fucsia `#FC4BFB` (10 %). Tipografía Open Sans (servida localmente).

# Rawaa (رواء)

LoRaWAN sensor management platform: TTN v3 webhooks, Dragino DDS75 distance sensors, Filament admin panel.

Stack: Laravel 13, Filament 5, PHP 8.3+, PostgreSQL 16. The roadmap is in [PLAN.md](PLAN.md).

## Local development

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
docker compose -f docker-compose.dev.yml up -d --wait
```

```bash
php artisan migrate --seed
```

```bash
php artisan serve
```

Open http://localhost:8000/admin. The local-only demo admin is defined in `database/seeders/DatabaseSeeder.php`.

## TTN webhook

`POST /api/lorawan/webhook`, authenticated with `X-TTN-Secret` or `Authorization: Bearer`, using `TTN_WEBHOOK_SECRET`.
With `php artisan serve` running, send the sample uplink:

```bash
curl -i http://localhost:8000/api/lorawan/webhook -H "Content-Type: application/json" -H "X-TTN-Secret: $(grep '^TTN_WEBHOOK_SECRET=' .env | cut -d= -f2)" --data @tests/Fixtures/ttn_uplink_dds75.json
```

## Rehearse the production stack

```bash
docker compose -p rawaa-prodtest --env-file docker/local-test.env -f docker-compose.yml -f docker-compose.local.yml up -d --build --wait
```

Open http://localhost:8089/admin with the throwaway credentials in `docker/local-test.env`.

## Deploy on Dokploy

1. Point an A record for your domain at the Dokploy server.
2. Create a **Docker Compose** service, connect this Git repository, branch `main`, compose path `./docker-compose.yml`.
3. Enable **Isolated Deployments**, so the database is not on a network shared with other projects.
4. In **Environment**, paste `.env.dokploy.example` and fill in every value.
5. In **Domains**, add your domain for service `app`, container port `8080`, with HTTPS (Let's Encrypt).
6. Check **Preview Compose**: `app` and `db` must share a network. Then deploy.

The panel is in Arabic until the visitor switches it (top bar, or under the login form); set `APP_LOCALE=en` for English.
New texts use `__('English text')` and need an entry in `lang/ar.json`.

On start the `app` container runs the migrations, builds the caches and creates the first admin if no user exists.
The `scheduler` container prunes old webhook logs daily. A missing required variable stops the deployment.

Keep `APP_KEY` and `DB_PASSWORD` unchanged after the first deploy: the database volume keeps its original password.
Set up database backups for the `db` service before relying on the data.

## Connect The Things Network

In the TTN application: **Integrations > Webhooks > Add webhook > Custom webhook**.

- Webhook format: JSON
- Base URL: `https://<your-domain>/api/lorawan/webhook`
- Additional header: `X-TTN-Secret` = the value of `TTN_WEBHOOK_SECRET`
- Enabled event types: **Uplink message** only, with an empty path

## Maps

Leaflet 1.9.4 (BSD-2) is kept in `resources/vendor/leaflet` and published with `php artisan filament:assets`
(run it again after editing `resources/js/filament` or `resources/css/filament`). Map images come from
OpenStreetMap, so the viewer's browser contacts `tile.openstreetmap.org`; `RAWAA_MAP_TILES` points elsewhere.
"Use my current location" works only over HTTPS or on localhost.

## Checks

```bash
composer test
```

```bash
composer lint
```

```bash
composer analyse
```

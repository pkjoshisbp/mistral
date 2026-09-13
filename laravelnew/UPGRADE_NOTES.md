# Laravel 13 side-by-side upgrade

## Current state

- This directory runs Laravel 13.20 on PHP 8.3.
- The live `../laravel` directory, its `.env`, ISPConfig settings, and services have not been changed.
- This directory's `.env` is intentionally isolated: SQLite, logged mail, synchronous queues, and local Reverb on `127.0.0.1:18091`.
- Ratchet is no longer a project dependency here. The old widget WebSocket client methods were never invoked; the widget's working HTTP streaming path is unchanged.
- The live `widget-websocket.service` still runs the old Ratchet server from `../laravel`. Keep it available until the rollback window closes.

## Web test and cutover

1. Back up the production database and both application directories.
2. Prepare a production `.env` for this directory. Preserve the production `APP_KEY` and review database, mail, queue, cache, session, VAPID, API, payment, and Reverb values. Do not deploy the isolated staging `.env` as production.
3. In ISPConfig, point the site document root at `laravelnew/public` and select PHP 8.3. For a short test, revert both settings together to `laravel/public` and PHP 8.1.
4. From this directory, run:

   ```bash
   php8.3 composer install --no-dev --classmap-authoritative
   php8.3 artisan migrate --force
   npm ci
   npm run build
   php8.3 artisan optimize
   ```

5. Smoke-test the homepage, authentication, customer/admin Livewire screens, widget chat, payments, webhooks, mail, scheduled commands, and push notifications.
6. Reverb can be installed from `deploy/laravel-reverb.service`. Put it behind the site's TLS reverse proxy, set the public `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, and restricted `REVERB_ALLOWED_ORIGINS`, then verify its `/up` endpoint.
7. Disable the old `widget-websocket.service` only after the new application is accepted and rollback is no longer expected.

## Rollback

Stop the new Reverb service, restore the ISPConfig document root to `laravel/public`, select PHP 8.1, and keep or re-enable `widget-websocket.service`. The old application directory remains intact for this purpose.

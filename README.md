# Anysio hub

The home of all Anysio products. The hub owns:

- **Anysio accounts**: sign-in (password and passkeys), email verification, password resets, terms consent.
- **Companies** (organisations) and their members.
- **Products and plans**: Anysio PMS now, Anysio Social and others later.
- **Subscription billing**: invoices, payment proof upload, admin approval, daily renewals.
- **Single sign-on** for products (OAuth2 authorization code + PKCE, Laravel Passport) and a small
  server-to-server API (`/api/v1`, client credentials, scope `accounts`).

After signing in, a platform admin (for example admin@anysio.com) sees every Anysio product and
chooses which one to open. Everyone else goes straight to their own product (`product_user` lists
who may open what), or picks between their own products if they use more than one. Each product
still decides who may use it: Anysio PMS only lets in people who have a PMS account.

Products keep their own data. They receive account changes through signed webhooks
(`X-Anysio-Signature: t=<unix time>,v1=<hmac_sha256(secret, "t.body")>`).

Stack: Laravel 12, PHP 8.2+, Blade + Alpine + Tailwind, Vite. Design follows
[docs/design/anysio-theme.md](docs/design/anysio-theme.md), the same theme as Anysio PMS.

## Local setup (Docker)

Runs together with the Anysio PMS Docker setup. The full Windows guide is
`docs/docker/local-development.md` in the PMS repository; in short:

    docker network create anysio-dev        (once per computer, shared with PMS)
    mkcert -cert-file docker/certs/anysio-hub.local.pem -key-file docker/certs/anysio-hub.local-key.pem anysio-hub.local
    copy "%LOCALAPPDATA%\mkcert\rootCA.pem" docker\certs\mkcert-rootCA.crt   (path from `mkcert -CAROOT`)
    (start Anysio PMS first: its `edge` container answers https://anysio-hub.local on port 443)
    docker compose up -d --build
    docker compose exec app composer install
    docker compose exec app php artisan migrate --seed
    npm install && npm run build     (on Windows, as before)

Needs `127.0.0.1 anysio-hub.local` in the Windows hosts file.

Services: `app` (Apache + PHP 8.4 like the live server, https://anysio-hub.local through the PMS
front door, or directly on `HUB_HTTPS_PORT`, default 8443), `queue` (webhooks), `scheduler`
(renewals), `mysql` (MariaDB 10.11 like the live server, host port `HUB_DB_FORWARD_PORT`,
default 3307). Change versions with `PHP_VERSION` and `HUB_DB_IMAGE` in `.env`. Run artisan with
`docker compose exec app php artisan ...`; tests with `docker compose exec app php vendor/bin/phpunit`.
Inside the containers `DB_HOST=mysql`, `PMS_DB_HOST=host.docker.internal` and Mailpit settings
override `.env`. Emails appear in Mailpit at http://localhost:8025 (PMS stack).

## Local setup (XAMPP, old)

    composer install
    npm install && npm run build
    copy .env.example .env          (cp on Linux/macOS)
    php artisan key:generate
    php artisan passport:keys

Create an empty MySQL database `anysio_hub`, set `DB_*` in `.env`, then:

    php artisan migrate --seed      # tables + the PMS and Social products
    php artisan hub:make-admin you@example.com   # after registering, makes you platform admin

Point a local site (for example `https://anysio-hub.local`) at `public/`, set `APP_URL`,
`PASSKEY_ORIGIN` (same address) and `PASSKEY_RP_ID` (host only, e.g. `anysio-hub.local`).

## Connect Anysio PMS

    php artisan hub:product-client pms --url=https://anysio-pms.local

It prints the `HUB_URL`, `HUB_CLIENT_ID`, `HUB_CLIENT_SECRET` and `HUB_WEBHOOK_SECRET` lines for
the PMS `.env`. Run it again to rotate the secrets. See `docs/hub/switch-to-hub.md` in the PMS repo.

## Copy accounts from PMS

Set `PMS_DB_*` in `.env` to the PMS database (read only), then:

    php artisan hub:import-pms --dry-run    # shows what would be copied, changes nothing
    php artisan hub:import-pms              # copies, keeping the same ids and password hashes

It copies login users (admins, staff, and tenants/owners who agreed to the terms), terms and
privacy documents with consents, companies and members, packages as plans, subscriptions and
subscription invoices, then writes `users.hub_user_id` in PMS. It is safe to run again: rows are
updated by id, and an existing hub account with the same email is linked, not duplicated.
Passkeys are not copied (they belong to the PMS address); people add them again on the hub.

## Background work (required in production)

    php artisan queue:work          # sends product webhooks (retries up to 6 times)
    php artisan schedule:run        # every minute from cron; runs subscriptions:renew daily at 01:00

## Tests

    php artisan test

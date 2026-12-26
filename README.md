# Anysio hub

The home of all Anysio products. The hub owns:

- **Anysio accounts**: sign-in (password and passkeys), email verification, password resets, terms consent.
- **Companies** (organisations) and their members.
- **Products and plans**: Anysio PMS now, Anysio Social and others later.
- **Subscription billing**: invoices and daily renewals. Customers pay and upload their proof in the product; Anysio admins review and record payments under **Admin -> Invoices**.
  The bank account and DuitNow QR they pay into are set under **Admin -> Payment details** (`HUB_BILLING_*` applies until then).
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

### Real emails on this computer

By default every email the hub sends goes to Mailpit, so nobody gets a test email by mistake. To send
real emails (for example to test an invitation on your own phone), add your mail server to `.env`:

```dotenv
DOCKER_MAIL_HOST=smtp.example.com
DOCKER_MAIL_PORT=587
DOCKER_MAIL_SCHEME=null
DOCKER_MAIL_USERNAME=you@example.com
DOCKER_MAIL_PASSWORD='your-smtp-password'
```

Use `DOCKER_MAIL_PORT=465` with `DOCKER_MAIL_SCHEME=smtps` if your provider asks for SSL. Keep the
password in single quotes. `MAIL_FROM_ADDRESS` must be an address that server may send from. Then
run `docker compose up -d` (app, queue and scheduler restart). Remove the lines and run it again to go
back to Mailpit. While they are set, every hub email reaches a real inbox, including emails to
people imported from PMS. Anysio PMS itself still sends to Mailpit.

## Local setup (XAMPP, old)

    composer install
    npm install && npm run build
    copy .env.example .env          (cp on Linux/macOS)
    php artisan key:generate
    php artisan passport:keys

Create an empty MySQL database `anysio_hub`, set `DB_*` in `.env`, then:

    php artisan migrate --seed      # tables + the PMS, Social and Web products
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
privacy documents with consents, companies and members, packages as plans, subscriptions,
subscription invoices and their payments, then writes `users.hub_user_id` in PMS. It is safe to run
again: rows are updated by id, and an existing hub account with the same email is linked, not duplicated.

Payments: what PMS already settled becomes an approved payment (paid invoices keep their real payment
date and are never billed again). A receipt still waiting for review in PMS on an unpaid invoice becomes
a pending payment under **Admin -> Payments**; its file is copied from `PMS_STORAGE_PATH` (the PMS
`storage/app/private` folder; Docker mounts `../Anysio/storage/app/private`, or set `PMS_STORAGE_DIR`).
Receipts on invoices that are already paid are left out. Running again never undoes what the hub did
since: a renewal, a paid invoice or a reviewed payment stays as it is.
Passkeys are not copied (they belong to the PMS address); people add them again on the hub.

Then send the invoices to PMS once, so customers see them there (later changes are sent by themselves):

    php artisan hub:push-invoices pms

## Subscription invoices

Buttons, form fields, modals, dropdowns and table headers come from the shared package **anysio/ui**
(folder `../anysio-ui`, beside this project), the same files Anysio PMS uses. Change them there, not here;
its README says how. Docker mounts the folder and Composer links it into `vendor/anysio/ui`.

The hub is for Anysio platform admins. **Admin -> Invoices** is the same page as **Billing -> Invoices** in
Anysio PMS, for every account's subscription invoices: the same table (documents, user details, period, due
date, amounts, status, actions, remarks), the same invoice and receipt preview with **Print**, **View Payment
Proof**, **Record Payment** (amount, payment date, method and reference as in PMS; when the customer sent a
proof, confirming approves it), **Void** with a reason, and **View Statement**. **Reject Proof** is hub only,
so a wrong proof never waits forever. Voiding a paid invoice keeps the payments and their receipts and does
not shorten the subscription: the hub has no wallet, so a refund is arranged by hand.

Customers pay in the product. Each invoice change is sent to the product as an `invoice.updated` webhook
(invoice plus its payments), and the product keeps a copy. A receipt uploaded in the product is sent to
`POST /api/v1/accounts/{user}/invoices/{invoice}/payments` (product token, `accounts` scope; fields `id`,
`reference`, `proof`) and waits under **Admin -> Payments**. Approving it renews the subscription, which the
product hears through `subscription.updated`.

Invoices and receipts print with the product's own layouts. PMS sends the active **Invoice** and **Receipt**
templates of admin@anysio.com, with the company details it prints, to `PUT /api/v1/document-templates`
(product token, `accounts` scope) each time one is saved or activated; run `php artisan hub:push-templates`
in PMS to send them by hand. Every version is kept: an invoice keeps the layout it was issued with, and a
receipt the one in use when the payment was approved. Without templates the hub shows its own plain invoice
and receipt.

## Visitor country (prices and billing country)

Product prices are shown for the country the visitor's **IP address** is in, and that country is saved on the
account at sign-up (`users.country`, source `ip`). People can't pick another country, so nobody can sign up at a
cheaper country's price. Only a platform admin can change it (Admin -> Accounts -> account, source `admin`).

- Download the IP-to-country database once, then the scheduler refreshes it monthly:
  `docker compose exec app php artisan hub:geoip-update` (DB-IP Lite by default, saved to
  `storage/app/geoip/country.mmdb`; set `HUB_GEOIP_DOWNLOAD_URL` / `HUB_GEOIP_DATABASE` to use another, e.g. MaxMind GeoLite2).
- Behind Cloudflare you can use its header instead: `HUB_GEO_COUNTRY_HEADER=CF-IPCountry`. Only set it when every
  request passes through Cloudflare, because anyone can send that header.
- Behind a proxy or load balancer, set `TRUSTED_PROXIES` so the visitor's real IP is used.
- On localhost or in Docker the address is private (127.0.0.1, 172.x), so no database can place it and the
  standard (US) price shows. For local development set `HUB_GEO_LOCAL_COUNTRY=MY` (your country) to see that
  country's prices. It only applies to private addresses and is ignored when `APP_ENV=production`.
- A product's own sign-up form sends the customer's IP as `ip_address` to `POST /api/v1/accounts/register`.

## Package codes and country prices

- **Package code:** a plan's own code (`plans.ref_code`, e.g. `WEB-MONTHLY`) that anyone can type at sign-up.
  Untick "Anyone can use the plan code" on a plan to allow only issued codes.
- **Issued codes:** Admin -> Products -> product -> Package codes makes random codes (`AW-7KQ4-M9XD`) that are
  single use by default and can expire, be tied to an email or country, and carry a special price (e.g. the
  ANYSIO offer), a discount or more free days. Every code goes through `PlanCodeService` (same error for any
  invalid code, 10 tries per 10 minutes per IP/account, single-use codes locked while used).
- **Country prices:** a plan's "Prices by country" (`plan_prices`, amounts in the currency's smallest unit). The
  account's country (from its sign-up IP) picks the price; `*` is for every other country; with no rows the plan's
  RM price is used (PMS). The price is copied onto the subscription when it starts. `php artisan db:seed --class=ProductSeeder`
  creates Anysio Web's `WEB-MONTHLY` plan from `config/product_pricing.php` once.
- **Free trial:** `plans.trial_days` (Anysio Web: 30). Status `trialing` until `trial_ends_at`; the first invoice is
  issued `HUB_RENEWAL_NOTICE_DAYS` before it ends and paying starts the paid period when the trial ends. One free
  trial per person and product.
- **One trial per business** (`TrialGuard`): a new account on the same mailbox (`name+1@`, dots in Gmail) gets no second
  trial. Before a website goes live, Web sends its address, phone numbers and emails to
  `POST accounts/{user}/subscriptions/{subscription}/trial-claims`; in a trial it is refused when another account already
  used one of them. `POST .../invoice` lets the customer pay early; after a refusal the paid period starts on payment.
  Values are stored as HMACs with `APP_KEY` (`trial_claims`): changing that key forgets them. IP addresses are not used.
  Exception for a genuine customer: Admin -> Subscriptions -> subscription -> "Allow the free month".
- **Prepared by Anysio:** a subscription that is `trialing` with no `end_date` and no `trial_ends_at` has not started its free
  trial, so nothing runs out. When the customer takes over, set their email under Users and press Admin -> Subscriptions ->
  subscription -> "Start free trial today".
- **Managing inside the product:** Users and Subscriptions link to the product's own admin page for that subscription
  (`hub.product_admin_paths`; Anysio Web: `/admin/websites/{reference}`). The same platform admin account signs in there;
  products are told when `is_platform_admin` changes.
- **One subscription per website:** `subscriptions.reference` is the product's own id (Anysio Web site id), `label`
  its name. PMS keeps `''`, one per person. Product API: `GET plan-codes/{code}`, `GET|POST accounts/{user}/subscriptions`,
  `PATCH accounts/{user}/subscriptions/{subscription}`.
- **Prepared accounts** (`PreparedAccountService`, `POST accounts/prepare`): Anysio sets up a website for a business before it
  signs up. The account has a placeholder address (`...@no-email.invalid`), no password and no accepted terms, so nobody can sign in and
  no email goes out. Its subscription is `trialing` without an end date: no invoice and no expiry until the free month
  is started. To hand it over, enter the real email in Admin -> Users, email the password link, and start the free month.

## Background work (required in production)

    php artisan queue:work          # sends product webhooks (retries up to 6 times)
    php artisan schedule:run        # every minute from cron; runs subscriptions:renew daily at 01:00

## Tests

    php artisan test

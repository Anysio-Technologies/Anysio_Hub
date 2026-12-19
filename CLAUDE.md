# Anysio Hub

The home of all Anysio products: accounts (password + passkeys), companies and members, products and plans,
subscription billing (invoices, payments, daily renewals), and single sign-on for products
(Laravel Passport, OAuth2 + PKCE) plus a server-to-server API (`/api/v1`, client credentials, scope `accounts`).
Products: Anysio PMS (`../Anysio`) and Anysio Social (`../Anysio_Sosial_Media_Management`).
Stack: Laravel 12, Blade + Alpine + Tailwind, Vite. Shared UI package `anysio/ui` (`../anysio-ui`).

`README.md` has setup, commands and the billing flow in full: read only the part the task needs.

## Always

- Save tokens: open only files the task needs, search with Grep instead of reading whole folders,
  don't re-read unchanged files, don't print long logs or test output. Never skip needed checks to save tokens.
- Reuse existing components, services and patterns. Small, focused changes; no unrelated refactors.
- Never say tests passed unless you ran them. Run the matching test in `tests/` first, not the whole suite.
- No destructive operations (deleting data, dropping tables, force-push) without approval.
- Report briefly: what changed, which tests ran, what is left.

## How the hub works (where to look)

- Products keep their own data. The hub tells them about changes with signed webhooks
  (`X-Anysio-Signature: t=<unix time>,v1=<hmac_sha256(secret, "t.body")>`):
  `WebhookSigner`, `ProductWebhookService`, job `SendProductWebhook`, `AccountChangeObserver`.
  Events include `invoice.updated` and `subscription.updated`. A change here can break PMS or Social:
  check what the product expects before changing a payload (`Support/AccountPayload`).
- Product API: `app/Http/Controllers/Api/V1`, guarded by `AuthenticateProduct`.
- Billing: `SubscriptionService`, `Money`, `SubscriptionInvoicePolicy`, command `RenewSubscriptions`
  (daily at 01:00). Admin -> Invoices matches PMS Billing -> Invoices: keep them consistent.
  Money must stay auditable: never bill a paid invoice twice; voiding keeps payments and receipts.
- Admin pages: `routes/web.php` `admin` group with `EnsurePlatformAdmin`. Other pages need `auth` + `verified`.
- PMS import: command `ImportPms` (always offer `--dry-run` first; it reads the PMS database).

## UI (every Anysio system looks the same)

- Theme: `docs/design/anysio-theme.md` (read only the section you need). Indigo is the only brand colour;
  buttons, labels, table headers and badges uppercase. Dates shown `dd/mm/yyyy`. Currency `RM 1,234.00`.
- Shared components come from `anysio/ui`: change them in `../anysio-ui` (bump its version), never by
  copying into `resources/views/components/`.

## Running

Docker (with the PMS stack running first): `docker compose exec app php artisan ...`,
tests `docker compose exec app php vendor/bin/phpunit --filter <TestName>`.
Background work: `queue` container sends webhooks, `scheduler` runs renewals. Emails go to Mailpit (http://localhost:8025).

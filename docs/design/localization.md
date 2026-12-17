# Localization design (Hub, PMS, Social)

How every Anysio system shows its screens, emails and website in the customer's language.
Status: **proposal**. Nothing here is built yet.

## 1. Where we are today

| System | Translation files | Text wrapped in `__()` | Default locale | Timezone |
|---|---|---|---|---|
| Hub | none | ~15 calls (almost all text is plain English) | `en` | `UTC` |
| PMS (`../Anysio`) | none | ~390 calls (English sentences as keys) | `en` | `Asia/Kuala_Lumpur` |
| Social | none | 0 | `en` | `Asia/Kuala_Lumpur` |
| `anysio/ui` | none | 2 | - | - |

- No user has a language setting, and products are not told one.
- `Money::format()` always gives `RM 1,234.00`, and dates are always `dd/mm/yyyy`.
- The public site uses the Figtree font, which has no Chinese characters.

## 2. Goals

1. A customer picks a language once and every Anysio system uses it: Hub, PMS, Social, emails and invoices.
2. Visitors to the public website can switch language without signing in.
3. One way of working in all repositories, so a translator can work without knowing the code.
4. English stays complete. A missing translation falls back to English and never shows a broken key.

**Not in scope:** translating what customers type (property names, posts, remarks), right-to-left languages, and currencies other than RM.

## 3. Languages

| Code | Shown in the switcher as | Notes |
|---|---|---|
| `en` | English | Default and fallback. Every string exists here first. |
| `ms` | Bahasa Melayu | |
| `zh_CN` | 中文 (简体) | Needs a Chinese font (see 9). |

The switcher shows each language in its own name, never translated ("中文", not "Chinese").
More languages later only need new files (see 4) and one line in `config/hub.php`:

```php
// config/hub.php
'locales' => ['en' => 'English', 'ms' => 'Bahasa Melayu', 'zh_CN' => '中文'],
```

## 4. How text is written in code

We use Laravel's **JSON translation files with the English sentence as the key**. PMS already writes `__('Customer Service')`, so it carries on unchanged.

```blade
<h1>{{ __('Book a demo') }}</h1>
<p>{{ __('Welcome back, :name', ['name' => $user->name]) }}</p>
{{ trans_choice(':count room|:count rooms', $rooms) }}
```

```
lang/
  ms.json        {"Book a demo": "Tempah demo", "Welcome back, :name": "Selamat kembali, :name"}
  zh_CN.json     {"Book a demo": "预约演示", ...}
  ms/validation.php   (Laravel's own messages, from the laravel-lang package)
  zh_CN/validation.php
```

Rules:
- **No `en.json`.** The key is the English text.
- **Whole sentences only, with placeholders.** Never glue pieces together like `__('Invoice').' '.__('paid')`, because word order differs between languages.
- **Plurals:** use `trans_choice`.
- **Long marketing content** (`config/product_pages.php`) moves to `lang/{locale}/product_pages.php`. Each language gets its own full copy of the arrays, read with `__('product_pages.pms')`. Paragraphs are easier to translate as a whole than as hundreds of JSON keys.
- **Shared components:** `anysio/ui` ships its own `lang/*.json` and loads them in its service provider (`loadJsonTranslationsFrom`). Every product then gets those translations with the package, with no copying.
- **What stays in English:** database values such as statuses (`paid`, `coming_soon`), webhook event names, API field names and logs. Only their *labels* are translated, for example in `<x-ui.badge>`: `__(Str::headline($status))`.

## 5. Choosing the language for a request

A middleware, `SetLocale`, runs on every web request. The first match wins:

1. **Signed-in user:** `users.locale`.
2. **`?lang=ms` in the URL:** used for the public site, links in emails and the switcher. The choice is then saved in a cookie.
3. **The `locale` cookie.**
4. **The browser's `Accept-Language` header**, if it matches one of our languages.
5. **`en`.**

Choosing a language in the switcher while signed in also saves it to `users.locale`.

The same middleware, copied into PMS and Social, uses the product's own copy of the user's `locale` (see 6).

## 6. One setting across products

The **Hub owns the setting**, just as it owns the name and email.

- **Database:** a new nullable `users.locale` column (`string(10)`). Null means "not chosen yet", and steps 2–5 above apply.
- **Where it's set:**
  - the language picker on Hub → Profile and in the site header;
  - registration, which saves the language the visitor is using at the time.
- **Telling products** (additive, so nothing breaks):
  - `AccountPayload` gets `'locale' => $user->locale ?? config('app.locale')`.
  - It goes out with `/api/v1/me`, `/api/v1/accounts/{user}` and the existing account webhook, which `AccountChangeObserver` already sends when a user changes.
  - PMS and Social store it on their local user, the same way they store the name.
  - Before shipping, check that PMS and Social ignore unknown payload fields (CLAUDE.md: check what the product expects).
- **Changing it from inside a product:** the product's language menu links to `https://hub/locale/{code}?return=<product url>`. The Hub saves the choice, sends the webhook and redirects back. The Hub stays the only place that writes it, and no new API is needed.
- **SSO:** after sign-in the product reads `locale` from `/api/v1/me`, so the right language appears on the first screen.

## 7. Emails, notifications, PDFs and queued work

- **`User` implements `HasLocalePreference`** (`preferredLocale()` returns `locale`). Laravel then sends every notification in the user's language, including queued ones like `ProductAccessGranted` and `SetPasswordInvitation`.
- **Jobs and commands** (renewals at 01:00, webhooks) have no request. Anything they render for a person goes through a notification, so the rule above covers it.
- **Invoices and receipts (PDF):** render with `App::withLocale($user->preferredLocale(), fn () => ...)`.
- **Webhook payloads** stay English: they are for machines.

## 8. Numbers, dates and money

These do **not** change with language. That keeps invoices auditable and matches PMS.

| Thing | Every language |
|---|---|
| Money | `RM 1,234.00` (`Money::format`) |
| Dates | `dd/mm/yyyy` |
| Times | `g:i a`, in `Asia/Kuala_Lumpur` |

Only month and day *names*, where a screen spells them out, use `translatedFormat()`. For example, "17 Disember 2026" or "2026年12月17日". The Hub's `app.timezone` should change from `UTC` to `Asia/Kuala_Lumpur`, but that is a separate change (it affects the renewal schedule).

## 9. UI and theme

- **Switcher:**
  - Public site: a small globe button in the header next to Book a demo, with a menu of the three languages.
  - Signed-in pages: the same menu in the user dropdown, and a Language field on Profile.
- **Chinese font:** add `'Noto Sans SC'` as a fallback after Figtree (`font-family: Figtree, 'Noto Sans SC', ui-sans-serif, system-ui, sans-serif`), loaded only when the locale is `zh_CN`.
- **Uppercase:** the theme rule (buttons, labels, badges uppercase) stays. It does nothing to Chinese, which is fine. In Malay, uppercase is fine.
- **Room for longer text:** Malay is often 20–30% longer than English. Buttons must wrap or grow, never cut text off. Check the header (it already hides links under 900px) and the table headers.
- **`<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">`** in every layout, for screen readers and the browser.

## 10. Public website and search engines

- **Same URLs plus `?lang=`**, for example `/products/pms?lang=ms`, rather than `/ms/products/pms`. That keeps the routes simple.
- **Each page lists its versions** so Google shows the right one:
  ```html
  <link rel="alternate" hreflang="en" href="https://hub/products/pms">
  <link rel="alternate" hreflang="ms" href="https://hub/products/pms?lang=ms">
  <link rel="alternate" hreflang="zh-Hans" href="https://hub/products/pms?lang=zh_CN">
  ```
- **Messages sent to us** (the WhatsApp texts in `DemoController`) are translated too, so a Chinese visitor's prefilled message is in Chinese.

## 11. Keeping translations complete

- **Missing-key check:** an artisan command, `hub:lang-check`, lists every `__('...')` string in `app/` and `resources/views/` that is missing from `ms.json` or `zh_CN.json`. It prints the list and exits non-zero, so it can run in CI. The same command goes into PMS and Social.
- **In tests:** a feature test renders the home page in each locale and asserts no raw key such as `product_pages.` appears.
- **Who translates:** English is written by developers. A Claude pass drafts `ms` and `zh_CN`, then a native speaker reviews each release, especially legal or billing text (invoices, terms, emails).

## 12. Rollout

| Phase | What | Where |
|---|---|---|
| 1 | `users.locale`, `SetLocale` middleware, switcher, `HasLocalePreference`, `locale` in `AccountPayload` | Hub |
| 2 | Wrap all Hub text in `__()`. Move `product_pages` to `lang/`. Add `ms` and `zh_CN` files. `hub:lang-check` | Hub, `anysio/ui` |
| 3 | Read `locale` from SSO and webhooks, add the middleware, translate the ~390 strings already wrapped, then wrap the rest | PMS |
| 4 | Same as phase 3 (starts from 0 wrapped strings, so it's the biggest) | Social |
| 5 | Emails and PDF invoices in all three languages, with a native-speaker review | All |

Phase 1 is safe to ship alone: with no translation files, everything still shows in English.

## 13. Open questions

1. Are English, Bahasa Melayu and Simplified Chinese the right three? Is Traditional Chinese or Tamil needed?
2. Should invoices follow the customer's language, or always be English for accounting?
3. Who reviews Malay and Chinese text before release?

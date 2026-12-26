<?php

return [
    // Days before a subscription ends that its renewal invoice is issued.
    'renewal_notice_days' => (int) env('HUB_RENEWAL_NOTICE_DAYS', 7),

    // Days a new subscription invoice stays payable.
    'invoice_due_days' => (int) env('HUB_INVOICE_DUE_DAYS', 7),

    'invoice_prefix' => env('HUB_INVOICE_PREFIX', 'SUB'),

    // Languages people can choose, each shown in its own name. English is the default and fallback.
    // See docs/design/localization.md.
    'locales' => ['en' => 'English', 'ms' => 'Bahasa Melayu', 'zh_CN' => '中文'],

    // WhatsApp number (country code, digits only). "Book a demo" opens a chat with it for products
    // that have no self-service demo (see product_pages.*.demo).
    'whatsapp' => env('HUB_WHATSAPP', '601110880912'),

    // Request header that carries the visitor's country (ISO 3166 alpha-2) from the proxy in front
    // of the Hub, e.g. CF-IPCountry behind Cloudflare. Only set it when every request comes through
    // that proxy: otherwise anyone could send the header. See App\Services\Geo\IpCountry.
    'geo_country_header' => env('HUB_GEO_COUNTRY_HEADER'),

    // Local development only: on your own computer (or in Docker) the Hub sees a private address
    // such as 127.0.0.1 or 172.18.0.1, which no IP database can place. This country is used for
    // those addresses so you see the prices your customers see. Ignored in production.
    'geo_local_country' => env('HUB_GEO_LOCAL_COUNTRY'),

    // IP-to-country database (.mmdb) used when there is no proxy header. The country decides which
    // prices a visitor sees and is saved on the account at sign-up for billing. `hub:geoip-update`
    // downloads it monthly; {year} and {month} in the URL are filled in. Default: DB-IP Lite
    // (CC BY 4.0, so the pricing section credits DB-IP).
    'geoip' => [
        'database' => env('HUB_GEOIP_DATABASE') ?: storage_path('app/geoip/country.mmdb'),
        'download_url' => env('HUB_GEOIP_DOWNLOAD_URL') ?: 'https://download.db-ip.com/free/dbip-country-lite-{year}-{month}.mmdb.gz',
        // Credit line under the prices; empty when using a database that needs none.
        'attribution' => env('HUB_GEOIP_ATTRIBUTION', 'DB-IP'),
        'attribution_url' => env('HUB_GEOIP_ATTRIBUTION_URL', 'https://db-ip.com'),
    ],

    // PMS storage/app/private folder. `hub:import-pms` copies receipts still waiting for review from here.
    'pms_storage_path' => env('PMS_STORAGE_PATH'),

    // Where customers pay, until a platform admin saves Admin > Payment details (App\Models\PaymentDetail).
    'billing' => [
        'company' => env('HUB_BILLING_COMPANY', 'Anysio'),
        'bank_name' => env('HUB_BILLING_BANK_NAME'),
        'bank_account_name' => env('HUB_BILLING_BANK_ACCOUNT_NAME'),
        'bank_account_no' => env('HUB_BILLING_BANK_ACCOUNT_NO'),
    ],

    // Account types a new customer picks per product; the key is sent to the product as account_role.
    'product_roles' => [
        'pms' => [
            'agentAdmin' => 'Property agent or management company',
            'ownerAdmin' => 'Property owner managing my own properties',
        ],
    ],

    // Add-ons an admin can switch on per subscription; the keys are sent to the product as features.
    'product_features' => [
        'pms' => [
            'smart_scan' => 'Smart Scan (read meter photos)',
        ],
    ],

    // The product's own admin page for one subscription, opened from Users and Subscriptions. {reference} is the
    // subscription's reference (Anysio Web: the website id). Optional.
    'product_admin_paths' => [
        'web' => '/admin/websites/{reference}',
    ],

    // What each product's own sign-up form asks for, shown where people choose a product. Optional.
    'sign_up_asks' => [
        'pms' => [
            'Whether you are an owner, tenant or agent',
            'Your plan code, or your IC number',
            'Your name, email and a password',
        ],
    ],

    // Webhook requests older than this are refused by products (replay protection).
    'webhook_tolerance_seconds' => 300,
];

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
    // of the Hub, e.g. CF-IPCountry behind Cloudflare. Only used to pick which prices to show.
    'geo_country_header' => env('HUB_GEO_COUNTRY_HEADER'),

    // PMS storage/app/private folder. `hub:import-pms` copies receipts still waiting for review from here.
    'pms_storage_path' => env('PMS_STORAGE_PATH'),

    // Shown on invoices and the billing page for bank transfers.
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

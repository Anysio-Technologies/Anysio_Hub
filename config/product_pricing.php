<?php

/*
 * Packages shown on a product's public page (/products/{key}), keyed by the product's `key`.
 * Display only: what a customer is billed is still the Hub plan they subscribe to.
 *
 * Each package has one price per country (ISO 3166 alpha-2), in that country's currency, at the
 * NORMAL price. Offer prices are never shown here. `default_country` is used for a visitor whose
 * country has no price of its own. Amounts are whole units of the currency (250 = RM 250.00).
 */

return [

    // How each currency is written. Currencies not listed use their ISO code and 2 decimals.
    'currencies' => [
        'MYR' => ['prefix' => 'RM ', 'decimals' => 2],
        'IDR' => ['prefix' => 'Rp ', 'decimals' => 0],
    ],

    // Country names for the country picker.
    'countries' => [
        'AU' => 'Australia',
        'CA' => 'Canada',
        'FJ' => 'Fiji',
        'HK' => 'Hong Kong',
        'IN' => 'India',
        'ID' => 'Indonesia',
        'JM' => 'Jamaica',
        'KE' => 'Kenya',
        'MY' => 'Malaysia',
        'MT' => 'Malta',
        'NZ' => 'New Zealand',
        'NG' => 'Nigeria',
        'PH' => 'Philippines',
        'SG' => 'Singapore',
        'ZA' => 'South Africa',
        'LK' => 'Sri Lanka',
        'TH' => 'Thailand',
        'GB' => 'United Kingdom',
        'US' => 'United States',
    ],

    'web' => [
        'default_country' => 'US',
        'packages' => [
            [
                'key' => 'website',
                // The Hub plan customers get with this package. Once it exists its country prices (Admin ->
                // Products -> Anysio Web -> plan) are shown here, so the page and the invoice always agree.
                // The prices below are the starting values the ProductSeeder copies into it.
                'plan' => 'WEB-MONTHLY',
                'name' => 'Website plan',
                'text' => 'One information website or landing page for your business, built and managed by you.',
                'interval' => 'month',
                'trial' => 'First month free',
                'trial_days' => 30,
                'features' => [
                    'Build your own pages from ready-made sections',
                    'Modern templates that work on phones and computers',
                    'Your own public link to share with customers',
                    'Contact, WhatsApp and map buttons',
                    'Hosting, https and security updates included',
                    'Change your details whenever you like',
                ],
                // From websites-to-improve.csv, normal monthly price per country.
                'prices' => [
                    'AU' => ['currency' => 'AUD', 'amount' => 129],
                    'CA' => ['currency' => 'CAD', 'amount' => 129],
                    'FJ' => ['currency' => 'FJD', 'amount' => 199],
                    'HK' => ['currency' => 'HKD', 'amount' => 990],
                    'IN' => ['currency' => 'INR', 'amount' => 4999],
                    'ID' => ['currency' => 'IDR', 'amount' => 750000],
                    'JM' => ['currency' => 'USD', 'amount' => 99],
                    'KE' => ['currency' => 'KES', 'amount' => 8000],
                    'MY' => ['currency' => 'MYR', 'amount' => 250],
                    'MT' => ['currency' => 'EUR', 'amount' => 69],
                    'NZ' => ['currency' => 'NZD', 'amount' => 129],
                    'NG' => ['currency' => 'NGN', 'amount' => 45000],
                    'PH' => ['currency' => 'PHP', 'amount' => 2500],
                    'SG' => ['currency' => 'SGD', 'amount' => 199],
                    'ZA' => ['currency' => 'ZAR', 'amount' => 699],
                    'LK' => ['currency' => 'LKR', 'amount' => 12000],
                    'TH' => ['currency' => 'THB', 'amount' => 2500],
                    'GB' => ['currency' => 'GBP', 'amount' => 69],
                    'US' => ['currency' => 'USD', 'amount' => 129],
                ],
            ],
        ],
    ],

];

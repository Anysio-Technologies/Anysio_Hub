<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/** The Anysio product list. Safe to run again: it never overwrites edits made in Admin. */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::firstOrCreate(['key' => 'pms'], [
            'name' => 'Anysio PMS',
            'tagline' => 'Property and room rental management',
            'description' => 'Manage properties, units, rooms, tenants, owners, leases, invoices, utilities and maintenance in one place.',
            'url' => env('HUB_PMS_URL'),
            'status' => Product::STATUS_LIVE,
            'sort_order' => 1,
        ]);

        Product::firstOrCreate(['key' => 'social'], [
            'name' => 'Anysio Social',
            'tagline' => 'Social media platform management',
            'description' => 'Plan, publish and track your social media accounts from one dashboard.',
            'status' => Product::STATUS_COMING_SOON,
            'sort_order' => 2,
        ]);

        Product::firstOrCreate(['key' => 'web'], [
            'name' => 'Anysio Web',
            'tagline' => 'Build your own website with your own data',
            'description' => 'Create, design and manage your own business website, and share it at its own public link. First month free.',
            'url' => env('HUB_WEB_URL'),
            'status' => Product::STATUS_LIVE,
            'sort_order' => 3,
        ]);
    }
}

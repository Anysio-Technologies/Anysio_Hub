<?php

namespace App\View\Components\Site;

use App\Models\Product;
use App\Support\WhatsApp;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * "Our services" in the public site's header: every visible Anysio product (to its details page),
 * Anysio Web among them, plus the systems we build to order, which start on WhatsApp.
 */
class ServicesMenu extends Component
{
    /** @var Collection<int, Product> */
    public Collection $products;

    /** @var list<array{key: string, name: string, text: string, href: ?string}> */
    public array $services;

    public function __construct()
    {
        $this->products = Product::visible()->get();

        $this->services = [
            [
                'key' => 'system',
                'name' => __('Customised system'),
                'text' => __('Software built around how your business works.'),
                'href' => WhatsApp::link(__('Hi Anysio, I would like to ask about a customised system for my business.')),
            ],
        ];
    }

    public function render(): View
    {
        return view('components.site.services-menu');
    }
}

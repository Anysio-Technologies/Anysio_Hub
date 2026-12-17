<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Book a demo" on the public site. A product with a self-service demo (product_pages.<key>.demo)
 * sends people to its demo site to register themselves; any other product, or a customised
 * solution, opens a WhatsApp chat with the Anysio team.
 */
class DemoController extends Controller
{
    public function create(Request $request): View
    {
        $products = Product::visible()->get();
        $whatsapp = config('hub.whatsapp');

        $options = $products->map(fn (Product $product) => [
            'key' => $product->key,
            'name' => $product->name,
            'tagline' => $product->tagline,
            'live' => $product->isLive(),
            'demo' => config('product_pages.'.$product->key.'.demo'),
            'whatsapp' => $this->whatsappLink($whatsapp, 'Hi Anysio, I would like to book a demo of '.$product->name.'.'),
        ])->push([
            'key' => 'custom',
            'name' => 'A customised solution',
            'tagline' => 'Something made to fit your business',
            'live' => true,
            'demo' => null,
            'whatsapp' => $this->whatsappLink($whatsapp, 'Hi Anysio, I would like to book a demo and talk about a customised solution.'),
        ]);

        $selected = (string) $request->query('product', '');

        return view('demo.create', [
            'options' => $options,
            // Nothing picked yet unless a link chose a product (?product=pms).
            'selected' => $options->contains('key', $selected) ? $selected : null,
        ]);
    }

    /** Self-service demo: on to the product's demo site, with the visitor's choice picked there. */
    public function start(Request $request): RedirectResponse
    {
        $selfService = Product::visible()->pluck('key')
            ->filter(fn ($key) => config('product_pages.'.$key.'.demo'))->values()->all();

        $request->validate(['product' => ['required', Rule::in($selfService)]]);
        $demo = config('product_pages.'.$request->input('product').'.demo');
        $data = $request->validate(['role' => ['required', Rule::in(array_keys($demo['roles']))]], [
            'role.required' => 'Please choose the option that best describes you.',
        ]);

        $query = $demo['roles'][$data['role']]['query'] + array_filter(['ref_code' => $demo['ref_code'] ?? null]);

        return redirect()->away($demo['register_url'].'?'.http_build_query($query));
    }

    private function whatsappLink(?string $number, string $text): ?string
    {
        return $number ? 'https://wa.me/'.preg_replace('/\D/', '', $number).'?text='.rawurlencode($text) : null;
    }
}

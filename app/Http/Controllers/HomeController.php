<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductPricing;
use App\Support\VisitorCountry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Session key: the product a person just signed up for, opened once their email is verified. */
    public const LAUNCH_PRODUCT = 'launch_product';

    /** Public page introducing every Anysio product. */
    public function welcome(): View
    {
        return view('welcome', ['products' => Product::visible()->get()]);
    }

    /**
     * A product's own page on the public site. Hidden products don't have one. Packages, if the
     * product has any, are priced for the country the visitor's IP address is in; it can't be changed.
     */
    public function product(Request $request, Product $product, ProductPricing $pricing): View
    {
        abort_if($product->status === Product::STATUS_HIDDEN, 404);

        return view('products.show', [
            'product' => $product,
            'page' => config('product_pages.'.$product->key),
            'pricing' => $pricing->forCountry($product->key, VisitorCountry::resolve($request, $pricing->countries($product->key))),
        ]);
    }

    /**
     * After signing in. A platform admin chooses which Anysio product to open. Everyone else goes
     * straight to their product, or chooses between their own products if they use more than one.
     */
    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $products = $user->launchableProducts();

        $justSignedUpFor = $request->session()->pull(self::LAUNCH_PRODUCT);
        if ($signedUp = $products->firstWhere('key', $justSignedUpFor)) {
            return redirect()->away($signedUp->launchUrl());
        }

        if (! $user->is_platform_admin && $products->count() === 1) {
            return redirect()->away($products->first()->launchUrl());
        }

        return view('dashboard', [
            'products' => $user->is_platform_admin ? Product::orderBy('sort_order')->orderBy('name')->get() : $products,
            'isAdmin' => $user->is_platform_admin,
            'subscriptions' => $user->subscriptions()->with('plan')->get()->keyBy('product_id'),
        ]);
    }

    /**
     * Single sign-out for products: ends the Anysio session, then returns to a known product page.
     */
    public function productLogout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $returnTo = (string) $request->query('return_to', '');
        $allowed = Product::whereNotNull('url')->pluck('url')
            ->contains(fn (string $url) => $returnTo !== '' && str_starts_with($returnTo, rtrim($url, '/').'/'));

        return $allowed ? redirect()->away($returnTo) : redirect()->route('login');
    }
}

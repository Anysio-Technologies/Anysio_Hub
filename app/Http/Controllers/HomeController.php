<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Public page introducing every Anysio product. */
    public function welcome(): View
    {
        return view('welcome', ['products' => Product::visible()->get()]);
    }

    /** "My products": what this account can open, and what else is available. */
    public function dashboard(Request $request): View
    {
        $subscriptions = $request->user()->subscriptions()->with(['plan', 'product'])->get()->keyBy('product_id');

        return view('dashboard', [
            'products' => Product::visible()->get(),
            'subscriptions' => $subscriptions,
            'openInvoices' => $request->user()->subscriptionInvoices()->open()->count(),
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

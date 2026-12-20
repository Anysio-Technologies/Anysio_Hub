<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\Geo\IpCountry;
use App\Services\RegistrationService;
use App\Support\SafeUrl;
use App\Support\WhatsApp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /** Sign-up starts by choosing a product, because each product has its own form. */
    public function create(Request $request): View|RedirectResponse
    {
        // A link with a plan code already says which product it is for.
        $planCode = $request->query('plan');
        if (is_string($planCode) && $planCode !== '') {
            $product = Plan::active()->with('product')->where('ref_code', $planCode)->first()?->product;
            if ($product?->isLive()) {
                return redirect()->route('register.product', ['product' => $product->key, 'plan' => $planCode]);
            }
        }

        return view('auth.choose-product', ['products' => Product::visible()->get()]);
    }

    /**
     * /register/pms and the like: every "Get started" link for a product comes here. In order:
     * the product page's own sign-up link (product_pages.<key>.signup_url), then the product's own
     * sign-up form (its fields differ; the product creates the Anysio account through the API),
     * then a WhatsApp chat (product_pages.<key>.signup_whatsapp) for a product we still set up by
     * hand. Otherwise the Hub's own form is shown.
     */
    public function createForProduct(Request $request, Product $product): View|RedirectResponse
    {
        abort_unless($product->isLive(), 404);

        $page = config('product_pages.'.$product->key, []);
        $query = $request->filled('plan') ? '?'.http_build_query(['plan' => $request->query('plan')]) : '';

        if (SafeUrl::isWeb($page['signup_url'] ?? null)) {
            return redirect()->away($page['signup_url']);
        }

        if (filled($product->url)) {
            return redirect()->away(rtrim($product->url, '/').'/register'.$query);
        }

        if (filled($page['signup_whatsapp'] ?? null) && $link = WhatsApp::link($page['signup_whatsapp'])) {
            return redirect()->away($link);
        }

        return view('auth.register', [
            'product' => $product,
            'countryName' => $this->countryName(app(IpCountry::class)->forRequest($request)),
            'planCode' => $request->query('plan'),
            'roles' => config('hub.product_roles.'.$product->key, []),
            'legalDocuments' => LegalDocument::current(),
        ]);
    }

    public function store(Request $request, RegistrationService $registration, IpCountry $ipCountry): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'company_name' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:100', Rule::exists('plans', 'ref_code')->where('status', 'active')],
            'account_role' => ['nullable', 'string', 'max:50'],
            'terms' => ['accepted'],
            'product' => ['nullable', 'string', Rule::exists('products', 'key')->where('status', Product::STATUS_LIVE)],
        ], [
            'email.unique' => 'This email already has an Anysio account. Sign in, or use "Forgot your password?" to set a password.',
            'plan_code.exists' => 'This plan code is not valid. Check it with Anysio, or leave it empty.',
        ]);

        $plan = filled($data['plan_code'] ?? null) ? Plan::with('product')->where('ref_code', $data['plan_code'])->first() : null;

        // A product's own sign-up page needs a plan of that product, so the product can let them in.
        if (filled($data['product'] ?? null)) {
            if (! $plan) {
                throw ValidationException::withMessages(['plan_code' => 'Enter the plan code Anysio gave you.']);
            }
            if ($plan->product->key !== $data['product']) {
                throw ValidationException::withMessages(['plan_code' => 'This plan code is for '.$plan->product->name.', not this product.']);
            }
        }
        $roles = $plan ? array_keys(config('hub.product_roles.'.$plan->product->key, [])) : [];
        if ($roles !== []) {
            $request->validate(['account_role' => ['required', Rule::in($roles)]], ['account_role.required' => 'Choose what kind of account this is.']);
        }

        $user = $registration->register([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'company_name' => $data['company_name'] ?? null,
            'plan' => $plan,
            'account_role' => $roles !== [] ? $data['account_role'] : null,
            'country' => $ipCountry->forRequest($request),
        ], $request->ip());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function countryName(?string $country): ?string
    {
        return $country ? config('product_pricing.countries.'.$country, $country) : null;
    }
}

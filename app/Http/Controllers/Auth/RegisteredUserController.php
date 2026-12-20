<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\PlanCode;
use App\Models\Product;
use App\Models\User;
use App\Services\Geo\IpCountry;
use App\Services\PlanCodeService;
use App\Services\ProductPricing;
use App\Services\RegistrationService;
use App\Support\SafeUrl;
use App\Support\VisitorCountry;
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
            $product = PlanCode::with('plan.product')->where('code', PlanCodeService::normalise($planCode))->first()?->plan->product
                ?? Plan::active()->where('is_public', true)->with('product')->where('ref_code', $planCode)->first()?->product;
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
     *
     * A live product with product_pages.<key>.hub_signup (Anysio Web) keeps sign-up on the Hub's own
     * form, so the password is only ever typed on the Hub; afterwards the person is sent into the product.
     */
    public function createForProduct(Request $request, Product $product, ProductPricing $pricing): View|RedirectResponse
    {
        abort_unless($product->isLive(), 404);

        $page = config('product_pages.'.$product->key, []);
        $query = $request->filled('plan') ? '?'.http_build_query(['plan' => $request->query('plan')]) : '';

        if (SafeUrl::isWeb($page['signup_url'] ?? null)) {
            return redirect()->away($page['signup_url']);
        }

        $hubSignup = filled($product->url) && ($page['hub_signup'] ?? false);

        if (filled($product->url) && ! $hubSignup) {
            return redirect()->away(rtrim($product->url, '/').'/register'.$query);
        }

        if (! $hubSignup && filled($page['signup_whatsapp'] ?? null) && $link = WhatsApp::link($page['signup_whatsapp'])) {
            return redirect()->away($link);
        }

        $country = app(IpCountry::class)->forRequest($request);

        // "Get started" without a package: choose one first. "I have a package code" sends plan= empty.
        if ($hubSignup && ! $request->has('plan')) {
            $packages = $pricing->forCountry($product->key, VisitorCountry::resolve($request, $pricing->countries($product->key)));
            if ($packages && collect($packages['packages'])->whereNotNull('code')->isNotEmpty()) {
                return view('auth.choose-plan', ['product' => $product, 'pricing' => $packages]);
            }
        }

        return view('auth.register', [
            'product' => $product,
            'countryName' => $this->countryName($country),
            'planCode' => $request->query('plan'),
            'roles' => config('hub.product_roles.'.$product->key, []),
            'legalDocuments' => LegalDocument::current(),
        ]);
    }

    public function store(Request $request, RegistrationService $registration, IpCountry $ipCountry, PlanCodeService $planCodes): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'company_name' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:100'],
            'account_role' => ['nullable', 'string', 'max:50'],
            'terms' => ['accepted'],
            'product' => ['nullable', 'string', Rule::exists('products', 'key')->where('status', Product::STATUS_LIVE)],
        ], [
            'email.unique' => 'This email already has an Anysio account. Sign in, or use "Forgot your password?" to set a password.',
        ]);

        $product = filled($data['product'] ?? null) ? Product::where('key', $data['product'])->first() : null;
        $country = $ipCountry->forRequest($request);
        $plan = null;
        if (filled($data['plan_code'] ?? null)) {
            $planCodes->throttle([$request->ip()]);
            // A product's own sign-up page needs a code of that product, so the product can let them in.
            ['plan' => $plan] = $planCodes->resolve($data['plan_code'], $product, $data['email'], $country);
        } elseif ($product) {
            throw ValidationException::withMessages(['plan_code' => 'Enter the package code Anysio gave you.']);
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
            'plan_code' => $plan ? $data['plan_code'] : null,
            'product' => $plan?->product,
            'account_role' => $roles !== [] ? $data['account_role'] : null,
            'country' => $country,
        ], $request->ip());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        // Once the email is verified, the dashboard opens the product they signed up for, even when
        // the account already had other products.
        if ($plan?->product->launchUrl()) {
            $request->session()->put(HomeController::LAUNCH_PRODUCT, $plan->product->key);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function countryName(?string $country): ?string
    {
        return $country ? config('product_pricing.countries.'.$country, $country) : null;
    }
}

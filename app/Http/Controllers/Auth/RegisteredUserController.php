<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', [
            'planCode' => $request->query('plan'),
            'productRoles' => config('hub.product_roles'),
            'legalDocuments' => LegalDocument::current(),
        ]);
    }

    public function store(Request $request, RegistrationService $registration): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'company_name' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:100', Rule::exists('plans', 'ref_code')->where('status', 'active')],
            'account_role' => ['nullable', 'string', 'max:50'],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'This email already has an Anysio account. Sign in, or use "Forgot your password?" to set a password.',
            'plan_code.exists' => 'This plan code is not valid. Check it with Anysio, or leave it empty.',
        ]);

        $plan = filled($data['plan_code'] ?? null) ? Plan::with('product')->where('ref_code', $data['plan_code'])->first() : null;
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
        ], $request->ip());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}

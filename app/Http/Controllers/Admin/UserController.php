<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->withCount('subscriptions')
            ->latest()->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        $plans = Plan::with('product')->active()->orderBy('name')->get();

        return view('admin.users.create', [
            'plans' => $plans,
            'roles' => $plans->pluck('product.key')->unique()->mapWithKeys(fn ($key) => [$key => config('hub.product_roles.'.$key, [])]),
        ]);
    }

    /**
     * An admin opens an account for someone, as PMS's Users page did: a platform admin, or a customer
     * on a plan. The temporary password is shown once; "Email password link" lets them choose their own.
     */
    public function store(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'random_email' => ['sometimes', 'boolean'],
            'email' => ['exclude_if:random_email,1', 'required', 'email', 'max:255', Rule::unique('users', 'email')],
            'is_platform_admin' => ['sometimes', 'boolean'],
            'plan_id' => ['exclude_if:is_platform_admin,1', 'required', Rule::exists('plans', 'id')->where('status', 'active')],
            'account_role' => ['nullable', 'string', 'max:50'],
            'email_verified' => ['sometimes', 'boolean'],
        ], ['plan_id.required' => 'Choose a plan for a customer account.']);

        $plan = isset($data['plan_id']) ? Plan::with('product')->find($data['plan_id']) : null;
        $roles = $plan ? config('hub.product_roles.'.$plan->product->key, []) : [];
        if ($roles && ! array_key_exists($data['account_role'] ?? '', $roles)) {
            return back()->withInput()->withErrors(['account_role' => 'Choose the account type.']);
        }

        $email = $request->boolean('random_email') ? Str::lower(Str::random(10)).'@no-email.invalid' : mb_strtolower($data['email']);
        $password = Str::password(12, symbols: false);

        $user = DB::transaction(function () use ($request, $data, $email, $password, $plan, $roles, $subscriptions) {
            $user = User::create(['name' => $data['name'], 'email' => $email, 'password' => $password, 'status' => User::STATUS_ACTIVE]);
            $user->is_platform_admin = $request->boolean('is_platform_admin');
            $user->email_verified_at = $request->boolean('email_verified') ? now() : null;
            $user->save();

            if ($plan) {
                $subscriptions->subscribe($user, $plan, $roles ? $data['account_role'] : null);
            }

            return $user;
        });

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Account created.')
            ->with('new_password', ['email' => $email, 'password' => $password]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load(['organisations', 'subscriptions.product', 'subscriptions.plan']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'is_platform_admin' => ['sometimes', 'boolean'],
            'email_verified' => ['sometimes', 'boolean'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2', 'alpha', 'uppercase'],
        ]);

        if ($user->is($request->user()) && ($data['status'] !== User::STATUS_ACTIVE || ! $request->boolean('is_platform_admin'))) {
            return back()->with('error', 'You cannot deactivate yourself or remove your own admin access.');
        }

        $user->fill(collect($data)->except(['is_platform_admin', 'email_verified', 'country'])->all());
        if ($request->has('country') && ($data['country'] ?? null) !== $user->country) {
            $user->country = $data['country'] ?? null;
            $user->country_source = $user->country ? User::COUNTRY_FROM_ADMIN : null;
        }
        $user->is_platform_admin = $request->boolean('is_platform_admin');
        if ($request->has('email_verified')) {
            $user->email_verified_at = $request->boolean('email_verified') ? ($user->email_verified_at ?? now()) : null;
        }
        $user->save();

        return back()->with('success', 'Account saved.');
    }

    public function sendPasswordLink(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return back()->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', __($status));
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\InvitationService;
use App\Services\RegistrationService;
use App\Support\AccountPayload;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

/** Server-to-server account calls made by products. */
class AccountController extends Controller
{
    public function invite(Request $request, InvitationService $invitations): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'notify' => ['sometimes', 'boolean'],
        ]);

        $user = $invitations->invite($request->attributes->get('product'), $data['email'], $data['name'], $request->boolean('notify', true));

        return response()->json(['user' => AccountPayload::user($user), 'created' => (bool) $user->was_created], $user->was_created ? 201 : 200);
    }

    /**
     * A product's own sign-up form creates the Anysio account here, so the person can then sign in
     * with the one Hub login. A plan code must belong to the calling product.
     */
    public function register(Request $request, RegistrationService $registration): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Rules\Password::defaults()],
            'company_name' => ['nullable', 'string', 'max:255'],
            'plan_code' => ['nullable', 'string', 'max:100'],
            'account_role' => ['nullable', 'string', 'max:50'],
            'terms_accepted' => ['accepted'],
        ], [
            'email.unique' => 'This email already has an Anysio account. Sign in instead, or use "Forgot your password?".',
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $plan = null;
        if (filled($data['plan_code'] ?? null)) {
            $plan = Plan::where('ref_code', $data['plan_code'])->where('status', 'active')->where('product_id', $product->id)->first();
            if (! $plan) {
                throw ValidationException::withMessages(['plan_code' => 'This package code is not valid.']);
            }
        }
        $roles = array_keys(config('hub.product_roles.'.$product->key, []));
        if ($plan && $roles !== []) {
            $request->validate(['account_role' => ['required', Rule::in($roles)]]);
        }

        $user = $registration->register([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'company_name' => $data['company_name'] ?? null,
            'plan' => $plan,
            'account_role' => $plan && $roles !== [] ? $data['account_role'] : null,
        ], $request->ip());

        event(new Registered($user));

        $subscription = $user->subscriptions()->where('product_id', $product->id)->first();

        return response()->json([
            'user' => AccountPayload::user($user),
            'subscription' => $subscription ? AccountPayload::subscription($subscription) : null,
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['user' => AccountPayload::user($user)]);
    }

    public function subscription(Request $request, User $user): JsonResponse
    {
        $subscription = $user->subscriptions()->where('product_id', $request->attributes->get('product')->id)->first();

        return response()->json(['subscription' => $subscription ? AccountPayload::subscription($subscription) : null]);
    }

    public function organisation(Organisation $organisation): JsonResponse
    {
        return response()->json(['organisation' => AccountPayload::organisation($organisation)]);
    }
}

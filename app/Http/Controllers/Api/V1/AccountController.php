<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use App\Services\InvitationService;
use App\Support\AccountPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

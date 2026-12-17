<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\AccountPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Who signed in, as seen by the product whose token is used (OAuth authorization code). */
class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $product = Product::where('oauth_client_id', $user->token()->oauth_client_id)->first();
        $subscription = $product ? $user->subscriptions()->where('product_id', $product->id)->first() : null;
        $organisation = $user->ownedOrganisation() ?? $user->organisations()->first();

        return response()->json([
            'user' => AccountPayload::user($user),
            'subscription' => $subscription ? AccountPayload::subscription($subscription) : null,
            'organisation' => $organisation ? AccountPayload::organisation($organisation) : null,
            'products' => AccountPayload::products($user, $product),
        ]);
    }
}

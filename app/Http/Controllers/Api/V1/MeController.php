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
        $subscriptions = $product
            ? $user->subscriptions()->where('product_id', $product->id)->with(['plan', 'product'])->orderBy('created_at')->get()
            : collect();
        $subscription = $subscriptions->first();
        $organisation = $user->ownedOrganisation() ?? $user->organisations()->first();

        return response()->json([
            'user' => AccountPayload::user($user),
            // The first one, for products with one subscription per person (PMS).
            'subscription' => $subscription ? AccountPayload::subscription($subscription) : null,
            // All of them, for products with one per thing the person runs (Anysio Web: one per website).
            'subscriptions' => $subscriptions->map(fn ($s) => AccountPayload::subscription($s))->values(),
            'organisation' => $organisation ? AccountPayload::organisation($organisation) : null,
            'products' => AccountPayload::products($user, $product),
        ]);
    }
}

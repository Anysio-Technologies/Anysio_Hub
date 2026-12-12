<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\Http\Middleware\EnsureClientIsResourceOwner;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-to-server calls from a product (OAuth client credentials). The calling product is
 * resolved from the token's client, so a product can only act as itself.
 */
class AuthenticateProduct extends EnsureClientIsResourceOwner
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $token = $this->validateToken($request);
        $this->validate($token, ...$params);

        $product = Product::where('oauth_client_id', $token->oauth_client_id)->first();
        if (! $product) {
            return response()->json(['message' => 'This client is not linked to an Anysio product.'], 403);
        }

        $request->attributes->set('product', $product);

        return $next($request);
    }
}

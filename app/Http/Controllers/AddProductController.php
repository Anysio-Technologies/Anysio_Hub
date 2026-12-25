<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Geo\IpCountry;
use App\Services\PlanCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Someone who already has an Anysio account (for example for PMS) adds another product to it with a
 * package code, instead of creating a second account. Then they go straight into that product.
 */
class AddProductController extends Controller
{
    public function create(Request $request, Product $product, PlanCodeService $planCodes, IpCountry $ipCountry): View|RedirectResponse
    {
        abort_unless($product->isLive(), 404);
        $user = $request->user();

        if ($this->alreadyHas($request, $product)) {
            return redirect()->away($product->launchUrl());
        }

        $code = (string) $request->query('plan', '');
        $preview = null;
        if ($code !== '') {
            try {
                $preview = $planCodes->preview($code, $product, $user->email, $user->country ?? $ipCountry->forRequest($request));
            } catch (ValidationException) {
                // The form shows the same "not valid" message when they confirm.
            }
        }

        return view('account.add-product', ['product' => $product, 'planCode' => $code, 'preview' => $preview]);
    }

    public function store(Request $request, Product $product, PlanCodeService $planCodes, IpCountry $ipCountry): RedirectResponse
    {
        abort_unless($product->isLive(), 404);
        $data = $request->validate(['plan_code' => ['required', 'string', 'max:100']]);
        $user = $request->user();

        if ($this->alreadyHas($request, $product)) {
            return redirect()->away($product->launchUrl());
        }

        $planCodes->throttle([$request->ip(), $user->id]);
        $user->rememberCountry($ipCountry->forRequest($request));
        $planCodes->redeem($user, $data['plan_code'], $product, ['ip_address' => $request->ip()]);

        return $product->launchUrl()
            ? redirect()->away($product->launchUrl())
            : redirect()->route('dashboard')->with('status', $product->name.' was added to your account.');
    }

    /** Already uses this product: more (e.g. another website) is added inside the product itself. */
    private function alreadyHas(Request $request, Product $product): bool
    {
        return $product->launchUrl() !== null
            && $request->user()->subscriptions()->where('product_id', $product->id)->exists();
    }
}

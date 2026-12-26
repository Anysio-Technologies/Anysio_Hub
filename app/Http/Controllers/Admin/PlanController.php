<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanController extends Controller
{
    /** PMS limit fields, kept in plans.limits so other products can add their own. */
    public const LIMIT_FIELDS = [
        'base_lease' => 'Leases included',
        'max_lease_limit' => 'Most extra leases allowed',
        'extra_lease_price' => 'Price per extra lease (RM)',
    ];

    public function create(Product $product): View
    {
        return view('admin.plans.form', ['product' => $product, 'plan' => new Plan(['price_mode' => Plan::MODE_MONTHLY, 'status' => 'active'])]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $plan = DB::transaction(function () use ($request, $product) {
            $plan = $product->plans()->create($this->validated($request));
            $this->syncPrices($plan, $request);

            return $plan;
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Plan added.');
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', ['product' => $plan->product, 'plan' => $plan]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        DB::transaction(function () use ($request, $plan) {
            $plan->update($this->validated($request, $plan));
            $this->syncPrices($plan, $request);
        });

        return redirect()->route('admin.products.edit', $plan->product_id)->with('success', 'Plan saved.');
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        $data = $request->validate([
            'ref_code' => ['required', 'string', 'max:100', Rule::unique('plans')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:100'],
            'price_mode' => ['required', Rule::in([Plan::MODE_MONTHLY, Plan::MODE_YEARLY])],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'is_public' => ['sometimes', 'boolean'],
            'prices' => ['array'],
            'prices.*.currency' => ['nullable', 'required_with:prices.*.amount', 'string', 'size:3', 'alpha'],
            'prices.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'limits' => ['array'],
            'limits.base_lease' => ['nullable', 'integer', 'min:0'],
            'limits.max_lease_limit' => ['nullable', 'integer', 'min:0'],
            'limits.extra_lease_price' => ['nullable', 'numeric', 'min:0'],
            'is_demo' => ['boolean'],
        ]);
        if ($request->boolean('is_demo') && ((float) $data['price'] > 0 || (float) $data['commission_rate'] > 0)) {
            throw ValidationException::withMessages(['is_demo' => 'A demo plan must be free (price and commission 0).']);
        }

        $limits = $data['limits'] ?? [];
        if (isset($limits['extra_lease_price'])) {
            $limits['extra_lease_price'] = Money::toSen($limits['extra_lease_price']);
        }

        return [
            'ref_code' => $data['ref_code'],
            'name' => $data['name'],
            'price_mode' => $data['price_mode'],
            'price' => Money::toSen($data['price']),
            // Stored like PMS: 5% is saved as 500.
            'commission_rate' => (int) round($data['commission_rate'] * 100),
            'status' => $data['status'],
            'trial_days' => (int) ($data['trial_days'] ?? 0),
            'is_public' => $request->boolean('is_public', true),
            'limits' => array_map(fn ($v) => (int) $v, array_filter($limits, fn ($v) => $v !== null && $v !== ''))
                + ($request->boolean('is_demo') ? [Plan::LIMIT_DEMO => 1] : []),
        ];
    }

    /**
     * Country prices from the form: prices[MY][currency]=MYR, prices[MY][amount]=250. A country left
     * empty has no price of its own. Existing subscriptions keep the price they started with.
     */
    private function syncPrices(Plan $plan, Request $request): void
    {
        $allowed = array_merge(array_keys(config('product_pricing.countries', [])), [PlanPrice::ANY_COUNTRY]);
        $keep = [];
        foreach ((array) $request->input('prices', []) as $country => $row) {
            if (! in_array($country, $allowed, true) || ! is_array($row) || ($row['amount'] ?? '') === '' || ($row['amount'] ?? null) === null) {
                continue;
            }
            $currency = strtoupper((string) $row['currency']);
            $plan->prices()->updateOrCreate(['country' => $country], ['currency' => $currency, 'amount' => Money::toMinor($row['amount'], $currency)]);
            $keep[] = $country;
        }
        $plan->prices()->whereNotIn('country', $keep)->delete();
    }
}
